@props(['url', 'size' => 140])
{{-- Draws a QR code in the browser (qrcode-generator, loaded once per page). --}}
@once
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcode-generator/1.4.4/qrcode.min.js"></script>
    <script>
        window.drawQr = (el) => {
            try {
                const q = qrcode(0, 'M'); q.addData(el.dataset.url); q.make();
                el.innerHTML = q.createSvgTag({ cellSize: 4, margin: 0, scalable: true });
                el.querySelector('svg')?.setAttribute('style', 'width:100%;height:100%');
            } catch (e) { el.textContent = 'QR'; }
        };
        document.addEventListener('DOMContentLoaded', () => document.querySelectorAll('[data-qr]').forEach(window.drawQr));
    </script>
@endonce
<div data-qr data-url="{{ $url }}" {{ $attributes->merge(['class' => 'bg-white p-2 rounded-lg']) }} style="width: {{ $size }}px; height: {{ $size }}px" role="img" aria-label="QR code"></div>
