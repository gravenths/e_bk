@extends('layouts.app')

@section('title', 'Konfirmasi Kenaikan 11 ke 12 - E-BK')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h2 class="mb-0"><i class="bi bi-arrow-up-square text-success me-2"></i>Konfirmasi Kenaikan 11 ke 12</h2>
    <a href="{{ route('kenaikan-kelas.index') }}" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i>Kembali
    </a>
</div>

<div class="card border-success shadow-sm">
    <div class="card-header bg-success text-white">
        <strong><i class="bi bi-shield-exclamation me-1"></i>Konfirmasi Proses</strong>
    </div>
    <div class="card-body">
        <p class="fs-5 mb-3">
            Proses ini akan memindahkan <strong class="text-success fs-4">{{ $jumlah }} siswa</strong>
            dari kelas 11 ke kelas 12 dengan nomor kelas yang sama.
        </p>
        <ul class="mb-4">
            <li>Contoh: <strong>11-1 → 12-1</strong>, <strong>11-3 → 12-3</strong></li>
            <li>Hanya kolom <code>kelas</code> yang diubah. Poin, riwayat pelanggaran, dan surat peringatan <strong>tidak tersentuh</strong>.</li>
            <li>Proses dijalankan dalam transaksi database — jika ada kegagalan, tidak ada data yang berubah.</li>
        </ul>

        @if($jumlah === 0)
            <div class="alert alert-warning">
                <i class="bi bi-exclamation-triangle-fill me-1"></i>
                Tidak ada siswa aktif di kelas 11 saat ini. Proses tidak diperlukan.
            </div>
        @endif

        <div class="d-flex gap-2">
            <form action="{{ route('kenaikan-kelas.proses-11') }}" method="POST"
                  onsubmit="return confirm('Yakin ingin memproses kenaikan {{ $jumlah }} siswa dari kelas 11 ke kelas 12?')">
                @csrf
                <button type="submit" class="btn btn-success" {{ $jumlah === 0 ? 'disabled' : '' }}>
                    <i class="bi bi-check2-circle me-1"></i>Ya, Proses Kenaikan 11 ke 12
                </button>
            </form>
            <a href="{{ route('kenaikan-kelas.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-x-circle me-1"></i>Batal
            </a>
        </div>
    </div>
</div>
@endsection
