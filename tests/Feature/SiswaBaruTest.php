<?php

namespace Tests\Feature;

use App\Models\Kelas;
use App\Models\Siswa;
use App\Models\User;
use App\Services\ExcelSiswaBaruParser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class SiswaBaruTest extends TestCase
{
    use RefreshDatabase;

    private User $guruBk;

    protected function setUp(): void
    {
        parent::setUp();

        $this->guruBk = User::factory()->create([
            'id'     => 'u-bk-' . uniqid(),
            'role'   => 'Guru BK',
            'status' => 'Aktif',
        ]);

        Kelas::create(['id' => 'k10_1', 'nama' => '10-1', 'tingkat' => '10', 'status' => 'Aktif']);
        Kelas::create(['id' => 'k10_2', 'nama' => '10-2', 'tingkat' => '10', 'status' => 'Aktif']);
        Kelas::create(['id' => 'k11_1', 'nama' => '11-1', 'tingkat' => '11', 'status' => 'Aktif']);
    }

    private function buatXlsxDatar(array $rows): string
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        $headers = ['NIS', 'Nama', 'Kelas', 'JK', 'Nama Wali (Opsional)', 'No WA Wali (Opsional)'];
        foreach ($headers as $idx => $h) {
            $colLtr = Coordinate::stringFromColumnIndex($idx + 1);
            $sheet->setCellValue($colLtr . '1', $h);
        }

        foreach ($rows as $rIdx => $data) {
            $rowNum = $rIdx + 2;
            foreach ($data as $cIdx => $val) {
                $colLtr = Coordinate::stringFromColumnIndex($cIdx + 1);
                $sheet->setCellValue($colLtr . $rowNum, $val);
            }
        }

        $path = sys_get_temp_dir() . '/siswa_baru_' . uniqid() . '.xlsx';
        (new Xlsx($spreadsheet))->save($path);
        return $path;
    }

    public function test_halaman_fitur_dan_tombol_akses_tampil(): void
    {
        $this->actingAs($this->guruBk)
            ->get(route('siswa.index'))
            ->assertOk()
            ->assertSee('Daftar Siswa')
            ->assertSee('Daftar Kelas')
            ->assertDontSee('Masukkan siswa-siswa baru kelas 10');

        $this->actingAs($this->guruBk)
            ->get(route('kenaikan-kelas.index'))
            ->assertOk()
            ->assertSee('Masukkan Siswa-siswa Baru Kelas 10')
            ->assertSee('Masukkan siswa baru setelah proses kenaikan kelas selesai.');

        $this->actingAs($this->guruBk)
            ->get(route('siswa.baru.index'))
            ->assertOk()
            ->assertSee('Lakukan Kenaikan Kelas terlebih dahulu sebelum memasukkan siswa-siswa baru kelas 10.');
    }

    public function test_viewer_diblokir_saat_menyimpan(): void
    {
        $viewer = User::factory()->create([
            'id'     => 'u-viewer-' . uniqid(),
            'role'   => 'Viewer',
            'status' => 'Aktif',
        ]);

        $this->actingAs($viewer)
            ->post(route('siswa.baru.simpan'), ['token' => 'apapun'])
            ->assertRedirect();

        $this->assertTrue(session()->has('error'));
    }

    public function test_unduh_template_memuat_dua_sheet_dan_dropdown_kelas_10_natural(): void
    {
        Kelas::create(['id' => 'k10_10', 'nama' => '10-10', 'tingkat' => '10', 'status' => 'Aktif']);

        $resp = $this->actingAs($this->guruBk)
            ->get(route('siswa.baru.unduh-template'));

        $resp->assertOk();

        ob_start();
        $resp->sendContent();
        $binary = ob_get_clean();

        $tmp = sys_get_temp_dir() . '/tpl_sb_' . uniqid() . '.xlsx';
        file_put_contents($tmp, $binary);
        $spreadsheet = IOFactory::load($tmp);
        @unlink($tmp);

        $this->assertSame(2, $spreadsheet->getSheetCount());
        $sheet1 = $spreadsheet->getSheet(0);
        $sheet2 = $spreadsheet->getSheet(1);
        $this->assertSame('Siswa Baru Kelas 10', $sheet1->getTitle());
        $this->assertSame('Petunjuk', $sheet2->getTitle());

        // Cek urutan natural kelas 10 di dropdown C2 dan format teks pada kolom Kelas (C2)
        $formulaKelas = $sheet1->getCell('C2')->getDataValidation()->getFormula1();
        $this->assertStringContainsString('10-1,10-2,10-10', $formulaKelas);
        $this->assertSame(\PhpOffice\PhpSpreadsheet\Style\NumberFormat::FORMAT_TEXT, $sheet1->getStyle('C2')->getNumberFormat()->getFormatCode());
        $this->assertSame('"L,P"', $sheet1->getCell('D2')->getDataValidation()->getFormula1());
    }

    public function test_parser_menolak_nis_yang_sudah_ada_di_database(): void
    {
        Siswa::create([
            'id'     => 's_lama',
            'nis'    => '10001',
            'nama'   => 'Ahmad Lama',
            'kelas'  => '11-1',
            'jk'     => 'L',
            'status' => 'Aktif',
        ]);

        $path = $this->buatXlsxDatar([
            ['10001', 'Ahmad Baru', '10-1', 'L', '', ''],
        ]);

        $result = (new ExcelSiswaBaruParser())->parse($path);
        @unlink($path);

        $baris = $result['baris'][0];
        $this->assertFalse($baris['valid']);
        $this->assertStringContainsString('sudah ada di database', $baris['errors'][0]);
        $this->assertStringContainsString('Ahmad Lama', $baris['errors'][0]);
    }

    public function test_parser_menolak_nis_ganda_dalam_file(): void
    {
        $path = $this->buatXlsxDatar([
            ['20001', 'Siswa Satu', '10-1', 'L', '', ''],
            ['20001', 'Siswa Dua', '10-2', 'P', '', ''],
        ]);

        $result = (new ExcelSiswaBaruParser())->parse($path);
        @unlink($path);

        $this->assertTrue($result['baris'][0]['valid']);
        $this->assertFalse($result['baris'][1]['valid']);
        $this->assertStringContainsString('lebih dari satu kali', $result['baris'][1]['errors'][0]);
    }

    public function test_parser_menolak_kelas_belum_ada_atau_bukan_tingkat_10(): void
    {
        $path = $this->buatXlsxDatar([
            ['20002', 'Budi', '10-99', 'L', '', ''],
            ['20003', 'Citra', '11-1', 'P', '', ''],
        ]);

        $result = (new ExcelSiswaBaruParser())->parse($path);
        @unlink($path);

        $this->assertFalse($result['baris'][0]['valid']);
        $this->assertStringContainsString('Kelas 10-99 belum ada, tambahkan di Data Kelas terlebih dahulu.', $result['baris'][0]['errors'][0]);

        $this->assertFalse($result['baris'][1]['valid']);
        $this->assertStringContainsString('Kelas 11-1 belum ada, tambahkan di Data Kelas terlebih dahulu.', $result['baris'][1]['errors'][0]);
    }

    public function test_parser_memperbaiki_no_wa_tanpa_nol_di_depan_dengan_peringatan(): void
    {
        $path = $this->buatXlsxDatar([
            [20004.0, 'Dewi', '10-1', 'Perempuan', 'Ibu Dewi', 85355667731.0],
        ]);

        $result = (new ExcelSiswaBaruParser())->parse($path);
        @unlink($path);

        $baris = $result['baris'][0];
        $this->assertTrue($baris['valid']);
        $this->assertSame('20004', $baris['nis']);
        $this->assertSame('P', $baris['jk']);
        $this->assertSame('085355667731', $baris['no_wa_wali']);
        $this->assertNotEmpty($baris['warnings']);
        $this->assertStringContainsString('Angka 0 di depan No WA ditambahkan otomatis', $baris['warnings'][0]);
    }

    public function test_simpan_massal_berhasil_dan_tidak_mengubah_siswa_lama(): void
    {
        Siswa::create([
            'id'     => 's_lama_1',
            'nis'    => '90001',
            'nama'   => 'Siswa Lama',
            'kelas'  => '11-1',
            'jk'     => 'L',
            'status' => 'Aktif',
        ]);

        $token = 'token-simpan-sb';
        session([
            'siswa_baru_preview_' . $token => [
                'baris' => [
                    [
                        'row' => 2, 'nis' => '30001', 'nama' => 'Eko Baru', 'kelas' => '10-1',
                        'jk' => 'L', 'nama_wali' => 'Pak Eko', 'no_wa_wali' => '081234567890',
                        'valid' => true, 'errors' => [], 'warnings' => [],
                    ],
                    [
                        'row' => 3, 'nis' => '30002', 'nama' => 'Fani Baru', 'kelas' => '10-2',
                        'jk' => 'P', 'nama_wali' => null, 'no_wa_wali' => null,
                        'valid' => true, 'errors' => [], 'warnings' => [],
                    ],
                    [
                        'row' => 4, 'nis' => '90001', 'nama' => 'Bentrok', 'kelas' => '10-1',
                        'jk' => 'L', 'nama_wali' => null, 'no_wa_wali' => null,
                        'valid' => true, 'errors' => [], 'warnings' => [], // simulasi bentrok setelah pratinjau
                    ],
                ],
                'per_kelas_valid' => ['10-1' => 2, '10-2' => 1],
            ],
        ]);

        $resp = $this->actingAs($this->guruBk)
            ->post(route('siswa.baru.simpan'), ['token' => $token]);

        $resp->assertRedirect(route('siswa.index'));
        $resp->assertSessionHas('success_siswa_baru');

        $this->assertDatabaseHas('siswa', ['nis' => '30001', 'nama' => 'Eko Baru', 'kelas' => '10-1', 'status' => 'Aktif']);
        $this->assertDatabaseHas('siswa', ['nis' => '30002', 'nama' => 'Fani Baru', 'kelas' => '10-2', 'status' => 'Aktif']);
        // Siswa lama tidak berubah
        $this->assertDatabaseHas('siswa', ['id' => 's_lama_1', 'nis' => '90001', 'nama' => 'Siswa Lama', 'kelas' => '11-1']);
    }

    public function test_simpan_transaksi_dibatalkan_saat_gagal(): void
    {
        $token = 'token-rollback-sb';
        session([
            'siswa_baru_preview_' . $token => [
                'baris' => [
                    [
                        'row' => 2, 'nis' => '40001', 'nama' => 'Gita', 'kelas' => '10-1',
                        'jk' => 'P', 'nama_wali' => null, 'no_wa_wali' => null,
                        'valid' => true, 'errors' => [], 'warnings' => [],
                    ],
                    [
                        'row' => 3, 'nis' => '40002', 'nama' => 'Hadi', 'kelas' => '10-2',
                        'jk' => 'L', 'nama_wali' => null, 'no_wa_wali' => null,
                        'valid' => true, 'errors' => [], 'warnings' => [],
                    ],
                ],
                'per_kelas_valid' => ['10-1' => 1, '10-2' => 1],
            ],
        ]);

        $count = 0;
        DB::listen(function ($query) use (&$count) {
            if (str_contains(strtolower($query->sql), 'insert') && str_contains(strtolower($query->sql), 'siswa')) {
                $count++;
                if ($count === 2) {
                    throw new \RuntimeException('Simulasi error insert siswa kedua');
                }
            }
        });

        $resp = $this->actingAs($this->guruBk)
            ->post(route('siswa.baru.simpan'), ['token' => $token]);

        $resp->assertRedirect(route('siswa.baru.index'));
        $resp->assertSessionHas('error');

        $this->assertDatabaseMissing('siswa', ['nis' => '40001']);
        $this->assertDatabaseMissing('siswa', ['nis' => '40002']);
    }
}
