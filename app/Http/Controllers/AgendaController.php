<?php

namespace App\Http\Controllers;

use App\Models\Agenda;
use App\Models\Notification;
use App\Models\SuratMasuk;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AgendaController extends Controller
{
    private function isGlobalRole(User $user): bool
    {
        return in_array((int) $user->role_id, [1, 2], true);
    }

    private function isUnitScopedRole(User $user): bool
    {
        return in_array((int) $user->role_id, [3, 4], true);
    }

    private function authorizeUnitAccess(Agenda $agenda): void
    {
        $user = Auth::user();

        if (! $user) {
            abort(403);
        }

        if ($this->isGlobalRole($user)) {
            return;
        }

        if ($this->isUnitScopedRole($user)) {
            if (empty($user->unit_kerja_id) || (int) $agenda->unit_kerja_id !== (int) $user->unit_kerja_id) {
                abort(403);
            }
            return;
        }

        if ((int) $agenda->user_id !== (int) $user->id) {
            abort(403);
        }
    }

    private function notifyAdmins(string $judul, string $pesan, ?int $referenceId = null): void
    {
        $admins = User::where('role_id', 1)->get();

        foreach ($admins as $admin) {
            Notification::create([
                'user_id'      => $admin->id,
                'judul'        => $judul,
                'pesan'        => $pesan,
                'jenis'        => 'agenda',
                'reference_id' => $referenceId,
                'is_read'      => 0,
            ]);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | DATA AGENDA
    |--------------------------------------------------------------------------
    */

    public function index(Request $request)
    {
        $user = Auth::user();

        $agendaQuery = Agenda::scopedByUnit()
            ->with(['suratMasuk', 'user']);

        if ($request->filled('nama_kegiatan')) {
            $agendaQuery->where('nama_kegiatan', 'LIKE', '%' . $request->nama_kegiatan . '%');
        }

        if ($request->filled('status')) {
            $agendaQuery->where('status', $request->status);
        }

        if ($request->filled('tanggal_awal')) {
            $agendaQuery->whereDate('tanggal', '>=', $request->tanggal_awal);
        }

        if ($request->filled('tanggal_akhir')) {
            $agendaQuery->whereDate('tanggal', '<=', $request->tanggal_akhir);
        }

        $agenda = $agendaQuery->latest()->paginate(15)->withQueryString();

        /*
        |--------------------------------------------------------------------------
        | DATA SURAT SIAP AGENDA
        |--------------------------------------------------------------------------
        */

        $suratsQuery = SuratMasuk::where('status', 'Siap Dijadikan Agenda');

        if (! $this->isGlobalRole($user)) {
            if ($this->isUnitScopedRole($user) && ! empty($user->unit_kerja_id)) {
                $suratsQuery->where(function ($q) use ($user) {
                    $q->where('unit_kerja_id', $user->unit_kerja_id)
                        ->orWhere('user_disposisi_id', $user->id);
                });
            } else {
                $suratsQuery->where('user_disposisi_id', $user->id);
            }
        }

        $surats = $suratsQuery->latest()->get();

        return view('agenda.index', compact('agenda', 'surats'));
    }

    /*
    |--------------------------------------------------------------------------
    | FORM BUAT AGENDA
    |--------------------------------------------------------------------------
    */

    public function create($id)
    {
        $user  = Auth::user();
        $surat = SuratMasuk::with('pejabat')->findOrFail($id);

        if (! $this->isGlobalRole($user)) {
            $sameUnit = $this->isUnitScopedRole($user)
                && ! empty($user->unit_kerja_id)
                && (int) $surat->unit_kerja_id === (int) $user->unit_kerja_id;

            $isDisposisi = (int) $surat->user_disposisi_id === (int) $user->id;

            if (! $sameUnit && ! $isDisposisi) {
                abort(403);
            }
        }

        if ($surat->status != 'Sudah Disposisi') {
            return redirect()
                ->route('suratmasuk.index')
                ->with('error', 'Surat belum dapat dijadikan agenda.');
        }

        return view('agenda.create', compact('surat'));
    }

    /*
    |--------------------------------------------------------------------------
    | SIMPAN AGENDA
    |--------------------------------------------------------------------------
    */

    public function store(Request $request, $id)
    {
        $request->validate([
            'tanggal'       => 'required|date',
            'jam_mulai'     => 'required',
            'jam_selesai'   => 'required',
            'tempat'        => 'required',
            'unit_kerja_id' => 'nullable|integer|exists:unit_kerja,id',
            'dokumentasi'   => 'nullable|image|max:4096',
            'kursi'         => 'nullable|integer|min:0',
            'meja'          => 'nullable|integer|min:0',
            'proyektor'     => 'nullable|integer|min:0',
            'mic'           => 'nullable|integer|min:0',
            'sound_system'  => 'nullable|integer|min:0',
            'kabel_roll'    => 'nullable|integer|min:0',
            'lainnya'       => 'nullable|string',
        ]);

        $user  = Auth::user();
        $surat = SuratMasuk::with('pejabat')->findOrFail($id);

        if (! $this->isGlobalRole($user)) {
            $sameUnit = $this->isUnitScopedRole($user)
                && ! empty($user->unit_kerja_id)
                && (int) $surat->unit_kerja_id === (int) $user->unit_kerja_id;

            $isDisposisi = (int) $surat->user_disposisi_id === (int) $user->id;

            if (! $sameUnit && ! $isDisposisi) {
                abort(403);
            }
        }

        if ($surat->status == 'Sudah Dijadikan Agenda') {
            return redirect()
                ->route('agenda.index')
                ->with('error', 'Agenda untuk surat ini sudah pernah dibuat.');
        }

        $unitKerjaId = (int) $user->role_id === 1
            ? ($request->input('unit_kerja_id') ?? $surat->unit_kerja_id ?? $user->unit_kerja_id)
            : ($user->unit_kerja_id ?? $surat->unit_kerja_id);

        if (empty($unitKerjaId)) {
            return back()
                ->withErrors(['unit_kerja_id' => 'Unit kerja akun belum diatur. Hubungi Admin IT.'])
                ->withInput();
        }

        /*
        |--------------------------------------------------------------------------
        | Upload Dokumentasi
        |--------------------------------------------------------------------------
        */

        $dokumentasi = null;

        if ($request->hasFile('dokumentasi')) {
            $dokumentasi = $request
                ->file('dokumentasi')
                ->store('dokumentasi', 'public');
        }

        /*
        |--------------------------------------------------------------------------
        | CEK BOOKING RUANG
        |--------------------------------------------------------------------------
        */

        $booking = Agenda::whereDate('tanggal', $request->tanggal)
            ->where('tempat', $request->tempat)
            ->where('status', '!=', 'Ditunda')
            ->where(function ($q) use ($request) {
                $q->whereBetween('jam_mulai', [$request->jam_mulai, $request->jam_selesai])
                    ->orWhereBetween('jam_selesai', [$request->jam_mulai, $request->jam_selesai])
                    ->orWhere(function ($qq) use ($request) {
                        $qq->where('jam_mulai', '<=', $request->jam_mulai)
                            ->where('jam_selesai', '>=', $request->jam_selesai);
                    });
            })
            ->first();

        if ($booking) {
            return back()
                ->withInput()
                ->with(
                    'booking_error',
                    'Tempat '
                    . $booking->tempat
                    . ' sudah digunakan pada '
                    . $booking->tanggal
                    . ' pukul '
                    . $booking->jam_mulai
                    . ' - '
                    . $booking->jam_selesai
                );
        }

        /*
        |--------------------------------------------------------------------------
        | SIMPAN AGENDA
        |--------------------------------------------------------------------------
        */

        $agenda = Agenda::create([
            'surat_masuk_id' => $id,
            'user_id'        => $user->id,
            'unit_kerja_id'  => $unitKerjaId,
            'nama_kegiatan'  => $surat->judul,
            'tanggal'        => $request->tanggal,
            'jam_mulai'      => $request->jam_mulai,
            'jam_selesai'    => $request->jam_selesai,
            'tempat'         => $request->tempat,
            'materi'         => $surat->materi,
            'penyelenggara'  => $surat->pengirim,
            'status'         => 'Terjadwal',
            'keterangan'     => $surat->perihal,
            'dokumentasi'    => $dokumentasi,
            'kursi'          => $request->kursi,
            'meja'           => $request->meja,
            'proyektor'      => $request->proyektor,
            'mic'            => $request->mic,
            'sound_system'   => $request->sound_system,
            'kabel_roll'     => $request->kabel_roll,
            'lainnya'        => $request->lainnya,
        ]);

        /*
        |--------------------------------------------------------------------------
        | UPDATE STATUS SURAT
        |--------------------------------------------------------------------------
        */

        $surat->update([
            'status' => 'Sudah Dijadikan Agenda',
        ]);

        /*
        |--------------------------------------------------------------------------
        | NOTIFIKASI ADMIN
        |--------------------------------------------------------------------------
        */

        $this->notifyAdmins(
            'Agenda Baru',
            $user->name . ' membuat agenda "' . $agenda->nama_kegiatan . '".',
            $agenda->id
        );

        return redirect()
            ->route('agenda.index')
            ->with('success', 'Agenda berhasil dibuat.');
    }

    /*
    |--------------------------------------------------------------------------
    | EDIT AGENDA
    |--------------------------------------------------------------------------
    */

    public function edit(Agenda $agenda)
    {
        $this->authorizeUnitAccess($agenda);

        return view('agenda.edit', compact('agenda'));
    }

    /*
    |--------------------------------------------------------------------------
    | UPDATE AGENDA
    |--------------------------------------------------------------------------
    */

    public function update(Request $request, Agenda $agenda)
    {
        $this->authorizeUnitAccess($agenda);

        $request->validate([
            'nama_kegiatan' => 'required',
            'tanggal'       => 'required|date',
            'jam_mulai'     => 'required',
            'jam_selesai'   => 'required',
            'tempat'        => 'required',
            'penyelenggara' => 'required',
            'status'        => 'required',
            'unit_kerja_id' => 'nullable|integer|exists:unit_kerja,id',
            'materi'        => 'nullable',
            'dokumentasi'   => 'nullable|image|max:4096',
        ]);

        /*
        |--------------------------------------------------------------------------
        | CEK BOOKING (SELAIN AGENDA INI)
        |--------------------------------------------------------------------------
        */

        $booking = Agenda::whereDate('tanggal', $request->tanggal)
            ->where('tempat', $request->tempat)
            ->where('status', '!=', 'Ditunda')
            ->where('id', '!=', $agenda->id)
            ->where(function ($q) use ($request) {
                $q->whereBetween('jam_mulai', [$request->jam_mulai, $request->jam_selesai])
                    ->orWhereBetween('jam_selesai', [$request->jam_mulai, $request->jam_selesai])
                    ->orWhere(function ($qq) use ($request) {
                        $qq->where('jam_mulai', '<=', $request->jam_mulai)
                            ->where('jam_selesai', '>=', $request->jam_selesai);
                    });
            })
            ->first();

        if ($booking) {
            return back()
                ->withInput()
                ->with(
                    'booking_error',
                    'Tempat "'
                    . $booking->tempat
                    . '" sudah digunakan pada tanggal '
                    . $booking->tanggal
                    . ' pukul '
                    . $booking->jam_mulai
                    . ' - '
                    . $booking->jam_selesai
                );
        }

        /*
        |--------------------------------------------------------------------------
        | UPLOAD DOKUMENTASI BARU
        |--------------------------------------------------------------------------
        */

        $dokumentasi = $agenda->dokumentasi;

        if ($request->hasFile('dokumentasi')) {
            $dokumentasi = $request->file('dokumentasi')
                ->store('dokumentasi', 'public');
        }

        $user = Auth::user();
        $unitKerjaId = (int) $user->role_id === 1
            ? ($request->input('unit_kerja_id') ?? $agenda->unit_kerja_id)
            : $agenda->unit_kerja_id;

        /*
        |--------------------------------------------------------------------------
        | UPDATE DATA AGENDA
        |--------------------------------------------------------------------------
        */

        $agenda->update([
            'unit_kerja_id'  => $unitKerjaId,
            'nama_kegiatan'  => $request->nama_kegiatan,
            'penyelenggara'  => $request->penyelenggara,
            'tanggal'        => $request->tanggal,
            'jam_mulai'      => $request->jam_mulai,
            'jam_selesai'    => $request->jam_selesai,
            'status'         => $request->status,
            'tempat'         => $request->tempat,
            'materi'         => $request->materi,
            'keterangan'     => $request->keterangan,
            'hasil_kegiatan' => $request->hasil_kegiatan,
            'hasil_materi'   => $request->hasil_materi,
            'catatan'        => $request->catatan,
            'kursi'          => $request->kursi,
            'meja'           => $request->meja,
            'proyektor'      => $request->proyektor,
            'mic'            => $request->mic,
            'sound_system'   => $request->sound_system,
            'kabel_roll'     => $request->kabel_roll,
            'lainnya'        => $request->lainnya,
            'dokumentasi'    => $dokumentasi,
        ]);

        /*
        |--------------------------------------------------------------------------
        | NOTIFIKASI ADMIN
        |--------------------------------------------------------------------------
        */

        $this->notifyAdmins(
            'Agenda Diperbarui',
            'Agenda "' . $agenda->nama_kegiatan . '" berhasil diperbarui.',
            $agenda->id
        );

        return redirect()
            ->route('agenda.index')
            ->with('success', 'Agenda berhasil diperbarui.');
    }

    /*
    |--------------------------------------------------------------------------
    | HAPUS AGENDA
    |--------------------------------------------------------------------------
    */

    public function destroy(Agenda $agenda)
    {
        $this->authorizeUnitAccess($agenda);

        if ($agenda->surat_masuk_id) {
            $surat = SuratMasuk::find($agenda->surat_masuk_id);

            if ($surat) {
                $surat->update([
                    'status' => 'Sudah Disposisi',
                ]);
            }
        }

        $judulAgenda = $agenda->nama_kegiatan;
        $agenda->delete();

        /*
        |--------------------------------------------------------------------------
        | NOTIFIKASI ADMIN
        |--------------------------------------------------------------------------
        */

        $this->notifyAdmins(
            'Agenda Dihapus',
            'Agenda "' . $judulAgenda . '" telah dihapus.',
            null
        );

        return redirect()
            ->route('agenda.index')
            ->with('success', 'Agenda berhasil dihapus.');
    }

    /*
    |--------------------------------------------------------------------------
    | CETAK AGENDA
    |--------------------------------------------------------------------------
    */

    public function print()
    {
        $agenda = Agenda::scopedByUnit()->latest()->get();

        return view('agenda.print', compact('agenda'));
    }

    /*
    |--------------------------------------------------------------------------
    | KIRIM WHATSAPP
    |--------------------------------------------------------------------------
    */

    public function whatsapp(Agenda $agenda)
    {
        $this->authorizeUnitAccess($agenda);

        $pesan = "";
        $pesan .= "*PERMINTAAN SARANA KEGIATAN*%0A%0A";
        $pesan .= "Nama Kegiatan : " . $agenda->nama_kegiatan . "%0A";
        $pesan .= "Tanggal : " . $agenda->tanggal . "%0A";
        $pesan .= "Jam : " . $agenda->jam_mulai . " - " . $agenda->jam_selesai . "%0A";
        $pesan .= "Tempat : " . $agenda->tempat . "%0A%0A";
        $pesan .= "*Kebutuhan Sarana*%0A";

        if ($agenda->kursi > 0) {
            $pesan .= "🪑 Kursi : " . $agenda->kursi . "%0A";
        }
        if ($agenda->meja > 0) {
            $pesan .= "🪑 Meja : " . $agenda->meja . "%0A";
        }
        if ($agenda->proyektor > 0) {
            $pesan .= "📽 Proyektor : " . $agenda->proyektor . "%0A";
        }
        if ($agenda->mic > 0) {
            $pesan .= "🎤 Microphone : " . $agenda->mic . "%0A";
        }
        if ($agenda->sound_system > 0) {
            $pesan .= "🔊 Sound System : " . $agenda->sound_system . "%0A";
        }
        if ($agenda->kabel_roll > 0) {
            $pesan .= "🔌 Kabel Roll : " . $agenda->kabel_roll . "%0A";
        }
        if ($agenda->lainnya) {
            $pesan .= "Lainnya : " . $agenda->lainnya . "%0A";
        }

        $nomor = "628xxxxxxxxxx";
        $url   = "https://wa.me/" . $nomor . "?text=" . $pesan;

        return redirect($url);
    }

    /*
    |--------------------------------------------------------------------------
    | CEK BOOKING RUANG (AJAX)
    |--------------------------------------------------------------------------
    */

    public function cekBooking(Request $request)
    {
        $bentrok = Agenda::where('tempat', $request->tempat)
            ->where('tanggal', $request->tanggal)
            ->where('status', '!=', 'Ditunda')
            ->where(function ($query) use ($request) {
                $query->whereBetween('jam_mulai', [$request->jam_mulai, $request->jam_selesai])
                    ->orWhereBetween('jam_selesai', [$request->jam_mulai, $request->jam_selesai])
                    ->orWhere(function ($q) use ($request) {
                        $q->where('jam_mulai', '<=', $request->jam_mulai)
                            ->where('jam_selesai', '>=', $request->jam_selesai);
                    });
            })->exists();

        return response()->json([
            'bentrok' => $bentrok,
        ]);
    }

    public function show($id)
    {
        $agenda = Agenda::with('suratMasuk')->findOrFail($id);
        $this->authorizeUnitAccess($agenda);

        return view('agenda.show', compact('agenda'));
    }

    /*
    |--------------------------------------------------------------------------
    | HALAMAN HASIL AGENDA
    |--------------------------------------------------------------------------
    */

    public function hasil($id)
    {
        $agenda = Agenda::findOrFail($id);
        $this->authorizeUnitAccess($agenda);

        return view('agenda.hasil', compact('agenda'));
    }

    /*
    |--------------------------------------------------------------------------
    | SIMPAN HASIL AGENDA
    |--------------------------------------------------------------------------
    */

    public function simpanHasil(Request $request, $id)
    {
        $request->validate([
            'hasil_kegiatan' => 'required',
            'hasil_materi'   => 'nullable',
            'catatan'        => 'nullable',
            'dokumentasi'    => 'nullable|image|max:4096',
        ]);

        $agenda = Agenda::findOrFail($id);
        $this->authorizeUnitAccess($agenda);

        $dokumentasi = $agenda->dokumentasi;

        if ($request->hasFile('dokumentasi')) {
            $dokumentasi = $request
                ->file('dokumentasi')
                ->store('dokumentasi', 'public');
        }

        $agenda->update([
            'hasil_kegiatan' => $request->hasil_kegiatan,
            'hasil_materi'   => $request->hasil_materi,
            'catatan'        => $request->catatan,
            'dokumentasi'    => $dokumentasi,
            'status'         => 'Selesai',
        ]);

        return redirect()
            ->route('agenda.index')
            ->with('success', 'Hasil kegiatan berhasil disimpan.');
    }
}