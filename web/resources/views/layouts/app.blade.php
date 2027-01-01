<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.pemilik') }}</title>

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased bg-slate-50 text-slate-900 min-h-screen flex flex-col">
        @include('layouts.navigation')

        @isset($header)
            <div class="bg-white border-b border-slate-200">
                <div class="max-w-6xl mx-auto py-5 px-4 sm:px-6 lg:px-8">
                    {{ $header }}
                </div>
            </div>
        @endisset

        <main class="flex-1">
            {{ $slot }}
        </main>

        <footer class="border-t border-slate-200 bg-white mt-auto">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-5 flex flex-wrap items-center justify-between gap-3 text-xs text-slate-500">
                <p>{{ config('app.pemilik') }} &middot; Area Redaksi Terautentikasi</p>
                <div class="flex flex-wrap items-center gap-4">
                    <a href="{{ route('kasus.berita.daftar') }}" class="hover:text-slate-800">Portal Berita</a>
                    <a href="{{ route('kasus.berita.kelola') }}" class="hover:text-slate-800">Redaksi</a>
                    <a href="{{ route('berkas.index') }}" class="hover:text-slate-800">Berkas S3</a>
                    <a href="/health" class="hover:text-slate-800">Status Sistem</a>
                </div>
            </div>
        </footer>
    </body>
</html>
