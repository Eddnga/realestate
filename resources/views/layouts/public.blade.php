<!DOCTYPE html>
<html lang="en">
<head>
    @include('partials.head')
</head>
<body class="min-h-screen bg-zinc-50 text-zinc-900 antialiased dark:bg-zinc-900 dark:text-white">
    <main class="mx-auto flex min-h-svh max-w-md flex-col gap-5 px-4 py-8">
        <div class="flex items-center gap-2 text-sm font-semibold"><x-app-logo-icon class="size-7" /> RentDesk Pay</div>
        @yield('content')
        <p class="mt-auto pt-6 text-center text-xs text-zinc-400">Only the amount due is shown here. Names, phone numbers and history stay private.</p>
    </main>
    @fluxScripts
</body>
</html>
