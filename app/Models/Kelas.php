<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Kelas extends Model
{
    protected $table = 'kelas';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'nama',
        'tingkat',
        'status',
    ];

    public function siswa()
    {
        return $this->hasMany(Siswa::class, 'kelas', 'nama');
    }

    /**
     * Ambil semua kelas aktif pada tingkat tertentu, diurutkan secara natural
     * berdasarkan nomor di belakang tanda hubung (misal 11-2 sebelum 11-10).
     */
    public static function aktifTingkat(int $tingkat)
    {
        return static::where('tingkat', $tingkat)
            ->where('status', 'Aktif')
            ->get()
            ->sort(function ($a, $b) {
                $numA = static::ekstrakNomorKelas($a->nama);
                $numB = static::ekstrakNomorKelas($b->nama);

                if ($numA !== null && $numB !== null && $numA !== $numB) {
                    return $numA <=> $numB;
                }

                return strnatcasecmp($a->nama, $b->nama);
            })
            ->values();
    }

    private static function ekstrakNomorKelas(string $nama): ?int
    {
        if (preg_match('/-(\d+)\s*$/', trim($nama), $m)) {
            return (int) $m[1];
        }

        return null;
    }
}
