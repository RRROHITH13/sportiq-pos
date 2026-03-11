<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Laravel') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased">
        <div class="min-h-screen bg-gray-100">
            @include('layouts.navigation')

            <!-- Page Heading -->
            @isset($header)
                <header class="bg-white shadow">
                    <div class="max-w-7xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
                        {{ $header }}
                    </div>
                </header>
            @endisset

            <!-- Page Content -->
            <main>
                {{ $slot }}
            </main>

            <!-- Developer Watermark -->
            <footer class="w-full border-t border-gray-200 bg-white mt-auto py-2 px-4 text-center text-xs text-gray-400">
                Built by
                <a href="mailto:rrravikumarrohith@gmail.com" class="text-gray-500 hover:text-gray-700 font-medium transition">R. ROHITH</a>
                &nbsp;·&nbsp;
                <a href="https://github.com/RRROHITH13" target="_blank" class="text-gray-500 hover:text-gray-700 font-medium transition">github.com/RRROHITH13</a>
            </footer>
        </div>
    </body>
</html>
