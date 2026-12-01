<?php

namespace Tests\Feature;

use App\Models\JenisPelanggaran;
use App\Models\RiwayatPelanggaran;
use App\Models\Siswa;
use App\Models\SpSetting;
use App\Models\SuratPeringatan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use ZipArchive;

class SuratPeringatanExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_export_surat_peringatan_docx_is_valid_a4_ooxml(): void
    {
        $user = User::factory()->create([
            'id' => 'u-test-' . uniqid(),
            'role' => 'Guru BK',
            'status' => 'Aktif',
        ]);

        SpSetting::create(['id' => 'sp1', 'sp1' => 20, 'sp2' => 40, 'sp3' => 60]);

        $siswa = Siswa::create([
            'id' => 's1',
            'nis' => '10001',
            'nama' => 'Ahmad Fauzan',
            'kelas' => '12-1',
            'jk' => 'L',
            'status' => 'Aktif',
        ]);

        $jp = JenisPelanggaran::create([
            'id' => 'jp1',
            'nama' => 'Terlambat',
            'poin' => 25,
        ]);

        RiwayatPelanggaran::create([
            'id' => 'r1',
            'tanggal' => '2026-09-03',
            'siswa_id' => $siswa->id,
            'pelanggaran_id' => $jp->id,
            'keterangan' => 'Terlambat 30 menit',
            'pencatat' => 'Guru BK',
        ]);

        $surat = SuratPeringatan::create([
            'id' => 'sp001',
            'tanggal' => '2026-12-01',
            'siswa_id' => $siswa->id,
            'jenis_sp' => 'SP 1',
            'nomor_surat' => '421/001',
        ]);

        $response = $this->actingAs($user)->get(route('surat-peringatan.cetak', ['id' => $surat->id, 'format' => 'docx']));

        $response->assertOk();
        $this->assertStringContainsString(
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            (string) $response->headers->get('Content-Type')
        );

        $file = $response->getFile();
        $zip = new ZipArchive();
        $this->assertTrue($zip->open($file->getPathname()) === true);

        $documentXml = $zip->getFromName('word/document.xml');
        $zip->close();

        $this->assertNotFalse($documentXml);
        $this->assertNotFalse(simplexml_load_string($documentXml), 'word/document.xml harus XML valid');
        $this->assertStringNotContainsString('altChunk', $documentXml);
        $this->assertStringContainsString('w:w="11906" w:h="16838"', $documentXml);
        $this->assertStringContainsString('Ahmad Fauzan', $documentXml);
        $this->assertStringContainsString('421/001', $documentXml);
        $this->assertStringContainsString('Terlambat 30 menit', $documentXml);
        $this->assertStringContainsString('Guru Bimbingan Konseling (BK)', $documentXml);
        $this->assertStringContainsString('Kepala Sekolah', $documentXml);
    }

    public function test_export_kandidat_surat_peringatan_docx_works(): void
    {
        $user = User::factory()->create([
            'id' => 'u-test-' . uniqid(),
            'role' => 'Admin',
            'status' => 'Aktif',
        ]);

        SpSetting::create(['id' => 'sp1', 'sp1' => 20, 'sp2' => 40, 'sp3' => 60]);

        $siswa = Siswa::create([
            'id' => 's2',
            'nis' => '10002',
            'nama' => 'Siti Aisyah',
            'kelas' => '11-3',
            'jk' => 'P',
            'status' => 'Aktif',
        ]);

        $jp = JenisPelanggaran::create([
            'id' => 'jp2',
            'nama' => 'Bolos',
            'poin' => 20,
        ]);

        RiwayatPelanggaran::create([
            'id' => 'r2',
            'tanggal' => '2026-09-05',
            'siswa_id' => $siswa->id,
            'pelanggaran_id' => $jp->id,
            'keterangan' => '-',
            'pencatat' => 'Guru BK',
        ]);

        $response = $this->actingAs($user)->get(route('surat-peringatan.cetak-kandidat', [
            'siswaId' => $siswa->id,
            'jenis_sp' => 'SP 1',
            'format' => 'docx',
        ]));

        $response->assertOk();
        $zip = new ZipArchive();
        $this->assertTrue($zip->open($response->getFile()->getPathname()) === true);
        $documentXml = $zip->getFromName('word/document.xml');
        $zip->close();

        $this->assertStringContainsString('Siti Aisyah', $documentXml);
        $this->assertStringContainsString('SP 1', $documentXml);
    }
}
