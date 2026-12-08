<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'RentDesk')</title>
    @include('layouts.partials.head')
</head>
<body class="min-h-screen bg-slate-100 text-slate-900 antialiased">
    <main class="mx-auto flex min-h-screen max-w-md flex-col justify-center px-4 py-10">
        <a href="{{ route('login') }}" class="mb-6 flex items-center gap-2 text-lg font-extrabold">
            <span class="inline-block h-7 w-7 rounded-lg bg-brand"></span> RentDesk
        </a>
        @if (session('status'))
            <div class="mb-4 rounded-xl bg-white p-3 text-sm shadow-sm ring-1 ring-slate-200">{{ session('status') }}</div>
        @endif
        <div class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
            @yield('content')
        </div>
    </main>
</body>
</html>
