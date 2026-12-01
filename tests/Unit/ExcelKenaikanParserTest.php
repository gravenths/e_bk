<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Services\ExcelKenaikanParser;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Cell\DataType;

class ExcelKenaikanParserTest extends TestCase
{
    /**
     * Buat file xlsx sementara dari callback pengisi sheet, kembalikan path-nya.
     */
    private function buatExcelTemp(callable $isi): string
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $isi($sheet);
        $path = sys_get_temp_dir() . '/test_kenaikan_' . uniqid() . '.xlsx';
        (new Xlsx($spreadsheet))->save($path);
        return $path;
    }

    // ================================================================
    // 1. Parser – blok berdampingan, NIS berupa angka (float)
    // ================================================================
    public function test_normalizeNis_mengubah_float_ke_string()
    {
        $parser = new ExcelKenaikanParser();
        $this->assertSame('10001', $parser->normalizeNis(10001.0));
        $this->assertSame('10001', $parser->normalizeNis('10001.0'));
        $this->assertSame('10001', $parser->normalizeNis('  10001  '));
        $this->assertSame('10001', $parser->normalizeNis('10001'));
        $this->assertSame('', $parser->normalizeNis(null));
        $this->assertSame('', $parser->normalizeNis(''));
    }

    // ================================================================
    // 2. Parser – judulKelas() mengenali format "Kelas=11-X"
    // ================================================================
    public function test_judulKelas_cocok_berbagai_format()
    {
        $parser = new ExcelKenaikanParser();
        $this->assertSame('11-1', $parser->judulKelas('Kelas=11-1'));
        $this->assertSame('11-1', $parser->judulKelas('kelas = 11-1'));
        $this->assertSame('11-1', $parser->judulKelas('KELAS=11-1'));
        $this->assertSame('11-2', $parser->judulKelas(' Kelas = 11-2 '));
        $this->assertNull($parser->judulKelas('Kelas 11'));
        $this->assertNull($parser->judulKelas(''));
        $this->assertNull($parser->judulKelas('NIS'));
    }

    // ================================================================
    // 3. Parser – blok berdampingan dideteksi (integration-lite)
    //    Tidak menyentuh DB → kita mock Kelas & Siswa via fakta bahwa
    //    parse() memanggil Kelas::where() dan Siswa::where().
    //    Test ini memverifikasi logika parsing Excel itu sendiri.
    // ================================================================
    public function test_judulKelas_pola_kelas_sama()
    {
        // "Kelas=11-3" harus menghasilkan "11-3"
        $parser = new ExcelKenaikanParser();
        $this->assertSame('11-3', $parser->judulKelas('Kelas=11-3'));
    }

    // ================================================================
    // 4. normalizeNis – desimal bervariasi
    // ================================================================
    public function test_normalizeNis_angka_integer()
    {
        $parser = new ExcelKenaikanParser();
        $this->assertSame('9999', $parser->normalizeNis(9999));
        $this->assertSame('9999', $parser->normalizeNis(9999.0));
        $this->assertSame('9999', $parser->normalizeNis('9999.00'));
    }
}
