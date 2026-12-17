<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $titel ?? 'Tsjerkhof' }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased">
    <main class="mx-auto max-w-md px-4 py-16">
        <p class="mb-8 text-sm font-semibold uppercase tracking-wide text-slate-500">Tsjerkhof</p>
        {{ $slot }}
    </main>
</body>
</html>
