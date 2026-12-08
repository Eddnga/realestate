<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'RentDesk')</title>
    @vite(['resources/css/app.css'])
    <style>
        @page { size: A4; margin: 16mm; }
        @media print { .no-print { display: none !important; } body { background: #fff !important; } .sheet { box-shadow: none !important; border: 0 !important; margin: 0 !important; padding: 0 !important; } }
    </style>
</head>
<body class="bg-zinc-100 text-zinc-900 antialiased">
    <div class="no-print mx-auto flex max-w-3xl items-center justify-between gap-3 px-4 pt-6">
        <a href="{{ url()->previous() }}" class="text-sm underline">← Back</a>
        <button onclick="window.print()" class="rounded-lg bg-zinc-900 px-4 py-2 text-sm font-semibold text-white">Print or save as PDF</button>
    </div>
    <main class="sheet mx-auto my-6 max-w-3xl rounded-xl border border-zinc-200 bg-white p-8 shadow-sm">
        @yield('content')
    </main>
</body>
</html>
