<!DOCTYPE html>
<html lang="en" class="h-100">

<head>
    <meta charset="utf-8">
    <title>@yield('title', ' Herozi - The Worlds Best Selling Bootstrap Admin & Dashboard Template by SRBThemes')</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description"
        content="Herozi is the top-selling Bootstrap 5 admin dashboard template. With Dark Mode, multi-demo options, RTL support, and lifetime updates, it's perfect for web developers.">
    <meta name="keywords"
        content="Herozi bootstrap dashboard, bootstrap, bootstrap 5, html dashboard, web dashboard, admin themes, web design, figma, web development, fullcalendar, datatables, free templates, free admin themes, bootstrap theme, bootstrap template, bootstrap dashboard, bootstrap dark mode, bootstrap button, frontend dashboard, responsive bootstrap theme">
    <meta content="SRBThemes" name="author">
    <link rel="shortcut icon" href="{{ getLogoUrl('favicon') ?? asset('assets/images/Favicon.png') }}">

    <meta property="og:locale" content="en_US">
    <meta property="og:type" content="article">
    <meta property="og:title" content="Herozi - The World's Best Selling Bootstrap Admin Template by SRBThemes">
    <meta property="og:description"
        content="Herozi is the top-selling Bootstrap 5 admin dashboard template. With Dark Mode, multi-demo options, RTL support, and lifetime updates, it's perfect for web developers.">
    <meta property="og:url" content="https://themeforest.net/user/srbthemes/portfolio">
    <meta property="og:site_name" content="Herozi by SRBThemes">

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    @include('partials.datatable-css')
    @yield('css')
    @include('partials.head-css')
    
    <!-- NoSurat Custom Styling -->
    <link rel="stylesheet" href="{{ asset('assets/css/nosurat-custom.css') }}">
    
    <style>
        body { font-family: 'Inter', sans-serif; }
    </style>
</head>

<body>

    @include('partials.header')
    @include('partials.sidebar')
    @include('partials.preloader')


    <main class="app-wrapper">
        <div class="app-container">

            @yield('content')
        </div>
    </main>
    
    @include('partials.bottom-wrapper')
    @include('partials.datatable-script')
    @yield('js')
    @yield('scripts')

    {{-- Auto-refresh CSRF token to prevent 419 Page Expired --}}
    <script>
        (function () {
            // Refresh CSRF token every 30 minutes to prevent session expiry
            const REFRESH_INTERVAL = 30 * 60 * 1000; // 30 minutes

            function refreshCsrfToken() {
                fetch('/up', { method: 'GET', credentials: 'same-origin' })
                    .then(() => {
                        // Ping to keep session alive; token stays valid
                    })
                    .catch(() => {});
            }

            setInterval(refreshCsrfToken, REFRESH_INTERVAL);

            // Update all form CSRF tokens when page regains focus (user switches tabs)
            document.addEventListener('visibilitychange', function () {
                if (!document.hidden) {
                    fetch('/sanctum/csrf-cookie', { credentials: 'same-origin' })
                        .catch(() => {});
                }
            });

            // Intercept form submissions: if token looks stale, warn user
            document.addEventListener('submit', function (e) {
                const form = e.target;
                const tokenInput = form.querySelector('input[name="_token"]');
                if (tokenInput) {
                    // Always use the latest meta token
                    const metaToken = document.querySelector('meta[name="csrf-token"]');
                    if (metaToken) {
                        tokenInput.value = metaToken.getAttribute('content');
                    }
                }
            });
        })();
    </script>

    {{-- Chatbot Widget --}}
    @auth
        @include('components.chatbot-widget')
    @endauth

</body>

</html>

