{{-- NoSurat v4.0 Sidebar Menu --}}
<ul class="main-menu" id="all-menu-items" role="menu">
    

    
    {{-- Dashboard --}}
    <li class="slide">
        <a href="{{ route('user.dashboard') }}" class="side-menu__item {{ request()->routeIs('user.dashboard') ? 'active' : '' }}" role="menuitem">
            <span class="side_menu_icon"><i class="ri-dashboard-line"></i></span>
            <span class="side-menu__label">Dashboard</span>
        </a>
    </li>
    
    {{-- Letters Menu --}}
    <li class="slide">
        <a href="#!" class="side-menu__item {{ request()->routeIs('user.letters.*') ? 'active open' : '' }}" role="menuitem">
            <span class="side_menu_icon"><i class="ri-file-text-line"></i></span>
            <span class="side-menu__label">Surat</span>
            <i class="ri-arrow-down-s-line side-menu__angle"></i>
        </a>
        <ul class="slide-menu" role="menu">
            <li class="slide">
                <a href="{{ route('user.letters.index') }}" class="side-menu__item {{ request()->routeIs('user.letters.index') ? 'active' : '' }}" role="menuitem">
                    Semua Surat
                </a>
            </li>
            <li class="slide">
                <a href="{{ route('user.letters.create') }}" class="side-menu__item {{ request()->routeIs('user.letters.create') ? 'active' : '' }}" role="menuitem">
                    Buat Surat Baru
                </a>
            </li>
            <li class="slide">
                <a href="{{ route('user.letters.index', ['status' => 'draft']) }}" class="side-menu__item" role="menuitem">
                    Draft Surat
                </a>
            </li>
            <li class="slide">
                <a href="{{ route('user.letters.index', ['status' => 'pending_approval']) }}" class="side-menu__item" role="menuitem">
                    Menunggu Persetujuan
                </a>
            </li>
        </ul>
    </li>
    
    {{-- Profile --}}
    <li class="slide">
        <a href="{{ route('user.profile.show') }}" class="side-menu__item {{ request()->routeIs('user.profile.*') ? 'active' : '' }}" role="menuitem">
            <span class="side_menu_icon"><i class="ri-user-line"></i></span>
            <span class="side-menu__label">Profil</span>
        </a>
    </li>
    
    {{-- ====== ADMIN SECTION (Only visible to admins) ====== --}}
    @auth
        @if(auth()->user()->canAccessMasterData())
        <li class="menu-title" role="presentation">Administrasi</li>
        
        {{-- Admin Dashboard --}}
        <li class="slide">
            <a href="{{ route('admin.dashboard') }}" class="side-menu__item {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}" role="menuitem">
                <span class="side_menu_icon"><i class="ri-admin-line"></i></span>
                <span class="side-menu__label">Admin Dashboard</span>
            </a>
        </li>
        
        {{-- User Management --}}
        <li class="slide">
            <a href="{{ route('admin.users.index') }}" class="side-menu__item {{ request()->routeIs('admin.users.*') ? 'active' : '' }}" role="menuitem">
                <span class="side_menu_icon"><i class="ri-user-settings-line"></i></span>
                <span class="side-menu__label">Manajemen User</span>
            </a>
        </li>
        
        {{-- Master Data Menu --}}
        <li class="slide">
            <a href="#!" class="side-menu__item {{ request()->routeIs('admin.organizations.*') || request()->routeIs('admin.departments.*') || request()->routeIs('admin.branches.*') || request()->routeIs('admin.letter-types.*') || request()->routeIs('admin.positions.*') ? 'active open' : '' }}" role="menuitem">
                <span class="side_menu_icon"><i class="ri-database-2-line"></i></span>
                <span class="side-menu__label">Master Data</span>
                <i class="ri-arrow-down-s-line side-menu__angle"></i>
            </a>
            <ul class="slide-menu" role="menu">
                <li class="slide">
                    <a href="{{ route('admin.organizations.index') }}" class="side-menu__item {{ request()->routeIs('admin.organizations.*') ? 'active' : '' }}" role="menuitem">
                        <i class="ri-building-line me-2"></i> Organisasi
                    </a>
                </li>
                <li class="slide">
                    <a href="{{ route('admin.departments.index') }}" class="side-menu__item {{ request()->routeIs('admin.departments.*') ? 'active' : '' }}" role="menuitem">
                        <i class="ri-team-line me-2"></i> Departemen
                    </a>
                </li>
                <li class="slide">
                    <a href="{{ route('admin.branches.index') }}" class="side-menu__item {{ request()->routeIs('admin.branches.*') ? 'active' : '' }}" role="menuitem">
                        <i class="ri-map-pin-line me-2"></i> Cabang
                    </a>
                </li>
                <li class="slide">
                    <a href="{{ route('admin.positions.index') }}" class="side-menu__item {{ request()->routeIs('admin.positions.*') ? 'active' : '' }}" role="menuitem">
                        <i class="ri-user-star-line me-2"></i> Jabatan
                    </a>
                </li>
                <li class="slide">
                    <a href="{{ route('admin.letter-types.index') }}" class="side-menu__item {{ request()->routeIs('admin.letter-types.*') ? 'active' : '' }}" role="menuitem">
                        <i class="ri-file-list-3-line me-2"></i> Jenis Surat
                    </a>
                </li>
            </ul>
        </li>
        
        {{-- Reports --}}
        <li class="slide">
            <a href="{{ route('admin.reports.index') }}" class="side-menu__item {{ request()->routeIs('admin.reports.*') ? 'active' : '' }}" role="menuitem">
                <span class="side_menu_icon"><i class="ri-bar-chart-box-line"></i></span>
                <span class="side-menu__label">Laporan</span>
            </a>
        </li>
        
        {{-- Chatbot Q&A --}}
        <li class="slide">
            <a href="{{ route('admin.chatbot.index') }}" class="side-menu__item {{ request()->routeIs('admin.chatbot.*') ? 'active' : '' }}" role="menuitem">
                <span class="side_menu_icon"><i class="ri-robot-2-line"></i></span>
                <span class="side-menu__label">Chatbot Q&A</span>
            </a>
        </li>
        
        {{-- Settings (with submenu) --}}
        <li class="slide">
            <a href="#!" class="side-menu__item {{ request()->routeIs('admin.settings.*') ? 'active open' : '' }}" role="menuitem">
                <span class="side_menu_icon"><i class="ri-settings-3-line"></i></span>
                <span class="side-menu__label">Pengaturan</span>
                <i class="ri-arrow-down-s-line side-menu__angle"></i>
            </a>
            <ul class="slide-menu" role="menu">
                <li class="slide">
                    <a href="{{ route('admin.settings.index') }}" class="side-menu__item {{ request()->routeIs('admin.settings.index') ? 'active' : '' }}" role="menuitem">
                        <i class="ri-dashboard-line me-2"></i> Overview
                    </a>
                </li>
                <li class="slide">
                    <a href="{{ route('admin.settings.logo') }}" class="side-menu__item {{ request()->routeIs('admin.settings.logo') ? 'active' : '' }}" role="menuitem">
                        <i class="ri-image-line me-2"></i> Logo & Branding
                    </a>
                </li>
            </ul>
        </li>
        @endif
    @endauth
    
    {{-- ====== LOGOUT ====== --}}
    <li class="menu-title" role="presentation">Akun</li>
    <li class="slide">
        <form method="POST" action="{{ route('logout') }}" id="logout-form">
            @csrf
        </form>
        <a href="#" onclick="event.preventDefault(); document.getElementById('logout-form').submit();" class="side-menu__item" role="menuitem">
            <span class="side_menu_icon"><i class="ri-logout-box-r-line"></i></span>
            <span class="side-menu__label">Keluar</span>
        </a>
    </li>
</ul>
