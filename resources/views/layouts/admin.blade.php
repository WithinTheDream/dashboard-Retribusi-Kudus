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
    $roleLabel = $currentUser->roleRelation?->display_name ?? ucfirst(str_replace('_', ' ', $currentUser->canonicalRole()));

    $hasOpsMenu = $currentUser->hasPermission('wajib_retribusi.view')
        || $currentUser->hasPermission('pengajuan.view')
        || $currentUser->hasPermission('tagihan.view')
        || $currentUser->hasPermission('pembayaran.view')
        || $currentUser->hasPermission('setoran.view')
        || $currentUser->hasPermission('petugas.view')
        || $currentUser->hasPermission('pengambilan.view');

    $hasMasterMenu = $currentUser->hasPermission('wilayah.view')
        || $currentUser->hasPermission('jenis_retribusi.view')
        || $currentUser->hasPermission('tarif.view')
        || $currentUser->hasPermission('tps.view');

    $hasReportMenu = $currentUser->hasPermission('laporan.view')
        || $currentUser->hasPermission('audit.view');

    $hasSystemMenu = $currentUser->hasPermission('users.view')
        || $currentUser->hasPermission('roles.view')
        || $currentUser->hasPermission('banner.view')
        || $currentUser->hasPermission('broadcast.view')
        || $currentUser->hasPermission('pengaturan.view');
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

        <nav class="sidebar-scroll" id="sidebarScroll">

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

            @if($hasOpsMenu || $hasMasterMenu)
                <div class="nav-section-label">Pengelolaan</div>
            @endif

            <!-- DROPDOWN: OPERASIONAL -->
            @if($hasOpsMenu)
                @php
                    $isOpActive = request()->routeIs('admin.wajib-retribusi.*')
                        || request()->routeIs('admin.pengajuan.*')
                        || request()->routeIs('admin.tagihan.*')
                        || request()->routeIs('admin.pembayaran.*')
                        || request()->routeIs('admin.setoran.*')
                        || request()->routeIs('admin.petugas.*')
                        || request()->routeIs('admin.pengambilan.*');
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

                        @if($currentUser->hasPermission('petugas.view'))
                            <a href="{{ route('admin.petugas.index') }}" class="sub-nav-item {{ request()->routeIs('admin.petugas.*') ? 'active' : '' }}">Kelola Petugas</a>
                        @endif

                        @if($currentUser->hasPermission('pengambilan.view'))
                            <a href="{{ route('admin.pengambilan.index') }}" class="sub-nav-item {{ request()->routeIs('admin.pengambilan.*') ? 'active' : '' }}">Monitoring Pengambilan</a>
                        @endif
                    </div>
                </div>
            @endif

            <!-- DROPDOWN: DATA MASTER -->
            @if($hasMasterMenu)
                @php
                    $isMasterActive = request()->routeIs('admin.wilayah.*')
                        || request()->routeIs('admin.jenis-retribusi.*')
                        || request()->routeIs('admin.tarif.*')
                        || request()->routeIs('admin.tps.*');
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

                        @if($currentUser->hasPermission('tps.view'))
                            <a href="{{ route('admin.tps.index') }}" class="sub-nav-item {{ request()->routeIs('admin.tps.*') ? 'active' : '' }}">Master TPS</a>
                        @endif
                    </div>
                </div>
            @endif

            @if($hasReportMenu)
                <div class="nav-section-label">Laporan &amp; Audit</div>

                @if($currentUser->hasPermission('laporan.view'))
                    <a href="{{ route('admin.laporan.index') }}" class="nav-item {{ request()->routeIs('admin.laporan.*') ? 'active' : '' }}">
                        <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M3 3v18h18"/>
                            <path d="m19 9-5 5-4-4-3 3"/>
                        </svg>
                        <span>Laporan Keuangan</span>
                    </a>
                @endif

                @if($currentUser->hasPermission('audit.view'))
                    <a href="{{ route('admin.audit-logs.index') }}" class="nav-item {{ request()->routeIs('admin.audit-logs.*') ? 'active' : '' }}">
                        <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10"/>
                            <path d="M12 8v4"/>
                            <path d="M12 16h.01"/>
                        </svg>
                        <span>Audit Log</span>
                    </a>
                @endif
            @endif

            <!-- DROPDOWN: SISTEM -->
            @if($hasSystemMenu)
                <div class="nav-section-label">Sistem</div>

                @php
                    $isSysActive = request()->routeIs('admin.pengguna.*')
                        || request()->routeIs('admin.roles.*')
                        || request()->routeIs('admin.banners.*')
                        || request()->routeIs('admin.broadcast.*')
                        || request()->routeIs('admin.pengaturan.*');
                @endphp
                <div class="dropdown-group {{ $isSysActive ? 'open' : '' }}" data-menu="sistem">
                    <button type="button" class="dropdown-toggle {{ $isSysActive ? 'has-active' : '' }}" aria-expanded="{{ $isSysActive ? 'true' : 'false' }}">
                        <div class="toggle-left">
                            <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M12.22 2h-.44a2 2 0 0 0-2 2v.18a2 2 0 0 1-1 1.73l-.43.25a2 2 0 0 1-2 0l-.15-.08a2 2 0 0 0-2.73.73l-.22.38a2 2 0 0 0 .73 2.73l.15.1a2 2 0 0 1 1 1.72v.51a2 2 0 0 1-1 1.74l-.15.09a2 2 0 0 0-.73 2.73l.22.38a2 2 0 0 0 2.73.73l.15-.08a2 2 0 0 1 2 0l.43.25a2 2 0 0 1 1 1.73V20a2 2 0 0 0 2 2h.44a2 2 0 0 0 2-2v-.18a2 2 0 0 1 1-1.73l.43-.25a2 2 0 0 1 2 0l.15.08a2 2 0 0 0 2.73-.73l.22-.39a2 2 0 0 0-.73-2.73l-.15-.08a2 2 0 0 1-1-1.74v-.5a2 2 0 0 1 1-1.74l.15-.09a2 2 0 0 0 .73-2.73l-.22-.38a2 2 0 0 0-2.73-.73l-.15.08a2 2 0 0 1-2 0l-.43-.25a2 2 0 0 1-1-1.73V4a2 2 0 0 0-2-2z"/>
                                <circle cx="12" cy="12" r="3"/>
                            </svg>
                            <span>Pengaturan Sistem</span>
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

                        @if($currentUser->hasPermission('banner.view'))
                            <a href="{{ route('admin.banners.index') }}" class="sub-nav-item {{ request()->routeIs('admin.banners.*') ? 'active' : '' }}">Banner Slideshow</a>
                        @endif

                        @if($currentUser->hasPermission('broadcast.view'))
                            <a href="{{ route('admin.broadcast.index') }}" class="sub-nav-item {{ request()->routeIs('admin.broadcast.*') ? 'active' : '' }}">Broadcast FCM</a>
                        @endif

                        @if($currentUser->hasPermission('pengaturan.view'))
                            <a href="{{ route('admin.pengaturan.index') }}" class="sub-nav-item {{ request()->routeIs('admin.pengaturan.*') ? 'active' : '' }}">Siklus &amp; Kontak Layanan</a>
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
                    <span>API Mobile &amp; Portal Online</span>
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
            {{-- Global Flash Feedback Banners (fallback + accessible inline notification for all CRUD operations) --}}
            @if(session('success'))
                <div class="ui-alert ui-alert-success" role="status" data-flash-alert>
                    <div style="display: flex; align-items: flex-start; justify-content: space-between; gap: 12px;">
                        <div><strong>Berhasil:</strong> {{ session('success') }}</div>
                        <button type="button" onclick="this.closest('[data-flash-alert]').remove()" aria-label="Tutup notifikasi" style="background: none; border: none; cursor: pointer; font-weight: 700; opacity: 0.7;">&times;</button>
                    </div>
                </div>
            @endif

            @if(session('error'))
                <div class="ui-alert ui-alert-error" role="alert" data-flash-alert>
                    <div style="display: flex; align-items: flex-start; justify-content: space-between; gap: 12px;">
                        <div><strong>Gagal:</strong> {{ session('error') }}</div>
                        <button type="button" onclick="this.closest('[data-flash-alert]').remove()" aria-label="Tutup notifikasi" style="background: none; border: none; cursor: pointer; font-weight: 700; opacity: 0.7;">&times;</button>
                    </div>
                </div>
            @endif

            @if(session('warning'))
                <div class="ui-alert ui-alert-warning" role="alert" data-flash-alert>
                    <div style="display: flex; align-items: flex-start; justify-content: space-between; gap: 12px;">
                        <div><strong>Peringatan:</strong> {{ session('warning') }}</div>
                        <button type="button" onclick="this.closest('[data-flash-alert]').remove()" aria-label="Tutup notifikasi" style="background: none; border: none; cursor: pointer; font-weight: 700; opacity: 0.7;">&times;</button>
                    </div>
                </div>
            @endif

            @if(session('info'))
                <div class="ui-alert ui-alert-info" role="status" data-flash-alert>
                    <div style="display: flex; align-items: flex-start; justify-content: space-between; gap: 12px;">
                        <div><strong>Informasi:</strong> {{ session('info') }}</div>
                        <button type="button" onclick="this.closest('[data-flash-alert]').remove()" aria-label="Tutup notifikasi" style="background: none; border: none; cursor: pointer; font-weight: 700; opacity: 0.7;">&times;</button>
                    </div>
                </div>
            @endif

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

        // 3. Sidebar Scroll Position Persistence
        const sidebarScroll = document.getElementById('sidebarScroll');
        if (sidebarScroll) {
            const savedScroll = sessionStorage.getItem('admin_sidebar_scroll');
            if (savedScroll !== null) {
                sidebarScroll.scrollTop = parseInt(savedScroll, 10);
            }
            sidebarScroll.addEventListener('scroll', function () {
                sessionStorage.setItem('admin_sidebar_scroll', sidebarScroll.scrollTop);
            });
            sidebarScroll.querySelectorAll('a').forEach(function (link) {
                link.addEventListener('click', function () {
                    sessionStorage.setItem('admin_sidebar_scroll', sidebarScroll.scrollTop);
                });
            });
        }

        // 4. Intercept native onsubmit="return confirm(...)" with SweetAlert2 (falls back to native confirm if offline)
        document.querySelectorAll("form").forEach(function (form) {
            const onsubmitAttr = form.getAttribute("onsubmit");
            if (onsubmitAttr && onsubmitAttr.includes("confirm(") && typeof Swal !== 'undefined') {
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
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: 'success',
                    title: @json(session('success')),
                    showConfirmButton: false,
                    timer: 3200,
                    timerProgressBar: true
                });
            }
        });
    </script>
@endif

@if(session('error'))
    <script>
        document.addEventListener("DOMContentLoaded", function () {
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'error',
                    title: 'Aksi Tidak Dapat Diproses',
                    text: @json(session('error')),
                    confirmButtonColor: '#dc2626',
                    confirmButtonText: 'Mengerti'
                });
            }
        });
    </script>
@endif

@if(session('warning'))
    <script>
        document.addEventListener("DOMContentLoaded", function () {
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'warning',
                    title: 'Peringatan',
                    text: @json(session('warning')),
                    confirmButtonColor: '#d97706',
                    confirmButtonText: 'Mengerti'
                });
            }
        });
    </script>
@endif

@if(session('info'))
    <script>
        document.addEventListener("DOMContentLoaded", function () {
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: 'info',
                    title: @json(session('info')),
                    showConfirmButton: false,
                    timer: 3500,
                    timerProgressBar: true
                });
            }
        });
    </script>
@endif

@stack('scripts')

</body>
</html>
