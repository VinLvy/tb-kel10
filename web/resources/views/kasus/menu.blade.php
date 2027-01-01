@if (($gaya ?? 'desktop') === 'ponsel')
    <a href="{{ route('kasus.berita.kelola') }}"
       class="block px-3 py-2 rounded-lg font-medium {{ request()->routeIs('kasus.berita.kelola', 'kasus.berita.edit') ? 'bg-indigo-50 text-indigo-700' : 'text-slate-700 hover:bg-slate-50' }}">
        Redaksi Berita
    </a>
@else
    <a href="{{ route('kasus.berita.kelola') }}"
       class="px-3 py-2 rounded-lg font-medium transition {{ request()->routeIs('kasus.berita.kelola', 'kasus.berita.edit') ? 'bg-indigo-50 text-indigo-700' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
        Redaksi
    </a>
@endif
