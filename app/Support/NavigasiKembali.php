<?php

namespace App\Support;

use Illuminate\Http\Request;

class NavigasiKembali
{
    /**
     * Ambil URL relatif halaman saat ini lengkap dengan query string (mis. /siswa?kelas=11-1&page=2).
     */
    public static function saatIni(?Request $request = null): string
    {
        $req = $request ?? request();
        return $req->getRequestUri();
    }

    /**
     * Ambil URL relatif halaman saat ini dengan tambahan/timpa parameter query tertentu.
     *
     * @param array<string, mixed> $tambahanQuery
     */
    public static function saatIniDenganQuery(array $tambahanQuery = [], ?Request $request = null): string
    {
        $req = $request ?? request();
        $path = '/' . ltrim($req->path(), '/');
        if ($path === '//') {
            $path = '/';
        }

        $query = array_merge($req->query(), $tambahanQuery);
        $queryString = http_build_query($query);

        return $queryString !== '' ? ($path . '?' . $queryString) : $path;
    }

    /**
     * Validasi URL kembali agar hanya menerima path internal (diawali satu '/').
     * Mencegah open redirect (menolak skema http/https, '//host', backslash, atau karakter kontrol).
     */
    public static function aman(?string $nilai, string $default): string
    {
        if ($nilai === null) {
            return $default;
        }

        $nilai = trim($nilai);
        if ($nilai === '') {
            return $default;
        }

        // Tolak karakter kontrol / newline / backslash
        if (preg_match('/[\r\n\0\\\\]/', $nilai)) {
            return $default;
        }

        // Harus diawali tepat satu '/' (bukan '//')
        if (!str_starts_with($nilai, '/') || str_starts_with($nilai, '//')) {
            return $default;
        }

        // Tolak jika mengandung skema (http:, javascript:, dll.) atau host
        if (preg_match('#^[a-zA-Z][a-zA-Z0-9+.-]*:#', $nilai)) {
            return $default;
        }

        $parsed = parse_url($nilai);
        if ($parsed === false || isset($parsed['scheme']) || isset($parsed['host'])) {
            return $default;
        }

        return $nilai;
    }

    /**
     * Ambil dan validasi parameter `kembali` dari request (query atau body form).
     */
    public static function dariRequest(?Request $request, string $default): string
    {
        $req = $request ?? request();
        $raw = $req->input('kembali') ?? $req->query('kembali');

        return static::aman(is_string($raw) ? $raw : null, $default);
    }
}
