@extends('layouts.app')

@section('title', 'Kenaikan Kelas - E-BK')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h2 class="mb-0"><i class="bi bi-arrow-up-circle-fill text-primary me-2"></i>Kenaikan Kelas</h2>
</div>

{{-- Alert sukses ringkasan (terapkan 10→11) --}}
@if(session('success_ringkasan'))
    @php $sr = session('success_ringkasan'); @endphp
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <strong><i class="bi bi-check-circle-fill me-1"></i>Kenaikan 10 ke 11 berhasil diterapkan!</strong>
        <ul class="mb-0 mt-1">
            @foreach($sr['per_kelas'] as $kls => $jml)
                <li>Kelas {{ $kls }}: <strong>{{ $jml }}</strong> siswa dipindahkan</li>
            @endforeach
        </ul>
        <div class="mt-1">Total: <strong>{{ $sr['total_dipindah'] }}</strong> siswa dipindah &bull;
            <strong>{{ $sr['dilewati'] }}</strong> baris dilewati (ada error)</div>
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
        <ul class="mb-0" style="font-size:.93rem;">
            <li><strong>Kelas 10 → 11:</strong> Pembagian kelas baru ditentukan oleh Guru BK melalui template Excel (peminatan). Unggah file Excel berisi daftar siswa per kelas tujuan.</li>
            <li><strong>Kelas 11 → 12:</strong> Nomor kelas tetap sama (11-3 menjadi 12-3).</li>
            <li><strong>Kelas 12:</strong> Siswa dinyatakan Lulus / Nonaktif.</li>
        </ul>
    </div>
</div>

<div class="row g-4">

    {{-- ===================================================== --}}
    {{-- BAGIAN KIRI: Kenaikan 10 ke 11 --}}
    {{-- ===================================================== --}}
    <div class="col-12">
        <div class="card shadow-sm">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0"><i class="bi bi-file-earmark-spreadsheet me-2"></i>Kenaikan Kelas 10 ke 11 (via Excel)</h5>
            </div>
            <div class="card-body">

                {{-- Statistik cepat --}}
                <p class="text-muted mb-3">
                    Saat ini terdapat <strong class="text-dark">{{ $jumlahKelas10 }}</strong> siswa aktif di kelas 10.
                </p>

                {{-- Step 1: Unduh Template --}}
                <div class="mb-4">
                    <h6 class="fw-bold"><span class="badge bg-primary rounded-pill me-1">1</span> Unduh Template Excel</h6>
                    <p class="text-muted small mb-2">
                        Template berisi blok per kelas tujuan (11-1, 11-2, dst.) sesuai data di database.
                        Isi NIS dan Nama siswa pada setiap blok kelas yang sesuai peminatan.
                    </p>
                    <a href="{{ route('kenaikan-kelas.unduh-template') }}" class="btn btn-outline-primary btn-sm">
                        <i class="bi bi-download me-1"></i>Unduh Template Kenaikan 10 ke 11
                    </a>
                </div>

                <hr>

                {{-- Step 2: Unggah File --}}
                <div class="mb-2">
                    <h6 class="fw-bold"><span class="badge bg-primary rounded-pill me-1">2</span> Unggah File Excel yang Sudah Diisi</h6>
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
                                    <i class="bi bi-upload me-1"></i>Pratinjau & Validasi
                                </button>
                            </div>
                        </div>
                    </form>
                </div>

            </div>
        </div>
    </div>

    {{-- ===================================================== --}}
    {{-- BAGIAN KANAN: Kenaikan 11 ke 12 --}}
    {{-- ===================================================== --}}
    <div class="col-12">
        <div class="card shadow-sm">
            <div class="card-header bg-success text-white">
                <h5 class="mb-0"><i class="bi bi-arrow-up-square me-2"></i>Kenaikan Kelas 11 ke 12</h5>
            </div>
            <div class="card-body">
                <p class="text-muted mb-3">
                    Saat ini terdapat <strong class="text-dark">{{ $jumlahKelas11 }}</strong> siswa aktif di kelas 11.
                    Proses ini akan memindahkan seluruh siswa kelas 11 ke kelas 12 dengan nomor yang sama (11-3 → 12-3).
                </p>

                <a href="{{ route('kenaikan-kelas.konfirmasi-11') }}" class="btn btn-success">
                    <i class="bi bi-arrow-up-circle me-1"></i>Proses Kenaikan 11 ke 12
                </a>
            </div>
        </div>
    </div>

</div>
@endsection
