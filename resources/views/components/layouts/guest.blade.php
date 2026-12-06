<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ isset($title) ? $title.' — SIBEL' : 'SIBEL — Manajemen Les Privat' }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-screen bg-background text-text antialiased">
    <div class="flex min-h-screen flex-col items-center justify-center px-4 py-10 sm:px-6">
        <div class="mb-6 text-center">
            <a href="{{ route('home') }}" class="inline-flex items-center gap-2.5 text-brand-900">
                <span class="flex h-10 w-10 items-center justify-center rounded-lg bg-brand-900 text-white">
                    <i class="fa-solid fa-book-open-reader text-base" aria-hidden="true"></i>
                </span>
                <span class="text-left">
                    <span class="block text-xl font-bold tracking-tight leading-none">SIBEL</span>
                    <span class="block text-xs text-muted mt-0.5">Manajemen Les Privat Mandiri</span>
                </span>
            </a>
        </div>

        <main class="w-full max-w-md rounded-xl border border-border bg-surface p-6 shadow-xs sm:p-8">
            @if (session('status'))
                <x-ui.alert variant="success" class="mb-5">
                    {{ session('status') }}
                </x-ui.alert>
            @endif

            {{ $slot }}
        </main>

        <footer class="mt-6 text-center text-xs text-muted">
            &copy; {{ date('Y') }} SIBEL. Sistem manajemen les privat untuk Tutor dan Wali Murid.
        </footer>
    </div>

    @livewireScripts
</body>
</html>
