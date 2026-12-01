<?php

namespace App\Services;

use App\Models\Kelas;
use App\Models\Siswa;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;

/**
 * Parser file Excel untuk kenaikan kelas 10 ke 11.
 *
 * Format yang didukung:
 * - Baris 1 : judul blok "Kelas=11-X" (bisa merged, 2 kolom)
 * - Baris 2 : header NIS | Nama
 * - Baris 3+ : data siswa; blok berakhir saat baris NIS kosong
 * - Blok-blok berdampingan ke kanan, dipisah 1 kolom kosong
 */
class ExcelKenaikanParser
{
    /**
     * @param  string $filePath Path absolut ke file xlsx/xls
     * @return array {
     *   blok: [
     *     {
     *       kelas_tujuan: string,
     *       valid_header: bool,
     *       baris: [
     *         {
     *           nis: string, nama_excel: string, nama_db: string|null,
     *           valid: bool, errors: string[], warnings: string[]
     *         }
     *       ]
     *     }
     *   ],
     *   siswa_belum_masuk: [{nis, nama, kelas}]
     * }
     */
    public function parse(string $filePath): array
    {
        $spreadsheet = IOFactory::load($filePath);
        $sheet       = $spreadsheet->getActiveSheet();

        $highestCol  = $sheet->getHighestColumn();
        $highestColIdx = Coordinate::columnIndexFromString($highestCol);

        // ----------------------------------------------------------------
        // 1. Scan baris 1 — temukan semua judul blok "Kelas=..."
        // ----------------------------------------------------------------
        $blokInfo = []; // [ ['col' => int, 'kelas_tujuan' => string] ]

        for ($col = 1; $col <= $highestColIdx; $col++) {
            $colLtr = Coordinate::stringFromColumnIndex($col);
            $cell   = $sheet->getCell($colLtr . '1');
            // Jika merged, nilai hanya ada di sel paling kiri (sel master)
            $rawVal = $cell->getValue();
            if ($rawVal === null || $rawVal === '') continue;

            $text = trim((string)$rawVal);
            if ($this->judulKelas($text) !== null) {
                $blokInfo[] = [
                    'col'          => $col,
                    'kelas_tujuan' => $this->judulKelas($text),
                ];
            }
        }

        // ----------------------------------------------------------------
        // 2. Ambil semua kelas 11 aktif & siswa kelas 10 aktif dari database
        // ----------------------------------------------------------------
        $kelas11Aktif = Kelas::aktifTingkat(11);
        $kelasTujuanValid = $kelas11Aktif
            ->pluck('nama')
            ->mapWithKeys(fn ($nama) => [trim((string) $nama) => trim((string) $nama)])
            ->toArray();

        $namaKelas10Aktif = Kelas::aktifTingkat(10)
            ->pluck('nama')
            ->all();

        // Map NIS => Siswa untuk siswa aktif kelas 10
        $siswaDibMap = Siswa::where('status', 'Aktif')
            ->whereIn('kelas', $namaKelas10Aktif)
            ->get()
            ->keyBy('nis');

        // ----------------------------------------------------------------
        // 3. Parse setiap blok
        // ----------------------------------------------------------------
        $nisYangSudahDiproses = []; // nis => nama_blok (untuk deteksi duplikat antar blok)
        $blokHasil = [];

        foreach ($blokInfo as $bi) {
            $kelas = $bi['kelas_tujuan'];
            $col   = $bi['col'];

            $headerValid = isset($kelasTujuanValid[$kelas]);
            $baris = [];

            // Baca dari baris 3 ke bawah sampai baris NIS kosong
            $nisLokal = []; // nis => row (duplikat dalam blok yang sama)

            $row = 3;
            $maxRow = $sheet->getHighestRow();

            while ($row <= $maxRow) {
                $colNisLtr  = Coordinate::stringFromColumnIndex($col);
                $colNamaLtr = Coordinate::stringFromColumnIndex($col + 1);

                $nisCellRaw  = $sheet->getCell($colNisLtr . $row)->getValue();
                $namaCellRaw = $sheet->getCell($colNamaLtr . $row)->getValue();

                // Hentikan blok jika NIS kosong
                $nisStr = $this->normalizeNis($nisCellRaw);
                if ($nisStr === '') break;

                $namaExcel = trim((string)$namaCellRaw);
                $errors    = [];
                $warnings  = [];
                $valid     = true;
                $namaDb    = null;

                // --- Validasi header blok (blok itu sendiri tidak valid) ---
                if (!$headerValid) {
                    $errors[] = "Kelas tujuan \"$kelas\" tidak ada di tabel kelas atau bukan tingkat 11.";
                    $valid = false;
                } else {
                    // --- NIS di database? ---
                    if (!$siswaDibMap->has($nisStr)) {
                        // Cek apakah NIS ada di database tapi bukan kelas 10
                        $siswaMana = Siswa::where('nis', $nisStr)->where('status', 'Aktif')->first();
                        if ($siswaMana) {
                            $errors[] = "NIS $nisStr ditemukan di database tetapi kelasnya \"{$siswaMana->kelas}\" (bukan kelas 10).";
                        } else {
                            $errors[] = "NIS $nisStr tidak ditemukan di database.";
                        }
                        $valid = false;
                    } else {
                        $siswa  = $siswaDibMap->get($nisStr);
                        $namaDb = $siswa->nama;

                        // Peringatan nama berbeda
                        if ($namaExcel !== '' && strtolower($namaExcel) !== strtolower($namaDb)) {
                            $warnings[] = "Nama di Excel \"$namaExcel\" berbeda dengan di database \"$namaDb\".";
                        }
                    }

                    // --- Duplikat dalam blok yang sama ---
                    if (isset($nisLokal[$nisStr])) {
                        $errors[] = "NIS $nisStr muncul lebih dari satu kali dalam blok ini (baris " . $nisLokal[$nisStr] . " dan $row).";
                        $valid = false;
                    } else {
                        $nisLokal[$nisStr] = $row;
                    }

                    // --- Duplikat di blok lain ---
                    if (isset($nisYangSudahDiproses[$nisStr])) {
                        $errors[] = "NIS $nisStr sudah ada di blok kelas \"" . $nisYangSudahDiproses[$nisStr] . "\".";
                        $valid = false;
                    }
                }

                if ($valid) {
                    $nisYangSudahDiproses[$nisStr] = $kelas;
                }

                $baris[] = [
                    'row'        => $row,
                    'nis'        => $nisStr,
                    'nama_excel' => $namaExcel,
                    'nama_db'    => $namaDb,
                    'valid'      => $valid,
                    'errors'     => $errors,
                    'warnings'   => $warnings,
                ];

                $row++;
            }

            $blokHasil[] = [
                'kelas_tujuan' => $kelas,
                'valid_header' => $headerValid,
                'baris'        => $baris,
            ];
        }

        // ----------------------------------------------------------------
        // 4. Hitung siswa kelas 10 yang belum masuk blok mana pun
        // ----------------------------------------------------------------
        $siswaBelumMasuk = [];
        foreach ($siswaDibMap as $nis => $siswa) {
            if (!isset($nisYangSudahDiproses[$nis])) {
                $siswaBelumMasuk[] = [
                    'nis'   => $siswa->nis,
                    'nama'  => $siswa->nama,
                    'kelas' => $siswa->kelas,
                ];
            }
        }

        return [
            'blok'              => $blokHasil,
            'siswa_belum_masuk' => $siswaBelumMasuk,
        ];
    }

    // ----------------------------------------------------------------
    // HELPER
    // ----------------------------------------------------------------

    /**
     * Cocokkan pola "Kelas=11-X" (abaikan spasi & case).
     * Kembalikan nama kelas bila cocok, null bila tidak.
     */
    public function judulKelas(string $text): ?string
    {
        $text = preg_replace('/\s+/', '', $text); // buang semua spasi
        if (preg_match('/^kelas=(.+)$/i', $text, $m)) {
            return strtolower($m[1]) === strtolower($m[1]) ? $m[1] : $m[1];
        }
        return null;
    }

    /**
     * Normalisasi NIS: potong spasi, buang desimal jika Excel kirim float.
     * Misal: 10001.0 → "10001", "  10002  " → "10002"
     */
    public function normalizeNis(mixed $raw): string
    {
        if ($raw === null || $raw === '') return '';
        if (is_float($raw) || (is_string($raw) && preg_match('/^\d+\.0+$/', trim($raw)))) {
            return (string)(int)$raw;
        }
        return trim((string)$raw);
    }
}
