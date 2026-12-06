<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ isset($title) ? $title.' — Tutor SIBEL' : 'Dashboard Tutor — SIBEL' }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body
    class="min-h-screen bg-background text-text antialiased"
    x-data="{
        mobileSidebarOpen: false,
        sidebarCollapsed: localStorage.getItem('sibel_tutor_sidebar') === 'collapsed',
        toggleSidebar() {
            if (window.innerWidth >= 1024) {
                this.sidebarCollapsed = !this.sidebarCollapsed;
                localStorage.setItem('sibel_tutor_sidebar', this.sidebarCollapsed ? 'collapsed' : 'expanded');
            } else {
                this.mobileSidebarOpen = !this.mobileSidebarOpen;
            }
        }
    }"
>
    <div class="min-h-screen lg:flex">
        {{-- Mobile overlay --}}
        <div
            x-show="mobileSidebarOpen"
            x-cloak
            @click="mobileSidebarOpen = false"
            class="fixed inset-0 z-30 bg-brand-950/50 lg:hidden"
            aria-hidden="true"
        ></div>

        {{-- Collapsible Sidebar (AdminLTE mini-rail on desktop, full-height flex sibling) --}}
        <aside
            :class="[
                mobileSidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0',
                sidebarCollapsed ? 'lg:w-[4.5rem]' : 'lg:w-64'
            ]"
            class="fixed inset-y-0 left-0 z-40 h-screen w-64 shrink-0 border-r border-brand-800 bg-brand-950 text-white transition-all duration-200 lg:static lg:h-auto lg:min-h-screen"
        >
            <div class="sibel-sidebar-inner flex h-screen flex-col lg:sticky lg:top-0">
            <div
                :class="sidebarCollapsed ? 'lg:justify-center lg:px-0' : 'px-5'"
                class="flex h-16 shrink-0 items-center justify-between border-b border-brand-800 px-5"
            >
                <a href="{{ route('tutor.dashboard') }}" class="flex items-center gap-2.5" title="SIBEL — Area Tutor">
                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-brand-600 text-white">
                        <i class="fa-solid fa-book-open-reader text-sm" aria-hidden="true"></i>
                    </span>
                    <div :class="sidebarCollapsed ? 'lg:hidden' : ''">
                        <span class="block text-base font-bold leading-none">SIBEL</span>
                        <span class="block text-[11px] text-white/60 mt-0.5">Area Tutor</span>
                    </div>
                </a>
                <button
                    type="button"
                    @click="mobileSidebarOpen = false"
                    class="rounded-lg p-1.5 text-white/70 hover:bg-brand-800 hover:text-white lg:hidden cursor-pointer"
                    aria-label="Tutup menu navigasi"
                >
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                </button>
            </div>

            @php
                $tutorNav = [
                    ['route' => 'tutor.dashboard', 'active' => ['tutor.dashboard'], 'icon' => 'fa-solid fa-house', 'label' => 'Dashboard'],
                    ['route' => 'tutor.students-parents', 'active' => ['tutor.students-parents', 'tutor.onboard', 'tutor.students.*', 'tutor.parents.*'], 'icon' => 'fa-solid fa-users', 'label' => 'Siswa & Wali Murid'],
                    ['route' => 'tutor.schedules', 'active' => ['tutor.schedules'], 'icon' => 'fa-regular fa-calendar', 'label' => 'Jadwal Les'],
                    ['route' => 'tutor.sessions', 'active' => ['tutor.sessions'], 'icon' => 'fa-solid fa-chalkboard-user', 'label' => 'Sesi Pembelajaran'],
                    ['route' => 'tutor.materials-assignments', 'active' => ['tutor.materials-assignments'], 'icon' => 'fa-solid fa-book-open', 'label' => 'Materi & Tugas'],
                    ['route' => 'tutor.assessments-reports', 'active' => ['tutor.assessments-reports'], 'icon' => 'fa-solid fa-chart-line', 'label' => 'Penilaian & Laporan'],
                    ['route' => 'tutor.packages-rates', 'active' => ['tutor.packages-rates'], 'icon' => 'fa-solid fa-tags', 'label' => 'Paket Belajar'],
                    ['route' => 'tutor.invoices', 'active' => ['tutor.invoices'], 'icon' => 'fa-solid fa-file-invoice-dollar', 'label' => 'Tagihan & Pembayaran'],
                    ['route' => 'tutor.finance', 'active' => ['tutor.finance'], 'icon' => 'fa-solid fa-wallet', 'label' => 'Keuangan'],
                    ['route' => 'tutor.messages', 'active' => ['tutor.messages'], 'icon' => 'fa-regular fa-comments', 'label' => 'Pesan'],
                    ['route' => 'tutor.profile', 'active' => ['tutor.profile'], 'icon' => 'fa-solid fa-sliders', 'label' => 'Profil & Pengaturan'],
                ];
            @endphp

            <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-1" aria-label="Navigasi Tutor">
                @foreach ($tutorNav as $item)
                    @php $isActive = request()->routeIs(...$item['active']); @endphp
                    <a
                        href="{{ route($item['route']) }}"
                        title="{{ $item['label'] }}"
                        :class="sidebarCollapsed ? 'lg:justify-center lg:px-0' : ''"
                        class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition-colors {{ $isActive ? 'bg-brand-600 text-white' : 'text-white/75 hover:bg-brand-900 hover:text-white' }}"
                    >
                        <i class="{{ $item['icon'] }} w-4 shrink-0 text-center" aria-hidden="true"></i>
                        <span :class="sidebarCollapsed ? 'lg:hidden' : ''" class="truncate">{{ $item['label'] }}</span>
                    </a>
                @endforeach
            </nav>

            <div class="shrink-0 border-t border-brand-800 p-3">
                <div :class="sidebarCollapsed ? 'lg:justify-center' : ''" class="flex items-center gap-3 px-1">
                    <div
                        title="{{ auth()->user()->name }}"
                        class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-brand-700 text-xs font-semibold uppercase text-white"
                    >
                        {{ mb_substr(auth()->user()->name, 0, 2) }}
                    </div>
                    <div :class="sidebarCollapsed ? 'lg:hidden' : ''" class="min-w-0 flex-1">
                        <p class="truncate text-sm font-medium text-white">{{ auth()->user()->name }}</p>
                        <p class="truncate text-xs text-white/60">{{ auth()->user()->role->label() }}</p>
                    </div>
                </div>
                <form
                    method="POST"
                    action="{{ route('logout') }}"
                    class="mt-3"
                    @submit.prevent="window.sibelConfirm({ title: 'Keluar dari SIBEL?', text: 'Anda akan keluar dari sesi akun Tutor saat ini.', confirmText: 'Ya, Keluar', icon: 'question', danger: false }).then(ok => { if (ok) $el.submit(); })"
                >
                    @csrf
                    <button
                        type="submit"
                        title="Keluar"
                        class="flex w-full items-center justify-center gap-2 rounded-lg border border-brand-800 px-3 py-2 text-xs font-medium text-white/80 hover:bg-brand-900 hover:text-white cursor-pointer"
                    >
                        <i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i>
                        <span :class="sidebarCollapsed ? 'lg:hidden' : ''">Keluar</span>
                    </button>
                </form>
            </div>
            </div>
        </aside>

        {{-- Main content --}}
        <div class="flex min-h-screen min-w-0 flex-1 flex-col">
            <header class="sticky top-0 z-20 flex h-16 items-center justify-between border-b border-border bg-surface px-4 sm:px-6">
                <div class="flex items-center gap-3">
                    <button
                        type="button"
                        @click="toggleSidebar()"
                        class="rounded-lg border border-border p-2 text-muted hover:bg-background hover:text-text cursor-pointer"
                        aria-label="Perluas atau ciutkan sidebar"
                        title="Perluas / Ciutkan Sidebar"
                    >
                        <i class="fa-solid fa-bars" aria-hidden="true"></i>
                    </button>
                    <h1 class="text-base font-semibold text-text sm:text-lg">{{ $title ?? 'Dashboard Tutor' }}</h1>
                </div>

                <div class="flex items-center gap-3">
                    <livewire:tutor.global-search />
                    <x-ui.badge variant="brand" icon="fa-solid fa-chalkboard-user">
                        Tutor
                    </x-ui.badge>
                </div>
            </header>

            <main class="mx-auto w-full max-w-6xl flex-1 px-4 py-6 sm:px-6">
                @if (session('status'))
                    <x-ui.alert variant="success" class="mb-5">
                        {{ session('status') }}
                    </x-ui.alert>
                @endif

                {{ $slot }}
            </main>
        </div>
    </div>

    @livewireScripts
</body>
</html>
