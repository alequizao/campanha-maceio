<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Resultados Eleitorais')</title>

    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
      tailwind.config = {
        theme: {
          extend: {
            colors: {
              brand: {
                50:  '#eef9f3', 100:'#d6f1e2', 200:'#a8e3c1',
                500: '#1f9d55', 600:'#178444', 700:'#106b36',
                900: '#0a3a1f'
              },
              accent: '#f59e0b',
            },
            fontFamily: { sans: ['Inter','system-ui','sans-serif'] }
          }
        }
      }
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    @yield('head')
</head>
<body class="bg-slate-50 text-slate-800 font-sans antialiased min-h-screen flex flex-col">

<!-- Banner de aviso (SITE NÃO OFICIAL) -->
<div class="bg-amber-100 text-amber-900 text-xs sm:text-sm py-1 px-3 text-center border-b border-amber-200">
    ⚠ Este site <strong>não é oficial</strong>. Dados consumidos da fonte pública do TSE.
    Resultados oficiais em <a href="https://resultados.tse.jus.br" target="_blank" class="underline font-semibold">resultados.tse.jus.br</a>.
</div>

<header class="bg-white border-b border-slate-200 sticky top-0 z-30 shadow-sm">
    <div class="max-w-7xl mx-auto px-4 py-3 flex items-center gap-4">
        <a href="/" class="flex items-center gap-2 group">
            <div class="w-9 h-9 bg-gradient-to-br from-brand-500 to-brand-700 rounded-lg flex items-center justify-center text-white font-bold shadow-sm">
                R
            </div>
            <div class="leading-tight">
                <div class="font-semibold text-slate-900">Publish Resultados</div>
                <div class="text-[10px] text-slate-500 -mt-0.5">Apuração eleitoral em tempo real</div>
            </div>
        </a>
        <nav class="hidden md:flex items-center gap-1 ml-6">
            <a href="/dashboard"  class="px-3 py-1.5 rounded-md text-sm font-medium text-slate-700 hover:bg-slate-100">Dashboard</a>
            <a href="/estados"    class="px-3 py-1.5 rounded-md text-sm font-medium text-slate-700 hover:bg-slate-100">Estados</a>
            <a href="/analytics"  class="px-3 py-1.5 rounded-md text-sm font-medium text-slate-700 hover:bg-slate-100">Analytics</a>
            <a href="/auditoria"  class="px-3 py-1.5 rounded-md text-sm font-medium text-slate-700 hover:bg-slate-100">Auditoria</a>
        </nav>
        <div class="ml-auto flex items-center gap-2">
            <span id="ws-status" class="hidden sm:inline-flex items-center gap-1.5 text-xs px-2 py-1 rounded-full bg-slate-100 text-slate-600">
                <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span>
                <span class="ws-label">offline</span>
            </span>
        </div>
    </div>
</header>

<main class="flex-1 max-w-7xl w-full mx-auto px-4 py-6">
    <div id="app">
        @yield('content')
    </div>
</main>

<footer class="bg-white border-t border-slate-200 py-4 mt-8">
    <div class="max-w-7xl mx-auto px-4 text-xs text-slate-500 flex flex-wrap gap-2 justify-between">
        <div>© {{ date('Y') }} Publish Digital — Visualização não oficial de dados públicos do TSE.</div>
        <div>Fonte: <a href="https://resultados.tse.jus.br" class="underline">resultados.tse.jus.br</a></div>
    </div>
</footer>

<!-- Vue 2, Axios, Chart.js, Pusher (Laravel WebSockets) -->
<script src="https://cdn.jsdelivr.net/npm/vue@2.7.16/dist/vue.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/axios@1.6.8/dist/axios.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/alpinejs@3.13.10/dist/cdn.min.js" defer></script>
<script src="https://js.pusher.com/7.2/pusher.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/laravel-echo@1.16.1/dist/echo.iife.js"></script>

<script>
window.axios = axios;
axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';

window.PusherConfig = {
    key:        @json(env('PUSHER_APP_KEY', 'tse_key')),
    wsHost:     @json(env('PUSHER_HOST', '127.0.0.1')),
    wsPort:     @json((int) env('PUSHER_PORT', 6001)),
    forceTLS:   {{ env('PUSHER_SCHEME','http') === 'https' ? 'true' : 'false' }},
    cluster:    @json(env('PUSHER_APP_CLUSTER','mt1')),
};

(function () {
    try {
        window.Pusher = Pusher;
        window.Echo = new Echo({
            broadcaster: 'pusher',
            key:        window.PusherConfig.key,
            wsHost:     window.PusherConfig.wsHost,
            wsPort:     window.PusherConfig.wsPort,
            wssPort:    window.PusherConfig.wsPort,
            forceTLS:   window.PusherConfig.forceTLS,
            cluster:    window.PusherConfig.cluster,
            disableStats: true,
            enabledTransports: ['ws','wss'],
        });

        const status = document.getElementById('ws-status');
        const setStatus = (label, color) => {
            if (!status) return;
            status.querySelector('.ws-label').textContent = label;
            status.firstElementChild.className = 'w-1.5 h-1.5 rounded-full ' + color;
        };
        Echo.connector.pusher.connection.bind('connected',    () => setStatus('ao vivo', 'bg-emerald-500 animate-pulse'));
        Echo.connector.pusher.connection.bind('disconnected', () => setStatus('offline', 'bg-slate-400'));
        Echo.connector.pusher.connection.bind('error',        () => setStatus('erro',    'bg-red-500'));
    } catch (e) { console.warn('Echo init failed', e); }
})();
</script>

@yield('scripts')
</body>
</html>
