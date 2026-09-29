/**
 * Rádio — cliente (WebSocket + WebRTC mesh Opus + PTT + PWA).
 * Adaptado do walkie-talkie alequizao.com/walkietalkie (webrtc.js, websocket.js,
 * ptt.js, utils.js), com canais, login próprio e PWA com escopo /radio/.
 */
(function () {
  'use strict';

  const $ = (id) => document.getElementById(id);
  const LS = {
    get(k, d) { try { const v = localStorage.getItem('radio.' + k); return v === null ? d : v; } catch (_) { return d; } },
    set(k, v) { try { localStorage.setItem('radio.' + k, v); } catch (_) {} },
    del(k) { try { localStorage.removeItem('radio.' + k); } catch (_) {} },
  };
  const esc = (s) => String(s == null ? '' : s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const initials = (n) => String(n || '?').split(/\s+/).filter(Boolean).slice(0, 2).map((s) => s[0]).join('').toUpperCase();
  const fmt = (s) => String(Math.floor(s / 60)).padStart(2, '0') + ':' + String(s % 60).padStart(2, '0');

  const S = {
    token: LS.get('token', ''),
    user: null,
    channels: [],
    channelId: parseInt(LS.get('channel', '0'), 10) || 0,
    online: [],
    speaker: null,
    queue: [],
    iceServers: [{ urls: 'stun:stun.l.google.com:19302' }],
    maxTalk: 60,
    attnCooldown: 30,
    sound: LS.get('sound', '1') === '1',
    vibe: LS.get('vibe', '1') === '1',
    volume: Math.min(1, parseFloat(LS.get('vol', '1')) || 1),
    deaf: LS.get('deaf', '0') === '1',
  };
  window.RADIO_STATE = S; // útil para depuração/testes

  /* ------------------------------------------------------------ utilidades */

  function toast(msg, type = 'info', ms = 3000) {
    const el = document.createElement('div');
    el.className = 'toast ' + type;
    el.textContent = msg;
    $('toasts').appendChild(el);
    setTimeout(() => { el.style.transition = 'opacity .3s'; el.style.opacity = '0'; setTimeout(() => el.remove(), 300); }, ms);
  }
  function vibrate(p) { if (S.vibe && navigator.vibrate) try { navigator.vibrate(p); } catch (_) {} }

  let audioCtx = null;
  function ctx() {
    if (!audioCtx) { const C = window.AudioContext || window.webkitAudioContext; if (C) audioCtx = new C(); }
    if (audioCtx && audioCtx.state === 'suspended') audioCtx.resume().catch(() => {});
    return audioCtx;
  }
  function tone(freq, dur, type = 'sine', vol = 0.15, delay = 0) {
    if (!S.sound) return;
    try {
      const c = ctx(); if (!c) return;
      const o = c.createOscillator(), g = c.createGain();
      o.type = type; o.frequency.value = freq;
      o.connect(g); g.connect(c.destination);
      const t = c.currentTime + delay;
      g.gain.setValueAtTime(0, t);
      g.gain.linearRampToValueAtTime(vol, t + 0.008);
      g.gain.linearRampToValueAtTime(0, t + dur);
      o.start(t); o.stop(t + dur + 0.02);
    } catch (_) {}
  }
  const beep = {
    start() { tone(1200, 0.07); },           // eu entrei no ar
    stop() { tone(600, 0.07); },             // eu saí do ar
    other() { tone(900, 0.05, 'sine', 0.08); }, // alguém começou
    roger() { tone(1400, 0.06, 'sine', 0.07); tone(1000, 0.08, 'sine', 0.07, 0.07); }, // "câmbio"
    alert() { for (let i = 0; i < 3; i++) tone(880, 0.12, 'square', 0.22, i * 0.2); },
  };

  async function api(path, opts = {}) {
    const headers = { 'Accept': 'application/json' };
    if (opts.body) headers['Content-Type'] = 'application/json';
    if (S.token) headers['Authorization'] = 'Bearer ' + S.token;
    let res;
    try {
      res = await fetch('api/' + path, { method: opts.method || (opts.body ? 'POST' : 'GET'), headers, body: opts.body ? JSON.stringify(opts.body) : undefined, cache: 'no-store' });
    } catch (e) {
      netDown(true);
      const err = new Error('Sem conexão com a internet.'); err.status = 0; throw err;
    }
    netDown(false);
    let data = null;
    try { data = await res.json(); } catch (_) {}
    if (!res.ok || !data || !data.ok) {
      const e = new Error((data && data.message) || ('Erro ' + res.status));
      e.status = res.status;
      throw e;
    }
    return data;
  }

  /* --------------------------------------------------------------- WebRTC */

  const rtc = {
    stream: null, mic: null, peers: {}, sending: false,

    async initMic() {
      if (this.mic) return true;
      try {
        this.stream = await navigator.mediaDevices.getUserMedia({
          audio: { echoCancellation: true, noiseSuppression: true, autoGainControl: true, channelCount: 1 },
          video: false,
        });
        this.mic = this.stream.getAudioTracks()[0] || null;
        return !!this.mic;
      } catch (e) {
        console.warn('[RTC] microfone:', e && e.name);
        toast('Sem acesso ao microfone: você só vai ouvir. Libere o microfone nas permissões do site.', 'warning', 7000);
        return false;
      }
    },

    setBroadcast(on) {
      this.sending = !!on;
      Object.values(this.peers).forEach((p) => this._apply(p));
    },
    _apply(p) {
      if (p.sender) p.sender.replaceTrack(this.sending ? this.mic : null).catch(() => {});
    },

    setVolume(v) { Object.values(this.peers).forEach((p) => { p.audio.volume = v; }); },
    // Mudo pessoal: só este aparelho deixa de ouvir; ninguém mais é afetado.
    setDeaf(on) { Object.values(this.peers).forEach((p) => { p.audio.muted = on; }); },

    create(uuid, initiator) {
      if (this.peers[uuid]) return this.peers[uuid];
      const pc = new RTCPeerConnection({ iceServers: S.iceServers });
      let sender = null;
      if (this.mic) {
        sender = pc.addTrack(this.mic, this.stream);
        sender.replaceTrack(null).catch(() => {});
      } else {
        pc.addTransceiver('audio', { direction: 'recvonly' });
      }
      const audio = new Audio();
      audio.autoplay = true; audio.playsInline = true; audio.volume = S.volume; audio.muted = !!S.deaf;
      audio.setAttribute('data-peer', uuid);
      $('audio-pool').appendChild(audio);
      const peer = { pc, sender, audio, initiator, gotTrack: false };
      this.peers[uuid] = peer;

      pc.ontrack = (ev) => {
        peer.gotTrack = true;
        audio.srcObject = ev.streams[0] || new MediaStream([ev.track]);
        const pr = audio.play(); if (pr && pr.catch) pr.catch(() => {});
      };
      pc.onicecandidate = (ev) => { if (ev.candidate) ws.send({ type: 'webrtc_ice', target: uuid, candidate: ev.candidate.toJSON() }); };
      pc.onconnectionstatechange = () => {
        if (pc.connectionState === 'connected') this._apply(peer);
        if (pc.connectionState === 'closed') this.remove(uuid);
      };
      pc.oniceconnectionstatechange = () => {
        const st = pc.iceConnectionState;
        if ((st === 'failed' || st === 'disconnected') && peer.initiator) {
          clearTimeout(peer.retry);
          peer.retry = setTimeout(() => {
            if (['failed', 'disconnected'].includes(pc.iceConnectionState)) {
              try { pc.restartIce && pc.restartIce(); } catch (_) {}
              this.offer(uuid, { iceRestart: true });
            }
          }, st === 'failed' ? 0 : 2000);
        }
      };
      if (initiator) this.offer(uuid);
      return peer;
    },

    /** Opus mono com FEC e bitrate bom para voz. */
    _opus(sdp) {
      const m = sdp.match(/a=rtpmap:(\d+) opus\/48000/i);
      if (!m) return sdp;
      const pt = m[1];
      return sdp.split(/\r?\n/).map((l) => (l.startsWith('a=fmtp:' + pt) && !/maxaveragebitrate/.test(l))
        ? l + ';maxaveragebitrate=32000;stereo=0;useinbandfec=1;usedtx=0' : l).join('\r\n');
    },

    async offer(uuid, opts = {}) {
      const p = this.peers[uuid]; if (!p) return;
      try {
        const o = await p.pc.createOffer(opts);
        o.sdp = this._opus(o.sdp);
        await p.pc.setLocalDescription(o);
        ws.send({ type: 'webrtc_offer', target: uuid, sdp: p.pc.localDescription });
      } catch (e) { console.warn('[RTC] offer', e); }
    },
    async onOffer(from, sdp) {
      let p = this.peers[from];
      if (!p) p = this.create(from, false);
      try {
        await p.pc.setRemoteDescription(sdp);
        const a = await p.pc.createAnswer();
        a.sdp = this._opus(a.sdp);
        await p.pc.setLocalDescription(a);
        ws.send({ type: 'webrtc_answer', target: from, sdp: p.pc.localDescription });
      } catch (e) { console.warn('[RTC] answer', e); }
    },
    async onAnswer(from, sdp) {
      const p = this.peers[from]; if (!p) return;
      try { await p.pc.setRemoteDescription(sdp); } catch (e) { console.warn('[RTC] setRemote', e); }
    },
    async onIce(from, c) {
      const p = this.peers[from]; if (!p) return;
      try { await p.pc.addIceCandidate(c); } catch (_) {}
    },
    remove(uuid) {
      const p = this.peers[uuid]; if (!p) return;
      delete this.peers[uuid];
      clearTimeout(p.retry);
      try { p.pc.close(); } catch (_) {}
      p.audio.srcObject = null; p.audio.remove();
    },
    closeAll() { Object.keys(this.peers).forEach((u) => this.remove(u)); },
    /** Liga-se a todos do canal. Anti-glare: o uuid menor inicia a oferta. */
    sync(uuids) {
      const me = S.user && S.user.uuid;
      Object.keys(this.peers).forEach((u) => { if (!uuids.includes(u)) this.remove(u); });
      uuids.forEach((u) => { if (u !== me && !this.peers[u]) this.create(u, me < u); });
    },
    stopMic() {
      if (this.stream) this.stream.getTracks().forEach((t) => t.stop());
      this.stream = null; this.mic = null;
    },
  };

  /* ------------------------------------------------------------ WebSocket */

  const ws = {
    sock: null, ok: false, tries: 0, hb: null, timer: null, stopped: false,

    async connect() {
      if (this.busy || (this.sock && this.sock.readyState <= 1)) return;
      this.stopped = false;
      this.busy = true;
      status('connecting');
      let ticket;
      try {
        ticket = (await api('ticket.php')).ticket;
      } catch (e) {
        this.busy = false;
        if (e.status === 401) { toast('Usuário não encontrado.', 'error', 5000); logout(true); return; }
        if (e.status === 403) { kicked(e.message); return; }
        this.retry(); return;
      }
      this.busy = false;
      if (this.stopped) return;
      const url = (location.protocol === 'https:' ? 'wss://' : 'ws://') + location.host + (window.RADIO.ws || '/radio-ws');
      try { this.sock = new WebSocket(url); } catch (e) { this.retry(); return; }
      this.sock.onopen = () => { this.tries = 0; this.raw({ type: 'auth', ticket, channel_id: S.channelId || 0 }); };
      this.sock.onmessage = (ev) => { let d; try { d = JSON.parse(ev.data); } catch (_) { return; } handle(d); };
      this.sock.onclose = () => {
        this.ok = false; clearInterval(this.hb);
        onDisconnected();
        if (!this.stopped) this.retry();
      };
      this.sock.onerror = () => {};
    },
    retry() {
      status('offline');
      clearTimeout(this.timer);
      const delay = Math.min(1000 * Math.pow(2, this.tries++), 15000) + Math.random() * 800;
      this.timer = setTimeout(() => { if (S.token && !this.stopped) this.connect(); }, delay);
    },
    raw(o) { if (this.sock && this.sock.readyState === 1) this.sock.send(JSON.stringify(o)); },
    send(o) { if (this.ok) this.raw(o); },
    close() {
      this.stopped = true; clearTimeout(this.timer); clearInterval(this.hb);
      if (this.sock) { this.sock.onclose = null; try { this.sock.close(); } catch (_) {} this.sock = null; }
      this.ok = false;
    },
    now() { if (!this.stopped && (!this.sock || this.sock.readyState > 1)) { clearTimeout(this.timer); this.tries = 0; this.connect(); } },
  };

  function status(st) {
    const map = { online: 'Conectado', connecting: 'Conectando…', offline: navigator.onLine ? 'Reconectando…' : 'Sem internet' };
    $('conn-dot').className = 'dot ' + st;
    $('conn-text').textContent = map[st] || st;
  }

  function onDisconnected() {
    rtc.setBroadcast(false);
    rtc.closeAll();
    ptt.reset();
    S.speaker = null; S.queue = []; S.online = [];
    render();
  }

  /* ----------------------------------------------------------- Mensagens */

  function handle(d) {
    switch (d.type) {
      case 'connected':
        if (d.ice_servers) S.iceServers = d.ice_servers;
        break;
      case 'auth_ok':
        ws.ok = true;
        status('online');
        S.user = d.user;
        S.channels = d.channels || [];
        S.maxTalk = d.config.max_talk_seconds; S.attnCooldown = d.config.attention_cooldown;
        clearInterval(ws.hb);
        ws.hb = setInterval(() => ws.send({ type: 'heartbeat' }), 25000);
        renderMe(); renderChannels();
        break;
      case 'auth_error':
        toast(d.message || 'Usuário não encontrado.', 'error', 5000);
        logout(true);
        break;
      case 'kicked':
        kicked(d.message);
        break;
      case 'muted':
        S.mutedUntil = Date.now() + (d.remaining || 0) * 1000;
        if (ptt.pressed) ptt.release();
        toast((d.message || 'Você foi silenciado.') + ' (' + Math.ceil((d.remaining || 0) / 60) + ' min)', 'warning', 5000);
        render();
        break;
      case 'unmuted':
        S.mutedUntil = 0; toast('Você já pode falar de novo.', 'success'); render();
        break;
      case 'session_replaced':
        ws.close(); rtc.closeAll(); status('offline');
        showStart('Rádio aberto em outro lugar', d.message || 'Seu rádio foi aberto em outro aparelho ou aba.', 'Usar aqui');
        break;
      case 'channels_update':
        S.channels = d.channels || []; renderChannels();
        break;
      case 'presence':
        S.channels.forEach((c) => { c.online = (d.counts && d.counts[c.id]) || 0; });
        renderChannels();
        break;
      case 'channel_joined':
        S.channelId = d.channel.id; LS.set('channel', String(S.channelId));
        S.maxTalk = d.channel.max_talk_seconds || S.maxTalk;
        S.online = d.online || [];
        applyState(d.state);
        ptt.reset();
        rtc.closeAll();
        rtc.sync(S.online.map((u) => u.uuid));
        renderChannels(); render();
        break;
      case 'user_online':
        if (!S.online.some((u) => u.uuid === d.user.uuid)) S.online.push(d.user);
        rtc.sync(S.online.map((u) => u.uuid));
        render();
        break;
      case 'user_offline':
        S.online = S.online.filter((u) => u.uuid !== d.user.uuid);
        rtc.remove(d.user.uuid);
        render();
        break;
      case 'queue_update':
        applyState(d.state); render();
        break;
      case 'talk_start': ptt.onStart(d.user); break;
      case 'talk_stop': ptt.onStop(d.user); break;
      case 'talk_queued': ptt.onQueued(d.position); break;
      case 'talk_timeout':
        if (S.user && d.user && d.user.uuid === S.user.uuid) toast('Tempo máximo de fala atingido.', 'warning');
        break;
      case 'attention_request': attention.show(d.user, d.channel); break;
      case 'attention_cooldown': attention.cooldown(d.remaining); break;
      case 'webrtc_offer': rtc.onOffer(d.from, d.sdp); break;
      case 'webrtc_answer': rtc.onAnswer(d.from, d.sdp); break;
      case 'webrtc_ice': rtc.onIce(d.from, d.candidate); break;
      case 'error': toast(d.message || 'Erro', 'error'); break;
    }
  }

  function applyState(st) {
    if (!st) return;
    S.speaker = st.speaker || null;
    S.queue = st.queue || [];
    if (S.speaker && st.speaker_since && st.server_time) S.speakerSince = Date.now() - (st.server_time - st.speaker_since) * 1000;
  }

  /* ------------------------------------------------------------------ PTT */

  const ptt = {
    pressed: false, talking: false, queued: false, since: 0, timer: null, last: 0,

    init() {
      const b = $('ptt');
      const down = (e) => { e.preventDefault(); this.press(); };
      const up = (e) => { e.preventDefault(); this.release(); };
      b.addEventListener('pointerdown', (e) => { try { b.setPointerCapture(e.pointerId); } catch (_) {} down(e); });
      b.addEventListener('pointerup', up);
      b.addEventListener('pointercancel', up);
      b.addEventListener('lostpointercapture', () => this.release());
      b.addEventListener('contextmenu', (e) => e.preventDefault());
      b.addEventListener('keydown', (e) => { if ((e.code === 'Enter') && !e.repeat) down(e); });
      b.addEventListener('keyup', (e) => { if (e.code === 'Enter') up(e); });
      document.addEventListener('keydown', (e) => {
        const el = document.activeElement || {}, tag = el.tagName || '';
        if (e.code === 'Space' && !e.repeat && !/INPUT|TEXTAREA|SELECT/.test(tag) && (tag !== 'BUTTON' || el.id === 'ptt')) { e.preventDefault(); this.press(); }
      });
      document.addEventListener('keyup', (e) => { if (e.code === 'Space' && this.pressed) { e.preventDefault(); this.release(); } });
      window.addEventListener('blur', () => this.release());
    },
    press() {
      if (this.pressed || !ws.ok) return;
      if (Date.now() - this.last < 250) return;
      this.last = Date.now();
      ctx();
      if (!rtc.mic) { toast('Microfone indisponível: libere o microfone para falar.', 'warning'); return; }
      if (S.mutedUntil && Date.now() < S.mutedUntil) { toast('Você está silenciado pelo administrador.', 'warning'); return; }
      this.pressed = true;
      ws.send({ type: 'request_talk' });
      vibrate(20);
      render();
    },
    release() {
      if (!this.pressed) return;
      this.pressed = false;
      this.last = Date.now();
      if (this.talking) {
        rtc.setBroadcast(false);
        this.talking = false;
        beep.stop();
        ws.send({ type: 'stop_talk' });
      } else if (this.queued) {
        this.queued = false;
        ws.send({ type: 'stop_talk' });
      } else {
        ws.send({ type: 'stop_talk' }); // pedido ainda sem resposta
      }
      this.stopTimer();
      render();
    },
    onStart(user) {
      S.speaker = user; S.speakerSince = Date.now();
      const mine = S.user && user.uuid === S.user.uuid;
      if (mine) {
        if (!this.pressed) { ws.send({ type: 'stop_talk' }); return; } // soltou antes da vez chegar
        this.talking = true; this.queued = false;
        rtc.setBroadcast(true);
        beep.start(); vibrate(40);
        this.startTimer();
      } else {
        beep.other();
      }
      render();
    },
    onStop(user) {
      const mine = S.user && user && user.uuid === S.user.uuid;
      if (mine && this.talking) {
        this.talking = false; rtc.setBroadcast(false); this.stopTimer();
        if (this.pressed) { this.pressed = false; beep.stop(); vibrate([30, 40, 30]); }
      } else if (!mine) {
        beep.roger();
      }
      if (S.speaker && user && S.speaker.uuid === user.uuid) S.speaker = null;
      render();
    },
    onQueued(pos) {
      if (!this.pressed) { ws.send({ type: 'stop_talk' }); return; }
      this.queued = true;
      toast('Você está na fila (posição ' + pos + '). Continue segurando.', 'info', 2500);
      render();
    },
    reset() {
      if (this.talking) rtc.setBroadcast(false);
      this.pressed = this.talking = this.queued = false;
      this.stopTimer();
    },
    startTimer() {
      this.since = Date.now();
      this.stopTimer();
      const tick = () => {
        const el = Math.floor((Date.now() - this.since) / 1000);
        $('timer').textContent = '● NO AR ' + fmt(el) + ' / ' + fmt(S.maxTalk);
      };
      tick();
      this.timer = setInterval(tick, 500);
    },
    stopTimer() { clearInterval(this.timer); this.timer = null; $('timer').textContent = ''; },
  };

  /* ------------------------------------------------------- Chamar atenção */

  const attention = {
    until: 0, t: null,
    init() {
      $('attn-btn').addEventListener('click', () => {
        if (!ws.ok) return;
        if (Date.now() < this.until) return;
        ws.send({ type: 'request_attention' });
        vibrate([80, 40, 80]);
        this.cooldown(S.attnCooldown);
      });
    },
    cooldown(sec) {
      this.until = Date.now() + sec * 1000;
      clearInterval(this.t);
      const upd = () => {
        const r = Math.ceil((this.until - Date.now()) / 1000);
        if (r <= 0) { clearInterval(this.t); $('attn-cd').textContent = ''; $('attn-btn').disabled = !ws.ok; }
        else { $('attn-cd').textContent = '(' + r + 's)'; $('attn-btn').disabled = true; }
      };
      upd(); this.t = setInterval(upd, 1000);
    },
    show(user, channel) {
      const self = S.user && user && user.uuid === S.user.uuid;
      beep.alert();
      if (S.vibe && navigator.vibrate) try { navigator.vibrate([300, 100, 300, 100, 300]); } catch (_) {}
      $('attn-title').textContent = self ? 'Você chamou atenção' : (user.display_name + ' chamou atenção!');
      $('attn-text').textContent = 'Canal ' + (channel || '') + (self ? ' — todos foram avisados.' : ' — fique atento ao rádio.');
      $('attn-ov').classList.remove('hidden');
      clearTimeout(this.h);
      this.h = setTimeout(() => $('attn-ov').classList.add('hidden'), 3500);
      if (!self && document.hidden && 'Notification' in window && Notification.permission === 'granted' && navigator.serviceWorker) {
        navigator.serviceWorker.ready.then((r) => r.showNotification('⚠️ ' + user.display_name + ' chamou atenção', {
          body: 'Canal ' + (channel || ''), tag: 'attention', renotify: true, icon: 'icons/icon-192.png', badge: 'icons/icon-192.png', vibrate: [300, 100, 300],
        })).catch(() => {});
      }
    },
  };

  /* -------------------------------------------------------------- Render */

  // Selo azul de verificado (desenho no estilo do Instagram)
  const SELO = '<svg class="vf" viewBox="0 0 40 40" role="img" aria-label="Verificado"><title>Verificado</title><path fill="#0095F6" fill-rule="evenodd" d="M19.998 3.094 14.638 0l-2.972 5.15H5.432v6.354L0 14.64 3.094 20 0 25.359l5.432 3.137v5.905h5.975L14.638 40l5.36-3.094L25.358 40l3.232-5.6h6.162v-6.01L40 25.359 36.905 20 40 14.641l-5.248-3.03v-6.46h-6.419L25.358 0l-5.36 3.094Zm7.415 11.225 2.254 2.287-11.43 11.5-6.835-6.93 2.244-2.258 4.587 4.581 9.18-9.18Z"/></svg>';
  function selo(u) { return u && S.verif && S.verif.has(u.uuid) ? SELO : ''; }
  function label(u) {
    const dup = S.online.filter((o) => o.display_name === u.display_name).length > 1;
    return esc(u.display_name) + selo(u) + (dup && u.username ? ' <small style="color:var(--muted);font-weight:500">@' + esc(u.username) + '</small>' : '');
  }
  function avatar(u) {
    return '<span class="av" style="background:' + esc(u.avatar_color || '#2563EB') + '">' + esc(initials(u.display_name)) + '</span>';
  }
  function renderMe() {
    if (!S.user) return;
    $('me-name').textContent = S.user.display_name;
    $('me-role').textContent = '@' + S.user.username;
  }
  function renderChannels() {
    const box = $('channels');
    box.innerHTML = S.channels.map((c) => '<button class="chip' + (c.id === S.channelId ? ' active' : '') + '" role="tab" aria-selected="' + (c.id === S.channelId) + '" data-id="' + c.id + '">'
      + esc(c.name) + '<span class="n" title="online">' + (c.online || 0) + '</span></button>').join('');
  }
  function render() {
    const me = S.user && S.user.uuid;
    const sp = S.speaker;
    const mineOnAir = ptt.talking;
    const air = $('onair');
    air.className = 'onair' + (mineOnAir ? ' me' : (sp ? ' live' : ''));
    if (mineOnAir) { $('onair-name').textContent = 'Você está no ar'; $('onair-sub').textContent = 'Solte o botão para encerrar'; }
    else if (sp) { $('onair-name').innerHTML = esc(sp.display_name) + selo(sp); $('onair-sub').textContent = 'Falando agora'; }
    else { $('onair-name').textContent = 'Canal livre'; $('onair-sub').textContent = ws.ok ? 'Ninguém falando' : 'Aguardando conexão'; }

    const b = $('ptt');
    b.disabled = !ws.ok;
    b.classList.toggle('pressed', ptt.talking);
    b.classList.toggle('waiting', ptt.pressed && !ptt.talking);
    b.classList.toggle('locked', !ptt.pressed && !!sp && sp.uuid !== me);
    $('ptt-zone').classList.toggle('talking', ptt.talking);
    $('ptt-label').textContent = ptt.talking ? 'NO AR' : (ptt.pressed ? (ptt.queued ? 'NA FILA' : 'AGUARDE…') : 'SEGURE PARA FALAR');
    let hint;
    if (!ws.ok) hint = navigator.onLine ? 'Conectando ao rádio…' : 'Sem internet no momento.';
    else if (ptt.talking) hint = 'Fale agora — todos do canal estão ouvindo.';
    else if (ptt.queued) hint = 'Na fila: continue segurando, sua vez já vem.';
    else if (ptt.pressed) hint = 'Pedindo a vez…';
    else if (S.mutedUntil && Date.now() < S.mutedUntil) hint = 'Você está silenciado pelo administrador — só ouvindo.';
    else if (sp) hint = 'Segure para entrar na fila.';
    else hint = 'Segure o botão (ou a barra de espaço) para falar.';
    $('hint').textContent = S.deaf ? hint + ' · Você está no mudo e não ouve as conversas.' : hint;
    if (!attention.until || Date.now() >= attention.until) $('attn-btn').disabled = !ws.ok;

    $('queue-count').textContent = S.queue.length;
    $('queue').innerHTML = S.queue.length ? S.queue.map((u, i) => '<li><span class="pos">' + (i + 1) + '</span>' + avatar(u) + '<span class="nm">' + label(u) + (u.uuid === me ? ' (você)' : '') + '</span></li>').join('')
      : '<li class="empty">Ninguém esperando.</li>';

    const list = S.online.slice().sort((a, b) => (a.uuid === me ? -1 : b.uuid === me ? 1 : a.display_name.localeCompare(b.display_name)));
    $('online-count').textContent = list.length;
    $('online').innerHTML = list.length ? list.map((u) => {
      const talking = (sp && sp.uuid === u.uuid);
      return '<li class="' + (talking ? 'talking' : '') + '">' + avatar(u) + '<span class="nm">' + label(u) + (u.uuid === me ? ' (você)' : '') + '</span>'
        + (talking ? '<span class="tag live">FALANDO</span>' : '') + '</li>';
    }).join('') : '<li class="empty">' + (ws.ok ? 'Só você por aqui.' : '—') + '</li>';
  }

  /* ---------------------------------------------------------- Telas/fluxo */

  function show(view) {
    $('view-login').classList.toggle('hidden', view !== 'login');
    $('view-radio').classList.toggle('hidden', view !== 'radio');
  }
  function showStart(title, text, btn) {
    $('start-title').textContent = title; $('start-text').textContent = text; $('start-btn').textContent = btn;
    $('start-ov').classList.remove('hidden');
  }

  async function startRadio() {
    $('start-ov').classList.add('hidden');
    ctx();
    show('radio'); render();
    await rtc.initMic();
    wake.on();
    ws.connect();
    push.refreshLabel();
  }

  async function boot() {
    bindUI();
    pwa.init();
    net();
    if (S.token) { show('radio'); render(); }
    // Confere o aparelho: token do localStorage ou, se ele sumiu, o cookie httpOnly
    try {
      const me = await api('me.php');
      S.verif = new Set((me && me.verificados) || []);
      S.user = me.user; S.channels = me.channels; renderMe(); renderChannels();
      show('radio'); render();
    } catch (e) {
      if (e.status === 401 || !S.token) { LS.del('token'); S.token = ''; show('login'); if (e.status !== 401 && !navigator.onLine) toast('Sem internet.', 'warning'); return; }
    }
    showStart('Entrar no rádio', 'Toque para ligar o som e o microfone.', 'Ligar rádio');
  }

  async function doLogin(ev) {
    ev.preventDefault();
    const btn = $('login-btn'), err = $('login-err');
    err.classList.add('hidden');
    btn.disabled = true; btn.textContent = 'Entrando…';
    ctx(); // gesto do usuário: destrava o áudio
    try {
      const r = await api('login.php', { body: { username: $('l-user').value } });
      S.token = r.token; LS.set('token', r.token);
      S.user = r.user; renderMe();
      api('me.php').then((m) => { S.verif = new Set((m && m.verificados) || []); render(); }).catch(() => {});
      await startRadio();
    } catch (e) {
      err.textContent = navigator.onLine ? e.message : 'Sem internet. Tente de novo quando a rede voltar.';
      err.classList.remove('hidden');
    } finally {
      btn.disabled = false; btn.textContent = 'Entrar no rádio';
    }
  }

  function kicked(msg) {
    ws.close(); rtc.closeAll(); ptt.reset(); status('offline');
    S.speaker = null; S.queue = []; S.online = []; render();
    showStart('Desconectado', (msg || 'Você foi desconectado pelo administrador.') + ' Tente de novo mais tarde.', 'Tentar de novo');
  }

  async function logout(silent) {
    const t = S.token;
    let endpoint = null;
    try { const reg = await navigator.serviceWorker.getRegistration(); const sub = reg && await reg.pushManager.getSubscription(); if (sub) { endpoint = sub.endpoint; await sub.unsubscribe(); } } catch (_) {}
    // Sem token no localStorage o aparelho pode estar lembrado só pelo cookie: avisa o servidor sempre.
    if (!silent) { try { await api('logout.php', { body: { endpoint } }); } catch (_) {} }
    ws.close(); rtc.closeAll(); rtc.stopMic(); ptt.reset(); wake.off();
    LS.del('token'); S.token = ''; S.user = null;
    $('menu').classList.remove('open');
    show('login');
  }

  function bindUI() {
    $('login-form').addEventListener('submit', doLogin);
    $('start-btn').addEventListener('click', startRadio);
    $('channels').addEventListener('click', (e) => {
      const b = e.target.closest('.chip'); if (!b) return;
      const id = parseInt(b.dataset.id, 10);
      if (id === S.channelId || !ws.ok) return;
      if (ptt.talking || ptt.pressed) ptt.release();
      ws.send({ type: 'join_channel', channel_id: id });
    });
    const menu = $('menu'), mb = $('menu-btn');
    mb.addEventListener('click', (e) => { e.stopPropagation(); const o = menu.classList.toggle('open'); mb.setAttribute('aria-expanded', String(o)); });
    document.addEventListener('click', (e) => { if (!menu.contains(e.target)) { menu.classList.remove('open'); mb.setAttribute('aria-expanded', 'false'); } });
    $('menu-logout').addEventListener('click', () => logout(false));
    $('menu-push').addEventListener('click', () => push.toggle());
    $('menu-install').addEventListener('click', () => pwa.install());
    const tg = (id, key) => {
      const b = $(id);
      const paint = () => { b.classList.toggle('off', !S[key]); b.setAttribute('aria-pressed', String(S[key])); };
      paint();
      b.addEventListener('click', () => { S[key] = !S[key]; LS.set(key, S[key] ? '1' : '0'); paint(); if (key === 'vibe') vibrate(30); else tone(1000, 0.06); });
    };
    tg('snd-btn', 'sound'); tg('vib-btn', 'vibe');
    const mb2 = $('mudo-btn');
    const paintDeaf = () => {
      mb2.classList.toggle('on', S.deaf); mb2.setAttribute('aria-pressed', String(S.deaf));
      $('mudo-lbl').textContent = S.deaf ? 'No mudo' : 'Mudo'; $('vol').disabled = S.deaf;
    };
    paintDeaf();
    mb2.addEventListener('click', () => {
      S.deaf = !S.deaf; LS.set('deaf', S.deaf ? '1' : '0'); rtc.setDeaf(S.deaf); paintDeaf(); render();
      toast(S.deaf ? 'Mudo ligado: você não ouve as conversas.' : 'Mudo desligado: você volta a ouvir.', S.deaf ? 'warning' : 'success');
    });
    const vol = $('vol'); vol.value = S.volume;
    vol.addEventListener('input', () => { S.volume = parseFloat(vol.value); LS.set('vol', String(S.volume)); rtc.setVolume(S.volume); });
    ptt.init(); attention.init();
    document.addEventListener('visibilitychange', () => {
      if (document.visibilityState === 'visible' && S.token && S.user) { wake.on(); ws.now(); }
    });
  }

  /* ------------------------------------------------------ Tela ligada */

  const wake = {
    lock: null, want: false,
    async on() {
      this.want = true;
      if (!('wakeLock' in navigator) || this.lock) return;
      try {
        this.lock = await navigator.wakeLock.request('screen');
        this.lock.addEventListener('release', () => { this.lock = null; });
      } catch (_) {}
    },
    off() { this.want = false; if (this.lock) { this.lock.release().catch(() => {}); this.lock = null; } },
  };

  /* ------------------------------------------------------------ Rede */

  let netFail = false;
  function netDown(v) {
    netFail = v;
    const b = $('net-banner');
    if (b) b.classList.toggle('hidden', navigator.onLine && !netFail);
  }
  function net() {
    const upd = () => {
      if (navigator.onLine) netFail = false;
      netDown(netFail);
      if (navigator.onLine && S.token && S.user) ws.now();
      render();
    };
    window.addEventListener('online', upd);
    window.addEventListener('offline', upd);
    upd();
  }

  /* ------------------------------------------------------------ PWA */

  const pwa = {
    deferred: null,
    isStandalone() { return window.matchMedia('(display-mode: standalone)').matches || navigator.standalone === true; },
    isIOS() { const ua = navigator.userAgent || ''; return /iP(hone|ad|od)/.test(ua) || (/Macintosh/.test(ua) && navigator.maxTouchPoints > 1); },
    init() {
      if ('serviceWorker' in navigator) {
        navigator.serviceWorker.register('sw.js?v=' + window.RADIO.v, { scope: './', updateViaCache: 'none' }).catch((e) => console.warn('[SW]', e));
      }
      window.addEventListener('beforeinstallprompt', (e) => {
        e.preventDefault(); this.deferred = e;
        $('menu-install').classList.remove('hidden');
        this.banner('Instale o Rádio na tela inicial para abrir mais rápido.', true);
      });
      window.addEventListener('appinstalled', () => { this.deferred = null; $('install-banner').classList.add('hidden'); $('menu-install').classList.add('hidden'); toast('App instalado!', 'success'); });
      $('install-ok').addEventListener('click', () => this.install());
      $('install-no').addEventListener('click', () => { $('install-banner').classList.add('hidden'); LS.set('install-dismissed', String(Date.now())); });
      if (this.isIOS() && !this.isStandalone()) {
        $('menu-install').classList.remove('hidden');
        this.banner('No iPhone: toque em Compartilhar (□↑) e depois em “Adicionar à Tela de Início”.', false);
      }
    },
    banner(text, canInstall) {
      if (this.isStandalone()) return;
      const d = parseInt(LS.get('install-dismissed', '0'), 10);
      if (d && Date.now() - d < 3 * 86400000) return;
      $('install-text').textContent = text;
      $('install-ok').classList.toggle('hidden', !canInstall);
      $('install-banner').classList.remove('hidden');
    },
    async install() {
      $('menu').classList.remove('open');
      if (this.deferred) {
        this.deferred.prompt();
        try { await this.deferred.userChoice; } catch (_) {}
        this.deferred = null;
        $('install-banner').classList.add('hidden');
      } else if (this.isIOS()) {
        toast('No Safari: toque em Compartilhar (□↑) → “Adicionar à Tela de Início”.', 'info', 7000);
      } else {
        toast('Use o menu do navegador → “Instalar app” / “Adicionar à tela inicial”.', 'info', 6000);
      }
    },
  };

  /* ------------------------------------------------ Push (Chamar atenção) */

  const push = {
    supported() { return 'serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window; },
    async refreshLabel() {
      const l = $('push-label');
      if (!this.supported()) { l.textContent = this.isIOSBrowser() ? 'Alertas: instale o app primeiro' : 'Alertas não suportados aqui'; return; }
      try {
        const reg = await navigator.serviceWorker.ready;
        const sub = await reg.pushManager.getSubscription();
        l.textContent = sub && Notification.permission === 'granted' ? 'Desativar alertas no celular' : 'Ativar alertas no celular';
        // Aparelho já inscrito: renova no servidor (o login pode ser outro)
        if (sub && Notification.permission === 'granted' && S.token) api('push.php', { body: sub.toJSON() }).catch(() => {});
      } catch (_) {}
    },
    isIOSBrowser() { return pwa.isIOS() && !pwa.isStandalone(); },
    b64(s) { const p = '='.repeat((4 - s.length % 4) % 4); const r = atob((s + p).replace(/-/g, '+').replace(/_/g, '/')); return Uint8Array.from([...r].map((c) => c.charCodeAt(0))); },
    async toggle() {
      $('menu').classList.remove('open');
      if (!this.supported()) {
        toast(this.isIOSBrowser() ? 'No iPhone, os alertas funcionam com o app instalado na Tela de Início (iOS 16.4+).' : 'Este navegador não suporta alertas.', 'warning', 6000);
        return;
      }
      try {
        const reg = await navigator.serviceWorker.ready;
        const cur = await reg.pushManager.getSubscription();
        if (cur && Notification.permission === 'granted') {
          await api('push.php?action=off', { body: { endpoint: cur.endpoint } }).catch(() => {});
          await cur.unsubscribe();
          toast('Alertas desativados neste aparelho.', 'info');
        } else {
          const perm = await Notification.requestPermission();
          if (perm !== 'granted') { toast('Permissão de notificação negada.', 'warning'); return; }
          const { public_key } = await api('push.php');
          const sub = cur || await reg.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: this.b64(public_key) });
          await api('push.php', { body: sub.toJSON() });
          toast('Pronto! Você recebe “Chamar atenção” mesmo com o rádio fechado.', 'success', 4500);
        }
      } catch (e) {
        toast('Não foi possível configurar os alertas: ' + e.message, 'error', 5000);
      }
      this.refreshLabel();
    },
  };

  window.RADIO_DEBUG = { rtc, ws, ptt };
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot); else boot();
})();
