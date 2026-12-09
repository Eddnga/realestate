@props(['name', 'label', 'type' => 'text', 'value' => null, 'viewable' => false, 'hint' => null])
{{-- Underlined input for the sign-in screens: small label, line underneath, blue when focused. --}}
@php $id = 'f-'.$name; $err = $errors->first($name); @endphp
<div x-data="{ show: false }" {{ $attributes->only('class')->merge(['class' => 'group']) }}>
    <label for="{{ $id }}" class="block text-xs font-medium text-slate-500 transition group-focus-within:text-[var(--auth-blue)]">{{ $label }}</label>
    <div class="relative">
        <input id="{{ $id }}" name="{{ $name }}"
            @if ($viewable) :type="show ? 'text' : 'password'" type="password" @else type="{{ $type }}" @endif
            value="{{ ($type === 'password' || $viewable) ? '' : old($name, $value) }}"
            {{ $attributes->except('class') }}
            @class([
                'peer w-full border-0 border-b bg-transparent px-0 pt-1.5 pb-2 text-[15px] text-slate-900 placeholder:text-slate-300 focus:outline-none focus:ring-0',
                'border-slate-200 focus:border-[var(--auth-blue)]' => ! $err,
                'border-red-400 focus:border-red-500' => $err,
                'pr-9' => $viewable,
            ])
            @if ($err) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif>
        @if ($viewable)
            <button type="button" x-on:click="show = ! show" class="absolute right-0 bottom-2 text-slate-400 hover:text-slate-600" :aria-label="show ? 'Hide password' : 'Show password'">
                <svg x-show="! show" class="size-5" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/></svg>
                <svg x-show="show" x-cloak class="size-5" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88"/></svg>
            </button>
        @endif
    </div>
    @if ($err)
        <p id="{{ $id }}-error" class="mt-1 text-xs text-red-600">{{ $err }}</p>
    @elseif ($hint)
        <p class="mt-1 text-xs text-slate-400">{{ $hint }}</p>
    @endif
</div>
