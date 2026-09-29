<?php
/* Desenvolvido por @alequizao - WhatsApp 5582988717072 */
/**
 * Partial: PWA runtime (Service Worker + install UX + update + offline).
 *
 * - Registra o Service Worker e mantem window.AlPwa como API publica.
 * - Em desktop/Android: captura beforeinstallprompt e mostra botoes
 *   [data-pwa-install] (ex: no header). Botao some apos instalacao.
 * - Em iOS Safari: mostra banner com instrucao manual
 *   ("Compartilhar -> Adicionar a Tela de Inicio"), dispensavel.
 * - Indicador offline: aparece quando navigator.onLine = false.
 * - Notificacao de atualizacao: quando um novo SW for instalado e
 *   estiver aguardando, um aviso aparece com botao "Atualizar agora".
 *
 * Renderiza markup base no final do <body>:
 *   - #al-pwa-offline (indicador)
 *   - #al-pwa-update  (atualizacao)
 *   - #al-pwa-ios     (banner iOS)
 *
 * Botoes manuais de instalacao podem ser adicionados em qualquer
 * lugar com:  <button data-pwa-install hidden>Instalar</button>
 */
?>
<style>
/* ---- Slots PWA ---- */
.al-pwa-toast {
    position: fixed;
    left: 50%;
    bottom: max(1rem, env(safe-area-inset-bottom));
    transform: translate(-50%, 140%);
    background: #0033A0;
    color: #fff;
    border-radius: 12px;
    padding: .75rem 1rem;
    box-shadow: 0 10px 30px rgba(0,0,0,.25);
    z-index: 1200;
    display: flex; align-items: center; gap: .65rem;
    font-size: .92rem; font-weight: 600;
    max-width: min(420px, calc(100vw - 1.5rem));
    transition: transform .35s ease;
    will-change: transform;
}
.al-pwa-toast.show { transform: translate(-50%, 0); }
.al-pwa-toast button, .al-pwa-toast a {
    background: #fff; color: #0033A0;
    border: 0; border-radius: 8px;
    padding: .45rem .8rem; font-weight: 700; font-size: .85rem;
    cursor: pointer; text-decoration: none;
    flex-shrink: 0;
}
.al-pwa-toast .al-pwa-close {
    background: transparent; color: #fff;
    padding: .25rem .55rem; font-size: 1.2rem; line-height: 1;
}

/* Offline em vermelho (faixa) */
#al-pwa-offline {
    background: #C8102E;
    bottom: auto;
    top: max(.6rem, env(safe-area-inset-top));
    transform: translate(-50%, -140%);
    padding: .5rem .85rem;
    font-size: .85rem;
}
#al-pwa-offline.show { transform: translate(-50%, 0); }
#al-pwa-offline::before {
    content: ''; width: 8px; height: 8px; border-radius: 50%;
    background: #fff; box-shadow: 0 0 0 4px rgba(255,255,255,.25);
    animation: alpwaPulse 1.5s ease-in-out infinite;
}
@keyframes alpwaPulse {
    0%,100% { opacity: 1; }
    50%     { opacity: .4; }
}

/* Banner iOS: tom claro com seta para o botao compartilhar */
#al-pwa-ios {
    background: #ffffff;
    color: #0033A0;
    border: 1px solid #0033A0;
    padding: .65rem .85rem;
    font-size: .85rem; font-weight: 500;
    line-height: 1.35;
    align-items: flex-start;
}
#al-pwa-ios strong { color: #0033A0; }
#al-pwa-ios .al-pwa-close { color: #0033A0; }
#al-pwa-ios .ico {
    display: inline-block; vertical-align: middle;
    width: 16px; height: 16px;
    background: currentColor;
    -webkit-mask: url("data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24'><path d='M12 3l4 4h-3v8h-2V7H8l4-4zm-7 14h14v2H5v-2z'/></svg>") center/contain no-repeat;
            mask: url("data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24'><path d='M12 3l4 4h-3v8h-2V7H8l4-4zm-7 14h14v2H5v-2z'/></svg>") center/contain no-repeat;
}

/* Botao [data-pwa-install] padrao - visual coerente com o header */
[data-pwa-install] {
    cursor: pointer;
    border: 0;
    font: inherit;
}

/* Ajustes para modo standalone (rodando como app instalado) */
@media (display-mode: standalone) {
    body.al-app { padding-top: env(safe-area-inset-top); padding-bottom: env(safe-area-inset-bottom); }
    /* Esconde botoes de instalar quando ja esta instalado */
    [data-pwa-install] { display: none !important; }
}
</style>

<script>
(function () {
    'use strict';

    var BASE = (typeof BASE_URL !== 'undefined' && BASE_URL) ? BASE_URL : '<?= BASE_URL ?>';
    if (BASE.slice(-1) !== '/') BASE = BASE + '/';

    // ---- API publica AlPwa ----
    var deferred = null;
    var listeners = [];
    function notify() {
        listeners.forEach(function (cb) {
            try { cb(api.canInstall(), api.isInstalled()); } catch (e) {}
        });
    }

    var api = {
        canInstall: function () { return !!deferred; },
        isInstalled: function () {
            return (window.matchMedia && window.matchMedia('(display-mode: standalone)').matches)
                || window.navigator.standalone === true;
        },
        install: function () {
            if (!deferred) return Promise.resolve(false);
            var d = deferred;
            deferred = null;
            d.prompt();
            return d.userChoice.then(function (c) {
                notify();
                return c.outcome === 'accepted';
            });
        },
        onChange: function (cb) { listeners.push(cb); cb(api.canInstall(), api.isInstalled()); }
    };
    window.AlPwa = api;

    window.addEventListener('beforeinstallprompt', function (e) {
        e.preventDefault();
        deferred = e;
        notify();
    });
    window.addEventListener('appinstalled', function () {
        deferred = null;
        notify();
        hideIosBanner();
    });

    // ---- Registra o Service Worker ----
    var swReg = null;
    if ('serviceWorker' in navigator) {
        window.addEventListener('load', function () {
            navigator.serviceWorker.register(BASE + 'sw.js', { scope: BASE })
                .then(function (reg) {
                    swReg = reg;

                    // SW ja instalado mas aguardando -> oferece atualizacao
                    if (reg.waiting) showUpdateToast(reg.waiting);

                    // Novo SW detectado durante a sessao
                    reg.addEventListener('updatefound', function () {
                        var nw = reg.installing;
                        if (!nw) return;
                        nw.addEventListener('statechange', function () {
                            if (nw.state === 'installed' && navigator.serviceWorker.controller) {
                                showUpdateToast(nw);
                            }
                        });
                    });

                    // Verifica updates periodicamente (1h)
                    setInterval(function () { reg.update().catch(function(){}); }, 60 * 60 * 1000);
                })
                .catch(function (err) { console.warn('SW falhou:', err); });

            // Quando o novo SW assume, recarrega para usar a versao nova
            var refreshing = false;
            navigator.serviceWorker.addEventListener('controllerchange', function () {
                if (refreshing) return;
                refreshing = true;
                window.location.reload();
            });
        });
    }

    // ---- Markup base (toasts) renderizado lazy ----
    function ensureNode(id, html) {
        var el = document.getElementById(id);
        if (el) return el;
        var wrap = document.createElement('div');
        wrap.innerHTML = html;
        el = wrap.firstElementChild;
        document.body.appendChild(el);
        return el;
    }

    function showUpdateToast(worker) {
        var t = ensureNode('al-pwa-update',
            '<div id="al-pwa-update" class="al-pwa-toast" role="status" aria-live="polite">' +
              '<span>Nova versao disponivel.</span>' +
              '<button type="button" data-act="upd">Atualizar agora</button>' +
              '<button type="button" class="al-pwa-close" aria-label="Fechar" data-act="close">&times;</button>' +
            '</div>');
        t.querySelector('[data-act="upd"]').onclick = function () {
            worker.postMessage({ type: 'SKIP_WAITING' });
        };
        t.querySelector('[data-act="close"]').onclick = function () {
            t.classList.remove('show');
        };
        // Defer para garantir transicao
        requestAnimationFrame(function () { t.classList.add('show'); });
    }

    // ---- Indicador offline ----
    function ensureOfflineNode() {
        return ensureNode('al-pwa-offline',
            '<div id="al-pwa-offline" class="al-pwa-toast" role="status" aria-live="polite">' +
              '<span>Voce esta offline. Alguns dados podem nao salvar ate reconectar.</span>' +
            '</div>');
    }
    function refreshOffline() {
        var el = ensureOfflineNode();
        if (navigator.onLine) el.classList.remove('show');
        else el.classList.add('show');
    }
    window.addEventListener('online',  refreshOffline);
    window.addEventListener('offline', refreshOffline);
    document.addEventListener('DOMContentLoaded', function () {
        if (!navigator.onLine) refreshOffline();
    });

    // ---- Banner iOS (Safari mobile sem beforeinstallprompt) ----
    var IOS_KEY = 'al-pwa-ios-dismiss';
    function isIos() {
        var ua = navigator.userAgent || '';
        var iPhone = /iPhone|iPad|iPod/.test(ua);
        var iPadOS = navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1;
        return iPhone || iPadOS;
    }
    function isSafari() {
        var ua = navigator.userAgent || '';
        // Safari real, nao Chrome iOS (CriOS) nem Firefox iOS (FxiOS)
        return /Safari/.test(ua) && !/CriOS|FxiOS|EdgiOS|OPiOS/.test(ua);
    }
    function hideIosBanner() {
        var b = document.getElementById('al-pwa-ios');
        if (b) b.classList.remove('show');
    }
    function maybeShowIosBanner() {
        if (api.isInstalled()) return;
        if (!isIos() || !isSafari()) return;
        try {
            if (sessionStorage.getItem(IOS_KEY) === '1') return;
        } catch (e) {}
        var t = ensureNode('al-pwa-ios',
            '<div id="al-pwa-ios" class="al-pwa-toast" role="status" aria-live="polite">' +
              '<span><strong>Instale o app:</strong> toque em <span class="ico" aria-label="Compartilhar"></span> ' +
              'Compartilhar e em seguida em <strong>Adicionar a Tela de Inicio</strong>.</span>' +
              '<button type="button" class="al-pwa-close" aria-label="Fechar" data-act="close">&times;</button>' +
            '</div>');
        t.querySelector('[data-act="close"]').onclick = function () {
            t.classList.remove('show');
            try { sessionStorage.setItem(IOS_KEY, '1'); } catch (e) {}
        };
        setTimeout(function () { t.classList.add('show'); }, 1500);
    }

    // ---- Liga botoes [data-pwa-install] ----
    function bindInstallButtons() {
        var btns = document.querySelectorAll('[data-pwa-install]');
        function render() {
            var canInstall = api.canInstall();
            var installed  = api.isInstalled();
            btns.forEach(function (b) {
                var mostrar = canInstall && !installed;
                b.hidden = !mostrar;
                b.style.display = mostrar ? '' : 'none';
            });
        }
        btns.forEach(function (b) {
            b.addEventListener('click', function (ev) {
                ev.preventDefault();
                api.install();
            });
        });
        api.onChange(render);
        render();
    }

    function boot() {
        bindInstallButtons();
        maybeShowIosBanner();
        if (!navigator.onLine) refreshOffline();
    }
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }
})();
</script>
