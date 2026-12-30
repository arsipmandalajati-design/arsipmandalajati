<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Pejabat;
use App\Models\Arsip;
use App\Models\Agenda;
use App\Models\SuratMasuk;
use App\Models\SuratKeluar;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $roleId = (int) ($user->role_id ?? 0);

        // Scope query dasar (bisa dipersempit untuk Kasi Seksi jika ada kolom seksi_id)
        $suratMasukQuery  = SuratMasuk::query();
        $suratKeluarQuery = SuratKeluar::query();

        // Statistik (Total Arsip dihapus)
        $totalSuratMasuk  = (clone $suratMasukQuery)->count();
        $totalSuratKeluar = (clone $suratKeluarQuery)->count();
        $totalAgenda      = Agenda::count();
        $totalUser        = $roleId === 1 ? User::count() : 0;
        $totalPejabat     = $roleId === 1 ? Pejabat::count() : 0;

        // Disposisi (untuk Camat, Kasubag, Kasi Seksi)
        $totalDisposisi = 0;
        if (in_array($roleId, [2, 3, 4], true)) {
            $disposisiQuery = SuratMasuk::where('status', 'Belum Disposisi');
            if ($roleId === 4 && !empty($user->seksi_id)) {
                $disposisiQuery->where('seksi_id', $user->seksi_id);
            }
            $totalDisposisi = $disposisiQuery->count();
        }

        // Agenda Besok
        $agendaBesok = Agenda::whereDate('tanggal', Carbon::tomorrow())
            ->where('status', 'Terjadwal')
            ->get();

        // Chart Surat Masuk (PostgreSQL)
        $chartQuery = DB::table('surat_masuks')
            ->selectRaw('EXTRACT(MONTH FROM tanggal_surat)::int as bulan, COUNT(*) as total');

        if ($roleId === 4 && !empty($user->seksi_id)) {
            $chartQuery->where('seksi_id', $user->seksi_id);
        }

        $chart = $chartQuery
            ->groupByRaw('EXTRACT(MONTH FROM tanggal_surat)')
            ->pluck('total', 'bulan');

        $dataChart = [];
        for ($i = 1; $i <= 12; $i++) {
            $dataChart[] = $chart[$i] ?? 0;
        }

        // Aktivitas Terbaru
        $aktivitas = collect()
            ->merge(
                (clone $suratMasukQuery)->latest()->take(3)->get()->map(function ($item) {
                    return [
                        'icon'  => 'bi-envelope-fill',
                        'warna' => 'success',
                        'judul' => 'Surat Masuk',
                        'isi'   => $item->judul ?? $item->perihal ?? '-',
                        'waktu' => $item->created_at,
                    ];
                })
            )
            ->merge(
                (clone $suratKeluarQuery)->latest()->take(3)->get()->map(function ($item) {
                    return [
                        'icon'  => 'bi-send-fill',
                        'warna' => 'primary',
                        'judul' => 'Surat Keluar',
                        'isi'   => $item->judul ?? $item->perihal ?? '-',
                        'waktu' => $item->created_at,
                    ];
                })
            )
            ->merge(
                Agenda::latest()->take(3)->get()->map(function ($item) {
                    return [
                        'icon'  => 'bi-calendar-event-fill',
                        'warna' => 'warning',
                        'judul' => 'Agenda',
                        'isi'   => $item->nama_kegiatan,
                        'waktu' => $item->created_at,
                    ];
                })
            )
            ->merge(
                Arsip::latest()->take(3)->get()->map(function ($item) {
                    return [
                        'icon'  => 'bi-folder-fill',
                        'warna' => 'info',
                        'judul' => 'Arsip',
                        'isi'   => $item->nama_arsip,
                        'waktu' => $item->created_at,
                    ];
                })
            )
            ->sortByDesc('waktu')
            ->take(6);

        // Greeting
        $hour = now()->hour;
        if ($hour >= 5 && $hour < 11) {
            $greeting = '☀️ Selamat Pagi';
        } elseif ($hour >= 11 && $hour < 15) {
            $greeting = '🌤 Selamat Siang';
        } elseif ($hour >= 15 && $hour < 18) {
            $greeting = '🌥 Selamat Sore';
        } else {
            $greeting = '🌙 Selamat Malam';
        }

        // Agenda terbaru
        $agendaTerbaru = Agenda::latest()->take(5)->get();

        // Surat Masuk belum diverifikasi
        $belumVerifikasi = (clone $suratMasukQuery)
            ->where('status', 'Belum Disposisi')
            ->count();

        // Surat Keluar Pending / Belum di-ACC (Camat & Admin IT lihat semua, Kasubag/Kasi sesuai user_id)
        $suratKeluarPendingQuery = SuratKeluar::where('status', 'pending');
        if (!in_array($roleId, [1, 2], true)) {
            $suratKeluarPendingQuery->where('user_id', $user->id);
        }
        $suratKeluarPending = $suratKeluarPendingQuery->latest()->get();

        // Pengingat Agenda Selesai tapi Belum Ada Laporan/Notulen
        $agendaBelumLaporan = Agenda::where('status', 'Selesai')
            ->where(function ($q) {
                $q->whereNull('notulen')->orWhere('notulen', '');
            })
            ->get();

        return view('dashboard', compact(
            'roleId',
            'totalSuratMasuk',
            'totalSuratKeluar',
            'totalAgenda',
            'totalUser',
            'totalPejabat',
            'totalDisposisi',
            'dataChart',
            'aktivitas',
            'agendaBesok',
            'agendaTerbaru',
            'belumVerifikasi',
            'suratKeluarPending',
            'agendaBelumLaporan',
            'greeting'
        ));
    }
}