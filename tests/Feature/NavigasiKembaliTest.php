<?php

namespace Tests\Feature;

use App\Models\JenisPelanggaran;
use App\Models\Kelas;
use App\Models\Siswa;
use App\Models\User;
use App\Support\NavigasiKembali;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NavigasiKembaliTest extends TestCase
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
        Kelas::create(['id' => 'k11_1', 'nama' => '11-1', 'tingkat' => '11', 'status' => 'Aktif']);
    }

    public function test_helper_navigasi_kembali_menolak_url_eksternal_dan_menerima_url_internal(): void
    {
        $default = '/siswa';

        $this->assertSame('/siswa?kelas=11-1&page=2', NavigasiKembali::aman('/siswa?kelas=11-1&page=2', $default));
        $this->assertSame('/pengaturan/kelas?kelas_buka=10-1', NavigasiKembali::aman('/pengaturan/kelas?kelas_buka=10-1', $default));

        $this->assertSame($default, NavigasiKembali::aman('http://evil.com/phishing', $default));
        $this->assertSame($default, NavigasiKembali::aman('https://evil.com', $default));
        $this->assertSame($default, NavigasiKembali::aman('//evil.com/siswa', $default));
        $this->assertSame($default, NavigasiKembali::aman('/\evil.com', $default));
        $this->assertSame($default, NavigasiKembali::aman('javascript:alert(1)', $default));
        $this->assertSame($default, NavigasiKembali::aman('', $default));
        $this->assertSame($default, NavigasiKembali::aman('   ', $default));
        $this->assertSame($default, NavigasiKembali::aman(null, $default));
    }

    public function test_update_siswa_mempertahankan_kembali_valid_dan_fallback_jika_tidak_valid(): void
    {
        $siswa = Siswa::create([
            'id'     => 's1',
            'nis'    => '10001',
            'nama'   => 'Ahmad',
            'kelas'  => '10-1',
            'jk'     => 'L',
            'status' => 'Aktif',
        ]);

        $kembaliValid = '/pengaturan/kelas?kelas_buka=10-1';

        $respValid = $this->actingAs($this->guruBk)->put(route('siswa.update', $siswa->id), [
            'nis'     => '10001',
            'nama'    => 'Ahmad Diubah',
            'kelas'   => '10-1',
            'jk'      => 'L',
            'status'  => 'Aktif',
            'kembali' => $kembaliValid,
        ]);

        $respValid->assertRedirect(route('siswa.show', ['id' => $siswa->id, 'kembali' => $kembaliValid]));

        $respInvalid = $this->actingAs($this->guruBk)->put(route('siswa.update', $siswa->id), [
            'nis'     => '10001',
            'nama'    => 'Ahmad Lagi',
            'kelas'   => '10-1',
            'jk'      => 'L',
            'status'  => 'Aktif',
            'kembali' => 'http://evil.com',
        ]);

        $respInvalid->assertRedirect(route('siswa.show', ['id' => $siswa->id, 'kembali' => '/siswa']));
    }

    public function test_destroy_siswa_mengalihkan_ke_kembali_valid_atau_default_jika_tidak_valid(): void
    {
        $s1 = Siswa::create([
            'id'     => 's10',
            'nis'    => '10010',
            'nama'   => 'Budi',
            'kelas'  => '10-1',
            'jk'     => 'L',
            'status' => 'Aktif',
        ]);

        $s2 = Siswa::create([
            'id'     => 's11',
            'nis'    => '10011',
            'nama'   => 'Citra',
            'kelas'  => '11-1',
            'jk'     => 'P',
            'status' => 'Aktif',
        ]);

        $this->actingAs($this->guruBk)
            ->delete(route('siswa.destroy', $s1->id), ['kembali' => '/pengaturan/kelas?kelas_buka=10-1'])
            ->assertRedirect('/pengaturan/kelas?kelas_buka=10-1');

        $this->actingAs($this->guruBk)
            ->delete(route('siswa.destroy', $s2->id), ['kembali' => '//evil.com/hack'])
            ->assertRedirect('/siswa');
    }

    public function test_halaman_show_dan_edit_meneruskan_parameter_kembali(): void
    {
        $siswa = Siswa::create([
            'id'     => 's20',
            'nis'    => '10020',
            'nama'   => 'Dewi',
            'kelas'  => '10-1',
            'jk'     => 'P',
            'status' => 'Aktif',
        ]);

        $kembali = '/siswa?kelas=10-1&search=Dewi';

        $this->actingAs($this->guruBk)
            ->get(route('siswa.show', ['id' => $siswa->id, 'kembali' => $kembali]))
            ->assertOk()
            ->assertSee(route('siswa.edit', ['id' => $siswa->id, 'kembali' => $kembali]))
            ->assertSee($kembali);

        $this->actingAs($this->guruBk)
            ->get(route('siswa.edit', ['id' => $siswa->id, 'kembali' => $kembali]))
            ->assertOk()
            ->assertSee($kembali);
    }

    public function test_update_jenis_pelanggaran_mempertahankan_filter_kembali(): void
    {
        $jp = JenisPelanggaran::create(['id' => 'jp1', 'nama' => 'Terlambat', 'poin' => 5]);
        $kembali = '/pelanggaran?search=Terlambat';

        $this->actingAs($this->guruBk)
            ->put(route('pelanggaran.jenis.update', $jp->id), [
                'nama'    => 'Terlambat Pagi',
                'poin'    => 10,
                'kembali' => $kembali,
            ])
            ->assertRedirect($kembali);
    }

    public function test_data_kelas_membuka_kelas_sesuai_query_kelas_buka(): void
    {
        $this->actingAs($this->guruBk)
            ->get(route('pengaturan.kelas', ['kelas_buka' => '10-1']))
            ->assertOk()
            ->assertSee('aria-expanded="true"', false);
    }
}
