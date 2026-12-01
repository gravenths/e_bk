@extends('layouts.app')

@section('title', 'Pratinjau Kenaikan 10 ke 11 - E-BK')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h2 class="mb-0"><i class="bi bi-eye-fill text-primary me-2"></i>Pratinjau Kenaikan 10 ke 11</h2>
    <a href="{{ route('kenaikan-kelas.index') }}" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i>Kembali
    </a>
</div>

@php
    $totalError   = 0;
    $totalValid   = 0;
    $totalWarning = 0;
    foreach ($result['blok'] as $blok) {
        foreach ($blok['baris'] as $baris) {
            if ($baris['valid']) $totalValid++;
            else $totalError++;
            if (!empty($baris['warnings'])) $totalWarning++;
        }
    }
    $adaBlokHeaderTidakValid = collect($result['blok'])->contains('valid_header', false);
@endphp

{{-- Ringkasan global --}}
<div class="row g-3 mb-4">
    <div class="col-sm-4">
        <div class="card text-center border-success">
            <div class="card-body py-2">
                <div class="fs-3 fw-bold text-success">{{ $totalValid }}</div>
                <div class="text-muted small">Baris Valid</div>
            </div>
        </div>
    </div>
    <div class="col-sm-4">
        <div class="card text-center border-danger">
            <div class="card-body py-2">
                <div class="fs-3 fw-bold text-danger">{{ $totalError }}</div>
                <div class="text-muted small">Baris Error (dilewati)</div>
            </div>
        </div>
    </div>
    <div class="col-sm-4">
        <div class="card text-center border-warning">
            <div class="card-body py-2">
                <div class="fs-3 fw-bold text-warning">{{ $totalWarning }}</div>
                <div class="text-muted small">Peringatan Nama</div>
            </div>
        </div>
    </div>
</div>

{{-- Tombol Terapkan & Batal --}}
<div class="card mb-4 border-primary">
    <div class="card-body d-flex flex-wrap gap-2 align-items-center">
        <form action="{{ route('kenaikan-kelas.terapkan') }}" method="POST"
              onsubmit="return konfirmasiTerapkan({{ $totalError }}, {{ $totalValid }})">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <button type="submit" class="btn btn-primary" {{ $totalValid === 0 ? 'disabled' : '' }}>
                <i class="bi bi-check2-all me-1"></i>Terapkan {{ $totalValid }} Baris Valid
            </button>
        </form>

        <a href="{{ route('kenaikan-kelas.index') }}" class="btn btn-outline-secondary">
            <i class="bi bi-x-circle me-1"></i>Batal
        </a>

        <a href="{{ route('kenaikan-kelas.index') }}" class="btn btn-outline-primary">
            <i class="bi bi-upload me-1"></i>Unggah Ulang
        </a>

        @if($totalValid === 0)
            <span class="text-danger small ms-2"><i class="bi bi-exclamation-triangle-fill me-1"></i>Tidak ada baris valid — tombol Terapkan dinonaktifkan.</span>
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
                <span class="badge bg-success">{{ $validBlok }} valid</span>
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
            <strong>INFO:</strong> {{ count($result['siswa_belum_masuk']) }} Siswa Kelas 10 Belum Masuk Excel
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

{{-- Tombol bawah --}}
<div class="d-flex flex-wrap gap-2 mb-4">
    <form action="{{ route('kenaikan-kelas.terapkan') }}" method="POST"
          onsubmit="return konfirmasiTerapkan({{ $totalError }}, {{ $totalValid }})">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <button type="submit" class="btn btn-primary" {{ $totalValid === 0 ? 'disabled' : '' }}>
            <i class="bi bi-check2-all me-1"></i>Terapkan {{ $totalValid }} Baris Valid
        </button>
    </form>
    <a href="{{ route('kenaikan-kelas.index') }}" class="btn btn-outline-secondary">
        <i class="bi bi-x-circle me-1"></i>Batal
    </a>
    <a href="{{ route('kenaikan-kelas.index') }}" class="btn btn-outline-primary">
        <i class="bi bi-upload me-1"></i>Unggah Ulang
    </a>
</div>

@endsection

@push('scripts')
<script>
function konfirmasiTerapkan(jumlahError, jumlahValid) {
    if (jumlahValid === 0) {
        alert('Tidak ada baris valid untuk diterapkan.');
        return false;
    }
    var pesan = jumlahValid + ' siswa akan dipindahkan ke kelas baru.';
    if (jumlahError > 0) {
        pesan += '\n\n⚠️ Terdapat ' + jumlahError + ' baris dengan error — baris ini akan DILEWATI dan tidak diubah.';
    }
    pesan += '\n\nLanjutkan?';
    return confirm(pesan);
}
</script>
@endpush
