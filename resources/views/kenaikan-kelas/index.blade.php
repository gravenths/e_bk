@extends('layouts.app')

@section('title', 'Kenaikan Kelas - E-BK')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h2 class="mb-0"><i class="bi bi-arrow-up-circle-fill text-primary me-2"></i>Kenaikan Kelas</h2>
</div>

{{-- Alert sukses ringkasan (satu proses berurutan) --}}
@if(session('success_ringkasan'))
    @php $sr = session('success_ringkasan'); @endphp
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <strong><i class="bi bi-check-circle-fill me-1"></i>Proses Kenaikan Kelas berhasil dijalankan!</strong>
        <ul class="mb-0 mt-2">
            <li><strong>Kelas 12 → Lulus / Nonaktif:</strong> {{ $sr['kelas12_lulus'] ?? 0 }} siswa dinonaktifkan.</li>
            <li>
                <strong>Kelas 11 → Kelas 12:</strong> {{ $sr['kelas11_naik'] ?? 0 }} siswa naik ke kelas 12.
                @if(!empty($sr['kelas11_per_kelas']))
                    <span class="text-muted small">
                        (@foreach($sr['kelas11_per_kelas'] as $k12 => $jml){{ $k12 }}: {{ $jml }} siswa{{ $loop->last ? '' : ', ' }}@endforeach)
                    </span>
                @endif
            </li>
            <li>
                <strong>Kelas 10 → Kelas 11:</strong> {{ $sr['kelas10_dipindah'] ?? 0 }} siswa dipindahkan sesuai Excel.
                @if(!empty($sr['kelas10_per_kelas']))
                    <ul class="mb-0 mt-1">
                        @foreach($sr['kelas10_per_kelas'] as $k11 => $jml)
                            <li>Kelas {{ $k11 }}: <strong>{{ $jml }}</strong> siswa</li>
                        @endforeach
                    </ul>
                @endif
            </li>
            <li><strong>Kelas 10 tetap (belum masuk Excel):</strong> {{ $sr['kelas10_tetap'] ?? 0 }} siswa tidak berubah.</li>
            @if(($sr['dilewati_error'] ?? 0) > 0)
                <li class="text-danger"><strong>Baris error di Excel dilewati:</strong> {{ $sr['dilewati_error'] }} baris.</li>
            @endif
            @if(!empty($sr['dilewati_validasi_ulang']))
                <li class="text-warning-emphasis">
                    <strong>Dilewati saat validasi ulang (tidak lagi siswa aktif kelas 10):</strong>
                    {{ implode(', ', $sr['dilewati_validasi_ulang']) }}
                </li>
            @endif
        </ul>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
@endif

{{-- Alert error session --}}
@if(session('error'))
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="bi bi-exclamation-triangle-fill me-1"></i>{{ session('error') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
@endif

{{-- Kotak Ketentuan --}}
<div class="card mb-4 border-primary">
    <div class="card-body bg-light">
        <h6 class="card-title text-primary mb-2"><i class="bi bi-info-circle-fill me-1"></i>Ketentuan Kenaikan Kelas</h6>
        <ul class="mb-2" style="font-size:.93rem;">
            <li><strong>Kelas 12:</strong> Siswa aktif dinyatakan <strong>Lulus / Nonaktif</strong>.</li>
            <li><strong>Kelas 11 → 12:</strong> Naik otomatis ke kelas 12 dengan nomor kelas yang sama (misal 11-3 menjadi 12-3).</li>
            <li><strong>Kelas 10 → 11:</strong> Pembagian kelas baru ditentukan oleh Guru BK melalui template Excel (peminatan). Siswa kelas 10 yang tidak tercantum di Excel tidak berubah kelasnya.</li>
        </ul>
        <p class="mb-0 small text-muted">
            <i class="bi bi-layers-fill text-primary me-1"></i>
            Seluruh tahapan di atas (kelulusan kelas 12, kenaikan kelas 11 → 12, dan pembagian kelas 10 → 11) dijalankan sekaligus secara berurutan dalam satu transaksi ketika Anda menekan tombol <strong>Kenaikan Kelas</strong> di halaman pratinjau setelah mengunggah file Excel.
        </p>
    </div>
</div>

{{-- Ringkasan kondisi siswa aktif saat ini --}}
<div class="row g-3 mb-4">
    <div class="col-sm-4">
        <div class="card text-center border-primary">
            <div class="card-body py-2">
                <div class="fs-4 fw-bold text-primary">{{ $jumlahKelas10 }}</div>
                <div class="text-muted small">Siswa Aktif Kelas 10</div>
            </div>
        </div>
    </div>
    <div class="col-sm-4">
        <div class="card text-center border-success">
            <div class="card-body py-2">
                <div class="fs-4 fw-bold text-success">{{ $jumlahKelas11 }}</div>
                <div class="text-muted small">Siswa Aktif Kelas 11</div>
            </div>
        </div>
    </div>
    <div class="col-sm-4">
        <div class="card text-center border-secondary">
            <div class="card-body py-2">
                <div class="fs-4 fw-bold text-secondary">{{ $jumlahKelas12 }}</div>
                <div class="text-muted small">Siswa Aktif Kelas 12</div>
            </div>
        </div>
    </div>
</div>

{{-- Kartu utama alur kenaikan kelas --}}
<div class="card shadow-sm">
    <div class="card-header bg-primary text-white">
        <h5 class="mb-0"><i class="bi bi-file-earmark-spreadsheet me-2"></i>Proses Kenaikan Kelas (via Template Excel)</h5>
    </div>
    <div class="card-body">

        {{-- Step 1: Unduh Template --}}
        <div class="mb-4">
            <h6 class="fw-bold"><span class="badge bg-primary rounded-pill me-1">1</span> Unduh Template Excel Kelas 10 → 11</h6>
            <p class="text-muted small mb-2">
                Template memuat blok untuk setiap kelas tingkat 11 yang aktif di Data Kelas (11-1, 11-2, dst.).
                Isi NIS dan Nama siswa kelas 10 pada blok kelas tujuan sesuai peminatan.
            </p>
            <a href="{{ route('kenaikan-kelas.unduh-template') }}" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-download me-1"></i>Unduh Template Kenaikan 10 ke 11
            </a>
        </div>

        <hr>

        {{-- Step 2: Unggah File --}}
        <div class="mb-2">
            <h6 class="fw-bold"><span class="badge bg-primary rounded-pill me-1">2</span> Unggah File Excel &amp; Pratinjau</h6>
            <p class="text-muted small mb-2">
                Setelah mengunggah file, Anda akan melihat pratinjau pembagian kelas 10 → 11 sekaligus ringkasan dampak kenaikan kelas 11 → 12 dan kelulusan kelas 12 sebelum menekan tombol <strong>Kenaikan Kelas</strong>.
            </p>
            <form action="{{ route('kenaikan-kelas.unggah') }}" method="POST" enctype="multipart/form-data">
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

        <hr>

        {{-- Step 3: Masukkan Siswa-siswa Baru Kelas 10 --}}
        <div class="mb-2">
            <h6 class="fw-bold"><span class="badge bg-primary rounded-pill me-1">3</span> Masukkan Siswa-siswa Baru Kelas 10</h6>
            <p class="text-muted small mb-2">
                Masukkan siswa baru setelah proses kenaikan kelas selesai.
            </p>
            <a href="{{ route('siswa.baru.index') }}" class="btn btn-outline-success btn-sm">
                <i class="bi bi-people-fill me-1"></i>Masukkan siswa-siswa baru kelas 10
            </a>
        </div>

    </div>
</div>
@endsection
