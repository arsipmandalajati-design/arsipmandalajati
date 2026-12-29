<?php

namespace App\Http\Controllers;

use App\Models\Arsip;
use App\Models\KodeArsip;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ArsipController extends Controller
{
    public function index(Request $request)
    {
        $query = Arsip::scopedByUnit();

        if ($request->filled('nomor_registrasi')) {
            $query->where(
                'nomor_registrasi',
                'LIKE',
                '%' . $request->nomor_registrasi . '%'
            );
        }

        if ($request->filled('nama_arsip')) {
            $query->where(
                'nama_arsip',
                'LIKE',
                '%' . $request->nama_arsip . '%'
            );
        }

        $arsip = $query->latest()->paginate(10);

        return view('arsip.index', compact('arsip'));
    }

    public function create()
    {
        $kodearsip = KodeArsip::all();

        return view('arsip.create', compact('kodearsip'));
    }

    public function edit($id)
    {
        $arsip = Arsip::scopedByUnit()->findOrFail($id);

        return view('arsip.edit', compact('arsip'));
    }

    /*
    |--------------------------------------------------------------------------
    | Generate Nomor Registrasi
    |--------------------------------------------------------------------------
    */

    public function getNomorRegistrasi($id)
    {
        $kodeArsip = KodeArsip::find($id);

        if (!$kodeArsip) {
            return response()->json([
                'nomor_registrasi' => ''
            ]);
        }

        $count = Arsip::scopedByUnit()
            ->where('kode_arsip', $kodeArsip->kode)
            ->count() + 1;

        $nomorUrut = sprintf('%03d', $count);
        $tahun = date('Y');
        $nomorRegistrasi = $kodeArsip->kode . ' / ' . $nomorUrut . ' / ' . $tahun;

        return response()->json([
            'nomor_registrasi' => $nomorRegistrasi
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Simpan Arsip
    |--------------------------------------------------------------------------
    */

    public function store(Request $request)
    {
        $user = $request->user();

        $validated = $request->validate([
            'kode_arsip'       => 'required',
            'nomor_registrasi' => 'required',
            'nama_arsip'       => 'required',
            'tanggal_arsip'    => 'required|date',
            'retensi_tahun'    => 'required|integer',
            'unit_kerja_id'    => (int) $user->role_id === 1
                ? 'nullable|exists:unit_kerja,id'
                : 'nullable',
            'file_arsip'       => 'required|file|mimes:pdf,jpg,jpeg,png|max:2048',
        ]);

        // Admin (1) boleh pilih unit dari form; role lain dikunci ke unit kerjanya
        $unitKerjaId = (int) $user->role_id === 1
            ? ($validated['unit_kerja_id'] ?? $user->unit_kerja_id)
            : $user->unit_kerja_id;

        if (empty($unitKerjaId)) {
            return back()
                ->withErrors([
                    'unit_kerja_id' => 'Unit kerja akun belum diatur. Hubungi Admin IT.',
                ])
                ->withInput();
        }

        $kode = KodeArsip::findOrFail($request->kode_arsip);

        $file = $request
            ->file('file_arsip')
            ->store('arsip', 'public');

        $retensi = (int) $request->retensi_tahun;

        $tanggalKadaluarsa = Carbon::parse($request->tanggal_arsip)
            ->addYears($retensi);

        Arsip::create([
            'unit_kerja_id'      => $unitKerjaId,
            'kode_arsip'         => $kode->kode,
            'nomor_registrasi'   => $request->nomor_registrasi,
            'nama_arsip'         => $request->nama_arsip,
            'tanggal_arsip'      => $request->tanggal_arsip,
            'retensi_tahun'      => $retensi,
            'tanggal_kadaluarsa' => $tanggalKadaluarsa->format('Y-m-d'),
            'file_arsip'         => $file,
        ]);

        return redirect()
            ->route('arsip.index')
            ->with('success', 'Data arsip berhasil ditambahkan.');
    }

    /*
    |--------------------------------------------------------------------------
    | Update Arsip
    |--------------------------------------------------------------------------
    */

    public function update(Request $request, $id)
    {
        $user = $request->user();
        $arsip = Arsip::scopedByUnit()->findOrFail($id);

        $validated = $request->validate([
            'kode_arsip'    => 'required|string|max:255',
            'nama_arsip'    => 'required|string',
            'retensi_tahun' => 'required|integer',
            'unit_kerja_id' => (int) $user->role_id === 1
                ? 'nullable|exists:unit_kerja,id'
                : 'nullable',
            'file_arsip'    => 'nullable|file|mimes:pdf,doc,docx,jpg,png|max:2048',
        ]);

        if ($request->hasFile('file_arsip')) {
            if ($arsip->file_arsip && Storage::disk('public')->exists($arsip->file_arsip)) {
                Storage::disk('public')->delete($arsip->file_arsip);
            }

            $filePath = $request->file('file_arsip')->store('arsip', 'public');
            $arsip->file_arsip = $filePath;
        }

        // Hanya Admin (1) yang boleh memindahkan unit kerja saat update
        if ((int) $user->role_id === 1 && !empty($validated['unit_kerja_id'])) {
            $arsip->unit_kerja_id = $validated['unit_kerja_id'];
        }

        $arsip->kode_arsip = $validated['kode_arsip'];
        $arsip->nama_arsip = $validated['nama_arsip'];
        $arsip->retensi_tahun = (int) $validated['retensi_tahun'];
        $arsip->save();

        return redirect()
            ->route('arsip.index')
            ->with('success', 'Data arsip berhasil diperbarui!');
    }

    /*
    |--------------------------------------------------------------------------
    | Hapus Arsip
    |--------------------------------------------------------------------------
    */

    public function destroy(Request $request, $id)
    {
        $arsip = Arsip::scopedByUnit()->findOrFail($id);

        if ($arsip->file_arsip && Storage::disk('public')->exists($arsip->file_arsip)) {
            Storage::disk('public')->delete($arsip->file_arsip);
        }

        $arsip->delete();

        return redirect()
            ->route('arsip.index')
            ->with('success', 'Data arsip berhasil dihapus.');
    }

    public function print(Request $request)
    {
        $arsip = Arsip::scopedByUnit()->latest()->get();

        return view('arsip.print', compact('arsip'));
    }
}