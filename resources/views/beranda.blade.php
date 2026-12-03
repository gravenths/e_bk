@extends('layouts.app')

@section('title', 'Beranda')

@section('content')

<h2 class="ebk-page-title">Beranda / Dashboard</h2>

{{-- ============ KARTU STATISTIK ============ --}}
<div class="row g-3">

    @unless($isViewer ?? false)
    {{-- 1. Mini Menu Cepat --}}
    <div class="col-12 col-xl">
        <div class="ebk-panel quick-mini-panel" style="height:100%;">
            <div class="ebk-panel-head">Menu Cepat</div>
            <div class="quick-mini-body">
                <a href="{{ route('pelanggaran.tambah') }}" class="quick-mini-btn">
                    <i class="bi bi-plus-circle-fill"></i>
                    <span>Tambah Pelanggaran</span>
                </a>
            </div>
        </div>
    </div>
    @endunless

    {{-- Pelanggaran Bulan Ini → Riwayat Pelanggaran --}}
    <div class="col-6 col-md-6 col-xl">
        <a href="{{ route('pelanggaran.riwayat') }}" class="stat-card-link">
            <div class="stat-card">
                <div class="stat-icon red"><i class="bi bi-clipboard2-check"></i></div>
                <div>
                    <p class="stat-label">Pelanggaran Bulan Ini</p>
                    <p class="stat-value">{{ number_format($stat['pelanggaran_bulan_ini'], 0, ',', '.') }}</p>
                    <p class="stat-sub">{{ $bulanIni }}</p>
                </div>
            </div>
        </a>
    </div>

    {{-- Tahun Ajaran Aktif → Pengaturan Tahun Ajaran --}}
    <div class="col-6 col-md-6 col-xl">
        <a href="{{ route('pengaturan.tahun-ajaran') }}" class="stat-card-link">
            <div class="ebk-panel year-card" style="height:100%;">
                <div class="ebk-panel-head">Tahun Ajaran Aktif</div>
                <div class="ebk-panel-body">
                    <p class="year-name">{{ $tahunAjaranAktif['nama'] }}</p>
                    <p class="year-period">Klik untuk kelola tahun ajaran</p>
                </div>
            </div>
        </a>
    </div>

</div>

@endsection
