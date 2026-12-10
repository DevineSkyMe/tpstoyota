{{-- Shared performance-optimized head assets: non-blocking fonts + compiled Vite Tailwind v4 CSS + zero-flash theme init --}}
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="preload" as="style" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" media="print" onload="this.media='all'">
<noscript><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap"></noscript>
@if (is_file(public_path('build/manifest.json')) || is_file(public_path('hot')))
    @vite(['resources/css/app.css'])
@endif
<script>(function(){try{var s=localStorage.getItem('tps-theme'),d=window.matchMedia&&window.matchMedia('(prefers-color-scheme:dark)').matches;if((s||(d?'dark':'light'))==='dark')document.documentElement.classList.add('dark')}catch(e){}})();window.tpsToggleTheme=function(){var d=document.documentElement.classList.toggle('dark');try{localStorage.setItem('tps-theme',d?'dark':'light')}catch(e){}};</script>
