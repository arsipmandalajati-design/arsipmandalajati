<?php

namespace App\Http\Controllers;

use App\Models\SuratKeluar;
use App\Models\KodeArsip;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Auth;

class SuratKeluarController extends Controller
{
    private function authorizeUnitAccess(SuratKeluar $suratKeluar): void
    {
        $user = Auth::user();
        if (! $user) {
            abort(403);
        }

        // Admin (1) & Camat (2) boleh akses lintas unit
        if (in_array((int) $user->role_id, [1, 2], true)) {
            return;
        }

        if (empty($user->unit_kerja_id) || (int) $suratKeluar->unit_kerja_id !== (int) $user->unit_kerja_id) {
            abort(403, 'Anda tidak berhak mengakses data unit kerja lain.');
        }
    }

    public function index(Request $request)
    {
        $query = SuratKeluar::with('kodearsip')->scopedByUnit();

        if ($request->filled('keyword')) {
            $keyword = $request->keyword;
            $query->where(function ($q) use ($keyword) {
                $q->where('nomor_surat', 'like', "%{$keyword}%")
                  ->orWhere('tujuan', 'like', "%{$keyword}%")
                  ->orWhere('perihal', 'like', "%{$keyword}%")
                  ->orWhere('judul', 'like', "%{$keyword}%");
            });
        }

        if ($request->filled('tanggal_awal') && $request->filled('tanggal_akhir')) {
            $query->whereBetween('tanggal_surat', [$request->tanggal_awal, $request->tanggal_akhir]);
        }

        $suratKeluars = $query->latest('tanggal_surat')->paginate(10)->withQueryString();

        return view('suratkeluar.index', compact('suratKeluars'));
    }

    public function create()
    {
        $kodearsip = KodeArsip::all();

        return view('suratkeluar.create', compact('kodearsip'));
    }

    public function store(Request $request)
    {
        $user = Auth::user();
        if (! $user) {
            abort(403);
        }

        $validated = $request->validate([
            'nomor_surat'   => 'required|string|max:255|unique:surat_keluars,nomor_surat',
            'tanggal_surat' => 'required|date',
            'tujuan'        => 'required|string|max:255',
            'judul'         => 'nullable|string|max:255',
            'perihal'       => 'nullable|string',
            'kode_arsip_id' => 'nullable|exists:kode_arsips,id',
            'unit_kerja_id' => 'nullable|exists:unit_kerja,id',
            'file_surat'    => 'nullable|file|mimes:pdf|max:5120',
        ]);

        // Admin (1) boleh pilih unit_kerja_id dari form; role lain dipaksa ke unit sendiri
        $unitKerjaId = (int) $user->role_id === 1
            ? ($validated['unit_kerja_id'] ?? $user->unit_kerja_id)
            : $user->unit_kerja_id;

        if (empty($unitKerjaId)) {
            return back()
                ->withErrors(['unit_kerja_id' => 'Unit kerja akun belum diatur. Hubungi Admin IT.'])
                ->withInput();
        }

        $filePath = null;
        if ($request->hasFile('file_surat')) {
            $filePath = $request->file('file_surat')->store('surat_keluar', 'public');
        }

        SuratKeluar::create([
            'unit_kerja_id' => $unitKerjaId,
            'user_id'       => $user->id,
            'kode_arsip_id' => $validated['kode_arsip_id'] ?? null,
            'nomor_surat'   => $validated['nomor_surat'],
            'tanggal_surat' => $validated['tanggal_surat'],
            'tujuan'        => $validated['tujuan'],
            'judul'         => $validated['judul'] ?? null,
            'perihal'       => $validated['perihal'] ?? null,
            'disposisi'     => '-',
            'file_surat'    => $filePath,
        ]);

        return redirect()->route('suratkeluar.index')->with('success', 'Data surat keluar berhasil ditambahkan!');
    }

    public function edit($id)
    {
        $suratKeluar = SuratKeluar::findOrFail($id);
        $this->authorizeUnitAccess($suratKeluar);

        $kodearsip = KodeArsip::all();
        return view('suratkeluar.edit', compact('suratKeluar', 'kodearsip'));
    }

    public function update(Request $request, $id)
    {
        $suratKeluar = SuratKeluar::findOrFail($id);
        $this->authorizeUnitAccess($suratKeluar);

        $user = Auth::user();

        $validated = $request->validate([
            'nomor_surat'   => 'required|string|max:255|unique:surat_keluars,nomor_surat,' . $id,
            'tanggal_surat' => 'required|date',
            'tujuan'        => 'required|string|max:255',
            'judul'         => 'nullable|string|max:255',
            'perihal'       => 'nullable|string',
            'kode_arsip_id' => 'nullable|exists:kode_arsips,id',
            'unit_kerja_id' => 'nullable|exists:unit_kerja,id',
            'file_surat'    => 'nullable|file|mimes:pdf,doc,docx,jpg,jpeg,png|max:5120',
        ], [
            'file_surat.max' => 'Ukuran berkas file surat tidak boleh lebih dari 5 Megabytes (5MB).',
        ]);

        $unitKerjaId = (int) $user->role_id === 1
            ? ($validated['unit_kerja_id'] ?? $suratKeluar->unit_kerja_id ?? $user->unit_kerja_id)
            : ($suratKeluar->unit_kerja_id ?? $user->unit_kerja_id);

        $filePath = $suratKeluar->file_surat;

        if ($request->hasFile('file_surat')) {
            if ($suratKeluar->file_surat && Storage::disk('public')->exists($suratKeluar->file_surat)) {
                Storage::disk('public')->delete($suratKeluar->file_surat);
            }
            $filePath = $request->file('file_surat')->store('surat_keluar', 'public');
        }

        $suratKeluar->update([
            'unit_kerja_id' => $unitKerjaId,
            'user_id'       => $suratKeluar->user_id ?? $user->id,
            'kode_arsip_id' => $validated['kode_arsip_id'] ?? null,
            'nomor_surat'   => $validated['nomor_surat'],
            'tanggal_surat' => $validated['tanggal_surat'],
            'tujuan'        => $validated['tujuan'],
            'judul'         => $validated['judul'] ?? null,
            'perihal'       => $validated['perihal'] ?? null,
            'disposisi'     => $suratKeluar->disposisi ?? '-',
            'file_surat'    => $filePath,
        ]);

        return redirect()->route('suratkeluar.index')->with('success', 'Data surat keluar berhasil diperbarui!');
    }

    public function destroy($id)
    {
        $suratKeluar = SuratKeluar::findOrFail($id);
        $this->authorizeUnitAccess($suratKeluar);

        if ($suratKeluar->file_surat && Storage::disk('public')->exists($suratKeluar->file_surat)) {
            Storage::disk('public')->delete($suratKeluar->file_surat);
        }

        $suratKeluar->delete();

        return redirect()->route('suratkeluar.index')->with('success', 'Data surat keluar berhasil dihapus!');
    }

    public function getNomorRegistrasi($id)
    {
        $kodeArsip = KodeArsip::find($id);

        if (!$kodeArsip) {
            return response()->json(['nomor_registrasi' => 'Kode tidak ditemukan'], 404);
        }

        $jumlahData = SuratKeluar::count();
        $nomorUrut = $jumlahData + 1;

        $formatNomorUrut = str_pad($nomorUrut, 3, '0', STR_PAD_LEFT);

        $bulanRomawi = $this->getBulanRomawi(date('n'));
        $tahun = date('Y');

        $nomorRegistrasiReal = "{$formatNomorUrut}/{$kodeArsip->kode}/{$bulanRomawi}/{$tahun}";

        return response()->json([
            'nomor_registrasi' => $nomorRegistrasiReal
        ]);
    }

    private function getBulanRomawi($bulan)
    {
        $romawi = ['', 'I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];
        return $romawi[$bulan] ?? '';
    }

    public function disposisi($id)
    {
        $suratKeluar = SuratKeluar::findOrFail($id);
        $this->authorizeUnitAccess($suratKeluar);

        $users = User::all();

        return view('suratkeluar.disposisi', compact('suratKeluar', 'users'));
    }

    public function storeDisposisi(Request $request, $id)
    {
        $suratKeluar = SuratKeluar::findOrFail($id);
        $this->authorizeUnitAccess($suratKeluar);

        $request->validate([
            'user_disposisi_id' => 'required|exists:users,id',
            'catatan_admin'     => 'required|string',
        ]);

        $suratKeluar->update([
            'user_disposisi_id' => $request->user_disposisi_id,
            'catatan_admin'     => $request->catatan_admin,
            'status'            => 'Sudah Disposisi',
        ]);

        return redirect()->route('suratkeluar.index')->with('success', 'Disposisi surat keluar berhasil dikirim!');
    }

    public function show($id)
    {
        $suratkeluar = SuratKeluar::with('kodearsip')->findOrFail($id);
        $this->authorizeUnitAccess($suratkeluar);

        return view('suratkeluar.show', compact('suratkeluar'));
    }
}