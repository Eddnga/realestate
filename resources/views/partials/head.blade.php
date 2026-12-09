<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover" />
<meta name="robots" content="noindex, nofollow">
<title>{{ trim($__env->yieldContent('title')) ?: 'RentDesk' }}</title>
<meta name="theme-color" content="#ffd84a">

{{-- White theme first: only go dark when the person switches to dark themselves --}}
<script>try { if (! localStorage.getItem('flux.appearance')) localStorage.setItem('flux.appearance', 'light'); } catch (e) {}</script>

@fonts

@vite(['resources/css/app.css', 'resources/js/app.js'])
@fluxAppearance
