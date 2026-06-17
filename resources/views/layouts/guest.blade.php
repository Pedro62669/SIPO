<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Laravel') }}</title>

        <link rel="icon" type="image/png" href="{{ rtrim(request()->getBaseUrl(), '/') }}/ico.png">
        <link rel="shortcut icon" type="image/png" href="{{ rtrim(request()->getBaseUrl(), '/') }}/ico.png">

        <!-- Fontes -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @livewireStyles
    </head>
    <body class="font-sans text-gray-900 antialiased">
        <div class="min-h-screen flex flex-col sm:justify-center items-center pt-6 sm:pt-0 bg-gray-100">
            <div class="flex flex-col items-center">
                <a href="{{ route('login') }}" wire:navigate>
                    <img src="{{ rtrim(request()->getBaseUrl(), '/') }}/ico.png" alt="{{ config('app.name', 'SIPO') }}" class="h-20 w-20 object-contain">
                </a>
                <h1 class="mt-3 text-2xl font-bold tracking-wide text-gray-800">
                    {{ config('app.name', 'SIPO') }}
                </h1>
                <p class="mt-1 text-sm text-gray-500 text-center">
                    Sistema Integrado de Planejamento Orçamentário
                </p>
            </div>

            <div class="w-full sm:max-w-md mt-6 bg-white shadow-md overflow-hidden sm:rounded-lg">
                <div class="h-1.5 w-full flex">
                    <div class="flex-1 bg-brand-primary"></div>
                    <div class="flex-1 bg-brand-secondary"></div>
                    <div class="flex-1 bg-brand-warning"></div>
                    <div class="flex-1 bg-brand-accent"></div>
                    <div class="flex-1 bg-brand-success"></div>
                </div>
                <div class="px-6 py-4">
                    {{ $slot }}
                </div>
            </div>
        </div>
    </body>
    @livewireScripts
</html>
