<?php

namespace App\Http\Controllers;

use App\Models\Kelas;
use App\Models\Siswa;
use App\Services\ExcelSiswaBaruParser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class SiswaBaruController extends Controller
{
    public function index()
    {
        $kelas10 = Kelas::aktifTingkat(10);
        return view('siswa.baru', compact('kelas10'));
    }

    public function unduhTemplate()
    {
        $kelas10 = Kelas::aktifTingkat(10);
        if ($kelas10->isEmpty()) {
            return back()->with('error', 'Belum ada data kelas tingkat 10 yang aktif. Tambahkan terlebih dahulu di Data Kelas.');
        }

        $spreadsheet = new Spreadsheet();

        // =========================================================
        // SHEET 1: Siswa Baru Kelas 10
        // =========================================================
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Siswa Baru Kelas 10');

        $headers = [
            'A1' => 'NIS',
            'B1' => 'Nama',
            'C1' => 'Kelas',
            'D1' => 'JK',
            'E1' => 'Nama Wali (Opsional)',
            'F1' => 'No WA Wali (Opsional)',
        ];

        foreach ($headers as $cell => $text) {
            $sheet->setCellValue($cell, $text);
        }

        $sheet->getStyle('A1:F1')->applyFromArray([
            'font'      => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FF1565C0']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(24);

        // 100 baris kosong berbingkai (baris 2 - 101)
        $maxRow = 101;
        $sheet->getStyle("A2:F{$maxRow}")->applyFromArray([
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FFB0BEC5']]],
        ]);

        // Kolom NIS, Kelas, & No WA Wali berformat Teks agar 0 di depan tidak hilang dan kelas (mis. 10-1) tidak berubah jadi tanggal
        $sheet->getStyle("A2:A{$maxRow}")->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);
        $sheet->getStyle("C2:C{$maxRow}")->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);
        $sheet->getStyle("F2:F{$maxRow}")->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);

        // Lebar kolom
        $sheet->getColumnDimension('A')->setWidth(16);
        $sheet->getColumnDimension('B')->setWidth(28);
        $sheet->getColumnDimension('C')->setWidth(14);
        $sheet->getColumnDimension('D')->setWidth(10);
        $sheet->getColumnDimension('E')->setWidth(26);
        $sheet->getColumnDimension('F')->setWidth(22);

        // Freeze baris header
        $sheet->freezePane('A2');

        // =========================================================
        // SHEET 2: Petunjuk
        // =========================================================
        $petunjuk = $spreadsheet->createSheet();
        $petunjuk->setTitle('Petunjuk');

        $petunjuk->setCellValue('A1', 'PETUNJUK PENGISIAN TEMPLATE SISWA BARU KELAS 10');
        $petunjuk->getStyle('A1')->getFont()->setBold(true)->setSize(12);

        $aturan = [
            ['Kolom', 'Aturan Pengisian'],
            ['NIS', 'Wajib diisi. Berupa teks/angka unik dan belum terdaftar di database siswa.'],
            ['Nama', 'Wajib diisi. Nama lengkap siswa.'],
            ['Kelas', 'Wajib diisi. Pilih dari dropdown atau ketik sesuai Data Kelas tingkat 10 yang aktif (misal: 10-1).'],
            ['JK', 'Wajib diisi. Pilih L (Laki-laki) atau P (Perempuan).'],
            ['Nama Wali (Opsional)', 'Boleh dikosongkan. Jika diisi, disarankan mengisi No WA Wali juga.'],
            ['No WA Wali (Opsional)', 'Boleh dikosongkan. Format 08... atau +628... (8–13 digit setelah awalan).'],
        ];

        foreach ($aturan as $idx => $row) {
            $r = $idx + 3;
            $petunjuk->setCellValue("A{$r}", $row[0]);
            $petunjuk->setCellValue("B{$r}", $row[1]);
        }
        $petunjuk->getStyle('A3:B3')->getFont()->setBold(true);
        $petunjuk->getStyle('A3:B9')->applyFromArray([
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
        ]);
        $petunjuk->getColumnDimension('A')->setWidth(24);
        $petunjuk->getColumnDimension('B')->setWidth(78);

        // Simpan daftar kelas 10 di kolom tersembunyi Z pada sheet Petunjuk sebagai sumber dropdown
        $namaKelasList = $kelas10->pluck('nama')->values();
        foreach ($namaKelasList as $idx => $namaKls) {
            $petunjuk->setCellValueExplicit('Z' . ($idx + 1), (string) $namaKls, DataType::TYPE_STRING);
        }
        if ($namaKelasList->isNotEmpty()) {
            $petunjuk->getStyle('Z1:Z' . $namaKelasList->count())->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);
        }
        $petunjuk->getColumnDimension('Z')->setVisible(false);

        $inlineKelas = '"' . $namaKelasList->implode(',') . '"';
        $kelasFormula = strlen($inlineKelas) <= 255
            ? $inlineKelas
            : 'Petunjuk!$Z$1:$Z$' . $namaKelasList->count();

        // Data validation dropdown untuk Kelas (kolom C) dan JK (kolom D)
        for ($r = 2; $r <= $maxRow; $r++) {
            $valKelas = $sheet->getCell("C{$r}")->getDataValidation();
            $valKelas->setType(DataValidation::TYPE_LIST);
            $valKelas->setErrorStyle(DataValidation::STYLE_STOP);
            $valKelas->setAllowBlank(true);
            $valKelas->setShowDropDown(true);
            $valKelas->setErrorTitle('Kelas tidak valid');
            $valKelas->setError('Pilih kelas tingkat 10 yang tersedia pada daftar.');
            $valKelas->setFormula1($kelasFormula);

            $valJk = $sheet->getCell("D{$r}")->getDataValidation();
            $valJk->setType(DataValidation::TYPE_LIST);
            $valJk->setErrorStyle(DataValidation::STYLE_STOP);
            $valJk->setAllowBlank(true);
            $valJk->setShowDropDown(true);
            $valJk->setErrorTitle('JK tidak valid');
            $valJk->setError('Pilih L atau P.');
            $valJk->setFormula1('"L,P"');
        }

        // Aktifkan kembali sheet pertama
        $spreadsheet->setActiveSheetIndex(0);

        $writer = new Xlsx($spreadsheet);
        $filename = 'template_siswa_baru_kelas_10.xlsx';

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function unggah(Request $request)
    {
        $request->validate([
            'file_excel' => [
                'required',
                'file',
                'max:5120',
                function ($attribute, $value, $fail) {
                    $ext = strtolower($value->getClientOriginalExtension());
                    if (!in_array($ext, ['xlsx', 'xls'], true)) {
                        $fail('File harus berformat .xlsx atau .xls.');
                    }
                },
            ],
        ], [
            'file_excel.required' => 'File Excel wajib diunggah.',
            'file_excel.max'      => 'Ukuran file maksimal 5 MB.',
        ]);

        $path = $request->file('file_excel')->store('siswa_baru_tmp', 'local');
        $absolutePath = Storage::disk('local')->path($path);

        try {
            $parser = new ExcelSiswaBaruParser();
            $result = $parser->parse($absolutePath);
        } catch (\Throwable $e) {
            Storage::disk('local')->delete($path);
            return back()->with('error', 'File tidak dapat dibaca: ' . $e->getMessage());
        }

        Storage::disk('local')->delete($path);

        if (empty($result['baris'])) {
            return back()->with('error', 'Tidak ditemukan data siswa pada file Excel yang diunggah.');
        }

        $token = Str::uuid()->toString();
        session(['siswa_baru_preview_' . $token => $result]);

        return view('siswa.baru-pratinjau', [
            'token'  => $token,
            'result' => $result,
        ]);
    }

    public function simpan(Request $request)
    {
        $request->validate(['token' => 'required|string']);
        $token = $request->input('token');

        $result = session('siswa_baru_preview_' . $token);
        if (!$result) {
            return redirect()->route('siswa.baru.index')
                ->with('error', 'Sesi pratinjau tidak ditemukan atau sudah kedaluwarsa. Silakan unggah ulang.');
        }

        $barisValid = array_values(array_filter($result['baris'], fn ($b) => !empty($b['valid'])));
        $dilewatiError = count($result['baris']) - count($barisValid);

        if (empty($barisValid)) {
            return redirect()->route('siswa.baru.index')
                ->with('error', 'Tidak ada baris valid yang dapat disimpan.');
        }

        $ringkasan = [
            'disimpan'         => 0,
            'per_kelas'        => [],
            'dilewati_error'   => $dilewatiError,
            'dilewati_bentrok' => [],
        ];

        try {
            DB::transaction(function () use ($barisValid, &$ringkasan) {
                $counter = Siswa::count() + 1;
                $timeSuffix = substr((string) time(), -3);
                $usedIds = [];

                foreach ($barisValid as $item) {
                    $nis = (string) $item['nis'];

                    // Validasi ulang NIS terhadap DB
                    if (Siswa::where('nis', $nis)->exists()) {
                        $ringkasan['dilewati_bentrok'][] = $nis;
                        continue;
                    }

                    // Buat ID unik yang aman untuk penyimpanan massal dalam 1 detik
                    do {
                        $candidateId = 's' . $counter . $timeSuffix;
                        $counter++;
                    } while (isset($usedIds[$candidateId]) || Siswa::where('id', $candidateId)->exists());

                    $usedIds[$candidateId] = true;

                    Siswa::create([
                        'id'         => $candidateId,
                        'nis'        => $nis,
                        'nama'       => $item['nama'],
                        'kelas'      => $item['kelas'],
                        'jk'         => $item['jk'],
                        'status'     => 'Aktif',
                        'nama_wali'  => $item['nama_wali'],
                        'no_wa_wali' => $item['no_wa_wali'],
                    ]);

                    $ringkasan['disimpan']++;
                    $kls = $item['kelas'];
                    $ringkasan['per_kelas'][$kls] = ($ringkasan['per_kelas'][$kls] ?? 0) + 1;
                }
            });
        } catch (\Throwable $e) {
            return redirect()->route('siswa.baru.index')
                ->with('error', 'Terjadi kesalahan saat menyimpan siswa baru: ' . $e->getMessage() . ' — tidak ada data yang disimpan.');
        }

        session()->forget('siswa_baru_preview_' . $token);

        uksort($ringkasan['per_kelas'], fn ($a, $b) => strnatcasecmp($a, $b));

        return redirect()->route('siswa.index')
            ->with('success_siswa_baru', $ringkasan);
    }
}
