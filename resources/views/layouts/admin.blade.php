<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>@yield('title', 'Dashboard Admin - Retribusi Kudus')</title>

    <!-- Typography: Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Modern Civic Emerald UI System -->
    <link rel="stylesheet" href="{{ asset('css/admin-ui.css') }}?v={{ filemtime(public_path('css/admin-ui.css')) }}">

    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    @stack('styles')
</head>

<body>
@php
    $currentUser = auth()->user();
    $nameParts = preg_split('/\s+/', trim($currentUser->nama_lengkap ?? 'AD'));
    $initials = strtoupper(substr($nameParts[0] ?? 'A', 0, 1) . substr($nameParts[1] ?? '', 0, 1));
    $roleLabel = $currentUser->roleRelation?->display_name ?? ucfirst(str_replace('_', ' ', $currentUser->role));
@endphp

<div class="app-shell" id="appShell">

    <div class="sidebar-backdrop" id="sidebarBackdrop" aria-hidden="true"></div>

    <aside class="app-sidebar" id="appSidebar" aria-label="Navigasi Utama">

        <div class="sidebar-brand">
            <div class="brand-mark" aria-hidden="true">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M11 20A7 7 0 0 1 9.8 6.1C15.5 5 17 4.48 19 2c1 2 2 4.18 2 8 0 5.5-4.78 10-10 10Z"/>
                    <path d="M2 21c0-3 1.85-5.36 5.08-6C9.5 14.52 12 13 13 12"/>
                </svg>
            </div>
            <div class="brand-text">
                <span class="brand-title">Retribusi Kudus</span>
                <span class="brand-sub">DLH Kabupaten Kudus</span>
            </div>
        </div>

        <nav class="sidebar-scroll">

            <div class="nav-section-label">Utama</div>

            @if($currentUser->hasPermission('dashboard.view'))
                <a href="{{ route('admin.dashboard') }}" class="nav-item {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                    <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round">
                        <rect width="7" height="9" x="3" y="3" rx="1.5"/>
                        <rect width="7" height="5" x="14" y="3" rx="1.5"/>
                        <rect width="7" height="9" x="14" y="12" rx="1.5"/>
                        <rect width="7" height="5" x="3" y="16" rx="1.5"/>
                    </svg>
                    <span>Dashboard</span>
                </a>
            @endif

            @if($currentUser->hasPermission('laporan.view'))
                <a href="{{ route('admin.laporan.index') }}" class="nav-item {{ request()->routeIs('admin.laporan.*') ? 'active' : '' }}">
                    <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M3 3v18h18"/>
                        <path d="m19 9-5 5-4-4-3 3"/>
                    </svg>
                    <span>Laporan Keuangan</span>
                </a>
            @endif

            <div class="nav-section-label">Pengelolaan</div>

            <!-- DROPDOWN: OPERASIONAL -->
            @if($currentUser->hasPermission('wajib_retribusi.view') || $currentUser->hasPermission('pengajuan.view') || $currentUser->hasPermission('tagihan.view') || $currentUser->hasPermission('pembayaran.view') || $currentUser->hasPermission('setoran.view') || $currentUser->hasPermission('petugas.view'))
                @php
                    $isOpActive = request()->routeIs('admin.wajib-retribusi.*') || request()->routeIs('admin.pengajuan.*') || request()->routeIs('admin.tagihan.*') || request()->routeIs('admin.pembayaran.*') || request()->routeIs('admin.setoran.*') || request()->routeIs('admin.petugas.*');
                @endphp
                <div class="dropdown-group {{ $isOpActive ? 'open' : '' }}" data-menu="operasional">
                    <button type="button" class="dropdown-toggle {{ $isOpActive ? 'has-active' : '' }}" aria-expanded="{{ $isOpActive ? 'true' : 'false' }}">
                        <div class="toggle-left">
                            <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/>
                                <rect x="8" y="2" width="8" height="4" rx="1" ry="1"/>
                                <path d="M9 14l2 2 4-4"/>
                            </svg>
                            <span>Operasional</span>
                        </div>
                        <svg class="chevron-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round">
                            <path d="m6 9 6 6 6-6"/>
                        </svg>
                    </button>
                    <div class="dropdown-content">
                        @if($currentUser->hasPermission('wajib_retribusi.view'))
                            <a href="{{ route('admin.wajib-retribusi.index') }}" class="sub-nav-item {{ request()->routeIs('admin.wajib-retribusi.*') ? 'active' : '' }}">Wajib Retribusi</a>
                        @endif

                        @if($currentUser->hasPermission('pengajuan.view'))
                            <a href="{{ route('admin.pengajuan.index') }}" class="sub-nav-item {{ request()->routeIs('admin.pengajuan.*') ? 'active' : '' }}">Pengajuan WR</a>
                        @endif

                        @if($currentUser->hasPermission('tagihan.view'))
                            <a href="{{ route('admin.tagihan.index') }}" class="sub-nav-item {{ request()->routeIs('admin.tagihan.*') ? 'active' : '' }}">Tagihan</a>
                        @endif

                        @if($currentUser->hasPermission('pembayaran.view'))
                            <a href="{{ route('admin.pembayaran.index') }}" class="sub-nav-item {{ request()->routeIs('admin.pembayaran.*') ? 'active' : '' }}">Pembayaran</a>
                        @endif

                        @if($currentUser->hasPermission('setoran.view'))
                            <a href="{{ route('admin.setoran.index') }}" class="sub-nav-item {{ request()->routeIs('admin.setoran.*') ? 'active' : '' }}">Setoran Petugas</a>
                        @endif

                        @if($currentUser->hasPermission('petugas.view') || $currentUser->isSuperAdmin() || $currentUser->hasRole('admin_dinas'))
                            <a href="{{ route('admin.petugas.index') }}" class="sub-nav-item {{ request()->routeIs('admin.petugas.*') ? 'active' : '' }}">Kelola Petugas</a>
                        @endif
                    </div>
                </div>
            @endif

            <!-- DROPDOWN: DATA MASTER -->
            @if($currentUser->hasPermission('wilayah.view') || $currentUser->hasPermission('jenis_retribusi.view') || $currentUser->hasPermission('tarif.view'))
                @php
                    $isMasterActive = request()->routeIs('admin.wilayah.*') || request()->routeIs('admin.jenis-retribusi.*') || request()->routeIs('admin.tarif.*');
                @endphp
                <div class="dropdown-group {{ $isMasterActive ? 'open' : '' }}" data-menu="master">
                    <button type="button" class="dropdown-toggle {{ $isMasterActive ? 'has-active' : '' }}" aria-expanded="{{ $isMasterActive ? 'true' : 'false' }}">
                        <div class="toggle-left">
                            <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round">
                                <ellipse cx="12" cy="5" rx="9" ry="3"/>
                                <path d="M3 5V19A9 3 0 0 0 21 19V5"/>
                                <path d="M3 12A9 3 0 0 0 21 12"/>
                            </svg>
                            <span>Data Master</span>
                        </div>
                        <svg class="chevron-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round">
                            <path d="m6 9 6 6 6-6"/>
                        </svg>
                    </button>
                    <div class="dropdown-content">
                        @if($currentUser->hasPermission('wilayah.view'))
                            <a href="{{ route('admin.wilayah.index') }}" class="sub-nav-item {{ request()->routeIs('admin.wilayah.*') ? 'active' : '' }}">Wilayah (Kec/Desa)</a>
                        @endif

                        @if($currentUser->hasPermission('jenis_retribusi.view'))
                            <a href="{{ route('admin.jenis-retribusi.index') }}" class="sub-nav-item {{ request()->routeIs('admin.jenis-retribusi.*') ? 'active' : '' }}">Jenis Retribusi</a>
                        @endif

                        @if($currentUser->hasPermission('tarif.view'))
                            <a href="{{ route('admin.tarif.index') }}" class="sub-nav-item {{ request()->routeIs('admin.tarif.*') ? 'active' : '' }}">Tarif Retribusi</a>
                        @endif
                    </div>
                </div>
            @endif

            @if($currentUser->isAdmin() || $currentUser->hasPermission('users.view') || $currentUser->hasPermission('roles.view') || $currentUser->isSuperAdmin() || $currentUser->hasPermission('banner.view'))
                <div class="nav-section-label">Komunikasi &amp; Sistem</div>
            @endif

            <!-- Broadcast Pengumuman FCM -->
            @if($currentUser->isAdmin())
                <a href="{{ route('admin.broadcast.index') }}" class="nav-item {{ request()->routeIs('admin.broadcast.*') ? 'active' : '' }}">
                    <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M11 5.882V19.24a1.76 1.76 0 0 1-3.417.592l-2.147-6.15M18 13a3 3 0 1 0 0-6M5.436 13.683A4.001 4.001 0 0 1 7 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 0 1-1.564-.317z"/>
                    </svg>
                    <span>Broadcast Notifikasi</span>
                </a>
            @endif

            <!-- DROPDOWN: SISTEM -->
            @if($currentUser->hasPermission('users.view') || $currentUser->hasPermission('roles.view') || $currentUser->isSuperAdmin() || $currentUser->hasPermission('banner.view'))
                @php
                    $isSysActive = request()->routeIs('admin.pengguna.*') || request()->routeIs('admin.roles.*') || request()->routeIs('admin.banners.*') || request()->routeIs('admin.pengaturan.*');
                @endphp
                <div class="dropdown-group {{ $isSysActive ? 'open' : '' }}" data-menu="sistem">
                    <button type="button" class="dropdown-toggle {{ $isSysActive ? 'has-active' : '' }}" aria-expanded="{{ $isSysActive ? 'true' : 'false' }}">
                        <div class="toggle-left">
                            <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M12.22 2h-.44a2 2 0 0 0-2 2v.18a2 2 0 0 1-1 1.73l-.43.25a2 2 0 0 1-2 0l-.15-.08a2 2 0 0 0-2.73.73l-.22.38a2 2 0 0 0 .73 2.73l.15.1a2 2 0 0 1 1 1.72v.51a2 2 0 0 1-1 1.74l-.15.09a2 2 0 0 0-.73 2.73l.22.38a2 2 0 0 0 2.73.73l.15-.08a2 2 0 0 1 2 0l.43.25a2 2 0 0 1 1 1.73V20a2 2 0 0 0 2 2h.44a2 2 0 0 0 2-2v-.18a2 2 0 0 1 1-1.73l.43-.25a2 2 0 0 1 2 0l.15.08a2 2 0 0 0 2.73-.73l.22-.39a2 2 0 0 0-.73-2.73l-.15-.08a2 2 0 0 1-1-1.74v-.5a2 2 0 0 1 1-1.74l.15-.09a2 2 0 0 0 .73-2.73l-.22-.38a2 2 0 0 0-2.73-.73l-.15.08a2 2 0 0 1-2 0l-.43-.25a2 2 0 0 1-1-1.73V4a2 2 0 0 0-2-2z"/>
                                <circle cx="12" cy="12" r="3"/>
                            </svg>
                            <span>Sistem</span>
                        </div>
                        <svg class="chevron-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round">
                            <path d="m6 9 6 6 6-6"/>
                        </svg>
                    </button>
                    <div class="dropdown-content">
                        @if($currentUser->hasPermission('users.view'))
                            <a href="{{ route('admin.pengguna.index') }}" class="sub-nav-item {{ request()->routeIs('admin.pengguna.*') ? 'active' : '' }}">Pengguna</a>
                        @endif

                        @if($currentUser->hasPermission('roles.view'))
                            <a href="{{ route('admin.roles.index') }}" class="sub-nav-item {{ request()->routeIs('admin.roles.*') ? 'active' : '' }}">Role &amp; Hak Akses</a>
                        @endif

                        @if($currentUser->isSuperAdmin() || $currentUser->hasPermission('banner.view'))
                            <a href="{{ route('admin.banners.index') }}" class="sub-nav-item {{ request()->routeIs('admin.banners.*') ? 'active' : '' }}">Banner Slideshow</a>
                        @endif

                        @if($currentUser->isSuperAdmin() || $currentUser->hasRole('admin_dinas') || $currentUser->role === 'admin_dinas')
                            <a href="{{ route('admin.pengaturan.index') }}" class="sub-nav-item {{ request()->routeIs('admin.pengaturan.*') ? 'active' : '' }}">Siklus Pengambilan</a>
                        @endif
                    </div>
                </div>
            @endif

        </nav>

        <div class="sidebar-footer">
            <div class="sidebar-footer-card">
                <span class="sidebar-status-dot" aria-hidden="true"></span>
                <div class="sidebar-footer-meta">
                    <strong>Sistem Aktif</strong>
                    <span>API Mobile &amp; FCM Online</span>
                </div>
            </div>
        </div>

    </aside>

    <div class="app-main">

        <header class="app-topbar">
            <div class="topbar-left">
                <button type="button" class="menu-toggle-btn" id="menuToggleBtn" aria-label="Buka menu navigasi" aria-expanded="false" aria-controls="appSidebar">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="4" x2="20" y1="6" y2="6"/>
                        <line x1="4" x2="20" y1="12" y2="12"/>
                        <line x1="4" x2="20" y1="18" y2="18"/>
                    </svg>
                </button>
                <div class="topbar-title-group">
                    <span class="topbar-eyebrow">Portal Administrasi Retribusi</span>
                    <strong class="topbar-title">@yield('page-title', 'Dashboard')</strong>
                </div>
            </div>

            <div class="topbar-profile">
                <div class="user-chip">
                    <div class="user-avatar" aria-hidden="true">{{ $initials }}</div>
                    <div class="user-meta">
                        <span class="user-name">{{ $currentUser->nama_lengkap }}</span>
                        <span class="user-role">{{ $roleLabel }}</span>
                    </div>
                </div>

                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="btn-logout">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                            <polyline points="16 17 21 12 16 7"/>
                            <line x1="21" x2="9" y1="12" y2="12"/>
                        </svg>
                        <span>Keluar</span>
                    </button>
                </form>
            </div>
        </header>

        <main class="app-content">
            @yield('content')
        </main>

    </div>

</div>

<script>
    document.addEventListener("DOMContentLoaded", function () {
        // 1. Mobile Navigation Drawer
        const shell = document.getElementById('appShell');
        const toggleBtn = document.getElementById('menuToggleBtn');
        const backdrop = document.getElementById('sidebarBackdrop');

        function setDrawer(open) {
            if (!shell || !toggleBtn) return;
            shell.classList.toggle('drawer-open', open);
            toggleBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
        }

        if (toggleBtn) {
            toggleBtn.addEventListener('click', function () {
                setDrawer(!shell.classList.contains('drawer-open'));
            });
        }
        if (backdrop) {
            backdrop.addEventListener('click', function () {
                setDrawer(false);
            });
        }
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && shell?.classList.contains('drawer-open')) {
                setDrawer(false);
            }
        });

        // 2. Sidebar Dropdown Accordion
        document.querySelectorAll('.dropdown-toggle').forEach(function (toggle) {
            toggle.addEventListener('click', function (e) {
                e.preventDefault();
                const group = this.closest('.dropdown-group');
                if (group) {
                    const isOpen = group.classList.toggle('open');
                    this.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
                }
            });
        });

        // 3. Intercept native onsubmit="return confirm(...)" with SweetAlert2
        document.querySelectorAll("form").forEach(function (form) {
            const onsubmitAttr = form.getAttribute("onsubmit");
            if (onsubmitAttr && onsubmitAttr.includes("confirm(")) {
                const match = onsubmitAttr.match(/confirm\(['"](.+?)['"]\)/);
                const message = match ? match[1] : 'Apakah Anda yakin ingin melanjutkan tindakan ini?';

                form.removeAttribute("onsubmit");

                form.addEventListener("submit", function (e) {
                    e.preventDefault();
                    Swal.fire({
                        title: 'Konfirmasi Tindakan',
                        text: message,
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonColor: '#dc2626',
                        cancelButtonColor: '#64748b',
                        confirmButtonText: 'Ya, Lanjutkan',
                        cancelButtonText: 'Batal',
                        reverseButtons: true
                    }).then((result) => {
                        if (result.isConfirmed) {
                            form.submit();
                        }
                    });
                });
            }
        });
    });
</script>

@if(session('success'))
    <script>
        document.addEventListener("DOMContentLoaded", function () {
            Swal.fire({
                icon: 'success',
                title: 'Berhasil!',
                text: @json(session('success')),
                confirmButtonColor: '#059669',
                timer: 2500,
                timerProgressBar: true
            });
        });
    </script>
@endif

@if(session('error'))
    <script>
        document.addEventListener("DOMContentLoaded", function () {
            Swal.fire({
                icon: 'error',
                title: 'Terjadi Kesalahan!',
                text: @json(session('error')),
                confirmButtonColor: '#dc2626'
            });
        });
    </script>
@endif

@if(session('warning'))
    <script>
        document.addEventListener("DOMContentLoaded", function () {
            Swal.fire({
                icon: 'warning',
                title: 'Peringatan!',
                text: @json(session('warning')),
                confirmButtonColor: '#d97706'
            });
        });
    </script>
@endif

@if(session('info'))
    <script>
        document.addEventListener("DOMContentLoaded", function () {
            Swal.fire({
                icon: 'info',
                title: 'Informasi',
                text: @json(session('info')),
                confirmButtonColor: '#059669'
            });
        });
    </script>
@endif

@stack('scripts')

</body>
</html>
