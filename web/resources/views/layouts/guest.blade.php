<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>Akses Redaksi · {{ config('app.pemilik') }}</title>

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans text-slate-900 antialiased bg-slate-50 min-h-screen flex flex-col">
        <header class="bg-white border-b border-slate-200">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
                <a href="{{ route('kasus.berita.daftar') }}" class="flex items-center gap-2.5">
                    <span class="inline-flex h-9 w-9 items-center justify-center rounded-lg bg-indigo-600 text-white font-bold text-sm">
                        PB
                    </span>
                    <div class="leading-tight">
                        <span class="block text-sm font-bold text-slate-900">Portal Berita Kampus</span>
                        <span class="block text-[11px] text-slate-500">{{ config('app.pemilik') }}</span>
                    </div>
                </a>
                <a href="{{ route('kasus.berita.daftar') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-800">
                    &larr; Kembali ke Portal Berita
                </a>
            </div>
        </header>

        <div class="flex-1 flex flex-col justify-center items-center px-4 py-10">
            <div class="w-full sm:max-w-md text-center mb-5">
                <span class="inline-flex items-center gap-1.5 rounded-full bg-indigo-50 px-3 py-1 text-xs font-medium text-indigo-700 border border-indigo-200">
                    Khusus Redaksi &amp; Pengelola Konten
                </span>
                <p class="mt-2 text-xs text-slate-500">
                    Membaca berita &amp; melihat buku tamu bersifat publik tanpa login. Login diperlukan untuk menulis berita dan mengunggah berkas ke S3.
                </p>
            </div>

            <div class="w-full sm:max-w-md px-6 py-6 bg-white shadow-sm border border-slate-200 rounded-2xl">
                {{ $slot }}
            </div>
        </div>
    </body>
</html>
