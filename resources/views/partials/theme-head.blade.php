@include('partials.icons')
<script>
    (function () {
        var root = document.documentElement;
        var theme = null;
        try { theme = localStorage.getItem('kejapad-theme'); } catch (error) { theme = null; }
        if (theme !== 'dark' && theme !== 'light') {
            theme = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
        }
        root.setAttribute('data-bs-theme', theme);
        root.classList.add('js');
    })();
</script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Host+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="{{ asset('css/kejapad-design.css') }}?v={{ @filemtime(public_path('css/kejapad-design.css')) }}" rel="stylesheet">
<script src="{{ asset('js/kejapad-ui.js') }}?v={{ @filemtime(public_path('js/kejapad-ui.js')) }}" defer></script>
