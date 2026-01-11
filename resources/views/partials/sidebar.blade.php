<!-- START SIDEBAR -->
<aside class="app-sidebar">
    <!-- START BRAND LOGO -->
    <div class="app-sidebar-logo px-6 justify-content-center align-items-center">
        <a href="{{ route('home') }}">
            @php
                $logoUrl = getLogoUrl('logo');
                $faviconUrl = getLogoUrl('favicon');
                $appName = getAppSettings('app_name', 'NoSurat');
            @endphp
            @if($logoUrl)
                <img height="35" class="app-sidebar-logo-default" alt="{{ $appName }}" src="{{ $logoUrl }}">
            @else
                <span class="app-sidebar-logo-default fw-bold text-primary fs-4">{{ $appName }}</span>
            @endif
            @if($faviconUrl)
                <img height="40" class="app-sidebar-logo-minimize" alt="{{ $appName }}" src="{{ $faviconUrl }}">
            @else
                <span class="app-sidebar-logo-minimize fw-bold text-primary fs-5">{{ substr($appName, 0, 2) }}</span>
            @endif
        </a>
    </div>
    <!-- END BRAND LOGO -->
    <nav class="app-sidebar-menu nav nav-pills flex-column fs-6" id="sidebarMenu" aria-label="Main navigation">
        @include('partials.sidebar-menu-items')
    </nav>
</aside>
<!-- END SIDEBAR -->
<div class="horizontal-overlay"></div>

<!-- START SMALL SCREEN SIDEBAR -->
<div class="offcanvas offcanvas-md offcanvas-start small-screen-sidebar" data-bs-scroll="true" tabindex="-1" id="smallScreenSidebar" aria-labelledby="smallScreenSidebarLabel">
    <div class="offcanvas-header hstack border-bottom">
        <!-- START BRAND LOGO -->
        <div class="app-sidebar-logo">
            <a href="{{ route('home') }}">
                @if($logoUrl)
                    <img height="35" class="app-sidebar-logo-default h-25px" alt="{{ $appName }}" src="{{ $logoUrl }}">
                @else
                    <span class="fw-bold text-primary">{{ $appName }}</span>
                @endif
            </a>
        </div>
        <button type="button" class="btn-close bg-transparent" data-bs-dismiss="offcanvas" aria-label="Close">
            <i class="ri-close-line"></i>
        </button>
    </div>
    <div class="offcanvas-body p-0">
        <!-- START SIDEBAR -->
        <aside class="app-sidebar">
            <!-- END BRAND LOGO -->
            <nav class="app-sidebar-menu nav nav-pills flex-column fs-6" aria-label="Main navigation">
                @include('partials.sidebar-menu-items')
                
            </nav>
        </aside>
    </div>
</div>
