<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-slate-50">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'TPS Portal — OMDD Key Person Development')</title>
    @include('partials.theme')
</head>
<body class="h-full overflow-hidden bg-[#f4f7fc] text-slate-800 antialiased selection:bg-blue-600 selection:text-white">

    <div class="flex h-screen overflow-hidden">

        <!-- Sidebar Component -->
        @include('partials.sidebar')

        <!-- Main Content Area Wrapper -->
        <div class="flex-1 flex flex-col min-w-0 overflow-hidden">

            <!-- Navbar Component -->
            @include('partials.navbar')

            <!-- Main Scrollable Content -->
            <main class="flex-1 overflow-y-auto min-h-0 p-4 md:p-6 lg:p-8 space-y-6">
                @include('partials.flash')

                @yield('content')
            </main>

            <!-- Optional Footer Component -->
            @include('partials.footer')

        </div>

    </div>

    @stack('scripts')
</body>
</html>

