<header class="topbar">
    <button class="icon-button menu-toggle" type="button" aria-label="Buka navigasi" aria-controls="sidebar" aria-expanded="false" data-sidebar-toggle><i data-lucide="menu"></i></button>
    <div class="topbar-context"><span class="eyebrow">SISTEM KEGIATAN ITSA</span><span class="topbar-title">@yield('page-title','Workspace')</span></div>
    <div class="topbar-user"><span class="topbar-date">{{ now()->translatedFormat('l, d F Y') }}</span><img src="{{ auth()->user()->avatar ?: asset('images/no-picture.jpg') }}" alt="Avatar"><span>{{ auth()->user()->name }}</span></div>
</header>
