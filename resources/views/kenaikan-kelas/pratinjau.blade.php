@extends('layouts.app')

@section('title', 'Pratinjau Kenaikan Kelas - E-BK')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h2 class="mb-0"><i class="bi bi-eye-fill text-primary me-2"></i>Pratinjau Kenaikan Kelas</h2>
    <a href="{{ route('kenaikan-kelas.index') }}" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i>Kembali
    </a>
</div>

@php
    $totalError   = 0;
    $totalValid   = 0;
    $totalWarning = 0;
    $perKelasTujuan = [];

    foreach ($result['blok'] as $blok) {
        $validDiBlok = 0;
        foreach ($blok['baris'] as $baris) {
            if ($baris['valid']) {
                $totalValid++;
                $validDiBlok++;
            } else {
                $totalError++;
            }
            if (!empty($baris['warnings'])) {
                $totalWarning++;
            }
        }
        if ($blok['valid_header']) {
            $perKelasTujuan[$blok['kelas_tujuan']] = ($perKelasTujuan[$blok['kelas_tujuan']] ?? 0) + $validDiBlok;
        }
    }

    $jumlahKelas10Tetap = count($result['siswa_belum_masuk']);
@endphp

{{-- Peringatan jika kelas 12 pasangan belum lengkap --}}
@if(!empty($kelas12BelumAda))
    <div class="alert alert-danger" role="alert">
        <i class="bi bi-exclamation-octagon-fill me-1"></i>
        <strong>Perhatian:</strong> Kelas tingkat 12 berikut belum terdaftar di Data Kelas:
        <strong>{{ implode(', ', $kelas12BelumAda) }}</strong>.
        Proses kenaikan kelas akan dibatalkan jika kelas 12 pasangan tersebut belum ditambahkan di menu
        <em>Pengaturan &gt; Data Kelas</em>.
    </div>
@endif

{{-- Ringkasan dampak yang akan terjadi --}}
<div class="card mb-4 border-primary shadow-sm">
    <div class="card-header bg-primary text-white">
        <h6 class="mb-0"><i class="bi bi-list-check me-1"></i>Ringkasan Kenaikan Kelas yang Akan Dijalankan</h6>
    </div>
    <div class="card-body">
        <div class="row g-3 mb-3">
            <div class="col-md-3 col-sm-6">
                <div class="border rounded p-2 text-center bg-light">
                    <div class="fs-4 fw-bold text-secondary">{{ $jumlahKelas12AkanLulus }}</div>
                    <div class="small text-muted">Siswa kelas 12 akan dinonaktifkan (Lulus)</div>
                </div>
            </div>
            <div class="col-md-3 col-sm-6">
                <div class="border rounded p-2 text-center bg-light">
                    <div class="fs-4 fw-bold text-success">{{ $jumlahKelas11AkanNaik }}</div>
                    <div class="small text-muted">Siswa kelas 11 akan naik ke kelas 12</div>
                </div>
            </div>
            <div class="col-md-3 col-sm-6">
                <div class="border rounded p-2 text-center bg-light">
                    <div class="fs-4 fw-bold text-primary">{{ $totalValid }}</div>
                    <div class="small text-muted">Siswa kelas 10 akan pindah ke kelas 11</div>
                </div>
            </div>
            <div class="col-md-3 col-sm-6">
                <div class="border rounded p-2 text-center bg-light">
                    <div class="fs-4 fw-bold text-dark">{{ $jumlahKelas10Tetap }}</div>
                    <div class="small text-muted">Siswa kelas 10 tidak berubah (belum masuk Excel)</div>
                </div>
            </div>
        </div>

        @if(!empty($perKelasTujuan))
            <div class="small">
                <strong>Rincian kelas tujuan (10 → 11):</strong>
                @foreach($perKelasTujuan as $klsTujuan => $jml)
                    <span class="badge bg-primary-subtle text-primary-emphasis border border-primary-subtle me-1">
                        {{ $klsTujuan }}: {{ $jml }} siswa
                    </span>
                @endforeach
            </div>
        @endif

        @if($totalError > 0 || $totalWarning > 0)
            <div class="mt-2 small">
                @if($totalError > 0)
                    <span class="badge bg-danger me-1">{{ $totalError }} baris error (akan dilewati)</span>
                @endif
                @if($totalWarning > 0)
                    <span class="badge bg-warning text-dark">{{ $totalWarning }} peringatan nama</span>
                @endif
            </div>
        @endif
    </div>
</div>

{{-- Tombol Aksi Atas --}}
<div class="card mb-4 border-primary">
    <div class="card-body d-flex flex-wrap gap-2 align-items-center">
        <button type="button"
                class="btn btn-success btn-kenaikan-kelas"
                data-bs-toggle="modal"
                data-bs-target="#modalKonfirmasiKenaikan"
                {{ $totalValid === 0 ? 'disabled' : '' }}>
            <i class="bi bi-check2-all me-1"></i>Kenaikan Kelas
        </button>

        <a href="{{ route('kenaikan-kelas.index') }}" class="btn btn-outline-secondary">
            <i class="bi bi-x-circle me-1"></i>Batal
        </a>

        <a href="{{ route('kenaikan-kelas.index') }}" class="btn btn-outline-primary">
            <i class="bi bi-upload me-1"></i>Unggah Ulang
        </a>

        @if($totalValid === 0)
            <span class="text-danger small ms-2"><i class="bi bi-exclamation-triangle-fill me-1"></i>Tidak ada baris valid kelas 10 — tombol Kenaikan Kelas dinonaktifkan.</span>
        @endif
    </div>
</div>

{{-- Blok per kelas tujuan --}}
@foreach($result['blok'] as $blok)
    @php
        $validBlok = collect($blok['baris'])->where('valid', true)->count();
        $errorBlok = collect($blok['baris'])->where('valid', false)->count();
    @endphp
    <div class="card mb-4 {{ !$blok['valid_header'] ? 'border-danger' : 'border-secondary' }}">
        <div class="card-header d-flex justify-content-between align-items-center
            {{ !$blok['valid_header'] ? 'bg-danger text-white' : 'bg-light' }}">
            <span class="fw-bold">
                <i class="bi bi-grid-fill me-1"></i>Kelas Tujuan: {{ $blok['kelas_tujuan'] }}
                @if(!$blok['valid_header'])
                    <span class="badge bg-white text-danger ms-1">Judul tidak valid</span>
                @endif
            </span>
            <span>
                <span class="badge bg-success">{{ $validBlok }} siswa valid</span>
                @if($errorBlok > 0)
                    <span class="badge bg-danger ms-1">{{ $errorBlok }} error</span>
                @endif
            </span>
        </div>
        <div class="card-body p-0">
            @if(empty($blok['baris']))
                <p class="text-muted m-3">Tidak ada data di blok ini.</p>
            @else
                <div class="table-responsive">
                    <table class="table table-sm table-bordered mb-0">
                        <thead class="table-light">
                            <tr>
                                <th style="width:50px">#</th>
                                <th>NIS</th>
                                <th>Nama (Excel)</th>
                                <th>Nama (Database)</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($blok['baris'] as $baris)
                                @php
                                    $rowClass = $baris['valid']
                                        ? (!empty($baris['warnings']) ? 'table-warning' : '')
                                        : 'table-danger';
                                @endphp
                                <tr class="{{ $rowClass }}">
                                    <td class="text-muted">{{ $baris['row'] }}</td>
                                    <td><code>{{ $baris['nis'] }}</code></td>
                                    <td>{{ $baris['nama_excel'] ?: '-' }}</td>
                                    <td>{{ $baris['nama_db'] ?? '-' }}</td>
                                    <td>
                                        @if($baris['valid'])
                                            @if(!empty($baris['warnings']))
                                                <span class="badge bg-warning text-dark"><i class="bi bi-exclamation-triangle me-1"></i>Peringatan</span>
                                                <ul class="mb-0 mt-1 small">
                                                    @foreach($baris['warnings'] as $w)
                                                        <li>{{ $w }}</li>
                                                    @endforeach
                                                </ul>
                                            @else
                                                <span class="badge bg-success"><i class="bi bi-check-circle me-1"></i>Valid</span>
                                            @endif
                                        @else
                                            <span class="badge bg-danger"><i class="bi bi-x-circle me-1"></i>Error</span>
                                            <ul class="mb-0 mt-1 small">
                                                @foreach($baris['errors'] as $e)
                                                    <li>{{ $e }}</li>
                                                @endforeach
                                            </ul>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
@endforeach

{{-- Siswa kelas 10 yang belum masuk blok --}}
@if(!empty($result['siswa_belum_masuk']))
    <div class="card mb-4 border-secondary">
        <div class="card-header bg-secondary text-white">
            <i class="bi bi-person-dash me-1"></i>
            <strong>INFO:</strong> {{ $jumlahKelas10Tetap }} Siswa Kelas 10 Belum Masuk Excel
            <small class="ms-2 opacity-75">(kelasnya tidak diubah — bisa diedit manual oleh Guru BK)</small>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-sm table-bordered mb-0">
                    <thead class="table-light">
                        <tr><th>NIS</th><th>Nama</th><th>Kelas Saat Ini</th></tr>
                    </thead>
                    <tbody>
                        @foreach($result['siswa_belum_masuk'] as $s)
                            <tr>
                                <td><code>{{ $s['nis'] }}</code></td>
                                <td>{{ $s['nama'] }}</td>
                                <td>{{ $s['kelas'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endif

{{-- Tombol Aksi Bawah --}}
<div class="d-flex flex-wrap gap-2 mb-4">
    <button type="button"
            class="btn btn-success btn-kenaikan-kelas"
            data-bs-toggle="modal"
            data-bs-target="#modalKonfirmasiKenaikan"
            {{ $totalValid === 0 ? 'disabled' : '' }}>
        <i class="bi bi-check2-all me-1"></i>Kenaikan Kelas
    </button>
    <a href="{{ route('kenaikan-kelas.index') }}" class="btn btn-outline-secondary">
        <i class="bi bi-x-circle me-1"></i>Batal
    </a>
    <a href="{{ route('kenaikan-kelas.index') }}" class="btn btn-outline-primary">
        <i class="bi bi-upload me-1"></i>Unggah Ulang
    </a>
</div>

{{-- Modal Konfirmasi Bootstrap --}}
<div class="modal fade" id="modalKonfirmasiKenaikan" tabindex="-1" aria-labelledby="modalKonfirmasiKenaikanLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title" id="modalKonfirmasiKenaikanLabel">
                    <i class="bi bi-shield-check me-1"></i>Konfirmasi Kenaikan Kelas
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <form id="form-kenaikan-kelas" action="{{ route('kenaikan-kelas.terapkan') }}" method="POST">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">
                <div class="modal-body">
                    <p class="mb-2">Proses kenaikan kelas akan dijalankan secara berurutan dengan rincian berikut:</p>
                    <ul class="mb-3">
                        <li><strong>{{ $jumlahKelas12AkanLulus }}</strong> siswa kelas 12 akan dinonaktifkan (Lulus).</li>
                        <li><strong>{{ $jumlahKelas11AkanNaik }}</strong> siswa kelas 11 akan naik ke kelas 12.</li>
                        <li><strong>{{ $totalValid }}</strong> siswa kelas 10 akan pindah ke kelas 11.</li>
                        <li><strong>{{ $jumlahKelas10Tetap }}</strong> siswa kelas 10 tidak berubah (belum masuk Excel).</li>
                    </ul>
                    @if($totalError > 0)
                        <div class="alert alert-warning py-2 small mb-2">
                            <i class="bi bi-exclamation-triangle-fill me-1"></i>
                            Terdapat <strong>{{ $totalError }} baris error</strong> pada file Excel yang akan dilewati.
                        </div>
                    @endif
                    <p class="mb-0 text-muted small">
                        Seluruh proses berjalan dalam satu transaksi database. Lanjutkan?
                    </p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" id="btn-submit-kenaikan" class="btn btn-success">
                        <i class="bi bi-check2-all me-1"></i>Ya, Jalankan Kenaikan Kelas
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    var form = document.getElementById('form-kenaikan-kelas');
    var submitBtn = document.getElementById('btn-submit-kenaikan');
    if (form && submitBtn) {
        form.addEventListener('submit', function () {
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>Memproses...';
            document.querySelectorAll('.btn-kenaikan-kelas').forEach(function (btn) {
                btn.disabled = true;
            });
        });
    }
});
</script>
@endpush
