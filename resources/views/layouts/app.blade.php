<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>E-BK</title>
    <link rel="icon" type="image/x-icon" href="{{ asset('img/ebk.ico') }}">

    {{-- Bootstrap 5 + Bootstrap Icons (CDN). Untuk produksi/offline, unduh dan simpan di public/vendor --}}
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/ebk.css') }}" rel="stylesheet">
    @stack('styles')
</head>
<body>

{{-- ================= HEADER ================= --}}
<header class="ebk-header">
    <div class="container-fluid px-4">
        <div class="row align-items-center g-3">
            <div class="col-lg-8 d-flex align-items-center gap-3">
                <div>
                    <h1 class="ebk-title">E-BK<br>Sistem Pengelolaan Poin Siswa</h1>
                    <p class="ebk-school">SMA Negeri 8 Kota Banjarmasin</p>
                    <p class="ebk-year">Tahun Ajaran {{ $tahunAjaranAktif['nama'] ?? '-' }}</p>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="d-flex justify-content-lg-end align-items-start gap-3">
                    <div class="ebk-userbox">
                        <div class="welcome">
                            Selamat datang,
                            @auth{{ Auth::user()->name }}@else Admin @endauth
                        </div>
                        <div>
                            Role :
                            @auth{{ Auth::user()->role ?? 'Administrator' }}@else Administrator @endauth
                        </div>
                        <div>
                            {{ $tanggalSekarang ?? now()->locale('id')->translatedFormat('l, d F Y') }}
                            | <span id="jam-live">{{ now()->format('H:i:s') }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</header>

{{-- ================= NAVBAR ================= --}}
<nav class="navbar navbar-expand-lg ebk-nav">
    <div class="container-fluid px-4">
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse"
                data-bs-target="#menuUtama" aria-controls="menuUtama" aria-expanded="false" aria-label="Buka menu">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="menuUtama">
            <ul class="navbar-nav">
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('beranda') ? 'active' : '' }}"
                       href="{{ route('beranda') }}">Beranda</a>
                </li>

                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('siswa.*') ? 'active' : '' }}"
                       href="{{ route('siswa.index') }}">Data Siswa</a>
                </li>

                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('pelanggaran.index') || request()->routeIs('pelanggaran.jenis.*') ? 'active' : '' }}"
                       href="{{ route('pelanggaran.index') }}">List Pelanggaran</a>
                </li>

                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('pelanggaran.riwayat*') ? 'active' : '' }}"
                       href="{{ route('pelanggaran.riwayat') }}">Riwayat Pelanggaran</a>
                </li>

                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('surat-peringatan.*') ? 'active' : '' }}"
                       href="{{ route('surat-peringatan.index') }}">Surat Peringatan</a>
                </li>

                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('laporan.*') ? 'active' : '' }}"
                       href="{{ route('laporan.pelanggaran') }}">Laporan</a>
                </li>

                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('kenaikan-kelas.*') ? 'active' : '' }}"
                       href="{{ route('kenaikan-kelas.index') }}">Kenaikan Kelas</a>
                </li>

                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle {{ request()->routeIs('pengaturan.*') ? 'active' : '' }}"
                       href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false"><i class="bi bi-gear-fill me-1"></i>Pengaturan</a>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item" href="{{ route('pengaturan.tahun-ajaran') }}">Tahun Ajaran</a></li>

                        <li><a class="dropdown-item" href="{{ route('pengaturan.pengguna') }}">Data Pengguna</a></li>
                    </ul>
                </li>

                @auth
                <li class="nav-item">
                    <a class="nav-link nav-link-logout" href="#"
                       onclick="event.preventDefault(); if(confirm('Apakah Anda yakin ingin logout?')) document.getElementById('form-logout').submit();">Logout</a>
                </li>
                @endauth
            </ul>
        </div>
    </div>
</nav>

@auth
<form id="form-logout" action="{{ route('logout') }}" method="POST" class="d-none">@csrf</form>
@endauth

{{-- ================= KONTEN ================= --}}
<main class="ebk-main">
    <div class="container-fluid px-4 pt-3">

        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show mt-3" role="alert">
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
            </div>
        @endif

        @if($errors->any())
            <div class="alert alert-danger alert-dismissible fade show mt-3" role="alert">
                <strong>Terjadi Kesalahan:</strong>
                <ul class="mb-0 mt-1">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
            </div>
        @endif

        @if(isset($isViewer) && $isViewer)
            <div class="alert alert-warning d-flex align-items-center gap-2 mt-2 mb-0" role="alert" style="font-size:.92rem;">
                <i class="bi bi-eye-fill"></i>
                <span><strong>Mode Read-Only:</strong> Akun Anda hanya memiliki akses untuk melihat data. Modifikasi tidak diizinkan.</span>
            </div>
        @endif

        @yield('content')
    </div>
</main>

{{-- ================= FOOTER ================= --}}
<footer class="ebk-footer">
    &copy; {{ now()->year }} Sistem Informasi Bimbingan Konseling - SMA Negeri 8 Kota Banjarmasin
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    window.exportAsWord = async function (elementId, filename) {
        var content = document.getElementById(elementId);
        if (!content) return;

        var pageStyles = Array.from(document.querySelectorAll('style'))
            .map(function (style) { return style.innerHTML; })
            .join('\n');
        var wordStyles = '@page{size:A4;margin:2cm;} body{font-family:Arial,sans-serif;color:#000;font-size:11pt;} h1,h2,h3,p{color:#000;} table{width:100%;border-collapse:collapse;margin:12px 0;} th,td{border:1px solid #777;padding:6px 8px;text-align:left;vertical-align:top;} th{background:#fff;font-weight:bold;}';
        var html = '<!DOCTYPE html><html><head><meta charset="utf-8"><style>' + wordStyles + pageStyles + '</style></head><body>' + content.innerHTML + '</body></html>';
        var csrf = document.querySelector('meta[name="csrf-token"]')?.content;

        try {
            var response = await fetch("{{ route('export.word') }}", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrf,
                    'Accept': 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
                },
                body: JSON.stringify({ html: html, filename: filename })
            });

            if (!response.ok) throw new Error('Ekspor Word gagal. Silakan coba lagi.');

            var blob = await response.blob();
            var url = URL.createObjectURL(blob);
            var link = document.createElement('a');
            link.href = url;
            link.download = filename.split('.').slice(0, -1).join('.') + '.docx';
            document.body.appendChild(link);
            link.click();
            link.remove();
            setTimeout(function () { URL.revokeObjectURL(url); }, 1000);
        } catch (error) {
            alert(error.message);
        }
    };

    // Jam berjalan di header (mengikuti jam perangkat pengguna)
    (function () {
        var el = document.getElementById('jam-live');
        if (!el) return;
        function pad(n) { return String(n).padStart(2, '0'); }
        function tick() {
            var d = new Date();
            el.textContent = pad(d.getHours()) + ':' + pad(d.getMinutes()) + ':' + pad(d.getSeconds());
        }
        tick();
        setInterval(tick, 1000);
    })();
</script>
@stack('scripts')
</body>
</html>
