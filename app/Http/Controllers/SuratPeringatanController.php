<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Siswa;
use App\Models\SuratPeringatan;
use App\Models\SpSetting;
use App\Services\SuratPeringatanDocxExporter;

class SuratPeringatanController extends Controller
{
    // Siswa Memenuhi Batas SP
    public function index(Request $request)
    {
        $spLimits = SpSetting::first() ?? (object)['sp1' => 20, 'sp2' => 40, 'sp3' => 60];

        $siswaAktif = Siswa::where('status', 'Aktif')
            ->with('riwayatPelanggaran.jenisPelanggaran')
            ->get();

        $daftarKandidat = [];

        foreach ($siswaAktif as $s) {
            $poin = $s->total_poin;
            if ($poin >= $spLimits->sp1) {
                // Determine highest eligible SP status
                $statusSP = 'SP 1';
                if ($poin >= $spLimits->sp3) {
                    $statusSP = 'SP 3';
                } elseif ($poin >= $spLimits->sp2) {
                    $statusSP = 'SP 2';
                }

                $daftarKandidat[] = (object) [
                    'siswa' => $s,
                    'total_poin' => $poin,
                    'jenis_sp' => $statusSP,
                ];
            }
        }

        if ($request->filled('search')) {
            $search = trim($request->input('search'));
            $daftarKandidat = array_filter($daftarKandidat, function ($k) use ($search) {
                return stripos($k->siswa->nama, $search) !== false
                    || stripos($k->siswa->nis, $search) !== false;
            });
        }

        if ($request->filled('jenis_sp')) {
            $daftarKandidat = array_filter($daftarKandidat, function ($k) use ($request) {
                return $k->jenis_sp === $request->input('jenis_sp');
            });
        }

        return view('surat-peringatan.index', compact('daftarKandidat', 'spLimits'));
    }

    // Terbitkan SP
    public function store(Request $request)
    {
        $request->validate([
            'siswa_id' => 'required|exists:siswa,id',
            'jenis_sp' => 'required|in:SP 1,SP 2,SP 3',
            'tanggal' => 'required|date',
            'nomor_surat' => 'nullable|string',
        ]);

        $count = SuratPeringatan::count() + 1;
        $nomorSurat = $request->nomor_surat ?: ('421/' . str_pad($count, 3, '0', STR_PAD_LEFT));
        $id = 'sp' . $count . substr(time(), -3);

        SuratPeringatan::create([
            'id' => $id,
            'tanggal' => $request->tanggal,
            'siswa_id' => $request->siswa_id,
            'jenis_sp' => $request->jenis_sp,
            'nomor_surat' => $nomorSurat,
        ]);

        return redirect()->route('surat-peringatan.riwayat')->with('success', "Surat Peringatan {$request->jenis_sp} berhasil diterbitkan.");
    }

    // Riwayat Surat Peringatan
    public function riwayat(Request $request)
    {
        $query = SuratPeringatan::with(['siswa']);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->whereHas('siswa', function ($q) use ($search) {
                $q->where('nama', 'like', "%{$search}%")
                  ->orWhere('nis', 'like', "%{$search}%");
            })->orWhere('nomor_surat', 'like', "%{$search}%");
        }

        if ($request->filled('jenis_sp')) {
            $query->where('jenis_sp', $request->jenis_sp);
        }

        $suratList = $query->orderBy('tanggal', 'desc')->paginate(15);

        return view('surat-peringatan.riwayat', compact('suratList'));
    }

    // Cetak surat langsung dari kelayakan poin tanpa menyimpan penerbitan baru
    public function cetakKandidat(Request $request, $siswaId)
    {
        $siswa = Siswa::with('riwayatPelanggaran.jenisPelanggaran')->findOrFail($siswaId);
        $spLimits = SpSetting::first() ?? (object)['sp1' => 20, 'sp2' => 40, 'sp3' => 60];
        $poin = $siswa->total_poin;

        if ($poin >= $spLimits->sp3) {
            $jenisSp = 'SP 3';
        } elseif ($poin >= $spLimits->sp2) {
            $jenisSp = 'SP 2';
        } elseif ($poin >= $spLimits->sp1) {
            $jenisSp = 'SP 1';
        } else {
            abort(404);
        }

        abort_unless($request->query('jenis_sp') === $jenisSp, 404);

        $surat = new SuratPeringatan([
            'tanggal' => now()->toDateString(),
            'siswa_id' => $siswa->id,
            'jenis_sp' => $jenisSp,
            'nomor_surat' => '-',
        ]);
        $surat->setRelation('siswa', $siswa);

        if ($request->query('format') === 'docx') {
            $exported = (new SuratPeringatanDocxExporter())->generate($surat);
            return response()->download($exported['path'], $exported['filename'], [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            ])->deleteFileAfterSend(true);
        }

        return view('surat-peringatan.cetak', compact('surat', 'spLimits'));
    }

    // Cetak Surat SP yang sudah diterbitkan
    public function cetak(Request $request, $id)
    {
        $surat = SuratPeringatan::with(['siswa.riwayatPelanggaran.jenisPelanggaran'])->findOrFail($id);
        $spLimits = SpSetting::first() ?? (object)['sp1' => 20, 'sp2' => 40, 'sp3' => 60];

        if ($request->query('format') === 'docx') {
            $exported = (new SuratPeringatanDocxExporter())->generate($surat);
            return response()->download($exported['path'], $exported['filename'], [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            ])->deleteFileAfterSend(true);
        }

        return view('surat-peringatan.cetak', compact('surat', 'spLimits'));
    }
}
