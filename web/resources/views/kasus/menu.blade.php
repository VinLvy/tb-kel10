@if (($gaya ?? 'desktop') === 'ponsel')
    <x-responsive-nav-link :href="route('kasus.berita.kelola')" :active="request()->routeIs('kasus.berita.kelola', 'kasus.berita.edit')">
        Redaksi Berita
    </x-responsive-nav-link>
    <x-responsive-nav-link :href="route('kasus.berita.daftar')" :active="request()->routeIs('kasus.berita.daftar', 'kasus.berita.detail')">
        Portal Berita
    </x-responsive-nav-link>
@else
    <x-nav-link :href="route('kasus.berita.kelola')" :active="request()->routeIs('kasus.berita.kelola', 'kasus.berita.edit')">
        Redaksi Berita
    </x-nav-link>
    <x-nav-link :href="route('kasus.berita.daftar')" :active="request()->routeIs('kasus.berita.daftar', 'kasus.berita.detail')">
        Portal Berita
    </x-nav-link>
@endif
