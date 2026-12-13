<!DOCTYPE html>
<html lang="id" class="h-full bg-slate-50 antialiased">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Sistem Informasi GASPOL — Program Studi Teknik Informatika S1, Fakultas Teknik, Universitas Muhammadiyah Magelang (UNIMMA)">
    <title inertia>{{ config('app.name', 'Sistem Informasi GASPOL') }}</title>
    @routes
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @inertiaHead
</head>
<body class="h-full text-slate-800 selection:bg-indigo-100 selection:text-indigo-900">
    @inertia
</body>
</html>
