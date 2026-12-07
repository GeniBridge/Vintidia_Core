{{-- Sidebar logo. Replace with the project's SVG logo, e.g. <svg class="vx-logo" viewBox="…">…</svg> (36px high).
     Use app()->getLocale() === 'ar' to show an Arabic logo. --}}
<span class="vx-logo-auto vx-logo"><span class="vx-mark" aria-hidden="true">{{ mb_strtoupper(mb_substr(config('brand.name'), 0, 1)) }}</span><b>{{ config('brand.name') }}</b></span>
