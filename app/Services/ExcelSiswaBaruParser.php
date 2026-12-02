<?php

namespace App\Services;

use App\Models\Kelas;
use App\Models\Siswa;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Parser file Excel datar untuk fitur "Masukkan siswa-siswa baru kelas 10".
 *
 * Format:
 * - Baris 1 : Header (NIS | Nama | Kelas | JK | Nama Wali | No WA Wali)
 * - Baris 2+ : Data siswa sampai baris tanpa NIS dan tanpa Nama
 */
class ExcelSiswaBaruParser
{
    public function parse(string $filePath): array
    {
        $spreadsheet = IOFactory::load($filePath);
        $sheet       = $spreadsheet->getActiveSheet();

        // 1. Validasi header baris 1 (minimal A1..D1)
        $hNis   = strtolower(trim((string) $sheet->getCell('A1')->getValue()));
        $hNama  = strtolower(trim((string) $sheet->getCell('B1')->getValue()));
        $hKelas = strtolower(trim((string) $sheet->getCell('C1')->getValue()));
        $hJk    = strtolower(trim((string) $sheet->getCell('D1')->getValue()));

        if (
            !str_contains($hNis, 'nis') ||
            !str_contains($hNama, 'nama') ||
            !str_contains($hKelas, 'kelas') ||
            !str_contains($hJk, 'jk')
        ) {
            throw new \RuntimeException(
                'Format header Excel tidak sesuai. Pastikan baris 1 berisi: NIS | Nama | Kelas | JK | Nama Wali | No WA Wali.'
            );
        }

        // 2. Siapkan lookup kelas tingkat 10 aktif dan siswa existing
        $kelas10Valid = Kelas::aktifTingkat(10)
            ->pluck('nama')
            ->mapWithKeys(fn ($n) => [trim((string) $n) => trim((string) $n)])
            ->toArray();

        $siswaExistingByNis = Siswa::all(['nis', 'nama'])
            ->keyBy('nis');

        // 3. Baca baris 2 ke bawah sampai baris tanpa NIS dan tanpa Nama
        $highestRow = $sheet->getHighestRow();
        $barisHasil = [];
        $nisDalamFile = []; // nis => row pertama
        $perKelasValid = [];

        for ($row = 2; $row <= $highestRow; $row++) {
            $nisRaw      = $sheet->getCell('A' . $row)->getValue();
            $namaRaw     = $sheet->getCell('B' . $row)->getValue();
            $kelasRaw    = $sheet->getCell('C' . $row)->getValue();
            $jkRaw       = $sheet->getCell('D' . $row)->getValue();
            $namaWaliRaw = $sheet->getCell('E' . $row)->getValue();
            $noWaRaw     = $sheet->getCell('F' . $row)->getValue();

            $nis  = $this->normalizeNis($nisRaw);
            $nama = trim((string) $namaRaw);

            // Hentikan bila baris tanpa NIS dan tanpa Nama
            if ($nis === '' && $nama === '') {
                break;
            }

            $kelas    = trim((string) $kelasRaw);
            $jkInput  = trim((string) $jkRaw);
            $jk       = $this->normalizeJk($jkInput);
            $namaWali = trim((string) $namaWaliRaw);
            [$noWa, $waDitambahNol, $waSebelum] = $this->normalizeNoWa($noWaRaw);

            $errors   = [];
            $warnings = [];

            // --- Validasi ERROR ---
            if ($nis === '') {
                $errors[] = 'NIS wajib diisi.';
            }

            if ($nama === '') {
                $errors[] = 'Nama wajib diisi.';
            }

            if ($nis !== '') {
                if ($siswaExistingByNis->has($nis)) {
                    $existing = $siswaExistingByNis->get($nis);
                    $errors[] = "NIS {$nis} sudah ada di database (dipakai oleh {$existing->nama}).";
                }

                if (isset($nisDalamFile[$nis])) {
                    $errors[] = "NIS {$nis} muncul lebih dari satu kali dalam file (baris {$nisDalamFile[$nis]} dan {$row}).";
                } else {
                    $nisDalamFile[$nis] = $row;
                }
            }

            if ($kelas === '' || !isset($kelas10Valid[$kelas])) {
                $labelKelas = $kelas !== '' ? $kelas : '(kosong)';
                $errors[] = "Kelas {$labelKelas} belum ada, tambahkan di Data Kelas terlebih dahulu.";
            }

            if ($jk === null) {
                $errors[] = 'JK harus L atau P (atau Laki-laki / Perempuan).';
            }

            if ($noWa !== '' && !preg_match('/^(\+?62|0)[0-9]{8,13}$/', $noWa)) {
                $errors[] = "No WA Wali \"{$noWa}\" tidak valid (format: 08... atau +628..., 8–13 digit).";
            }

            // --- Peringatan (tetap disimpan jika tidak ada error) ---
            if ($waDitambahNol) {
                $warnings[] = "Angka 0 di depan No WA ditambahkan otomatis ({$waSebelum} → {$noWa}).";
            }

            if ($namaWali !== '' && $noWa === '') {
                $warnings[] = 'Nama Wali diisi tetapi No WA Wali kosong.';
            } elseif ($namaWali === '' && $noWa !== '') {
                $warnings[] = 'No WA Wali diisi tetapi Nama Wali kosong.';
            }

            $valid = empty($errors);
            if ($valid) {
                $perKelasValid[$kelas] = ($perKelasValid[$kelas] ?? 0) + 1;
            }

            $barisHasil[] = [
                'row'        => $row,
                'nis'        => $nis,
                'nama'       => $nama,
                'kelas'      => $kelas,
                'jk'         => $jk ?? $jkInput,
                'nama_wali'  => $namaWali !== '' ? $namaWali : null,
                'no_wa_wali' => $noWa !== '' ? $noWa : null,
                'valid'      => $valid,
                'errors'     => $errors,
                'warnings'   => $warnings,
            ];
        }

        // Urutkan ringkasan kelas secara natural
        uksort($perKelasValid, fn ($a, $b) => strnatcasecmp($a, $b));

        return [
            'baris'           => $barisHasil,
            'per_kelas_valid' => $perKelasValid,
        ];
    }

    public function normalizeNis(mixed $raw): string
    {
        if ($raw === null || $raw === '') {
            return '';
        }
        if (is_float($raw) || (is_string($raw) && preg_match('/^\d+\.0+$/', trim($raw)))) {
            return sprintf('%.0f', (float) $raw);
        }

        return trim((string) $raw);
    }

    public function normalizeJk(string $raw): ?string
    {
        $val = strtolower(preg_replace('/\s+/', '', $raw));
        return match ($val) {
            'l', 'laki-laki', 'lakilaki' => 'L',
            'p', 'perempuan'             => 'P',
            default                      => null,
        };
    }

    /**
     * @return array{0: string, 1: bool, 2: string} [normalizedWa, addedZero, beforeAddZero]
     */
    public function normalizeNoWa(mixed $raw): array
    {
        if ($raw === null || $raw === '') {
            return ['', false, ''];
        }

        if (is_float($raw) || is_int($raw) || (is_string($raw) && preg_match('/^\d+\.0+$/', trim($raw)))) {
            $str = sprintf('%.0f', (float) $raw);
        } else {
            $str = (string) $raw;
        }

        // Potong spasi, tanda hubung, dan tanda kurung
        $cleaned = preg_replace('/[\s\-()]+/', '', trim($str));
        if ($cleaned === '') {
            return ['', false, ''];
        }

        // Jika Excel menghilangkan angka 0 di depan (misal 85355667731)
        if (!str_starts_with($cleaned, '0') && !str_starts_with($cleaned, '+62') && !str_starts_with($cleaned, '62') && preg_match('/^[1-9][0-9]{7,12}$/', $cleaned)) {
            return ['0' . $cleaned, true, $cleaned];
        }

        return [$cleaned, false, $cleaned];
    }
}
