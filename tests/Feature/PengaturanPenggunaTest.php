<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PengaturanPenggunaTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_dapat_menghapus_pengguna_lain(): void
    {
        $admin = User::factory()->create([
            'id'     => 'u-admin-1',
            'role'   => 'Admin',
            'status' => 'Aktif',
        ]);

        $target = User::factory()->create([
            'id'     => 'u-target-1',
            'role'   => 'Guru BK',
            'status' => 'Aktif',
        ]);

        $resp = $this->actingAs($admin)
            ->delete(route('pengaturan.pengguna.destroy', $target->id));

        $resp->assertRedirect(route('pengaturan.pengguna'));
        $resp->assertSessionHas('success');
        $this->assertDatabaseMissing('users', ['id' => $target->id]);
    }

    public function test_admin_tidak_dapat_menghapus_akun_sendiri(): void
    {
        $admin = User::factory()->create([
            'id'     => 'u-admin-self',
            'role'   => 'Admin',
            'status' => 'Aktif',
        ]);

        $resp = $this->actingAs($admin)
            ->delete(route('pengaturan.pengguna.destroy', $admin->id));

        $resp->assertRedirect(route('pengaturan.pengguna'));
        $resp->assertSessionHas('error');
        $this->assertDatabaseHas('users', ['id' => $admin->id]);
    }

    public function test_non_admin_ditolak_menghapus_pengguna(): void
    {
        $guruBk = User::factory()->create([
            'id'     => 'u-bk-1',
            'role'   => 'Guru BK',
            'status' => 'Aktif',
        ]);

        $target = User::factory()->create([
            'id'     => 'u-target-2',
            'role'   => 'Viewer',
            'status' => 'Aktif',
        ]);

        $this->actingAs($guruBk)
            ->delete(route('pengaturan.pengguna.destroy', $target->id))
            ->assertForbidden();

        $this->assertDatabaseHas('users', ['id' => $target->id]);
    }
}
