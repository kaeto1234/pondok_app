<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Dashboard') - Ponpes Roudlotut Tullab</title>
    @if (isset($yayasan) && $yayasan?->logo)
        <link rel="icon" type="image/x-icon" href="{{ asset('storage/' . $yayasan->logo) }}">
    @else
        <link rel="icon" type="image/png" href="{{ asset('assets/logo_ponpes.png') }}">
    @endif

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

    {{-- SweetAlert2 CSS --}}
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    {{-- Driver.js CSS --}}
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/driver.js@1.0.1/dist/driver.css" />

    <script src="//unpkg.com/alpinejs" defer></script>
    {{-- SweetAlert2 JS --}}
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <style>
        :root {
            --navy-primary: #1e3a5f;
            --navy-hover: #2a4a7a;
            --navy-sidebar: #0f2b4a;
        }

        .bg-navy-primary {
            background-color: #1e3a5f;
        }

        .bg-navy-sidebar {
            background-color: #0f2b4a;
        }

        .hover\:bg-navy-hover:hover {
            background-color: #2a4a7a;
        }

        .text-navy-primary {
            color: #1e3a5f;
        }

        .border-navy-primary {
            border-color: #1e3a5f;
        }

        .sidebar-transition {
            transition: transform 0.3s ease-in-out;
        }

        .sidebar-overlay {
            transition: opacity 0.3s ease-in-out;
        }

        .sidebar-scroll::-webkit-scrollbar {
            width: 4px;
        }

        .sidebar-scroll::-webkit-scrollbar-track {
            background: rgba(255, 255, 255, 0.05);
        }

        .sidebar-scroll::-webkit-scrollbar-thumb {
            background: rgba(255, 255, 255, 0.2);
            border-radius: 4px;
        }

        .sidebar-scroll::-webkit-scrollbar-thumb:hover {
            background: rgba(255, 255, 255, 0.3);
        }

        [x-cloak] {
            display: none !important;
        }
    </style>

    @stack('styles')
</head>

<body class="bg-gray-100">

    <!-- ==================== NAVBAR ==================== -->
    <nav class="bg-[#1e3a5f] text-white shadow-lg fixed top-0 left-0 right-0 z-50">
        <div class="px-4 md:px-6 py-3 flex justify-between items-center">
            <div class="flex items-center space-x-3">
                <button id="sidebarToggle"
                    class="lg:hidden text-white text-xl focus:outline-none hover:bg-white/10 p-2 rounded-lg transition">
                    <i class="fas fa-bars"></i>
                </button>
                <i class="fas fa-mosque text-2xl hidden sm:inline"></i>
                <div class="min-w-0">
                    <span class="font-bold text-sm sm:text-lg block truncate">
                        @if (session('user_role') == 'admin')
                            Admin Panel
                        @elseif(session('user_role') == 'guru')
                            Portal Guru
                        @else
                            Portal Wali Santri
                        @endif
                    </span>
                    <p class="text-xs text-white/70 hidden sm:block">Ponpes Roudlotut Tullab</p>
                </div>
            </div>

            <!-- KANAN: User + Panduan + Logout -->
            <div class="flex items-center space-x-2 sm:space-x-4">
                <span class="text-sm text-white/80 hidden md:inline">
                    <i class="fas fa-user mr-1"></i> {{ session('user_name') }}
                </span>
                <span class="text-sm text-white/80 md:hidden">
                    <i class="fas fa-user"></i>
                </span>

                {{-- TOMBOL PANDUAN --}}
                <button id="btn-show-tour"
                    class="text-white/80 hover:text-white transition p-2 rounded-lg hover:bg-white/10"
                    title="Lihat Panduan Aplikasi">
                    <i class="fas fa-question-circle text-lg"></i>
                </button>

                <form method="POST" action="{{ route('logout') }}" class="inline">
                    @csrf
                    <button type="submit"
                        class="text-white/80 hover:text-white transition p-2 rounded-lg hover:bg-white/10"
                        title="Logout">
                        <i class="fas fa-sign-out-alt text-lg"></i>
                    </button>
                </form>
            </div>
        </div>
    </nav>

    <div id="sidebarOverlay" class="sidebar-overlay fixed inset-0 bg-black/50 z-40 hidden lg:hidden opacity-0"></div>

    <!-- ==================== SIDEBAR ==================== -->
    <aside id="sidebar"
        class="sidebar-transition fixed top-0 lg:top-16 left-0 bottom-0 w-64 bg-[#0f2b4a] text-white shadow-lg z-50 lg:z-40 overflow-y-auto sidebar-scroll -translate-x-full lg:translate-x-0 pt-16 lg:pt-0">
        <div class="p-5">

            {{-- ===== MENU ADMIN ===== --}}
            @if (session('user_role') == 'admin')
                <div class="mb-6">
                    <h2 class="text-xs uppercase tracking-wider text-white/50 mb-2">Menu Utama</h2>
                    <ul class="space-y-1">
                        <li>
                            <a href="{{ route('admin.dashboard') }}"
                                class="flex items-center space-x-3 px-3 py-2 rounded-lg hover:bg-[#2a4a7a] transition {{ request()->routeIs('admin.dashboard') ? 'bg-[#2a4a7a]' : '' }}">
                                <i class="fas fa-tachometer-alt w-5"></i><span>Dashboard</span>
                            </a>
                        </li>
                    </ul>
                </div>
                <div class="mb-6">
                    <h2 class="text-xs uppercase tracking-wider text-white/50 mb-2">PPDB</h2>
                    <ul class="space-y-1">
                        <li><a href="{{ route('admin.ppdb.index') }}" id="tour-admin-ppdb"
                                class="flex items-center space-x-3 px-3 py-2 rounded-lg hover:bg-[#2a4a7a] transition {{ request()->routeIs('admin.ppdb.*') ? 'bg-[#2a4a7a]' : '' }}"><i
                                    class="fas fa-user-plus w-5"></i><span>Pendaftaran</span></a></li>
                        <li><a href="{{ route('admin.tahun-ajaran.index') }}" id="tour-admin-tahun"
                                class="flex items-center space-x-3 px-3 py-2 rounded-lg hover:bg-[#2a4a7a] transition {{ request()->routeIs('admin.tahun-ajaran.*') ? 'bg-[#2a4a7a]' : '' }}"><i
                                    class="fas fa-calendar-alt w-5"></i><span>Tahun Ajaran</span></a></li>
                        <li><a href="{{ route('admin.jenis-berkas.index') }}" id="tour-admin-berkas"
                                class="flex items-center space-x-3 px-3 py-2 rounded-lg hover:bg-[#2a4a7a] transition {{ request()->routeIs('admin.jenis-berkas.*') ? 'bg-[#2a4a7a]' : '' }}"><i
                                    class="fas fa-file-alt w-5"></i><span>Jenis Berkas</span></a></li>
                    </ul>
                    <p class="text-xs uppercase tracking-wider text-white/50 mb-2 mt-4">Akademik</p>
                    <ul class="space-y-1">
                        <li><a href="{{ route('admin.guru.index') }}" id="tour-admin-guru"
                                class="flex items-center space-x-3 px-3 py-2 rounded-lg hover:bg-[#2a4a7a] transition {{ request()->routeIs('admin.guru.*') ? 'bg-[#2a4a7a]' : '' }}"><i
                                    class="fas fa-chalkboard-teacher w-5"></i><span>Manajemen Guru</span></a></li>
                        <li><a href="{{ route('admin.tingkat-diniyah.index') }}" id="tour-admin-tingkat"
                                class="flex items-center space-x-3 px-3 py-2 rounded-lg hover:bg-[#2a4a7a] transition {{ request()->routeIs('admin.tingkat-diniyah.*') ? 'bg-[#2a4a7a]' : '' }}"><i
                                    class="fas fa-layer-group w-5"></i><span>Tingkat Diniyah</span></a></li>
                        <li><a href="{{ route('admin.mata-pelajaran.index') }}" id="tour-admin-mapel"
                                class="flex items-center space-x-3 px-3 py-2 rounded-lg hover:bg-[#2a4a7a] transition {{ request()->routeIs('admin.mata-pelajaran.*') ? 'bg-[#2a4a7a]' : '' }}"><i
                                    class="fas fa-book w-5"></i><span>Mata Pelajaran</span></a></li>
                        <li><a href="{{ route('admin.kurikulum.index') }}" id="tour-admin-kurikulum"
                                class="flex items-center space-x-3 px-3 py-2 rounded-lg hover:bg-[#2a4a7a] transition {{ request()->routeIs('admin.kurikulum.*') ? 'bg-[#2a4a7a]' : '' }}"><i
                                    class="fas fa-sitemap w-5"></i><span>Kurikulum</span></a></li>
                        <li><a href="{{ route('admin.jenis-ujian.index') }}" id="tour-admin-ujian"
                                class="flex items-center space-x-3 px-3 py-2 rounded-lg hover:bg-[#2a4a7a] transition {{ request()->routeIs('admin.jenis-ujian.*') ? 'bg-[#2a4a7a]' : '' }}"><i
                                    class="fas fa-star w-5"></i><span>Jenis Ujian</span></a></li>
                        <li><a href="{{ route('admin.jadwal-mengajar.index') }}" id="tour-admin-jadwal"
                                class="flex items-center space-x-3 px-3 py-2 rounded-lg hover:bg-[#2a4a7a] transition {{ request()->routeIs('admin.jadwal-mengajar.*') ? 'bg-[#2a4a7a]' : '' }}"><i
                                    class="fas fa-calendar-check w-5"></i><span>Jadwal Mengajar</span></a></li>
                        <li><a href="{{ route('admin.kitab.index') }}" id="tour-admin-kitab"
                                class="flex items-center space-x-3 px-3 py-2 rounded-lg hover:bg-[#2a4a7a] transition {{ request()->routeIs('admin.kitab.*') ? 'bg-[#2a4a7a]' : '' }}"><i
                                    class="fas fa-book-open w-5"></i><span>Kitab</span></a></li>
                        <li><a href="{{ route('admin.santri.index') }}" id="tour-admin-santri"
                                class="flex items-center space-x-3 px-3 py-2 rounded-lg hover:bg-[#2a4a7a] transition {{ request()->routeIs('admin.santri.*') ? 'bg-[#2a4a7a]' : '' }}"><i
                                    class="fas fa-user-graduate w-5"></i><span>Manajemen Santri</span></a></li>
                    </ul>
                </div>
                <div class="mb-6">
                    <h2 class="text-xs uppercase tracking-wider text-white/50 mb-2">Konten</h2>
                    <ul class="space-y-1">
                        <li><a href="{{ route('admin.posts.index') }}" id="tour-admin-post"
                                class="flex items-center space-x-3 px-3 py-2 rounded-lg hover:bg-[#2a4a7a] transition {{ request()->routeIs('admin.posts.index') ? 'bg-[#2a4a7a]' : '' }}"><i
                                    class="fas fa-newspaper w-5"></i><span>Artikel & Berita</span></a></li>
                        <li><a href="{{ route('admin.posts.pages') }}" id="tour-admin-page"
                                class="flex items-center space-x-3 px-3 py-2 rounded-lg hover:bg-[#2a4a7a] transition {{ request()->routeIs('admin.posts.pages') ? 'bg-[#2a4a7a]' : '' }}"><i
                                    class="fas fa-file-alt w-5"></i><span>Halaman Statis</span></a></li>
                        <li><a href="{{ route('admin.categories.index') }}" id="tour-admin-kategori"
                                class="flex items-center space-x-3 px-3 py-2 rounded-lg hover:bg-[#2a4a7a] transition {{ request()->routeIs('admin.categories.*') ? 'bg-[#2a4a7a]' : '' }}"><i
                                    class="fas fa-tags w-5"></i><span>Kategori</span></a></li>
                        <li><a href="{{ route('admin.menus.index') }}" id="tour-admin-menu"
                                class="flex items-center space-x-3 px-3 py-2 rounded-lg hover:bg-[#2a4a7a] transition {{ request()->routeIs('admin.menus.*') ? 'bg-[#2a4a7a]' : '' }}"><i
                                    class="fas fa-bars w-5"></i><span>Menu Navigasi</span></a></li>
                    </ul>
                </div>
                <div class="mb-6">
                    <h2 class="text-xs uppercase tracking-wider text-white/50 mb-2">Pengaturan</h2>
                    <ul class="space-y-1">
                        <li><a href="{{ route('admin.yayasan.index') }}" id="tour-admin-yayasan"
                                class="flex items-center space-x-3 px-3 py-2 rounded-lg hover:bg-[#2a4a7a] transition {{ request()->routeIs('admin.yayasan.*') ? 'bg-[#2a4a7a]' : '' }}"><i
                                    class="fas fa-building w-5"></i><span>Profil Yayasan</span></a></li>
                    </ul>
                </div>

                {{-- ===== MENU GURU ===== --}}
            @elseif(session('user_role') == 'guru')
                <div class="mb-6">
                    <h2 class="text-xs uppercase tracking-wider text-white/50 mb-2">Menu Utama</h2>
                    <ul class="space-y-1">
                        <li><a href="{{ route('guru.dashboard') }}"
                                class="flex items-center space-x-3 px-3 py-2 rounded-lg hover:bg-[#2a4a7a] transition {{ request()->routeIs('guru.dashboard') ? 'bg-[#2a4a7a]' : '' }}"><i
                                    class="fas fa-tachometer-alt w-5"></i><span>Dashboard</span></a></li>
                        <li><a href="{{ route('guru.absensi.index') }}" id="tour-guru-absensi"
                                class="flex items-center space-x-3 px-3 py-2 rounded-lg hover:bg-[#2a4a7a] transition {{ request()->routeIs('guru.absensi.*') ? 'bg-[#2a4a7a]' : '' }}"><i
                                    class="fas fa-clipboard-check w-5"></i><span>Absensi</span></a></li>
                        <li><a href="{{ route('guru.nilai.index') }}" id="tour-guru-nilai"
                                class="flex items-center space-x-3 px-3 py-2 rounded-lg hover:bg-[#2a4a7a] transition {{ request()->routeIs('guru.nilai.*') ? 'bg-[#2a4a7a]' : '' }}"><i
                                    class="fas fa-star w-5"></i><span>Nilai</span></a></li>
                        <li><a href="{{ route('guru.santri.index') }}" id="tour-guru-santri"
                                class="flex items-center space-x-3 px-3 py-2 rounded-lg hover:bg-[#2a4a7a] transition {{ request()->routeIs('guru.santri.*') ? 'bg-[#2a4a7a]' : '' }}"><i
                                    class="fas fa-users w-5"></i><span>Daftar Santri</span></a></li>
                        <li><a href="{{ route('guru.materi.index') }}" id="tour-guru-materi"
                                class="flex items-center space-x-3 px-3 py-2 rounded-lg hover:bg-[#2a4a7a] transition {{ request()->routeIs('guru.materi.*') ? 'bg-[#2a4a7a]' : '' }}"><i
                                    class="fas fa-book-open w-5"></i><span>Materi</span></a></li>
                    </ul>
                </div>

                {{-- ===== MENU WALI ===== --}}
            @else
                <div class="mb-6">
                    <h2 class="text-xs uppercase tracking-wider text-white/50 mb-2">Menu Utama</h2>
                    <ul class="space-y-1">
                        <li><a href="{{ route('wali.dashboard') }}"
                                class="flex items-center space-x-3 px-3 py-2 rounded-lg hover:bg-[#2a4a7a] transition {{ request()->routeIs('wali.dashboard') ? 'bg-[#2a4a7a]' : '' }}"><i
                                    class="fas fa-tachometer-alt w-5"></i><span>Dashboard</span></a></li>
                        <li><a href="{{ route('wali.santri.nilai') }}" id="tour-wali-nilai"
                                class="flex items-center space-x-3 px-3 py-2 rounded-lg hover:bg-[#2a4a7a] transition {{ request()->routeIs('wali.santri.nilai') ? 'bg-[#2a4a7a]' : '' }}"><i
                                    class="fas fa-star w-5"></i><span>Nilai</span></a></li>
                        <li><a href="{{ route('wali.santri.absensi') }}" id="tour-wali-absensi"
                                class="flex items-center space-x-3 px-3 py-2 rounded-lg hover:bg-[#2a4a7a] transition {{ request()->routeIs('wali.santri.absensi') ? 'bg-[#2a4a7a]' : '' }}"><i
                                    class="fas fa-clipboard-check w-5"></i><span>Absensi</span></a></li>
                        <li><a href="{{ route('wali.santri.materi') }}" id="tour-wali-materi"
                                class="flex items-center space-x-3 px-3 py-2 rounded-lg hover:bg-[#2a4a7a] transition {{ request()->routeIs('wali.santri.materi') ? 'bg-[#2a4a7a]' : '' }}"><i
                                    class="fas fa-book w-5"></i><span>Materi</span></a></li>
                    </ul>
                </div>
            @endif

        </div>
    </aside>

    <!-- ==================== MAIN CONTENT ==================== -->
    <main class="pt-16 lg:pl-64 min-h-screen transition-all duration-300">
        <div class="p-4 md:p-6">
            @yield('content')
        </div>
    </main>

    <!-- ==================== SCRIPT ==================== -->
    <script>
        // === SIDEBAR TOGGLE (MOBILE) ===
        const sidebar = document.getElementById('sidebar');
        const sidebarToggle = document.getElementById('sidebarToggle');
        const sidebarOverlay = document.getElementById('sidebarOverlay');

        function openSidebar() {
            sidebar.classList.remove('-translate-x-full');
            sidebarOverlay.classList.remove('hidden');
            setTimeout(() => {
                sidebarOverlay.classList.add('opacity-100');
            }, 10);
            document.body.style.overflow = 'hidden';
        }

        function closeSidebar() {
            sidebar.classList.add('-translate-x-full');
            sidebarOverlay.classList.remove('opacity-100');
            setTimeout(() => {
                sidebarOverlay.classList.add('hidden');
            }, 300);
            document.body.style.overflow = '';
        }
        if (sidebarToggle) {
            sidebarToggle.addEventListener('click', function() {
                if (sidebar.classList.contains('-translate-x-full')) {
                    openSidebar();
                } else {
                    closeSidebar();
                }
            });
        }
        if (sidebarOverlay) {
            sidebarOverlay.addEventListener('click', closeSidebar);
        }
        sidebar.querySelectorAll('a').forEach(link => {
            link.addEventListener('click', () => {
                if (window.innerWidth < 1024) {
                    closeSidebar();
                }
            });
        });
        window.addEventListener('resize', function() {
            if (window.innerWidth >= 1024) {
                sidebar.classList.remove('-translate-x-full');
                sidebarOverlay.classList.add('hidden');
                sidebarOverlay.classList.remove('opacity-100');
                document.body.style.overflow = '';
            } else {
                if (!sidebarOverlay.classList.contains('hidden')) {
                    sidebar.classList.remove('-translate-x-full');
                } else {
                    sidebar.classList.add('-translate-x-full');
                }
            }
        });

        // === SCROLL SIDEBAR PRESERVATION ===
        document.addEventListener('DOMContentLoaded', function() {
            const sidebarEl = document.getElementById('sidebar');
            if (!sidebarEl) return;
            const savedScroll = localStorage.getItem('sidebarScrollPos');
            if (savedScroll !== null) {
                sidebarEl.scrollTop = parseInt(savedScroll);
            }
            sidebarEl.addEventListener('scroll', function() {
                localStorage.setItem('sidebarScrollPos', sidebarEl.scrollTop);
            });
            sidebarEl.querySelectorAll('a').forEach(link => {
                link.addEventListener('click', function() {
                    localStorage.setItem('sidebarScrollPos', sidebarEl.scrollTop);
                });
            });
        });

        // === SWEETALERT2: FLASH MESSAGE HANDLER ===
        document.addEventListener("DOMContentLoaded", function() {
            if (typeof Swal === 'undefined') return;

            @if (session('success'))
                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil',
                    text: @json(session('success')),
                    timer: 3000,
                    showConfirmButton: false,
                    toast: true,
                    position: 'top-end'
                });
            @endif
            @if (session('error'))
                Swal.fire({
                    icon: 'error',
                    title: 'Gagal',
                    text: @json(session('error')),
                    confirmButtonText: 'Tutup',
                    confirmButtonColor: '#1e3a5f'
                });
            @endif
            @if (session('warning'))
                Swal.fire({
                    icon: 'warning',
                    title: 'Peringatan',
                    text: @json(session('warning')),
                    confirmButtonText: 'Tutup',
                    confirmButtonColor: '#1e3a5f'
                });
            @endif
            @if (session('info'))
                Swal.fire({
                    icon: 'info',
                    title: 'Info',
                    text: @json(session('info')),
                    timer: 3000,
                    showConfirmButton: false,
                    toast: true,
                    position: 'top-end'
                });
            @endif
        });

        // === SWEETALERT2 + FALLBACK CONFIRMATION HANDLER ===
        document.addEventListener('DOMContentLoaded', function() {
            const elements = document.querySelectorAll('[onclick*="confirm("], [onsubmit*="confirm("]');
            elements.forEach(el => {
                const attr = el.getAttribute('onclick') || el.getAttribute('onsubmit');
                const match = attr && attr.match(/confirm\(['"](.+?)['"]\)/);
                const message = match ? match[1] : 'Apakah Anda yakin?';
                el.removeAttribute('onclick');
                el.removeAttribute('onsubmit');
                el.setAttribute('data-confirm', message);
            });
        });

        function executeConfirmedAction(form, target) {
            if (form) {
                if (form.dataset.submitting === 'true') return;
                form.dataset.submitting = 'true';

                form.removeAttribute('data-confirm');
                form.querySelectorAll('[data-confirm]').forEach(el => {
                    el.removeAttribute('data-confirm');
                });

                form.submit();
            } else if (target && target.tagName === 'A') {
                if (target.dataset.navigating === 'true') return;
                target.dataset.navigating = 'true';
                window.location.href = target.href;
            }
        }

        document.addEventListener('click', function(e) {
            const target = e.target.closest('a, button, form');
            if (!target) return;
            const form = target.tagName === 'FORM' ? target : target.closest('form');
            const message = target.getAttribute('data-confirm') || (form ? form.getAttribute('data-confirm') :
                null);
            if (!message) return;

            e.preventDefault();
            e.stopPropagation();

            if (typeof Swal === 'undefined') {
                if (window.confirm(message)) {
                    executeConfirmedAction(form, target);
                }
                return;
            }

            Swal.fire({
                title: 'Konfirmasi',
                text: message,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc2626',
                cancelButtonColor: '#6b7280',
                confirmButtonText: 'Ya, Lanjutkan',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    executeConfirmedAction(form, target);
                }
            });
        });
    </script>

    <!-- Driver.js JS -->
    <script src="https://cdn.jsdelivr.net/npm/driver.js@1.0.1/dist/driver.js.iife.js"></script>

    {{-- SCRIPT GLOBAL PANDUAN --}}
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            if (typeof window.driver === 'undefined') return;

            const driver = window.driver.js.driver;
            const role = "{{ session('user_role') }}";

            let steps = [];
            let storageKey = '';

            if (role === 'admin') {
                storageKey = 'tour_admin_done';
                steps = [{
                        element: '#tour-admin-ppdb',
                        popover: {
                            title: 'Pendaftaran (PPDB)',
                            description: 'Kelola verifikasi santri baru di sini.',
                            side: "bottom",
                            align: 'start'
                        }
                    },
                    {
                        element: '#tour-admin-guru',
                        popover: {
                            title: 'Manajemen Guru',
                            description: 'Tambah, edit, dan atur akun untuk guru.',
                            side: "bottom",
                            align: 'start'
                        }
                    },
                    {
                        element: '#tour-admin-jadwal',
                        popover: {
                            title: 'Jadwal Mengajar',
                            description: 'Atur jadwal kelas untuk para guru.',
                            side: "bottom",
                            align: 'start'
                        }
                    },
                    {
                        element: '#tour-admin-santri',
                        popover: {
                            title: 'Manajemen Santri',
                            description: 'Data induk santri yang sudah terdaftar.',
                            side: "bottom",
                            align: 'start'
                        }
                    },
                    {
                        element: '#tour-admin-post',
                        popover: {
                            title: 'Artikel & Berita',
                            description: 'Buat konten atau berita untuk website pesantren.',
                            side: "bottom",
                            align: 'start'
                        }
                    },
                    {
                        element: '#tour-admin-yayasan',
                        popover: {
                            title: 'Profil Yayasan',
                            description: 'Atur identitas dan logo pesantren.',
                            side: "bottom",
                            align: 'start'
                        }
                    }
                ];
            } else if (role === 'guru') {
                storageKey = 'tour_guru_done';
                steps = [{
                        element: '#tour-guru-absensi',
                        popover: {
                            title: 'Menu Absensi',
                            description: 'Isi kehadiran santri di kelas yang Anda ajar.',
                            side: "bottom",
                            align: 'start'
                        }
                    },
                    {
                        element: '#tour-guru-nilai',
                        popover: {
                            title: 'Menu Nilai',
                            description: 'Input dan kelola nilai ujian santri.',
                            side: "bottom",
                            align: 'start'
                        }
                    },
                    {
                        element: '#tour-guru-santri',
                        popover: {
                            title: 'Daftar Santri',
                            description: 'Lihat daftar santri yang ada di tingkat Anda.',
                            side: "bottom",
                            align: 'start'
                        }
                    },
                    {
                        element: '#tour-guru-materi',
                        popover: {
                            title: 'Materi Pembelajaran',
                            description: 'Unggah file materi untuk santri.',
                            side: "bottom",
                            align: 'start'
                        }
                    }
                ];
            } else {
                storageKey = 'tour_wali_done';
                steps = [{
                        element: '#tour-wali-nilai',
                        popover: {
                            title: 'Nilai Santri',
                            description: 'Pantau hasil ujian anak Anda.',
                            side: "bottom",
                            align: 'start'
                        }
                    },
                    {
                        element: '#tour-wali-absensi',
                        popover: {
                            title: 'Absensi Santri',
                            description: 'Lihat rekap kehadiran anak Anda.',
                            side: "bottom",
                            align: 'start'
                        }
                    },
                    {
                        element: '#tour-wali-materi',
                        popover: {
                            title: 'Materi Belajar',
                            description: 'Unduh materi pelajaran dari guru.',
                            side: "bottom",
                            align: 'start'
                        }
                    }
                ];
            }

            function startTour() {
                const driverObj = driver({
                    showProgress: true,
                    nextBtnText: 'Lanjut',
                    prevBtnText: 'Kembali',
                    doneBtnText: 'Selesai',
                    steps: steps,
                    onDestroyed: () => {
                        localStorage.setItem(storageKey, 'true');
                    }
                });
                driverObj.drive();
            }

            if (!localStorage.getItem(storageKey)) {
                setTimeout(startTour, 500);
            }

            const btnTour = document.getElementById('btn-show-tour');
            if (btnTour) {
                btnTour.addEventListener('click', function() {
                    localStorage.removeItem(storageKey);
                    startTour();
                });
            }
        });
    </script>

    @stack('scripts')
</body>

</html>