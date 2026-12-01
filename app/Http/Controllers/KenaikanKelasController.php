<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Siswa;
use App\Models\Kelas;
use App\Services\ExcelKenaikanParser;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Cell\DataType;

class KenaikanKelasController extends Controller
{
    // =========================================================
    // HALAMAN UTAMA
    // =========================================================
    public function index()
    {
        $jumlahKelas10 = Siswa::where('status', 'Aktif')
            ->where('kelas', 'like', '10-%')
            ->count();

        $jumlahKelas11 = Siswa::where('status', 'Aktif')
            ->where('kelas', 'like', '11-%')
            ->count();

        return view('kenaikan-kelas.index', compact('jumlahKelas10', 'jumlahKelas11'));
    }

    // =========================================================
    // UNDUH TEMPLATE EXCEL (10 -> 11)
    // =========================================================
    public function unduhTemplate()
    {
        // Ambil semua kelas tingkat 11 dari database, urut nama
        $kelas11 = Kelas::where('nama', 'like', '11-%')
            ->orderBy('nama')
            ->get();

        if ($kelas11->isEmpty()) {
            return back()->with('error', 'Tidak ada data kelas tingkat 11 di database.');
        }

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Template Kenaikan 10 ke 11');

        // Setiap blok kelas menempati 2 kolom (NIS, Nama) + 1 kolom kosong pemisah
        // Blok ke-i mulai di kolom: (i * 3) + 1  (1-based)
        $rowsBaris = 40; // baris kosong untuk diisi guru

        foreach ($kelas11 as $i => $kls) {
            $colNis  = $i * 3 + 1; // kolom NIS (A, D, G, ...)
            $colNama = $colNis + 1; // kolom Nama

            $colNisLtr  = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colNis);
            $colNamaLtr = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colNama);

            // ---- Baris 1: Judul blok (merge 2 kolom) ----
            $judulCell = $colNisLtr . '1';
            $judulMerge = $colNisLtr . '1:' . $colNamaLtr . '1';
            $sheet->mergeCells($judulMerge);
            $sheet->setCellValue($judulCell, 'Kelas=' . $kls->nama);
            $sheet->getStyle($judulCell)->applyFromArray([
                'font'      => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF']],
                'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FF1565C0']],
                'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER],
                'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
            ]);

            // ---- Baris 2: Header ----
            $sheet->setCellValue($colNisLtr . '2', 'NIS');
            $sheet->setCellValue($colNamaLtr . '2', 'Nama');
            $sheet->getStyle($colNisLtr . '2:' . $colNamaLtr . '2')->applyFromArray([
                'font'      => ['bold' => true],
                'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FFBBDEFB']],
                'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
                'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER],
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
            $colSep = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colNis + 2);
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
    // UNGGAH & PRATINJAU EXCEL (10 -> 11)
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
        $absolutePath = \Storage::disk('local')->path($path);

        try {
            $parser = new ExcelKenaikanParser();
            $result = $parser->parse($absolutePath);
        } catch (\Throwable $e) {
            \Storage::disk('local')->delete($path);
            return back()->with('error', 'File tidak dapat dibaca: ' . $e->getMessage());
        }

        \Storage::disk('local')->delete($path);

        if (empty($result['blok'])) {
            return back()->with('error', 'Tidak ditemukan blok Kelas=... yang valid dalam file ini. Pastikan menggunakan template yang benar.');
        }

        // Simpan ke session dengan token unik
        $token = \Str::uuid()->toString();
        session(['kenaikan_preview_' . $token => $result]);

        return view('kenaikan-kelas.pratinjau', [
            'token'  => $token,
            'result' => $result,
        ]);
    }

    // =========================================================
    // TERAPKAN (10 -> 11)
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

        // Kumpulkan perubahan valid: ['nis' => 'kelas_baru']
        $perubahan = [];
        foreach ($result['blok'] as $blok) {
            foreach ($blok['baris'] as $baris) {
                if ($baris['valid']) {
                    $perubahan[$baris['nis']] = $blok['kelas_tujuan'];
                }
            }
        }

        if (empty($perubahan)) {
            return redirect()->route('kenaikan-kelas.index')
                ->with('error', 'Tidak ada data valid yang bisa diterapkan.');
        }

        try {
            DB::transaction(function () use ($perubahan, &$ringkasan) {
                $ringkasan = [];
                foreach ($perubahan as $nis => $kelasBaru) {
                    $updated = Siswa::where('nis', (string)$nis)
                        ->where('status', 'Aktif')
                        ->update(['kelas' => $kelasBaru]);

                    if (!isset($ringkasan[$kelasBaru])) {
                        $ringkasan[$kelasBaru] = 0;
                    }
                    $ringkasan[$kelasBaru] += $updated;
                }
            });
        } catch (\Throwable $e) {
            return redirect()->route('kenaikan-kelas.index')
                ->with('error', 'Terjadi kesalahan saat menyimpan: ' . $e->getMessage() . ' — tidak ada data yang diubah.');
        }

        session()->forget('kenaikan_preview_' . $token);

        // Hitung ringkasan
        $totalDipindah = array_sum($ringkasan ?? []);
        $jumlahError   = 0;
        foreach ($result['blok'] as $blok) {
            foreach ($blok['baris'] as $baris) {
                if (!$baris['valid']) $jumlahError++;
            }
        }

        return redirect()->route('kenaikan-kelas.index')
            ->with('success_ringkasan', [
                'per_kelas'      => $ringkasan ?? [],
                'total_dipindah' => $totalDipindah,
                'dilewati'       => $jumlahError,
            ]);
    }

    // =========================================================
    // KONFIRMASI KENAIKAN 11 -> 12
    // =========================================================
    public function konfirmasiKelas11()
    {
        $jumlah = Siswa::where('status', 'Aktif')
            ->where('kelas', 'like', '11-%')
            ->count();

        return view('kenaikan-kelas.konfirmasi-11', compact('jumlah'));
    }

    // =========================================================
    // PROSES KENAIKAN 11 -> 12
    // =========================================================
    public function prosesKelas11(Request $request)
    {
        $ringkasan = [];

        try {
            DB::transaction(function () use (&$ringkasan) {
                $siswa11 = Siswa::where('status', 'Aktif')
                    ->where('kelas', 'like', '11-%')
                    ->get();

                foreach ($siswa11 as $s) {
                    $parts  = explode('-', $s->kelas);
                    $suffix = $parts[1] ?? '1';
                    $kelasBaru = '12-' . $suffix;

                    $s->kelas = $kelasBaru;
                    $s->save();

                    if (!isset($ringkasan[$kelasBaru])) {
                        $ringkasan[$kelasBaru] = 0;
                    }
                    $ringkasan[$kelasBaru]++;
                }
            });
        } catch (\Throwable $e) {
            return redirect()->route('kenaikan-kelas.index')
                ->with('error', 'Terjadi kesalahan: ' . $e->getMessage() . ' — tidak ada data yang diubah.');
        }

        $total = array_sum($ringkasan);

        return redirect()->route('kenaikan-kelas.index')
            ->with('success', "Proses kenaikan 11 ke 12 berhasil. {$total} siswa berhasil dipindahkan.");
    }
}
