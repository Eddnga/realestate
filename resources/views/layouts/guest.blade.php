<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    @include('partials.head')
</head>
<body class="min-h-screen bg-white antialiased dark:bg-linear-to-b dark:from-neutral-950 dark:to-neutral-900">
    <div class="flex min-h-svh flex-col items-center justify-center gap-6 p-6 md:p-10">
        <div class="flex w-full max-w-sm flex-col gap-2">
            <a href="{{ route('login') }}" class="mb-2 flex flex-col items-center gap-2 font-medium">
                <x-app-logo-icon class="size-10" />
                <span class="text-sm font-semibold text-zinc-900 dark:text-white">RentDesk</span>
            </a>

            @if (session('status'))
                <div class="rounded-lg border border-green-300 bg-green-50 px-4 py-2 text-center text-sm text-green-900 dark:border-green-700/60 dark:bg-green-900/20 dark:text-green-200">{{ session('status') }}</div>
            @endif

            <div class="flex flex-col gap-6">
                @yield('content')
            </div>
        </div>
    </div>

    @fluxScripts
</body>
</html>
