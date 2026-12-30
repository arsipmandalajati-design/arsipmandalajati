@php
    $user = auth()->user();
    $roleId = (int) ($user->role_id ?? 0);
    $isAdmin = $roleId === 1 || ($user->role ?? null) === 'admin';
    $canSeeLaporan = in_array($roleId, [1, 2, 3], true); // Admin IT, Camat, Kasubag
@endphp

<div class="sidebar">

    <!-- LOGO -->
    <div class="logo">
        <img src="{{ asset('images/foto1.png') }}" alt="Logo E-Arsip">
        <span>E-ARSIP</span>
    </div>

    <!-- MENU -->
    <div class="sidebar-menu">

        {{-- Dashboard (Semua role) --}}
        <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'active' : '' }}">
            <span>
                <i class="bi bi-grid"></i>
                Dashboard
            </span>
        </a>

        {{-- ================= MASTER DATA (HANYA ADMIN IT) ================= --}}
        @if($isAdmin)
            <a class="dropdown-toggle {{ request()->routeIs('users.*', 'pejabat.*', 'kodearsip.*', 'arsip.*') ? '' : 'collapsed' }}"
               data-bs-toggle="collapse"
               href="#masterMenu"
               aria-expanded="{{ request()->routeIs('users.*', 'pejabat.*', 'kodearsip.*', 'arsip.*') ? 'true' : 'false' }}">
                <span>
                    <i class="bi bi-folder2-open"></i>
                    Master Data
                </span>
                <i class="bi bi-chevron-down"></i>
            </a>

            <div class="collapse {{ request()->routeIs('users.*', 'pejabat.*', 'kodearsip.*', 'arsip.*') ? 'show' : '' }}"
                 id="masterMenu">

                <a href="{{ route('users.index') }}" class="ps-4 {{ request()->routeIs('users.*') ? 'active' : '' }}">
                    <i class="bi bi-people"></i>
                    Data User
                </a>

                <a href="{{ route('pejabat.index') }}" class="ps-4 {{ request()->routeIs('pejabat.*') ? 'active' : '' }}">
                    <i class="bi bi-person-badge"></i>
                    Data Pejabat
                </a>

                <a href="{{ route('kodearsip.index') }}" class="ps-4 {{ request()->routeIs('kodearsip.*') ? 'active' : '' }}">
                    <i class="bi bi-folder"></i>
                    Kode Arsip
                </a>

                <a href="{{ route('arsip.index') }}" class="ps-4 {{ request()->routeIs('arsip.*') ? 'active' : '' }}">
                    <i class="bi bi-archive"></i>
                    Data Arsip
                </a>

            </div>
        @endif

        {{-- ================= SURAT ================= --}}
        <a class="d-flex justify-content-between align-items-center {{ request()->routeIs('suratmasuk.*', 'suratkeluar.*') ? '' : 'collapsed' }}"
           data-bs-toggle="collapse"
           href="#suratMenu"
           aria-expanded="{{ request()->routeIs('suratmasuk.*', 'suratkeluar.*') ? 'true' : 'false' }}">
            <span>
                <i class="bi bi-envelope"></i>
                Surat
            </span>
            <i class="bi bi-chevron-down"></i>
        </a>

        <div class="collapse {{ request()->routeIs('suratmasuk.*', 'suratkeluar.*') ? 'show' : '' }}"
             id="suratMenu">

            <a href="{{ route('suratmasuk.index') }}" class="ps-4 {{ request()->routeIs('suratmasuk.*') ? 'active' : '' }}">
                <i class="bi bi-envelope-open"></i>
                Surat Masuk
            </a>

            <a href="{{ route('suratkeluar.index') }}" class="ps-4 {{ request()->routeIs('suratkeluar.*') ? 'active' : '' }}">
                <i class="bi bi-envelope-arrow-up"></i>
                Surat Keluar
            </a>

        </div>

        {{-- Agenda (Semua role) --}}
        <a href="{{ route('agenda.index') }}" class="{{ request()->routeIs('agenda.*') ? 'active' : '' }}">
            <span>
                <i class="bi bi-calendar-event"></i>
                Agenda Kegiatan
            </span>
        </a>

        {{-- Laporan (Admin IT, Camat, Kasubag) --}}
        @if($canSeeLaporan)
            <a href="{{ route('laporan.index') }}" class="{{ request()->routeIs('laporan.*') ? 'active' : '' }}">
                <span>
                    <i class="bi bi-file-earmark-text"></i>
                    Laporan
                </span>
            </a>
        @endif

    </div>
</div>