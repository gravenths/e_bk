<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use App\Models\Siswa;
use App\Models\Kelas;
use App\Services\ExcelKenaikanParser;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;

class KenaikanKelasController extends Controller
{
    // =========================================================
    // HALAMAN UTAMA
    // =========================================================
    public function index()
    {
        $namaKelas10 = Kelas::aktifTingkat(10)->pluck('nama')->all();
        $namaKelas11 = Kelas::aktifTingkat(11)->pluck('nama')->all();
        $namaKelas12 = Kelas::aktifTingkat(12)->pluck('nama')->all();

        $jumlahKelas10 = empty($namaKelas10) ? 0 : Siswa::where('status', 'Aktif')->whereIn('kelas', $namaKelas10)->count();
        $jumlahKelas11 = empty($namaKelas11) ? 0 : Siswa::where('status', 'Aktif')->whereIn('kelas', $namaKelas11)->count();
        $jumlahKelas12 = empty($namaKelas12) ? 0 : Siswa::where('status', 'Aktif')->whereIn('kelas', $namaKelas12)->count();

        return view('kenaikan-kelas.index', compact('jumlahKelas10', 'jumlahKelas11', 'jumlahKelas12'));
    }

    // =========================================================
    // UNDUH TEMPLATE EXCEL (10 -> 11)
    // =========================================================
    public function unduhTemplate()
    {
        // Ambil semua kelas tingkat 11 yang aktif, urut natural (11-2 sebelum 11-10)
        $kelas11 = Kelas::aktifTingkat(11);

        if ($kelas11->isEmpty()) {
            return back()->with('error', 'Tidak ada data kelas tingkat 11 yang aktif di database.');
        }

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Template Kenaikan 10 ke 11');

        $rowsBaris = 40; // baris kosong untuk diisi guru

        foreach ($kelas11 as $i => $kls) {
            $colNis  = $i * 3 + 1; // kolom NIS (A, D, G, ...)
            $colNama = $colNis + 1; // kolom Nama

            $colNisLtr  = Coordinate::stringFromColumnIndex($colNis);
            $colNamaLtr = Coordinate::stringFromColumnIndex($colNama);

            // ---- Baris 1: Judul blok (merge 2 kolom) ----
            $judulCell = $colNisLtr . '1';
            $judulMerge = $colNisLtr . '1:' . $colNamaLtr . '1';
            $sheet->mergeCells($judulMerge);
            $sheet->setCellValue($judulCell, 'Kelas=' . trim((string) $kls->nama));
            $sheet->getStyle($judulMerge)->applyFromArray([
                'font'      => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF']],
                'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FF1565C0']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
                'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
            ]);

            // ---- Baris 2: Header ----
            $sheet->setCellValue($colNisLtr . '2', 'NIS');
            $sheet->setCellValue($colNamaLtr . '2', 'Nama');
            $sheet->getStyle($colNisLtr . '2:' . $colNamaLtr . '2')->applyFromArray([
                'font'      => ['bold' => true],
                'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FFBBDEFB']],
                'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            ]);

            // ---- Baris 3 – (3 + rowsBaris - 1): Baris kosong berbingkai ----
            $rangeData = $colNisLtr . '3:' . $colNamaLtr . (2 + $rowsBaris);
            $sheet->getStyle($rangeData)->applyFromArray([
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FFB0BEC5']]],
            ]);

            // Set format kolom NIS sebagai Teks agar angka 0 di depan tidak hilang
            $sheet->getStyle($colNisLtr . '3:' . $colNisLtr . (2 + $rowsBaris))
                ->getNumberFormat()
                ->setFormatCode(NumberFormat::FORMAT_TEXT);

            // Lebar kolom
            $sheet->getColumnDimension($colNisLtr)->setWidth(15);
            $sheet->getColumnDimension($colNamaLtr)->setWidth(28);

            // Kolom pemisah (1 kolom kosong setelah blok)
            $colSep = Coordinate::stringFromColumnIndex($colNis + 2);
            $sheet->getColumnDimension($colSep)->setWidth(3);
        }

        // Freeze baris 1-2
        $sheet->freezePane('A3');

        $writer = new Xlsx($spreadsheet);
        $filename = 'template_kenaikan_10_ke_11.xlsx';

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    // =========================================================
    // UNGGAH & PRATINJAU EXCEL (10 -> 11 + RINGKASAN 11->12 & 12->LULUS)
    // =========================================================
    public function unggah(Request $request)
    {
        $request->validate([
            'file_excel' => [
                'required',
                'file',
                'max:5120',
                function ($attribute, $value, $fail) {
                    $ext = strtolower($value->getClientOriginalExtension());
                    if (!in_array($ext, ['xlsx', 'xls'])) {
                        $fail('File harus berformat .xlsx atau .xls.');
                    }
                },
            ],
        ], [
            'file_excel.required' => 'File Excel wajib diunggah.',
            'file_excel.max'      => 'Ukuran file maksimal 5 MB.',
        ]);

        $path = $request->file('file_excel')->store('kenaikan_tmp', 'local');
        $absolutePath = Storage::disk('local')->path($path);

        try {
            $parser = new ExcelKenaikanParser();
            $result = $parser->parse($absolutePath);
        } catch (\Throwable $e) {
            Storage::disk('local')->delete($path);
            return back()->with('error', 'File tidak dapat dibaca: ' . $e->getMessage());
        }

        Storage::disk('local')->delete($path);

        if (empty($result['blok'])) {
            return back()->with('error', 'Tidak ditemukan blok Kelas=... yang valid dalam file ini. Pastikan menggunakan template yang benar.');
        }

        // Hitung ringkasan dampak kenaikan kelas secara keseluruhan untuk halaman pratinjau
        $namaKelas11 = Kelas::aktifTingkat(11)->pluck('nama')->all();
        $namaKelas12 = Kelas::aktifTingkat(12)->pluck('nama')->all();

        $jumlahKelas11AkanNaik = empty($namaKelas11) ? 0 : Siswa::where('status', 'Aktif')->whereIn('kelas', $namaKelas11)->count();
        $jumlahKelas12AkanLulus = empty($namaKelas12) ? 0 : Siswa::where('status', 'Aktif')->whereIn('kelas', $namaKelas12)->count();

        // Cek apakah ada kelas 11 aktif yang memiliki siswa tetapi pasangan kelas 12 belum ada
        $kelas12Tersedia = Kelas::where('tingkat', 12)->pluck('nama')->map(fn ($n) => trim((string) $n))->flip()->toArray();
        $kelas11DenganSiswa = empty($namaKelas11)
            ? collect()
            : Siswa::where('status', 'Aktif')->whereIn('kelas', $namaKelas11)->distinct()->pluck('kelas');

        $kelas12BelumAda = [];
        foreach ($kelas11DenganSiswa as $k11) {
            $k12Pasangan = $this->pasanganKelas12($k11);
            if (!isset($kelas12Tersedia[$k12Pasangan])) {
                $kelas12BelumAda[] = $k12Pasangan;
            }
        }

        // Simpan ke session dengan token unik
        $token = Str::uuid()->toString();
        session(['kenaikan_preview_' . $token => $result]);

        return view('kenaikan-kelas.pratinjau', [
            'token'                  => $token,
            'result'                 => $result,
            'jumlahKelas11AkanNaik'  => $jumlahKelas11AkanNaik,
            'jumlahKelas12AkanLulus' => $jumlahKelas12AkanLulus,
            'kelas12BelumAda'        => $kelas12BelumAda,
        ]);
    }

    // =========================================================
    // TERAPKAN KENAIKAN KELAS (SATU PROSES BERURUTAN)
    // 0. Validasi ulang siswa 10 & kelengkapan kelas 12 pasangan
    // 1. Kelas 12 aktif -> Nonaktif (Lulus)
    // 2. Snapshot siswa kelas 11 aktif -> naik ke kelas 12
    // 3. Siswa kelas 10 valid dari Excel -> naik ke kelas 11
    // 4. Siswa kelas 10 di luar Excel -> tetap
    // =========================================================
    public function terapkan(Request $request)
    {
        $request->validate(['token' => 'required|string']);
        $token = $request->input('token');

        $result = session('kenaikan_preview_' . $token);
        if (!$result) {
            return redirect()->route('kenaikan-kelas.index')
                ->with('error', 'Sesi pratinjau tidak ditemukan atau sudah kedaluwarsa. Silakan unggah ulang.');
        }

        // Kumpulkan baris valid dari pratinjau: ['nis' => 'kelas_baru']
        $perubahan = [];
        $jumlahErrorExcel = 0;
        foreach ($result['blok'] as $blok) {
            foreach ($blok['baris'] as $baris) {
                if ($baris['valid']) {
                    $perubahan[(string) $baris['nis']] = $blok['kelas_tujuan'];
                } else {
                    $jumlahErrorExcel++;
                }
            }
        }

        if (empty($perubahan)) {
            return redirect()->route('kenaikan-kelas.index')
                ->with('error', 'Tidak ada data valid kelas 10 yang bisa diterapkan.');
        }

        $ringkasan = [
            'kelas12_lulus'          => 0,
            'kelas11_naik'           => 0,
            'kelas11_per_kelas'      => [],
            'kelas10_per_kelas'      => [],
            'kelas10_dipindah'       => 0,
            'kelas10_tetap'          => 0,
            'dilewati_error'         => $jumlahErrorExcel,
            'dilewati_validasi_ulang' => [],
        ];

        try {
            DB::transaction(function () use ($perubahan, &$ringkasan) {
                $namaKelas10 = Kelas::aktifTingkat(10)->pluck('nama')->all();
                $namaKelas11 = Kelas::aktifTingkat(11)->pluck('nama')->all();
                $namaKelas12 = Kelas::aktifTingkat(12)->pluck('nama')->all();

                // ---------------------------------------------------------
                // 0a. Validasi ulang setiap NIS kelas 10 dari pratinjau
                // ---------------------------------------------------------
                $siswa10Valid = [];
                foreach ($perubahan as $nis => $kelasTujuan) {
                    $siswa = Siswa::where('nis', (string) $nis)
                        ->where('status', 'Aktif')
                        ->first();

                    if (!$siswa || !in_array($siswa->kelas, $namaKelas10, true)) {
                        $ringkasan['dilewati_validasi_ulang'][] = $nis;
                        continue;
                    }

                    $siswa10Valid[] = [
                        'id'           => $siswa->id,
                        'kelas_tujuan' => $kelasTujuan,
                    ];
                }

                // ---------------------------------------------------------
                // 0b. Validasi kelas pasangan tingkat 12 untuk kelas 11 yang punya siswa aktif
                // ---------------------------------------------------------
                $siswaKelas11Snapshot = empty($namaKelas11)
                    ? collect()
                    : Siswa::where('status', 'Aktif')
                        ->whereIn('kelas', $namaKelas11)
                        ->get(['id', 'kelas']);

                if ($siswaKelas11Snapshot->isNotEmpty()) {
                    $kelas12Tersedia = Kelas::where('tingkat', 12)
                        ->pluck('nama')
                        ->map(fn ($n) => trim((string) $n))
                        ->flip()
                        ->toArray();

                    $kelas12Kurang = [];
                    foreach ($siswaKelas11Snapshot->pluck('kelas')->unique() as $k11) {
                        $k12Pasangan = $this->pasanganKelas12($k11);
                        if (!isset($kelas12Tersedia[$k12Pasangan])) {
                            $kelas12Kurang[] = $k12Pasangan;
                        }
                    }

                    if (!empty($kelas12Kurang)) {
                        sort($kelas12Kurang, SORT_NATURAL);
                        throw new \DomainException(
                            'Proses dibatalkan. Kelas tingkat 12 berikut belum ada di Data Kelas: '
                            . implode(', ', $kelas12Kurang)
                            . '. Silakan tambahkan terlebih dahulu di menu Pengaturan > Data Kelas.'
                        );
                    }
                }

                // ---------------------------------------------------------
                // 1. Kelas 12 aktif -> Nonaktif (Lulus)
                // ---------------------------------------------------------
                if (!empty($namaKelas12)) {
                    $ringkasan['kelas12_lulus'] = Siswa::where('status', 'Aktif')
                        ->whereIn('kelas', $namaKelas12)
                        ->update(['status' => 'Nonaktif']);
                }

                // ---------------------------------------------------------
                // 2. Kelas 11 aktif (snapshot SEBELUM langkah 3) -> naik ke 12
                // ---------------------------------------------------------
                foreach ($siswaKelas11Snapshot as $s11) {
                    $kelasBaru12 = $this->pasanganKelas12($s11->kelas);
                    Siswa::where('id', $s11->id)->update(['kelas' => $kelasBaru12]);

                    $ringkasan['kelas11_naik']++;
                    if (!isset($ringkasan['kelas11_per_kelas'][$kelasBaru12])) {
                        $ringkasan['kelas11_per_kelas'][$kelasBaru12] = 0;
                    }
                    $ringkasan['kelas11_per_kelas'][$kelasBaru12]++;
                }

                // ---------------------------------------------------------
                // 3. Kelas 10 valid dari Excel -> naik ke kelas 11
                // ---------------------------------------------------------
                foreach ($siswa10Valid as $item) {
                    Siswa::where('id', $item['id'])->update(['kelas' => $item['kelas_tujuan']]);

                    $ringkasan['kelas10_dipindah']++;
                    if (!isset($ringkasan['kelas10_per_kelas'][$item['kelas_tujuan']])) {
                        $ringkasan['kelas10_per_kelas'][$item['kelas_tujuan']] = 0;
                    }
                    $ringkasan['kelas10_per_kelas'][$item['kelas_tujuan']]++;
                }

                // ---------------------------------------------------------
                // 4. Siswa kelas 10 yang tidak ada di Excel -> dibiarkan (tetap)
                // ---------------------------------------------------------
                $ringkasan['kelas10_tetap'] = empty($namaKelas10)
                    ? 0
                    : Siswa::where('status', 'Aktif')->whereIn('kelas', $namaKelas10)->count();
            });
        } catch (\DomainException $e) {
            return redirect()->route('kenaikan-kelas.index')
                ->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            return redirect()->route('kenaikan-kelas.index')
                ->with('error', 'Terjadi kesalahan saat memproses kenaikan kelas: ' . $e->getMessage() . ' — tidak ada data yang diubah.');
        }

        session()->forget('kenaikan_preview_' . $token);

        return redirect()->route('kenaikan-kelas.index')
            ->with('success_ringkasan', $ringkasan);
    }

    /**
     * Tentukan nama kelas tingkat 12 pasangan dari kelas tingkat 11 (misal 11-3 -> 12-3).
     */
    private function pasanganKelas12(string $kelas11): string
    {
        $kelas11 = trim($kelas11);
        $parts = explode('-', $kelas11, 2);
        if (count($parts) === 2) {
            return '12-' . trim($parts[1]);
        }

        return preg_replace('/^11\b/', '12', $kelas11) ?: ('12-' . $kelas11);
    }
}
