<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="csrf-token" content="{{ csrf_token() }}" />
    <title>@yield('title', $pageTitle ?? 'Dashboard') — Apotek Palem Mara</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>

<body>
    <div id="appShell" class="app-shell">
        <div id="sidebarBackdrop" class="sidebar-backdrop" aria-hidden="true"></div>

        @include('layouts.partials.sidebar')

        <div class="app-main">
            @include('layouts.partials.topbar')

            <main class="app-content" id="pageContainer">
                @yield('content')
            </main>
        </div>
    </div>

    @include('layouts.partials.modals')

    <div id="printArea"></div>

    <div
        class="toast-container"
        id="toastContainer"
        aria-live="polite"
        aria-atomic="true"
        data-flash-success="{{ session('success') }}"
        data-flash-warn="{{ session('warn') }}"
        data-flash-error="{{ session('error') }}"
    ></div>

    @stack('scripts')
</body>

</html>
