@extends('layouts.app')

@section('title', 'Surat Peringatan - E-BK')

@section('content')
<h2>Surat Peringatan</h2>

<div class="card" style="margin-top:15px;">
    <form method="GET" action="{{ route('surat-peringatan.index') }}">
        <div class="row g-2 align-items-end">
            <div class="col-12 col-md-6">
                <label for="searchSiswaSp" class="form-label">Cari siswa</label>
                <input id="searchSiswaSp" type="text" name="search" value="{{ request('search') }}" placeholder="Cari NIS atau nama siswa..." class="form-control">
            </div>
            <div class="col-12 col-md-3">
                <label for="filterJenisSp" class="form-label">Jenis SP</label>
                <select id="filterJenisSp" name="jenis_sp" class="form-select">
                    <option value="">Semua Jenis SP</option>
                    <option value="SP 1" {{ request('jenis_sp') == 'SP 1' ? 'selected' : '' }}>SP 1</option>
                    <option value="SP 2" {{ request('jenis_sp') == 'SP 2' ? 'selected' : '' }}>SP 2</option>
                    <option value="SP 3" {{ request('jenis_sp') == 'SP 3' ? 'selected' : '' }}>SP 3</option>
                </select>
            </div>
            <div class="col-12 col-md-3 d-flex gap-2">
                <button type="submit" class="btn" style="min-height:44px; white-space:nowrap;">Cari</button>
                <a href="{{ route('surat-peringatan.index') }}" class="btn" style="min-height:44px; white-space:nowrap; display:inline-flex; align-items:center;">Hapus filter</a>
            </div>
        </div>
    </form>
</div>

<div class="table-responsive">
    <table>
        <thead>
            <tr>
                <th class="d-none d-md-table-cell">NIS</th>
                <th>Nama Siswa</th>
                <th>Kelas</th>
                <th>Total Poin</th>
                <th>Status Kelayakan</th>
                <th>Aksi</th>
                <th>Chat Wali Siswa</th>
            </tr>
        </thead>
        <tbody>
            @php $kembaliUrl = \App\Support\NavigasiKembali::saatIni(); @endphp
            @forelse($daftarKandidat as $k)
            <tr>
                <td class="d-none d-md-table-cell">{{ $k->siswa->nis }}</td>
                <td><a href="{{ route('siswa.show', ['id' => $k->siswa->id, 'kembali' => $kembaliUrl]) }}"><strong>{{ $k->siswa->nama }}</strong></a></td>
                <td>{{ $k->siswa->kelas }}</td>
                <td style="color:#cc0000; font-weight:bold;">{{ $k->total_poin }} Poin</td>
                <td>
                    @if($k->jenis_sp === 'SP 3') <span class="badge badge-sp3">SP 3</span>
                    @elseif($k->jenis_sp === 'SP 2') <span class="badge badge-sp2">SP 2</span>
                    @elseif($k->jenis_sp === 'SP 1') <span class="badge badge-sp1">SP 1</span>
                    @endif
                </td>
                <td>
                    <a href="{{ route('surat-peringatan.cetak-kandidat', ['siswaId' => $k->siswa->id, 'jenis_sp' => $k->jenis_sp, 'kembali' => $kembaliUrl]) }}" target="_blank" rel="noopener" class="btn btn-primary" style="min-height:44px;">
                        Cetak Surat
                    </a>
                </td>
                <td>
                    @php
                        $pesanSp = 'Assalamu\'alaikum Bapak/Ibu ' . ($k->siswa->nama_wali ?: 'Wali') . ', kami dari SMA Negeri 8 Banjarmasin ingin memberitahukan bahwa putra/putri Anda, ' . $k->siswa->nama . ' (Kelas ' . $k->siswa->kelas . '), telah mencapai ' . $k->total_poin . ' poin pelanggaran dan memenuhi syarat ' . $k->jenis_sp . '. Mohon segera menghubungi Guru BK SMA Negeri 8 Banjarmasin. Terima kasih.';
                    @endphp
                    @if($k->siswa->noWaInternasional())
                        <a href="{{ $k->siswa->waLink($pesanSp) }}" target="_blank" rel="noopener" class="btn btn-success btn-sm" style="min-height:44px;">
                            <i class="bi bi-whatsapp"></i> Chat WA
                        </a>
                    @else
                        <button class="btn btn-secondary btn-sm" style="min-height:44px;" disabled title="Nomor wali belum diisi">
                            <i class="bi bi-whatsapp"></i> Chat WA
                        </button>
                    @endif
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="7" style="text-align:center;">Tidak ada siswa yang memenuhi filter dan batas SP saat ini.</td>
            </tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
