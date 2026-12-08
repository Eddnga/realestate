{{-- Stage 1 uses the Tailwind CDN so you can run without a build step.
     Before launch, switch to Vite: npm install, then @vite(['resources/css/app.css','resources/js/app.js']). --}}
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<script src="https://cdn.tailwindcss.com"></script>
<script>
    tailwind.config = {
        theme: {
            extend: {
                fontFamily: { sans: ['Manrope', 'system-ui', 'sans-serif'] },
                colors: { brand: '#ffd84a', ink: '#101418', mpesa: '#2e9e48' },
            },
        },
    };
</script>
<style>
    .field{display:block;width:100%;border-radius:.6rem;border:1px solid #cbd5e1;padding:.65rem .8rem;font-size:16px;background:#fff}
    .field:focus{outline:2px solid #ffd84a;outline-offset:1px;border-color:#101418}
    .btn{display:inline-flex;align-items:center;justify-content:center;border-radius:.6rem;padding:.6rem 1rem;font-weight:600;min-height:44px}
    .btn-dark{background:#101418;color:#fff}.btn-light{background:#fff;border:1px solid #cbd5e1}
    .label{display:block;font-size:.85rem;font-weight:600;margin-bottom:.3rem}
    .error{color:#c8352e;font-size:.85rem;margin-top:.3rem}
</style>
