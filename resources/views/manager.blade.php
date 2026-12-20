<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <x-favicon />
    <title>Manager — {{ config('shop.name') }}</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=outfit:300,400,500,600,700" rel="stylesheet" />
    @vite(['resources/css/manager.css', 'resources/js/manager/app.js'])
</head>
<body class="bg-gray-50 font-sans text-gray-800 antialiased">
    <div id="manager-app"></div>
</body>
</html>
