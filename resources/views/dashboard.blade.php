@extends('layouts.app')

@section('title','Dashboard')

@section('page-title')
Dashboard
@endsection

@section('page-description')
{{ $greeting }}, {{ Auth::user()->name }} 👋
@endsection

@section('page-icon')
<i class="bi bi-grid-fill"></i>
@endsection

@section('content')

<style>

:root{

--primary:#003844;

--secondary:#A3D9B9;

--cream:#FFFCF7;

--shadow:0 15px 35px rgba(0,0,0,.12);

--radius:25px;

}

.dashboard-wrapper{

animation:fadeDashboard .6s ease;

}

@keyframes fadeDashboard{

from{

opacity:0;

transform:translateY(30px);

}

to{

opacity:1;

transform:translateY(0);

}

}

/* =====================================
WELCOME CARD
===================================== */

.welcome-box{

    background-image:
    radial-gradient(
    circle 1292px at -13.6% 51.7%,
    rgba(0,56,68,1) 0%,
    rgba(163,217,185,1) 51.5%,
    rgba(255,252,247,1) 88.6%
    );

    border-radius:30px;
    padding:45px;

    position:relative;
    z-index:1;

    overflow:hidden;
    box-shadow:var(--shadow);
    color:white;
    margin-bottom:35px;

}

.welcome-box::before{

content:"";

position:absolute;

width:220px;

height:220px;

border-radius:50%;

background:rgba(255,255,255,.08);

right:-70px;

top:-70px;

}

.welcome-box::after{

content:"📂";

position:absolute;

font-size:120px;

right:35px;

bottom:15px;

opacity:.08;

}

.welcome-title{

font-size:34px;

font-weight:700;

margin-bottom:12px;

}

.welcome-subtitle{

font-size:16px;

opacity:.95;

max-width:650px;

line-height:1.8;

}

/* ==========================
CLOCK
========================== */

.clock-card{

background:rgba(255,255,255,.15);

backdrop-filter:blur(12px);

padding:20px;

border-radius:20px;

min-width:220px;

text-align:center;

border:1px solid rgba(255,255,255,.25);

}

#clockLive{

font-size:32px;

font-weight:bold;

margin-bottom:5px;

color:white;

}

#dateLive{

font-size:14px;

color:#fff;

}


/* =====================
BOX
===================== */

.chart-box,
.activity-box,
.progress-box{

animation:fadeDashboard .8s ease;

}

.progress-item{
    margin-bottom:28px;
}

.progress-item:last-child{
    margin-bottom:0;
}

.progress-title{
    display:flex;
    justify-content:space-between;
    align-items:center;
    margin-bottom:10px;
    font-size:15px;
    font-weight:600;
}

.progress-title span:last-child{
    font-size:20px;
    color:#003844;
    font-weight:700;
}

.progress{
    height:12px;
    border-radius:20px;
    background:#edf2f7;
}

.progress-bar{
    border-radius:20px;
    transition:1.2s ease;
}

.chart-box h5,

.activity-box h5,

.progress-box h5{

font-weight:700;

margin-bottom:25px;

color:#003844;

}

.activity-box{

height:100%;

overflow:auto;

max-height:500px;

}

.activity-item{
    display:flex;
    align-items:flex-start;
    gap:18px;
    padding:18px;
    border-radius:18px;
    background:#fff;
    border:1px solid #edf2f7;
    transition:.3s;
    margin-bottom:18px;
    position:relative;
}

.activity-item:hover{
    transform:translateY(-3px);
    box-shadow:0 10px 20px rgba(0,0,0,.08);
}

.activity-icon{
    width:55px;
    height:55px;
    border-radius:50%;
    display:flex;
    align-items:center;
    justify-content:center;
    font-size:22px;
    background:#e8f5f3;
    flex-shrink:0;
}

.activity-content{
    flex:1;
}

.activity-title{
    font-size:16px;
    font-weight:700;
    color:#003844;
}

.activity-desc{
    color:#6b7280;
    margin-top:4px;
}

.activity-time{
    font-size:13px;
    color:#9ca3af;
    margin-top:8px;
}

.quick-card{

background:#fff;

border-radius:24px;

padding:30px 20px;

text-align:center;

text-decoration:none;

display:block;

color:#1f2937;

border:1px solid #eef2ff;

transition:.35s;

height:170px;

display:flex;

flex-direction:column;

justify-content:center;

align-items:center;

box-shadow:0 8px 25px rgba(0,0,0,.06);

}

.quick-card:hover{

transform:translateY(-10px);

box-shadow:0 20px 35px rgba(0,56,68,.18);

border-color:#3f8f7d;

}

.quick-card i{

font-size:48px;

margin-bottom:18px;

color:#005c66;

transition:.35s;

}

.quick-card:hover i{

transform:scale(1.15);

color:#0f766e;

}

.quick-card h6{

font-size:17px;

font-weight:700;

margin:0;

}

/* ===========================================
RUNNING TEXT GLOBAL
=========================================== */

.running-box{

    background:#ffffff;
    border-left:5px solid #0f766e;
    border-radius:15px;
    padding:12px 18px;
    margin-bottom:25px;
    box-shadow:0 5px 15px rgba(0,0,0,.08);

    position:relative;
    z-index:1;

    overflow:hidden;

}

.running-box .icon{

color:#0f766e;

font-size:20px;

margin-right:12px;

}

.running-text{

overflow:hidden;

width:100%;

white-space:nowrap;

}

.running-text span{

display:inline-block;

padding-left:100%;

animation:runningText 55s linear infinite;
/* semakin besar angkanya semakin lambat */

font-weight:500;

color:#374151;

}

@keyframes runningText{

from{

    transform:translateX(0);

}

to{

    transform:translateX(-100%);

}

}

.dark-mode .chart-box{

background:#1f2937;

}

.chart-box{
    height:360px;
}

.chart-box canvas{
    max-width:350px;
    max-height:350px;
    margin:auto;
}

/* ===========================
STATISTIC CARD
=========================== */

.stat-card{
    background:#003844;
    border-radius:20px;
    padding:25px;
    box-shadow:0 8px 25px rgba(0,0,0,.08);
    transition:.35s;
    display:flex;
    flex-direction:column;
    justify-content:space-between;
    min-height:185px;
}

.stat-card:hover{
    transform:translateY(-8px);
    box-shadow:0 18px 35px rgba(0,56,68,.18);
}

.stat-icon{
    width:60px;
    height:60px;
    border-radius:15px;
    display:flex;
    align-items:center;
    justify-content:center;
    font-size:26px;
    margin-bottom:18px;
}

.stat-number{
    font-size:38px;
    font-weight:700;
    color:#a8efff;
    line-height:1;
}

.stat-title{
    font-size:17px;
    font-weight:600;
    color:#ffffff;
    margin-bottom:10px;
}

.stat-footer{
    margin-top:15px;
    color:#6b7280;
    font-size:14px;
}

.bg-primary-soft{
    background:#dbeafe;
    color:#2563eb;
}

.bg-success-soft{
    background:#dcfce7;
    color:#16a34a;
}

.bg-info-soft{
    background:#cffafe;
    color:#0891b2;
}

.bg-warning-soft{
    background:#fef3c7;
    color:#d97706;
}

.bg-danger-soft{
    background:#fee2e2;
    color:#dc2626;
}

.bg-dark-soft{
    background:#e5e7eb;
    color:#374151;
}
@media(max-width:992px){

    .chart-box,
.activity-box,
.progress-box{

animation:fadeDashboard .8s ease;

}

}

@media(max-width:768px){

.stat-card{

margin-bottom:20px;

}

.quick-card{

height:145px;

}

.chart-box{

height:auto;

}

}
</style>

@php
    $user = Auth::user();
    $roleId = $user->role_id ?? 0;

    $roleMeta = match ($roleId) {
        1 => ['label' => 'Admin IT', 'badge' => 'bg-danger', 'focus' => 'Kelola user, pejabat, sistem, dan monitoring arsip'],
        2 => ['label' => 'Camat', 'badge' => 'bg-primary', 'focus' => 'ACC surat keluar, disposisi, dan pantau agenda'],
        3 => ['label' => 'Kasubag', 'badge' => 'bg-success', 'focus' => 'Verifikasi surat, alur disposisi, dan rekap administrasi'],
        4 => ['label' => 'Kasi Seksi', 'badge' => 'bg-warning text-dark', 'focus' => 'Tindak lanjut disposisi dan arsip seksi'],
        default => ['label' => 'Pegawai', 'badge' => 'bg-secondary', 'focus' => 'Akses E-Arsip Kecamatan Mandalajati'],
    };
@endphp

<div class="dashboard-wrapper">

    <!-- RUNNING TEXT / BANNER -->
    <div class="running-box">
        <div class="d-flex align-items-center">
            <div class="icon">
                <i class="bi bi-megaphone-fill"></i>
            </div>
            <div class="running-text">
                <span>
                    📢 {{ $greeting ?? 'Selamat Datang' }} di Sistem Informasi E-Arsip Kecamatan Mandalajati •
                    📥 Silakan cek Surat Masuk secara berkala •
                    📤 Pastikan Surat Keluar telah diverifikasi •
                    📂 Arsip digital disimpan dengan aman •
                    📅 Jangan lupa memeriksa Agenda kegiatan setiap hari •
                    👥 Kelola data pengguna sesuai hak akses (Role Based Access Control) •
                    📊 Gunakan menu Laporan untuk melihat rekapitulasi data •
                    🔒 Jaga keamanan akun Anda dan jangan membagikan password kepada siapa pun •
                    🌟 Terima kasih telah menggunakan Sistem Informasi E-Arsip.
                </span>
            </div>
        </div>
    </div>

    <!-- HEADER ROLE & AKSI CEPAT -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 mt-3">
        <div>
            <h4 class="fw-bold mb-0">Dashboard E-Arsip</h4>
            <small class="text-muted">
                {{ $user->name ?? 'Pengguna' }}
                <span class="badge {{ $roleMeta['badge'] }} ms-1">{{ $roleMeta['label'] }}</span>
                <span class="ms-1">• {{ $roleMeta['focus'] }}</span>
            </small>
        </div>

        <div class="d-flex flex-wrap gap-2">
            @if($roleId === 1)
                <a href="{{ url('/users') }}" class="btn btn-sm btn-dark">Kelola User</a>
                <a href="{{ url('/pejabat') }}" class="btn btn-sm btn-outline-dark">Data Pejabat</a>
            @elseif($roleId === 2)
                <a href="{{ url('/disposisi') }}" class="btn btn-sm btn-primary">Disposisi Camat</a>
                <a href="{{ url('/suratkeluar') }}" class="btn btn-sm btn-outline-primary">ACC Surat Keluar</a>
            @elseif($roleId === 3)
                <a href="{{ url('/suratmasuk/create') }}" class="btn btn-sm btn-success">+ Surat Masuk</a>
                <a href="{{ url('/suratkeluar/create') }}" class="btn btn-sm btn-outline-success">+ Surat Keluar</a>
            @elseif($roleId === 4)
                <a href="{{ url('/disposisi') }}" class="btn btn-sm btn-warning text-dark">Disposisi Seksi</a>
                <a href="{{ url('/suratmasuk') }}" class="btn btn-sm btn-outline-secondary">Arsip Seksi</a>
            @endif
        </div>
    </div>

    @yield('content')

    <!-- STATS CARDS (DINAMIS PER ROLE) -->
    <div class="row g-4">
        <div class="col-lg-4 col-md-6">
            <div class="stat-card">
                <div class="stat-icon bg-primary-soft"><i class="bi bi-envelope-fill"></i></div>
                <div class="stat-title">Surat Masuk</div>
                <div class="stat-number counter" data-target="{{ $totalSuratMasuk ?? 0 }}">0</div>
                <div class="stat-footer">
                    {{ $roleId === 4 ? 'Surat Masuk Seksi' : 'Total Surat Masuk' }}
                </div>
            </div>
        </div>

        <div class="col-lg-4 col-md-6">
            <div class="stat-card">
                <div class="stat-icon bg-success-soft"><i class="bi bi-send-fill"></i></div>
                <div class="stat-title">Surat Keluar</div>
                <div class="stat-number counter" data-target="{{ $totalSuratKeluar ?? 0 }}">0</div>
                <div class="stat-footer">
                    {{ $roleId === 2 ? 'Menunggu / Riwayat ACC' : 'Total Surat Keluar' }}
                </div>
            </div>
        </div>

        <div class="col-lg-4 col-md-6">
            <div class="stat-card">
                <div class="stat-icon bg-warning-soft"><i class="bi bi-calendar-event-fill"></i></div>
                <div class="stat-title">Agenda</div>
                <div class="stat-number counter" data-target="{{ $totalAgenda ?? 0 }}">0</div>
                <div class="stat-footer">Agenda Kegiatan</div>
            </div>
        </div>

        @if(in_array($roleId, [2, 3, 4]))
            <div class="col-lg-4 col-md-6">
                <div class="stat-card">
                    <div class="stat-icon bg-info-soft"><i class="bi bi-arrow-left-right"></i></div>
                    <div class="stat-title">Disposisi</div>
                    <div class="stat-number counter" data-target="{{ $totalDisposisi ?? 0 }}">0</div>
                    <div class="stat-footer">
                        @if($roleId === 2) Perlu Arahan Camat
                        @elseif($roleId === 3) Diteruskan / Diproses
                        @else Tugas Masuk Seksi
                        @endif
                    </div>
                </div>
            </div>
        @endif

        @if($roleId === 1)
            <div class="col-lg-4 col-md-6">
                <div class="stat-card">
                    <div class="stat-icon bg-danger-soft"><i class="bi bi-people-fill"></i></div>
                    <div class="stat-title">Data User</div>
                    <div class="stat-number counter" data-target="{{ $totalUser ?? 0 }}">0</div>
                    <div class="stat-footer">Total Pengguna</div>
                </div>
            </div>

            <div class="col-lg-4 col-md-6">
                <div class="stat-card">
                    <div class="stat-icon bg-dark-soft"><i class="bi bi-person-badge-fill"></i></div>
                    <div class="stat-title">Data Pejabat</div>
                    <div class="stat-number counter" data-target="{{ $totalPejabat ?? 0 }}">0</div>
                    <div class="stat-footer">Data Pejabat Kecamatan</div>
                </div>
            </div>
        @endif
    </div>

    <br>

    <!-- AGENDA & PENGINGAT SECTION -->
    <div class="row">

        <!-- Agenda Terbaru -->
        <div class="col-lg-7 mb-4">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-header bg-white">
                    <h5 class="fw-bold mb-0">
                        <i class="bi bi-calendar-event me-2 text-primary"></i>
                        Agenda Terbaru
                    </h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table align-middle">
                            <thead>
                                <tr>
                                    <th>Kegiatan</th>
                                    <th>Tanggal</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($agendaTerbaru ?? [] as $agenda)
                                <tr>
                                    <td>{{ $agenda->nama_kegiatan }}</td>
                                    <td>{{ \Carbon\Carbon::parse($agenda->tanggal)->format('d M Y') }}</td>
                                    <td>
                                        <span class="badge bg-success">
                                            {{ $agenda->status }}
                                        </span>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="3" class="text-center text-muted">
                                        Belum ada agenda.
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Pengingat -->
        <div class="col-lg-5 mb-4">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-header bg-white">
                    <h5 class="fw-bold mb-0">
                        🔔 Pengingat
                    </h5>
                </div>
                <div class="card-body">

                    <!-- Surat Masuk Belum Diverifikasi -->
                    <div class="alert alert-warning mb-3">
                        <div class="d-flex justify-content-between align-items-center">
                            <span>Surat Masuk belum diverifikasi</span>
                            <span class="badge bg-warning text-dark fs-6">{{ $belumVerifikasi ?? 0 }}</span>
                        </div>
                    </div>

                    <!-- Surat Keluar Menunggu ACC -->
                    <div class="alert alert-info mb-3">
                        <div class="d-flex justify-content-between align-items-center">
                            <span>Surat Keluar menunggu ACC</span>
                            <span class="badge bg-info text-dark fs-6">{{ isset($suratKeluarPending) ? $suratKeluarPending->count() : 0 }}</span>
                        </div>
                        @if(isset($suratKeluarPending) && $suratKeluarPending->count() > 0)
                            <ul class="mt-2 mb-0 ps-3 small text-dark">
                                @foreach($suratKeluarPending as $sk)
                                    <li>{{ $sk->perihal ?? $sk->nomor_surat }}</li>
                                @endforeach
                            </ul>
                        @endif
                    </div>

                    <!-- Agenda Belum Dibuat Laporan / Notulen -->
                    <div class="alert alert-danger mb-0">
                        <div class="d-flex justify-content-between align-items-center">
                            <span>Agenda belum dibuat laporan</span>
                            <span class="badge bg-danger fs-6">{{ isset($agendaBelumLaporan) ? $agendaBelumLaporan->count() : 0 }}</span>
                        </div>
                        @if(isset($agendaBelumLaporan) && $agendaBelumLaporan->count() > 0)
                            <ul class="mt-2 mb-0 ps-3 small text-dark">
                                @foreach($agendaBelumLaporan as $ag)
                                    <li>{{ $ag->nama_kegiatan }}</li>
                                @endforeach
                            </ul>
                        @endif
                    </div>

                </div>
            </div>
        </div>

    </div>

    <!-- AKTIVITAS & NOTIFIKASI -->
    <div class="row">

        <div class="col-lg-6 mb-4">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-header bg-white fw-bold">
                    <i class="bi bi-activity me-1 text-primary"></i> Aktivitas Terbaru
                </div>
                <div class="card-body">
                    @if(isset($aktivitas) && $aktivitas->count() > 0)
                        <div class="list-group list-group-flush">
                            @foreach($aktivitas as $akt)
                                <div class="list-group-item px-0 d-flex align-items-center">
                                    <div class="icon-circle bg-{{ $akt['warna'] }}-soft text-{{ $akt['warna'] }} me-3 p-2 rounded-circle">
                                        <i class="bi {{ $akt['icon'] }}"></i>
                                    </div>
                                    <div>
                                        <h6 class="mb-0 fw-bold">{{ $akt['judul'] }}</h6>
                                        <small class="text-muted">{{ $akt['isi'] }} • {{ \Carbon\Carbon::parse($akt['waktu'])->diffForHumans() }}</small>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="text-muted mb-0">Belum ada aktivitas.</p>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-lg-6 mb-4">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-header bg-white fw-bold">
                    <i class="bi bi-bell me-1 text-warning"></i> Notifikasi Sistem
                </div>
                <div class="card-body">
                    <p class="text-muted mb-0">Semua sistem berjalan normal. Tidak ada kendala eror pada modul arsip maupun surat.</p>
                </div>
            </div>
        </div>

    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    document.addEventListener("DOMContentLoaded", () => {
        const counters = document.querySelectorAll('.counter');
        const speed = 100;

        counters.forEach(counter => {
            const updateCount = () => {
                const target = +counter.getAttribute('data-target');
                const count = +counter.innerText;
                const inc = Math.max(1, Math.ceil(target / speed));

                if (count < target) {
                    counter.innerText = Math.min(target, count + inc);
                    setTimeout(updateCount, 20);
                } else {
                    counter.innerText = target;
                }
            };
            updateCount();
        });
    });
</script>

document.querySelectorAll('.counter').forEach(counter=>{

let target=+counter.dataset.target;

let count=0;

let speed=target/60;

function update(){

count+=speed;

if(count<target){

counter.innerText=Math.floor(count);

requestAnimationFrame(update);

}else{

counter.innerText=target;

}

}

update();

});

const canvas = document.getElementById("pieChart");

if (canvas && typeof Chart !== "undefined") {

    const ctx = canvas.getContext("2d");

    new Chart(ctx, {
        type: "bar",
        data: {
            labels: [
                "Surat Masuk",
                "Surat Keluar",
                "Arsip",
                "Agenda"
            ],
            datasets: [{
                data: [
                    {{ $totalSuratMasuk }},
                    {{ $totalSuratKeluar }},
                    {{ $totalAgenda }}
                ],
                backgroundColor:[
                "#0f766e",
                "#38bdf8",
                "#f59e0b",
                "#ef4444"
                ],
                borderWidth:0,
                borderRadius:10,
                borderSkipped:false,
            }]
        },
        options:{
    responsive:true,
    maintainAspectRatio:false,

    plugins:{
        legend:{
            display:false
        }
    },

    scales:{

        y:{
            beginAtZero:true,
            ticks:{
                precision:0
            },
            grid:{
                color:"#e5e7eb"
            }
        },

        x:{
            grid:{
                display:false
            }
        }

    }

}
    });

}
</script> 

    @php
    $agenda = $agendaBesok->first();
@endphp

@if($agenda)

<script>
document.addEventListener('DOMContentLoaded', function () {

Swal.fire({
    icon:'info',
    title:'📅 Pengingat Kegiatan Besok',
    html:`
        <div style="text-align:left">
            <b>📌 {{ $agenda->nama_kegiatan }}</b><br>
            📅 {{ \Carbon\Carbon::parse($agenda->tanggal)->format('d-m-Y') }}<br>
            🕗 {{ $agenda->jam_mulai }} - {{ $agenda->jam_selesai }}<br>
            📍 {{ $agenda->tempat }}
        </div>
    `,
    showCancelButton:true,
    confirmButtonText:'📅 Lihat Agenda',
    cancelButtonText:'OK',
    confirmButtonColor:'#0f766e',
    cancelButtonColor:'#6c757d'

}).then((result)=>{

    if(result.isConfirmed){
        window.location.href="{{ route('agenda.index') }}";
    }

});

});
</script>

@endif

@endsection