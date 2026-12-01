@php($role = auth()->user()->role)
<aside class="sidebar" id="sidebar">
    <a class="brand" href="{{ auth()->user()->dashboardRoute() }}">
        <img src="{{ asset('images/logo-itsa2.png') }}" alt="Logo ITSA">
        <span><strong>ITSA <em>EVENTS</em></strong><small>Sistem Kegiatan ITSA</small></span>
    </a>
    <a class="sidebar-user" href="{{ $role === 'student' ? route('student.profile.show') : '#' }}">
        <img src="{{ auth()->user()->avatar ?: asset('images/no-picture.jpg') }}" alt="Foto profil">
        <strong>{{ auth()->user()->name }}</strong>
        <span>{{ $role === 'student' ? 'Mahasiswa' : ($role === 'kaprodi' ? 'Kaprodi' : 'Administrator') }}</span>
    </a>
    <nav class="side-nav" aria-label="Navigasi utama">
        @if($role === 'student')
            <a class="nav-link {{ request()->routeIs('student.dashboard') ? 'active' : '' }}" href="{{ route('student.dashboard') }}"><i data-lucide="layout-dashboard"></i>Dashboard</a>
            <a class="nav-link {{ request()->routeIs('student.submissions.*','student.events.*') ? 'active' : '' }}" href="{{ route('student.submissions.index') }}"><i data-lucide="file-plus-2"></i>Mengajukan Kegiatan</a>
            <a class="nav-link {{ request()->routeIs('student.history.*') ? 'active' : '' }}" href="{{ route('student.history.index') }}"><i data-lucide="history"></i>History</a>
            <a class="nav-link {{ request()->routeIs('student.contact') ? 'active' : '' }}" href="{{ route('student.contact') }}"><i data-lucide="mail"></i>Kontak Admin</a>
        @elseif($role === 'admin')
            <a class="nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}" href="{{ route('admin.dashboard') }}"><i data-lucide="layout-dashboard"></i>Dashboard</a>
            <a class="nav-link {{ request()->routeIs('admin.proposals.*') ? 'active' : '' }}" href="{{ route('admin.proposals.index') }}"><i data-lucide="file-check-2"></i>Pengajuan Proposal</a>
            <a class="nav-link {{ request()->routeIs('admin.lpj.*') ? 'active' : '' }}" href="{{ route('admin.lpj.index') }}"><i data-lucide="clipboard-check"></i>Pengajuan LPJ</a>
            <a class="nav-link {{ request()->routeIs('admin.history.*') ? 'active' : '' }}" href="{{ route('admin.history.index') }}"><i data-lucide="history"></i>History Kegiatan</a>
        @else
            <a class="nav-link {{ request()->routeIs('kaprodi.dashboard') ? 'active' : '' }}" href="{{ route('kaprodi.dashboard') }}"><i data-lucide="layout-dashboard"></i>Dashboard</a>
            <a class="nav-link {{ request()->routeIs('kaprodi.proposals.*') ? 'active' : '' }}" href="{{ route('kaprodi.proposals.index') }}"><i data-lucide="file-check-2"></i>Pengajuan Proposal</a>
            <a class="nav-link {{ request()->routeIs('kaprodi.lpj.*') ? 'active' : '' }}" href="{{ route('kaprodi.lpj.index') }}"><i data-lucide="clipboard-check"></i>Pengajuan LPJ</a>
            <a class="nav-link {{ request()->routeIs('kaprodi.history.*') ? 'active' : '' }}" href="{{ route('kaprodi.history.index') }}"><i data-lucide="history"></i>History Kegiatan</a>
            <a class="nav-link {{ request()->routeIs('kaprodi.admin-requests.*') ? 'active' : '' }}" href="{{ route('kaprodi.admin-requests.index') }}"><i data-lucide="user-check"></i>Persetujuan Admin</a>
        @endif
    </nav>
    <div class="sidebar-bottom">
        <form method="POST" action="{{ route('logout') }}" data-confirm="Anda akan keluar dari Sistem Kegiatan ITSA. Lanjutkan?" data-confirm-title="Keluar dari sistem?">@csrf<button class="nav-link logout-link" type="submit"><i data-lucide="log-out"></i>Logout</button></form>
        <div class="sidebar-footnote">INSTITUTIONAL EVENT MANAGEMENT</div>
    </div>
</aside>
