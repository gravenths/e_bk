@extends('layouts.app')

@section('title', 'Pengaturan Pengguna - E-BK')

@section('content')
<h2>Pengaturan Pengguna</h2>
<p style="font-size:13px; color:#666;">Kelola akun Admin dan Guru Bimbingan Konseling (BK).</p>

@if(session('error'))
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        {{ session('error') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
    </div>
@endif

<div class="flex" style="margin-top:15px;">
    <!-- Form Tambah -->
    <div class="card flex-1">
        <h3>Tambah Pengguna Baru</h3>
        <form action="{{ route('pengaturan.pengguna.store') }}" method="POST">
            @csrf
            <div class="form-group">
                <label>Nama Lengkap</label>
                <input type="text" name="name" required placeholder="Nama Pengguna">
            </div>

            <div class="form-group">
                <label>Email</label>
                <input type="email" name="email" required placeholder="email@sekolah.sch.id">
            </div>

            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" required minlength="6" placeholder="Minimal 6 karakter">
                <small style="font-size:12px; color:#666;">Password minimal 6 karakter.</small>
            </div>

            <div class="form-group">
                <label>Peran (Role)</label>
                <select name="role" required>
                    <option value="Guru BK">Guru BK</option>
                    <option value="Admin">Admin</option>
                    <option value="Viewer">Viewer (Hanya Lihat)</option>
                </select>
            </div>

            <div class="form-group">
                <label>Status</label>
                <select name="status" required>
                    <option value="Aktif">Aktif</option>
                    <option value="Nonaktif">Nonaktif</option>
                </select>
            </div>

            <button type="submit" class="btn btn-primary">Simpan Pengguna</button>
        </form>
    </div>

    <!-- Table List -->
    <div class="flex-1" style="flex:2;">
        <h3>Daftar Pengguna</h3>
        <table>
            <thead>
                <tr>
                    <th>Nama Pengguna</th>
                    <th>Email</th>
                    <th>Peran</th>
                    <th>Status</th>
                    @if(Auth::user()->role === 'Admin')
                        <th>Aksi</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @forelse($users as $u)
                <tr>
                    <td><strong>{{ $u->name }}</strong></td>
                    <td>{{ $u->email }}</td>
                    <td><span class="badge bg-secondary">{{ $u->role ?: 'Belum diatur' }}</span></td>
                    <td>{{ $u->status }}</td>
                    @if(Auth::user()->role === 'Admin')
                    <td style="white-space:nowrap;">
                        <div class="d-flex gap-1 align-items-center">
                            <button type="button" class="btn btn-sm" data-bs-toggle="modal" data-bs-target="#editUser{{ $loop->index }}">
                                <i class="bi bi-pencil"></i> Edit
                            </button>
                            @if((string) $u->id !== (string) Auth::id())
                                <form action="{{ route('pengaturan.pengguna.destroy', $u->id) }}" method="POST" class="d-inline"
                                      onsubmit="return confirm('Apakah Anda yakin ingin menghapus pengguna {{ addslashes($u->name) }}?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-danger btn-sm">
                                        <i class="bi bi-trash"></i> Hapus
                                    </button>
                                </form>
                            @else
                                <button type="button" class="btn btn-secondary btn-sm" disabled title="Akun sedang digunakan">
                                    <i class="bi bi-trash"></i> Hapus
                                </button>
                            @endif
                        </div>
                    </td>
                    @endif
                </tr>
                @empty
                <tr>
                    <td colspan="{{ Auth::user()->role === 'Admin' ? 5 : 4 }}" style="text-align:center;">Belum ada pengguna terdaftar.</td>
                </tr>
                @endforelse
            </tbody>
        </table>

        @if(Auth::user()->role === 'Admin')
            @foreach($users as $index => $u)
            <div class="modal fade" id="editUser{{ $index }}" tabindex="-1" aria-labelledby="editUserLabel{{ $index }}" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content">
                        <form action="{{ route('pengaturan.pengguna.update', $u->id) }}" method="POST">
                            @csrf
                            @method('PUT')
                            <div class="modal-header">
                                <h5 class="modal-title" id="editUserLabel{{ $index }}">Edit Pengguna</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                            </div>
                            <div class="modal-body">
                                <div class="form-group">
                                    <label>Nama Lengkap</label>
                                    <input type="text" name="name" value="{{ $u->name }}" required maxlength="255">
                                </div>
                                <div class="form-group">
                                    <label>Email</label>
                                    <input type="email" name="email" value="{{ $u->email }}" required maxlength="255">
                                </div>
                                <div class="form-group">
                                    <label>Password Baru <small style="font-weight:normal; color:#666;">(kosongkan jika tidak diubah)</small></label>
                                    <input type="password" name="password" minlength="6" placeholder="Minimal 6 karakter">
                                </div>
                                <div class="form-group">
                                    <label>Peran (Role)</label>
                                    <select name="role" required>
                                        <option value="Guru BK" {{ $u->role === 'Guru BK' ? 'selected' : '' }}>Guru BK</option>
                                        <option value="Admin" {{ $u->role === 'Admin' ? 'selected' : '' }}>Admin</option>
                                        <option value="Viewer" {{ $u->role === 'Viewer' ? 'selected' : '' }}>Viewer (Hanya Lihat)</option>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label>Status</label>
                                    <select name="status" required>
                                        <option value="Aktif" {{ $u->status === 'Aktif' ? 'selected' : '' }}>Aktif</option>
                                        <option value="Nonaktif" {{ $u->status === 'Nonaktif' ? 'selected' : '' }}>Nonaktif</option>
                                    </select>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn" data-bs-dismiss="modal">Batal</button>
                                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            @endforeach
        @endif
    </div>
</div>
@endsection
