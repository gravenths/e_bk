@extends('layouts.app')

@section('title', 'Masukkan siswa-siswa baru kelas 10 - E-BK')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h2 class="mb-0"><i class="bi bi-people-fill text-primary me-2"></i>Masukkan siswa-siswa baru kelas 10</h2>
    <a href="{{ route('siswa.index') }}" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i>Kembali ke Data Siswa
    </a>
</div>

@if(session('error'))
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="bi bi-exclamation-triangle-fill me-1"></i>{{ session('error') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
@endif

{{-- Catatan urutan kerja --}}
<div class="alert alert-warning d-flex align-items-center gap-2 mb-4" role="alert">
    <i class="bi bi-exclamation-circle-fill fs-5"></i>
    <div>
        <strong>Catatan:</strong> Lakukan Kenaikan Kelas terlebih dahulu sebelum memasukkan siswa-siswa baru kelas 10.
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-header bg-primary text-white">
        <h5 class="mb-0"><i class="bi bi-file-earmark-spreadsheet me-2"></i>Unggah Daftar Siswa Baru Kelas 10</h5>
    </div>
    <div class="card-body">

        {{-- Langkah 1: Unduh Template --}}
        <div class="mb-4">
            <h6 class="fw-bold"><span class="badge bg-primary rounded-pill me-1">1</span> Unduh Template Excel</h6>
            <p class="text-muted small mb-2">
                Template berisi kolom <strong>NIS, Nama, Kelas, JK, Nama Wali (Opsional), No WA Wali (Opsional)</strong>
                lengkap dengan dropdown kelas tingkat 10 yang aktif ({{ $kelas10->pluck('nama')->implode(', ') ?: 'belum ada kelas 10 aktif' }}) dan petunjuk pengisian.
            </p>
            <a href="{{ route('siswa.baru.unduh-template') }}" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-download me-1"></i>Unduh Template Kelas 10
            </a>
        </div>

        <hr>

        {{-- Langkah 2: Unggah File --}}
        <div class="mb-2">
            <h6 class="fw-bold"><span class="badge bg-primary rounded-pill me-1">2</span> Unggah File Excel &amp; Pratinjau</h6>
            <p class="text-muted small mb-2">
                Data akan divalidasi dan ditampilkan pada halaman pratinjau terlebih dahulu sebelum disimpan ke database.
            </p>
            <form action="{{ route('siswa.baru.unggah') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="row g-2 align-items-end">
                    <div class="col-sm-6 col-md-5">
                        <label for="file_excel" class="form-label small">File Excel (.xlsx / .xls, maks. 5 MB)</label>
                        <input type="file" class="form-control form-control-sm @error('file_excel') is-invalid @enderror"
                               id="file_excel" name="file_excel" accept=".xlsx,.xls">
                        @error('file_excel')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-auto">
                        <button type="submit" class="btn btn-primary btn-sm">
                            <i class="bi bi-upload me-1"></i>Pratinjau &amp; Validasi
                        </button>
                    </div>
                </div>
            </form>
        </div>

    </div>
</div>
@endsection
