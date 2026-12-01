<?php

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\Siswa;
use App\Models\Kelas;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class KenaikanKelasTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        // Buat user test — id wajib diisi karena string non-auto
        $this->user = User::factory()->create([
            'id'       => 'u-test-' . uniqid(),
            'role'     => 'Admin',
            'status'   => 'Aktif',
        ]);

        // Seed kelas minimal
        Kelas::create(['id' => 'k1', 'nama' => '10-1', 'tingkat' => '10', 'status' => 'Aktif']);
        Kelas::create(['id' => 'k2', 'nama' => '10-2', 'tingkat' => '10', 'status' => 'Aktif']);
        Kelas::create(['id' => 'k4', 'nama' => '11-1', 'tingkat' => '11', 'status' => 'Aktif']);
        Kelas::create(['id' => 'k5', 'nama' => '11-2', 'tingkat' => '11', 'status' => 'Aktif']);
        Kelas::create(['id' => 'k7', 'nama' => '12-1', 'tingkat' => '12', 'status' => 'Aktif']);
    }

    // ================================================================
    // Helper: buat siswa minimal
    // ================================================================
    private function buatSiswa(string $id, string $nis, string $nama, string $kelas, string $status = 'Aktif'): Siswa
    {
        return Siswa::create([
            'id' => $id, 'nis' => $nis, 'nama' => $nama,
            'kelas' => $kelas, 'jk' => 'L', 'status' => $status,
        ]);
    }

    // ================================================================
    // Helper: buat file xlsx dengan satu blok
    // ================================================================
    private function buatXlsx(array $blok): string
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        $col = 1;
        foreach ($blok as $kelasTujuan => $rows) {
            $colLtr     = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($col);
            $colLtrNext = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($col + 1);

            // Baris 1: judul
            $sheet->setCellValue($colLtr . '1', 'Kelas=' . $kelasTujuan);
            // Baris 2: header
            $sheet->setCellValue($colLtr . '2', 'NIS');
            $sheet->setCellValue($colLtrNext . '2', 'Nama');
            // Data
            $row = 3;
            foreach ($rows as [$nis, $nama]) {
                $sheet->setCellValue($colLtr . $row, $nis);
                $sheet->setCellValue($colLtrNext . $row, $nama);
                $row++;
            }
            $col += 3; // skip 1 kolom kosong
        }

        $path = sys_get_temp_dir() . '/feat_kenaikan_' . uniqid() . '.xlsx';
        (new Xlsx($spreadsheet))->save($path);
        return $path;
    }

    // ================================================================
    // 1. Halaman index bisa diakses pengguna login
    // ================================================================
    public function test_index_dapat_diakses_pengguna_login()
    {
        $this->actingAs($this->user)
            ->get(route('kenaikan-kelas.index'))
            ->assertOk()
            ->assertSee('Kenaikan Kelas');
    }

    // ================================================================
    // 2. Redirect ke login jika belum auth
    // ================================================================
    public function test_index_redirect_ke_login_jika_belum_auth()
    {
        $this->get(route('kenaikan-kelas.index'))
            ->assertRedirect(route('login'));
    }

    // ================================================================
    // 3. Parser: siswa valid → baris valid (unit test parser langsung)
    // ================================================================
    public function test_parser_siswa_valid_menghasilkan_baris_valid()
    {
        $this->buatSiswa('s1', '10001', 'Ahmad', '10-1');

        $path = $this->buatXlsx(['11-1' => [['10001', 'Ahmad']]]);

        $parser = new \App\Services\ExcelKenaikanParser();
        $result = $parser->parse($path);

        $this->assertNotEmpty($result['blok']);
        $this->assertEquals('11-1', $result['blok'][0]['kelas_tujuan']);
        $this->assertNotEmpty($result['blok'][0]['baris']);
        $this->assertTrue($result['blok'][0]['baris'][0]['valid']);
        $this->assertEquals('10001', $result['blok'][0]['baris'][0]['nis']);
    }

    // ================================================================
    // 4. Parser: NIS tidak ada di DB → error (unit test parser langsung)
    // ================================================================
    public function test_parser_nis_tidak_ada_di_db_menghasilkan_error()
    {
        $path = $this->buatXlsx(['11-1' => [['99999', 'Siapapun']]]);

        $parser = new \App\Services\ExcelKenaikanParser();
        $result = $parser->parse($path);

        $baris = $result['blok'][0]['baris'][0];
        $this->assertFalse($baris['valid']);
        $this->assertStringContainsString('tidak ditemukan', $baris['errors'][0]);
    }

    // ================================================================
    // 5. Parser: siswa bukan kelas 10 → error (unit test parser langsung)
    // ================================================================
    public function test_parser_siswa_bukan_kelas_10_menghasilkan_error()
    {
        $this->buatSiswa('s2', '20001', 'Budi', '11-1'); // kelas 11, bukan 10

        $path = $this->buatXlsx(['11-1' => [['20001', 'Budi']]]);

        $parser = new \App\Services\ExcelKenaikanParser();
        $result = $parser->parse($path);

        $baris = $result['blok'][0]['baris'][0];
        $this->assertFalse($baris['valid']);
        $this->assertStringContainsString('bukan kelas 10', $baris['errors'][0]);
    }

    // ================================================================
    // 6. Parser: NIS ganda dalam blok yang sama → error
    // ================================================================
    public function test_parser_nis_ganda_dalam_blok_menghasilkan_error()
    {
        $this->buatSiswa('s3', '30001', 'Citra', '10-1');

        $path = $this->buatXlsx(['11-1' => [['30001', 'Citra'], ['30001', 'Citra Duplikat']]]);

        $parser = new \App\Services\ExcelKenaikanParser();
        $result = $parser->parse($path);

        // Baris kedua harus error (duplikat)
        $baris2 = $result['blok'][0]['baris'][1];
        $this->assertFalse($baris2['valid']);
        $this->assertStringContainsString('lebih dari satu kali', $baris2['errors'][0]);
    }

    // ================================================================
    // 7. Parser: NIS ganda di dua blok berbeda → error
    // ================================================================
    public function test_parser_nis_muncul_di_dua_blok_berbeda_menghasilkan_error()
    {
        $this->buatSiswa('s4', '40001', 'Dani', '10-1');

        $path = $this->buatXlsx([
            '11-1' => [['40001', 'Dani']],
            '11-2' => [['40001', 'Dani Lagi']],
        ]);

        $parser = new \App\Services\ExcelKenaikanParser();
        $result = $parser->parse($path);

        // Blok kedua harus error untuk NIS ini
        $baris2 = $result['blok'][1]['baris'][0];
        $this->assertFalse($baris2['valid']);
        $this->assertStringContainsString('sudah ada di blok', $baris2['errors'][0]);
    }

    // ================================================================
    // 8. Terapkan: transaksi dibatalkan saat token tidak ada
    // ================================================================
    public function test_terapkan_tanpa_token_redirect_dengan_error()
    {
        $resp = $this->actingAs($this->user)
            ->post(route('kenaikan-kelas.terapkan'), ['token' => 'token-tidak-ada']);

        $resp->assertRedirect(route('kenaikan-kelas.index'));
        $resp->assertSessionHas('error');
    }

    // ================================================================
    // 9. Alur gabungan berurutan: 12->Nonaktif, 11->12, 10->11 (siswa baru 11 TIDAK ikut naik ke 12)
    // ================================================================
    public function test_kenaikan_kelas_berurutan_siswa_baru_11_tidak_ikut_naik_ke_12()
    {
        Kelas::create(['id' => 'k8', 'nama' => '12-2', 'tingkat' => '12', 'status' => 'Aktif']);

        $this->buatSiswa('s_12', '12001', 'Zaki', '12-1', 'Aktif');
        $this->buatSiswa('s_11a', '11001', 'Eko', '11-1', 'Aktif');
        $this->buatSiswa('s_11b', '11002', 'Fani', '11-2', 'Aktif');
        $this->buatSiswa('s_10a', '10001', 'Ahmad', '10-1', 'Aktif');
        $this->buatSiswa('s_10b', '10002', 'Bela', '10-2', 'Aktif'); // tidak masuk Excel

        $token = 'token-berurutan';
        session([
            'kenaikan_preview_' . $token => [
                'blok' => [
                    [
                        'kelas_tujuan' => '11-1',
                        'valid_header' => true,
                        'baris' => [
                            ['row' => 3, 'nis' => '10001', 'nama_excel' => 'Ahmad', 'nama_db' => 'Ahmad', 'valid' => true, 'errors' => [], 'warnings' => []],
                        ],
                    ],
                ],
                'siswa_belum_masuk' => [
                    ['nis' => '10002', 'nama' => 'Bela', 'kelas' => '10-2'],
                ],
            ],
        ]);

        $resp = $this->actingAs($this->user)
            ->post(route('kenaikan-kelas.terapkan'), ['token' => $token]);

        $resp->assertRedirect(route('kenaikan-kelas.index'));
        $resp->assertSessionHas('success_ringkasan');

        // 1. Kelas 12 dinonaktifkan
        $this->assertDatabaseHas('siswa', ['nis' => '12001', 'kelas' => '12-1', 'status' => 'Nonaktif']);
        // 2. Kelas 11 lama naik ke kelas 12
        $this->assertDatabaseHas('siswa', ['nis' => '11001', 'kelas' => '12-1', 'status' => 'Aktif']);
        $this->assertDatabaseHas('siswa', ['nis' => '11002', 'kelas' => '12-2', 'status' => 'Aktif']);
        // 3. Siswa kelas 10 di Excel naik ke 11-1 dan TETAP di 11-1 (tidak ikut naik ke 12)
        $this->assertDatabaseHas('siswa', ['nis' => '10001', 'kelas' => '11-1', 'status' => 'Aktif']);
        // 4. Siswa kelas 10 tidak di Excel tetap di 10-2
        $this->assertDatabaseHas('siswa', ['nis' => '10002', 'kelas' => '10-2', 'status' => 'Aktif']);
    }

    // ================================================================
    // 10. Proses diblokir bila kelas 12 pasangan belum ada di Data Kelas
    // ================================================================
    public function test_proses_diblokir_bila_kelas_12_pasangan_belum_ada()
    {
        Kelas::create(['id' => 'k11_4', 'nama' => '11-4', 'tingkat' => '11', 'status' => 'Aktif']);

        $this->buatSiswa('s_12', '12001', 'Zaki', '12-1', 'Aktif');
        $this->buatSiswa('s_11_4', '11004', 'Dina', '11-4', 'Aktif'); // belum ada 12-4
        $this->buatSiswa('s_10a', '10001', 'Ahmad', '10-1', 'Aktif');

        $token = 'token-blokir-12';
        session([
            'kenaikan_preview_' . $token => [
                'blok' => [
                    [
                        'kelas_tujuan' => '11-1',
                        'valid_header' => true,
                        'baris' => [
                            ['row' => 3, 'nis' => '10001', 'nama_excel' => 'Ahmad', 'nama_db' => 'Ahmad', 'valid' => true, 'errors' => [], 'warnings' => []],
                        ],
                    ],
                ],
                'siswa_belum_masuk' => [],
            ],
        ]);

        $resp = $this->actingAs($this->user)
            ->post(route('kenaikan-kelas.terapkan'), ['token' => $token]);

        $resp->assertRedirect(route('kenaikan-kelas.index'));
        $resp->assertSessionHas('error');
        $this->assertStringContainsString('12-4', session('error'));

        // Tidak ada satu pun data yang berubah
        $this->assertDatabaseHas('siswa', ['nis' => '12001', 'kelas' => '12-1', 'status' => 'Aktif']);
        $this->assertDatabaseHas('siswa', ['nis' => '11004', 'kelas' => '11-4', 'status' => 'Aktif']);
        $this->assertDatabaseHas('siswa', ['nis' => '10001', 'kelas' => '10-1', 'status' => 'Aktif']);
    }

    // ================================================================
    // 11. Unduh template memuat semua kelas 11 aktif & urut natural (termasuk 11-10)
    // ================================================================
    public function test_unduh_template_memuat_semua_kelas_11_aktif_termasuk_11_10()
    {
        Kelas::create(['id' => 'k11_4', 'nama' => '11-4', 'tingkat' => '11', 'status' => 'Aktif']);
        Kelas::create(['id' => 'k11_5', 'nama' => '11-5', 'tingkat' => '11', 'status' => 'Aktif']);
        Kelas::create(['id' => 'k11_10', 'nama' => '11-10', 'tingkat' => '11', 'status' => 'Aktif']);
        Kelas::create(['id' => 'k11_off', 'nama' => '11-99', 'tingkat' => '11', 'status' => 'Nonaktif']);

        $resp = $this->actingAs($this->user)
            ->get(route('kenaikan-kelas.unduh-template'));

        $resp->assertOk();
        $this->assertStringContainsString(
            'spreadsheetml',
            $resp->headers->get('Content-Type')
        );

        // Tangkap isi streamed download dan baca menggunakan PhpSpreadsheet
        ob_start();
        $resp->sendContent();
        $binary = ob_get_clean();

        $tmp = sys_get_temp_dir() . '/tpl_check_' . uniqid() . '.xlsx';
        file_put_contents($tmp, $binary);

        $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($tmp);
        @unlink($tmp);

        $sheet = $spreadsheet->getActiveSheet();
        $highestColIdx = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($sheet->getHighestColumn());

        $headers = [];
        for ($col = 1; $col <= $highestColIdx; $col++) {
            $colLtr = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($col);
            $val = $sheet->getCell($colLtr . '1')->getValue();
            if ($val) {
                $headers[] = $val;
            }
        }

        // Harus urut natural: 11-1, 11-2, 11-4, 11-5, 11-10 dan TIDAK memuat 11-99 (Nonaktif)
        $this->assertSame([
            'Kelas=11-1',
            'Kelas=11-2',
            'Kelas=11-4',
            'Kelas=11-5',
            'Kelas=11-10',
        ], $headers);
    }

    // ================================================================
    // 12. Parser: blok berdampingan, judul digabung (merged), NIS berupa angka
    // ================================================================
    public function test_parser_blok_berdampingan_judul_digabung_dan_nis_angka()
    {
        $this->buatSiswa('s10', '10010', 'Joko', '10-1');
        $this->buatSiswa('s11', '10011', 'Kiki', '10-2');

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        // Blok 1: A1:B1 digabung
        $sheet->mergeCells('A1:B1');
        $sheet->setCellValue('A1', '  kelas = 11-1 ');
        $sheet->setCellValue('A2', 'NIS');
        $sheet->setCellValue('B2', 'Nama');
        $sheet->setCellValue('A3', 10010); // integer
        $sheet->setCellValue('B3', 'Joko');

        // Kolom C kosong pemisah, Blok 2: D1:E1 digabung
        $sheet->mergeCells('D1:E1');
        $sheet->setCellValue('D1', 'Kelas=11-2');
        $sheet->setCellValue('D2', 'NIS');
        $sheet->setCellValue('E2', 'Nama');
        $sheet->setCellValue('D3', 10011.0); // float
        $sheet->setCellValue('E3', 'Kiki');

        $path = sys_get_temp_dir() . '/feat_merged_' . uniqid() . '.xlsx';
        (new Xlsx($spreadsheet))->save($path);

        $parser = new \App\Services\ExcelKenaikanParser();
        $result = $parser->parse($path);
        @unlink($path);

        $this->assertCount(2, $result['blok']);
        $this->assertSame('11-1', $result['blok'][0]['kelas_tujuan']);
        $this->assertTrue($result['blok'][0]['baris'][0]['valid']);
        $this->assertSame('10010', $result['blok'][0]['baris'][0]['nis']);

        $this->assertSame('11-2', $result['blok'][1]['kelas_tujuan']);
        $this->assertTrue($result['blok'][1]['baris'][0]['valid']);
        $this->assertSame('10011', $result['blok'][1]['baris'][0]['nis']);
    }

    // ================================================================
    // 13. Transaksi dibatalkan (rollback) saat gagal di tengah terapkan
    // ================================================================
    public function test_terapkan_transaksi_dibatalkan_saat_gagal()
    {
        $this->buatSiswa('s12', '10012', 'Lina', '10-1');
        $this->buatSiswa('s13', '10013', 'Maman', '10-1');

        $token = 'test-rollback-token';
        session([
            'kenaikan_preview_' . $token => [
                'blok' => [
                    [
                        'kelas_tujuan' => '11-1',
                        'valid_header' => true,
                        'baris' => [
                            ['row' => 3, 'nis' => '10012', 'nama_excel' => 'Lina', 'nama_db' => 'Lina', 'valid' => true, 'errors' => [], 'warnings' => []],
                            ['row' => 4, 'nis' => '10013', 'nama_excel' => 'Maman', 'nama_db' => 'Maman', 'valid' => true, 'errors' => [], 'warnings' => []],
                        ],
                    ],
                ],
                'siswa_belum_masuk' => [],
            ],
        ]);

        // Simulasikan kegagalan pada query kedua dengan mendengarkan DB::listen atau event
        $count = 0;
        \Illuminate\Support\Facades\DB::listen(function ($query) use (&$count) {
            if (str_contains(strtolower($query->sql), 'update') && str_contains(strtolower($query->sql), 'siswa')) {
                $count++;
                if ($count === 2) {
                    throw new \RuntimeException('Simulasi error database');
                }
            }
        });

        $resp = $this->actingAs($this->user)
            ->post(route('kenaikan-kelas.terapkan'), ['token' => $token]);

        $resp->assertRedirect(route('kenaikan-kelas.index'));
        $resp->assertSessionHas('error');

        // Kedua siswa harus tetap di 10-1 karena rollback
        $this->assertDatabaseHas('siswa', ['nis' => '10012', 'kelas' => '10-1']);
        $this->assertDatabaseHas('siswa', ['nis' => '10013', 'kelas' => '10-1']);
    }
}
