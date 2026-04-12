<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name', 'CLT Toolbox') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('forest-solid.png') }}">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="bg-stone-50 antialiased">
    <div class="min-h-screen flex flex-col items-center justify-center p-6">
        <a href="/" class="flex items-center gap-2.5 mb-8">
            <div class="w-10 h-10 bg-green-800 rounded-xl flex items-center justify-center">
                <img src="{{ asset('forest.png') }}" class="w-6 h-6 invert" alt="CLT Toolbox" />
            </div>
            <div class="leading-tight">
                <div class="text-base font-bold text-gray-900">CLT Toolbox</div>
                <div class="text-[10px] font-medium text-gray-400 tracking-widest">MANAGER</div>
            </div>
        </a>
        <div class="w-full max-w-md bg-white border border-gray-200 rounded-2xl p-8 shadow-sm">
            {{ $slot }}
        </div>
    </div>
</body>

</html>
