@php
    /** @var \App\Models\User|null $currentUser */
    $currentUser = auth()->user();
    $initialShift = now()->timezone('Asia/Jakarta')->hour < 15 ? 'Pagi' : 'Malam';
@endphp

<aside id="appSidebar" class="sidebar" aria-label="Navigasi Utama">
    <div>
        <div class="sidebar-brand">
            <div class="sidebar-brand-left">
                <x-brand-logo variant="sidebar" />
                <div class="sidebar-brand-text">
                    <div class="font-extrabold text-[0.94rem] text-pharmacy-primary-ink leading-[1.15]">
                        Apotek Palem Mara
                    </div>
                    <div class="text-[0.71rem] text-pharmacy-muted" id="sidebarShiftInfo">
                        Shift {{ $initialShift }}
                    </div>
                </div>
            </div>

            <button
                type="button"
                id="sidebarCollapseBtn"
                class="sidebar-collapse-btn"
                aria-expanded="true"
                aria-controls="appSidebar"
                aria-label="Ciutkan menu samping"
                title="Ciutkan atau bentangkan menu"
            >
                <x-icon name="sidebar" :size="16" />
            </button>

            <button
                type="button"
                id="mobileDrawerCloseBtn"
                class="mobile-drawer-close"
                aria-label="Tutup menu navigasi"
            >
                <x-icon name="x" :size="18" />
            </button>
        </div>

        <nav id="sidebarNavWrap" aria-label="Menu Aplikasi">
            @forelse ($navigationSections as $group)
                <div class="nav-section-label">{{ $group['section'] }}</div>
                <ul class="sidebar-nav">
                    @foreach ($group['items'] as $item)
                        @php
                            $isActive = request()->routeIs($item['route'])
                                || request()->routeIs(str_replace('.index', '.*', $item['route']));
                        @endphp
                        <li>
                            <a
                                href="{{ route($item['route']) }}"
                                class="nav-btn {{ $isActive ? 'active' : '' }}"
                                aria-label="{{ $item['label'] }}"
                                title="{{ $item['label'] }}"
                                @if ($isActive) aria-current="page" @endif
                            >
                                <span class="nav-btn-left">
                                    <x-icon :name="$item['icon']" :size="17" />
                                    <span class="nav-label-text">{{ $item['label'] }}</span>
                                </span>

                                @if ($item['id'] === 'belanja' && $pendingOrderCount > 0)
                                    <span class="nav-count">{{ $pendingOrderCount }}</span>
                                @elseif ($item['id'] === 'opname' && $currentUser?->isRole('Apoteker') && $pendingOpnameDraftCount > 0)
                                    <span class="nav-count nav-count-warning">{{ $pendingOpnameDraftCount }} Draf</span>
                                @endif
                            </a>
                        </li>
                    @endforeach
                </ul>
            @empty
                <div class="px-2.5 py-3 text-[0.78rem] text-pharmacy-muted">
                    Belum ada menu modul yang aktif untuk peran ini.
                </div>
            @endforelse
        </nav>
    </div>

    @if ($currentUser)
        <div class="sidebar-footer">
            <div class="user-chip">
                <div class="avatar" id="userAvatar">{{ $currentUser->initials() }}</div>
                <div class="user-chip-text min-w-0">
                    <div
                        id="userDisplayName"
                        class="text-[0.83rem] font-bold text-pharmacy-text truncate"
                    >
                        {{ $currentUser->name }}
                    </div>
                    <div id="userDisplayRole" class="text-[0.72rem] text-pharmacy-muted">
                        {{ $currentUser->role }}
                    </div>
                </div>
            </div>

            <div class="sidebar-footer-actions grid grid-cols-2 gap-[0.4rem]">
                <button
                    type="button"
                    class="btn btn-outline btn-sm"
                    id="changeOwnPassBtn"
                    data-open-modal="changePasswordModal"
                >
                    Ganti Sandi
                </button>

                <form id="logoutForm" method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button
                        type="submit"
                        class="btn btn-outline btn-sm w-full"
                        id="logoutBtn"
                        style="color: var(--color-danger);"
                    >
                        Keluar
                    </button>
                </form>
            </div>
        </div>
    @endif
</aside>
