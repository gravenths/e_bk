@extends('layouts.app')

@section('title', 'Pratinjau - Masukkan siswa-siswa baru kelas 10 - E-BK')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h2 class="mb-0"><i class="bi bi-eye-fill text-primary me-2"></i>Pratinjau: Masukkan siswa-siswa baru kelas 10</h2>
    <a href="{{ route('siswa.baru.index') }}" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i>Kembali
    </a>
</div>

@php
    $totalValid   = 0;
    $totalError   = 0;
    $totalWarning = 0;

    foreach ($result['baris'] as $b) {
        if ($b['valid']) {
            $totalValid++;
        } else {
            $totalError++;
        }
        if (!empty($b['warnings'])) {
            $totalWarning++;
        }
    }
@endphp

{{-- Ringkasan global --}}
<div class="row g-3 mb-4">
    <div class="col-sm-4">
        <div class="card text-center border-success">
            <div class="card-body py-2">
                <div class="fs-3 fw-bold text-success">{{ $totalValid }}</div>
                <div class="text-muted small">Baris Valid (siap disimpan)</div>
            </div>
        </div>
    </div>
    <div class="col-sm-4">
        <div class="card text-center border-danger">
            <div class="card-body py-2">
                <div class="fs-3 fw-bold text-danger">{{ $totalError }}</div>
                <div class="text-muted small">Baris Error (tidak disimpan)</div>
            </div>
        </div>
    </div>
    <div class="col-sm-4">
        <div class="card text-center border-warning">
            <div class="card-body py-2">
                <div class="fs-3 fw-bold text-warning">{{ $totalWarning }}</div>
                <div class="text-muted small">Peringatan (tetap disimpan)</div>
            </div>
        </div>
    </div>
</div>

{{-- Rincian per kelas --}}
@if(!empty($result['per_kelas_valid']))
    <div class="card mb-4 border-primary">
        <div class="card-body py-2">
            <strong class="small me-2">Jumlah siswa valid per kelas:</strong>
            @foreach($result['per_kelas_valid'] as $kls => $jml)
                <span class="badge bg-primary-subtle text-primary-emphasis border border-primary-subtle me-1">
                    {{ $kls }}: {{ $jml }} siswa
                </span>
            @endforeach
        </div>
    </div>
@endif

{{-- Tombol aksi atas --}}
<div class="card mb-4 border-primary">
    <div class="card-body d-flex flex-wrap gap-2 align-items-center">
        <form id="form-simpan-siswa-baru" action="{{ route('siswa.baru.simpan') }}" method="POST"
              onsubmit="return konfirmasiSimpan({{ $totalError }}, {{ $totalValid }})">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <button type="submit" class="btn btn-success btn-simpan-siswa-baru" {{ $totalValid === 0 ? 'disabled' : '' }}>
                <i class="bi bi-check2-circle me-1"></i>Simpan {{ $totalValid }} Siswa Valid
            </button>
        </form>

        <a href="{{ route('siswa.baru.index') }}" class="btn btn-outline-secondary">
            <i class="bi bi-x-circle me-1"></i>Batal
        </a>

        @if($totalValid === 0)
            <span class="text-danger small ms-2">
                <i class="bi bi-exclamation-triangle-fill me-1"></i>Tidak ada baris valid untuk disimpan.
            </span>
        @endif
    </div>
</div>

{{-- Tabel pratinjau --}}
<div class="card mb-4 shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-sm table-bordered mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="width:50px">Baris</th>
                        <th>NIS</th>
                        <th>Nama</th>
                        <th>Kelas</th>
                        <th>JK</th>
                        <th>Nama Wali</th>
                        <th>No WA Wali</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($result['baris'] as $b)
                        @php
                            $rowClass = $b['valid']
                                ? (!empty($b['warnings']) ? 'table-warning' : '')
                                : 'table-danger';
                        @endphp
                        <tr class="{{ $rowClass }}">
                            <td class="text-muted">{{ $b['row'] }}</td>
                            <td><code>{{ $b['nis'] ?: '-' }}</code></td>
                            <td>{{ $b['nama'] ?: '-' }}</td>
                            <td>{{ $b['kelas'] ?: '-' }}</td>
                            <td>{{ $b['jk'] ?: '-' }}</td>
                            <td>{{ $b['nama_wali'] ?? '-' }}</td>
                            <td>{{ $b['no_wa_wali'] ?? '-' }}</td>
                            <td>
                                @if($b['valid'])
                                    @if(!empty($b['warnings']))
                                        <span class="badge bg-warning text-dark">
                                            <i class="bi bi-exclamation-triangle me-1"></i>Peringatan
                                        </span>
                                        <ul class="mb-0 mt-1 small">
                                            @foreach($b['warnings'] as $w)
                                                <li>{{ $w }}</li>
                                            @endforeach
                                        </ul>
                                    @else
                                        <span class="badge bg-success">
                                            <i class="bi bi-check-circle me-1"></i>Valid
                                        </span>
                                    @endif
                                @else
                                    <span class="badge bg-danger">
                                        <i class="bi bi-x-circle me-1"></i>Error
                                    </span>
                                    <ul class="mb-0 mt-1 small">
                                        @foreach($b['errors'] as $e)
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
    </div>
</div>

{{-- Tombol aksi bawah --}}
<div class="d-flex flex-wrap gap-2 mb-4">
    <button type="submit" form="form-simpan-siswa-baru" class="btn btn-success btn-simpan-siswa-baru" {{ $totalValid === 0 ? 'disabled' : '' }}>
        <i class="bi bi-check2-circle me-1"></i>Simpan {{ $totalValid }} Siswa Valid
    </button>
    <a href="{{ route('siswa.baru.index') }}" class="btn btn-outline-secondary">
        <i class="bi bi-x-circle me-1"></i>Batal
    </a>
</div>
@endsection

@push('scripts')
<script>
function konfirmasiSimpan(jumlahError, jumlahValid) {
    if (jumlahValid === 0) {
        alert('Tidak ada baris valid untuk disimpan.');
        return false;
    }

    var pesan = jumlahValid + ' siswa baru kelas 10 akan disimpan ke database.';
    if (jumlahError > 0) {
        pesan += '\n\nTerdapat ' + jumlahError + ' baris error — baris tersebut akan DILEWATI dan tidak disimpan.';
    }
    pesan += '\n\nLanjutkan?';

    if (!confirm(pesan)) {
        return false;
    }

    document.querySelectorAll('.btn-simpan-siswa-baru').forEach(function (btn) {
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>Menyimpan...';
    });

    return true;
}
</script>
@endpush
