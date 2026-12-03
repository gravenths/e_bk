<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\JenisPelanggaran;
use App\Models\RiwayatPelanggaran;
use App\Models\Siswa;
use App\Models\Kelas;
use App\Support\NavigasiKembali;
use Illuminate\Support\Facades\Auth;

class PelanggaranController extends Controller
{
    // Master Jenis Pelanggaran
    public function index(Request $request)
    {
        $query = JenisPelanggaran::query();

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where('nama', 'like', "%{$search}%");
        }

        $jenisPelanggaran = $query->orderBy('nama')->get();
        $spLimits = \App\Models\SpSetting::first() ?? (object)['sp1' => 20, 'sp2' => 40, 'sp3' => 60];

        return view('pelanggaran.index', compact('jenisPelanggaran', 'spLimits'));
    }

    public function storeJenis(Request $request)
    {
        $request->validate([
            'nama' => 'required|string|max:255',
            'poin' => 'required|integer|min:1',
        ]);

        $id = 'jp' . (JenisPelanggaran::count() + 1) . substr(time(), -3);

        JenisPelanggaran::create([
            'id' => $id,
            'nama' => $request->nama,
            'poin' => $request->poin,
        ]);

        return redirect()->route('pelanggaran.index')->with('success', 'Jenis pelanggaran berhasil ditambahkan.');
    }

    public function editJenis($id)
    {
        $jp = JenisPelanggaran::findOrFail($id);
        return view('pelanggaran.edit', compact('jp'));
    }

    public function updateJenis(Request $request, $id)
    {
        $jp = JenisPelanggaran::findOrFail($id);

        $request->validate([
            'nama' => 'required|string|max:255',
            'poin' => 'required|integer|min:1',
        ]);

        $jp->update($request->only(['nama', 'poin']));

        $kembali = NavigasiKembali::dariRequest($request, route('pelanggaran.index', [], false));

        return redirect($kembali)->with('success', 'Jenis pelanggaran berhasil diperbarui.');
    }

    public function destroyJenis(Request $request, $id)
    {
        $jp = JenisPelanggaran::findOrFail($id);
        $jp->delete();

        $kembali = NavigasiKembali::dariRequest($request, route('pelanggaran.index', [], false));

        return redirect($kembali)->with('success', 'Jenis pelanggaran berhasil dihapus.');
    }

    // Riwayat Pelanggaran
    public function riwayat(Request $request)
    {
        $query = RiwayatPelanggaran::with(['siswa', 'jenisPelanggaran']);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->whereHas('siswa', function ($q) use ($search) {
                $q->where('nama', 'like', "%{$search}%")
                  ->orWhere('nis', 'like', "%{$search}%");
            });
        }

        if ($request->filled('kelas')) {
            $query->whereHas('siswa', function ($q) use ($request) {
                $q->where('kelas', $request->kelas);
            });
        }

        if ($request->filled('pencatat')) {
            $query->where('pencatat', $request->pencatat);
        }

        if ($request->filled('start_date')) {
            $query->whereDate('tanggal', '>=', $request->start_date);
        }

        if ($request->filled('end_date')) {
            $query->whereDate('tanggal', '<=', $request->end_date);
        }

        $urutan = $request->input('urutkan') === 'terlama' ? 'asc' : 'desc';

        $showAll = $request->input('per_page') === 'all';
        $query->orderBy('tanggal', $urutan)->orderBy('created_at', $urutan);
        $riwayat = $showAll
            ? $query->get()
            : $query->paginate(15)->withQueryString();
        $kelases  = Kelas::where('status', 'Aktif')->orderBy('nama')->get();

        // Data untuk form catat pelanggaran baru (inline di halaman yang sama)
        $kelasList = $kelases; // reuse variabel yang sama
        $jenisList = JenisPelanggaran::orderBy('nama')->get();

        return view('pelanggaran.riwayat', compact('riwayat', 'kelases', 'kelasList', 'jenisList', 'showAll'));
    }

    // Form Catat Pelanggaran (halaman tersendiri)
    public function tambah(Request $request)
    {
        $kelasList   = Kelas::where('status', 'Aktif')->orderBy('nama')->get();
        $jenisList   = JenisPelanggaran::orderBy('nama')->get();
        $initKelas   = $request->query('kelas', '');
        $initSiswaId = $request->query('siswa_id', '');
        $initTanggal = $request->query('tanggal', date('Y-m-d'));

        return view('pelanggaran.tambah', compact('kelasList', 'jenisList', 'initKelas', 'initSiswaId', 'initTanggal'));
    }

    // API: ambil siswa aktif berdasarkan kelas (untuk dropdown dinamis)
    public function siswaByKelas(Request $request)
    {
        $kelas = $request->get('kelas');
        $siswa = Siswa::where('status', 'Aktif')
                      ->where('kelas', $kelas)
                      ->orderBy('nama')
                      ->get(['id', 'nama', 'nis']);

        return response()->json($siswa);
    }

    public function storeRiwayat(Request $request)
    {
        $request->validate([
            'tanggal' => 'required|date',
            'siswa_id' => 'required|exists:siswa,id',
            'pelanggaran_id' => 'required|exists:jenis_pelanggaran,id',
            'keterangan' => 'nullable|string',
        ]);

        $id = 'r' . (RiwayatPelanggaran::count() + 1) . substr(time(), -3);
        $pencatat = Auth::check() ? Auth::user()->role : 'Guru BK';

        RiwayatPelanggaran::create([
            'id' => $id,
            'tanggal' => $request->tanggal,
            'siswa_id' => $request->siswa_id,
            'pelanggaran_id' => $request->pelanggaran_id,
            'keterangan' => $request->keterangan ?? '-',
            'pencatat' => $pencatat,
        ]);

        $success = 'Catatan pelanggaran siswa berhasil disimpan.';

        if ($request->input('redirect_tambah') === '1') {
            return redirect()
                ->route('pelanggaran.tambah', [
                    'kelas'   => $request->kelas,
                    'tanggal' => $request->tanggal,
                ])
                ->with('success', $success);
        }

        return redirect()->route('pelanggaran.riwayat')->with('success', $success);
    }

    public function destroyRiwayat(Request $request, $id)
    {
        $riwayat = RiwayatPelanggaran::findOrFail($id);
        $riwayat->delete();

        $kembali = NavigasiKembali::dariRequest($request, route('pelanggaran.riwayat', [], false));

        return redirect($kembali)->with('success', 'Riwayat pelanggaran berhasil dihapus.');
    }
}
