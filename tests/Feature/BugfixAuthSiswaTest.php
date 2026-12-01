<?php

namespace Tests\Feature;

use App\Models\Siswa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BugfixAuthSiswaTest extends TestCase
{
    use RefreshDatabase;

    public function test_register_redirects_to_beranda_without_route_error(): void
    {
        $response = $this->post('/register', [
            'name' => 'Guru BK Test',
            'email' => 'gurubk@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'Guru BK',
        ]);

        $response->assertRedirect(route('beranda'));
        $this->assertDatabaseHas('users', ['email' => 'gurubk@example.com']);
    }

    public function test_store_and_update_siswa_with_whatsapp_number_succeeds(): void
    {
        $user = User::factory()->create([
            'id' => 'u-test-' . uniqid(),
            'role' => 'Admin',
            'status' => 'Aktif',
        ]);

        $storeResp = $this->actingAs($user)->post(route('siswa.store'), [
            'nis' => '10099',
            'nama' => 'Budi Santoso',
            'kelas' => '10-1',
            'jk' => 'L',
            'status' => 'Aktif',
            'nama_wali' => 'Pak Santoso',
            'no_wa_wali' => '081234567890',
        ]);

        $storeResp->assertRedirect(route('siswa.index'));
        $siswa = Siswa::where('nis', '10099')->firstOrFail();

        $updateResp = $this->actingAs($user)->put(route('siswa.update', $siswa->id), [
            'nis' => '10099',
            'nama' => 'Budi Santoso',
            'kelas' => '10-1',
            'jk' => 'L',
            'status' => 'Aktif',
            'nama_wali' => 'Pak Santoso',
            'no_wa_wali' => '+6281234567890',
        ]);

        $updateResp->assertRedirect(route('siswa.show', $siswa->id));
        $this->assertDatabaseHas('siswa', [
            'id' => $siswa->id,
            'no_wa_wali' => '+6281234567890',
        ]);
    }
}
