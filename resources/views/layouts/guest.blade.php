<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Laravel') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans text-slate-900 antialiased">
        <div class="grid min-h-screen place-items-center bg-slate-950 px-4 py-10">
            <div class="absolute inset-0 overflow-hidden" aria-hidden="true">
                <div class="absolute -left-32 -top-32 h-96 w-96 rounded-full bg-indigo-500/20 blur-3xl"></div>
                <div class="absolute -bottom-32 right-0 h-96 w-96 rounded-full bg-violet-500/10 blur-3xl"></div>
            </div>
            <div class="relative w-full max-w-md rounded-3xl border border-white/10 bg-white p-7 shadow-2xl shadow-black/20 sm:p-9">
                <div class="mb-8">
                    <span class="grid h-11 w-11 place-items-center rounded-2xl bg-indigo-600 text-white shadow-lg shadow-indigo-200">
                        <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M3 10.5 12 5l9 5.5-9 5.5-9-5.5Z" stroke-linejoin="round"/><path d="M6.5 12.5v4.5c3.2 2.2 7.8 2.2 11 0v-4.5M21 10.5V16" stroke-linecap="round"/></svg>
                    </span>
                    <p class="mt-5 text-sm font-bold text-indigo-600">Skolas informācijas sistēma</p>
                </div>
                {{ $slot }}
            </div>
        </div>
    </body>
</html>
