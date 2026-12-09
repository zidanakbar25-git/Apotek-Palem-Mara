@php
    $wibNow = now()->timezone('Asia/Jakarta');
    $bulan = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $initialDate = $wibNow->day.' '.$bulan[$wibNow->month - 1].' '.$wibNow->year;
    $initialTime = $wibNow->format('H:i');
    $initialShift = $wibNow->hour < 15 ? 'Pagi' : 'Malam';
@endphp

<header class="app-topbar">
    <div class="topbar-left">
        <button
            type="button"
            id="mobileMenuBtn"
            class="mobile-menu-btn"
            aria-expanded="false"
            aria-controls="appSidebar"
            aria-label="Buka menu navigasi"
        >
            <x-icon name="menu" :size="20" />
        </button>

        <div class="min-w-0">
            <h1 id="pageHeading" class="text-[1.12rem] font-extrabold leading-[1.25] text-pharmacy-text">
                @yield('page_title', $pageTitle ?? 'Dashboard')
            </h1>
            <p id="pageSubheading" class="text-[0.78rem] text-pharmacy-muted">
                @yield('page_subtitle', $pageSubtitle ?? 'Ringkasan operasional Apotek Palem Mara')
            </p>
        </div>
    </div>

    <div class="topbar-meta">
        @yield('topbar_actions')
        <span class="topbar-info" id="topbarClock">
            {{ $initialDate }} &bull; {{ $initialTime }} WIB (Shift {{ $initialShift }})
        </span>
        <span
            class="topbar-session badge-hide-sm"
            id="sessionTimerBadge"
            data-timeout="1800"
            title="Otomatis keluar setelah 30 menit tidak aktif"
        >
            Sesi 30:00
        </span>
    </div>
</header>
