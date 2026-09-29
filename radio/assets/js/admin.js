/* Rádio — painel do administrador (/radio/admin) */
(function () {
  'use strict';
  const $ = (id) => document.getElementById(id);
  const esc = (s) => String(s == null ? '' : s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const initials = (n) => String(n || '?').split(/\s+/).filter(Boolean).slice(0, 2).map((s) => s[0]).join('').toUpperCase();
  const store = {
    get() { try { return sessionStorage.getItem('radio.admin') || ''; } catch (_) { return ''; } },
    set(v) { try { v ? sessionStorage.setItem('radio.admin', v) : sessionStorage.removeItem('radio.admin'); } catch (_) {} },
  };
  let token = store.get();
  let D = { users: [], channels: [], members: {}, me: null };
  let ST = {}, per = 'hoje';
  const PER = { hoje: 'Hoje', '7': '7 dias', '30': '30 dias', tudo: 'Tudo' };
  const SELO = '<svg class="vf" viewBox="0 0 40 40" role="img" aria-label="Verificado"><path fill="#0095F6" fill-rule="evenodd" d="M19.998 3.094 14.638 0l-2.972 5.15H5.432v6.354L0 14.64 3.094 20 0 25.359l5.432 3.137v5.905h5.975L14.638 40l5.36-3.094L25.358 40l3.232-5.6h6.162v-6.01L40 25.359 36.905 20 40 14.641l-5.248-3.03v-6.46h-6.419L25.358 0l-5.36 3.094Zm7.415 11.225 2.254 2.287-11.43 11.5-6.835-6.93 2.244-2.258 4.587 4.581 9.18-9.18Z"/></svg>';
  const selo = (u) => (u && u.verified ? SELO : '');
  const dur = (s) => { s = +s || 0; if (s < 60) return s > 0 ? s + ' s' : '0'; const h = Math.floor(s / 3600), m = Math.floor((s % 3600) / 60); return h ? h + ' h' + (m ? ' ' + m + ' min' : '') : m + ' min'; };
  const visto = (dt) => {
    if (!dt) return 'ainda não entrou';
    const d = new Date(String(dt).replace(' ', 'T')), s = (Date.now() - d) / 1000;
    if (isNaN(d)) return '';
    if (s < 3600) return 'visto há ' + Math.max(1, Math.floor(s / 60)) + ' min';
    if (d.toDateString() === new Date().toDateString()) return 'visto hoje às ' + d.toLocaleTimeString('pt-BR', { hour: '2-digit', minute: '2-digit' });
    return 'visto em ' + d.toLocaleString('pt-BR', { day: '2-digit', month: '2-digit', hour: '2-digit', minute: '2-digit' });
  };
  const ultimo = (u) => { const x = ST[u.id] || {}; const a = String(x.visto || ''), b = String(u.last_seen || ''); return (a > b ? a : b) || null; };
  async function loadStats() { try { const r = await api('stats&p=' + per); ST = r.stats || {}; render(); } catch (_) {} }
  let tab = 'online', timer = null;

  function toast(msg, type = 'info', ms = 3000) {
    const el = document.createElement('div'); el.className = 'toast ' + type; el.textContent = msg;
    $('toasts').appendChild(el); setTimeout(() => el.remove(), ms);
  }
  async function api(action, body) {
    const res = await fetch('api/admin.php?action=' + action, {
      method: body ? 'POST' : 'GET', cache: 'no-store',
      headers: Object.assign({ 'Accept': 'application/json' }, token ? { 'Authorization': 'Bearer ' + token } : {}, body ? { 'Content-Type': 'application/json' } : {}),
      body: body ? JSON.stringify(body) : undefined,
    });
    let d = null; try { d = await res.json(); } catch (_) {}
    if (res.status === 401 && action !== 'login') { token = ''; store.set(''); show(false); throw new Error((d && d.message) || 'Sessão expirada'); }
    if (!res.ok || !d || !d.ok) throw new Error((d && d.message) || ('Erro ' + res.status));
    return d;
  }
  const when = (s) => { if (!s) return 'nunca'; const d = new Date(s.replace(' ', 'T')); return isNaN(d) ? s : d.toLocaleString('pt-BR', { day: '2-digit', month: '2-digit', hour: '2-digit', minute: '2-digit' }); };
  const hm = (s) => { const d = new Date(String(s).replace(' ', 'T')); return isNaN(d) ? '' : d.toLocaleTimeString('pt-BR', { hour: '2-digit', minute: '2-digit' }); };
  const chName = (id) => { const c = D.channels.find((x) => x.id === id); return c ? c.name : '—'; };
  const membersOf = (cid) => D.members[cid] || [];
  const av = (u) => '<span class="av" style="background:' + esc(u.avatar_color) + '">' + esc(initials(u.display_name)) + '</span>';
  function state(u) {
    const p = [];
    if (u.is_blocked) p.push('<span class="pill gray">Bloqueado</span>');
    if (u.muted) p.push('<span class="pill" style="background:#FEF3C7;color:#92400E">Silenciado até ' + hm(u.muted_until) + '</span>');
    if (u.kicked) p.push('<span class="pill" style="background:#FEE2E2;color:#B91C1C">Expulso até ' + hm(u.kicked_until) + '</span>');
    return p.join(' ');
  }

  function show(logged) {
    $('view-login').classList.toggle('hidden', logged);
    $('view-admin').classList.toggle('hidden', !logged);
    clearInterval(timer);
    if (logged) { load(); timer = setInterval(() => { if (tab === 'online' && !document.hidden && !document.querySelector('.sheet:not(.hidden)')) load(); }, 10000); }
  }
  async function load() {
    try { D = await api('list'); render(); loadStats(); } catch (e) { if (token) toast(e.message, 'error'); }
  }
  function render() {
    $('who').textContent = D.me ? 'Logado como ' + D.me.display_name : '';
    const online = D.users.filter((u) => u.online_channel_id);
    $('n-online').textContent = '(' + online.length + ')';
    $('n-users').textContent = '(' + D.users.length + ')';
    $('n-channels').textContent = '(' + D.channels.length + ')';
    $('online').innerHTML = online.length ? online.map((u) => '<div class="item">' + av(u)
      + '<div class="info"><b>' + esc(u.display_name) + selo(u) + '</b><small>@' + esc(u.username) + ' · canal ' + esc(chName(u.online_channel_id)) + ' · IP ' + esc(u.last_ip || '?') + '</small><div>' + state(u) + '</div></div>'
      + '<div style="display:grid;gap:6px">'
      + (u.muted ? '<button class="btn" data-act="unmute" data-id="' + u.id + '">Liberar fala</button>' : '<button class="btn" data-act="mute" data-id="' + u.id + '">Silenciar 30 min</button>')
      + '<button class="btn danger" data-act="kick" data-id="' + u.id + '">Expulsar</button></div></div>').join('')
      : '<p class="empty">Ninguém conectado agora.</p>';

    const q = ($('q').value || '').toLowerCase();
    const users = D.users.filter((u) => !q || u.display_name.toLowerCase().includes(q) || u.username.includes(q));
    // Uso do rádio: online agora primeiro, depois quem mais usou no período
    const sx = (u) => ST[u.id] || {};
    users.sort((a, b) => ((sx(b).agora ? 1 : 0) - (sx(a).agora ? 1 : 0)) || ((sx(b).on || 0) - (sx(a).on || 0)) || ((sx(b).falas || 0) - (sx(a).falas || 0)));
    const vals = Object.values(ST);
    $('resumo').innerHTML = '<span><b>' + vals.filter((x) => x.agora).length + '</b>online agora</span><span><b>' + dur(vals.reduce((t, x) => t + (x.on || 0), 0)) + '</b>online no total</span><span><b>'
      + vals.reduce((t, x) => t + (x.falas || 0), 0) + '</b>falas</span>';
    $('csv').textContent = '⬇ Baixar planilha (' + PER[per] + ')';
    const uso = (u) => { const x = sx(u);
      return '<small class="uso">' + (x.agora ? '<em class="ag">● online agora</em>' : '<em>' + esc(visto(ultimo(u))) + '</em>') + ' · ⏱ ' + dur(x.on) + ' · 🎙️ ' + (x.falas || 0) + ((x.falas || 0) === 1 ? ' fala' : ' falas') + (x.fala_seg ? ' (' + dur(x.fala_seg) + ')' : '') + '</small>'; };
    $('users').innerHTML = users.map((u) => '<div class="item' + (u.is_blocked ? ' off' : '') + '">' + av(u)
      + '<div class="info"><b>' + esc(u.display_name) + selo(u) + '</b><small>usuário: ' + esc(u.username) + (u.online_channel_id ? ' · <b style="display:inline;color:#16A34A">no canal ' + esc(chName(u.online_channel_id)) + '</b>' : '') + '</small>' + uso(u) + '<div>' + state(u) + '</div></div>'
      + '<button class="btn" data-edit-user="' + u.id + '">Editar</button></div>').join('') || '<p class="empty">Nenhum usuário. Toque em “+ Novo”.</p>';

    $('channels').innerHTML = D.channels.map((c) => {
      const n = c.is_general ? 'todos' : (c.is_restricted ? membersOf(c.id).length + ' membro(s) · restrito' : 'aberto a todos');
      const on = D.users.filter((u) => u.online_channel_id === c.id).length;
      return '<div class="item"><span class="av" style="background:' + (c.is_general ? '#2563EB' : '#0891B2') + '">#</span><div class="info"><b>' + esc(c.name) + '</b><small>' + n + ' · fala até ' + c.max_talk_seconds + 's · ' + on + ' online</small></div>'
        + (c.is_general ? '<span class="pill">Geral</span>' : '') + '<button class="btn" data-edit-channel="' + c.id + '">Editar</button></div>';
    }).join('');
  }
  function open(id) { $(id).classList.remove('hidden'); }
  function close() { document.querySelectorAll('.sheet').forEach((s) => s.classList.add('hidden')); }
  const err = (id, m) => { $(id).textContent = m; $(id).classList.remove('hidden'); };

  function editUser(u) {
    $('su-err').classList.add('hidden');
    $('su-title').textContent = u ? 'Editar usuário' : 'Novo usuário';
    $('u-id').value = u ? u.id : '';
    $('u-login').value = u ? u.username : '';
    $('u-name').value = u ? u.display_name : '';
    $('u-vf').checked = !!(u && u.verified);
    $('u-mod').classList.toggle('hidden', !u);
    $('u-del').classList.toggle('hidden', !u);
    if (u) {
      $('u-status').innerHTML = state(u) || 'Sem restrições.';
      $('u-block').textContent = u.is_blocked ? 'Desbloquear' : 'Bloquear';
      $('u-unmute').classList.toggle('hidden', !(u.muted || u.kicked));
    }
    open('sheet-user'); $('u-login').focus();
  }
  function editChannel(c) {
    $('sc-err').classList.add('hidden');
    $('sc-title').textContent = c ? 'Editar canal' : 'Novo canal';
    $('c-id').value = c ? c.id : '';
    $('c-name').value = c ? c.name : '';
    $('c-max').value = c ? c.max_talk_seconds : 60;
    const general = !!(c && c.is_general);
    $('c-restr-l').classList.toggle('hidden', general);
    $('c-restr').checked = !!(c && c.is_restricted);
    $('c-del').classList.toggle('hidden', !c || general);
    const sel = c ? membersOf(c.id) : [];
    const list = D.users.filter((u) => !u.is_blocked);
    $('c-members').innerHTML = list.length ? list.map((u) => '<label><input type="checkbox" value="' + u.id + '"' + (sel.includes(u.id) ? ' checked' : '') + '> ' + esc(u.display_name) + ' <small style="color:#64748B">(' + esc(u.username) + ')</small></label>').join('') : '<span class="empty">Cadastre usuários primeiro.</span>';
    $('c-members-f').classList.toggle('hidden', general || !$('c-restr').checked);
    open('sheet-channel'); $('c-name').focus();
  }

  async function act(action, body, ok) {
    try { await api(action, body); if (ok) toast(ok, 'success'); await load(); return true; } catch (e) { toast(e.message, 'error', 4500); return false; }
  }

  $('login-form').addEventListener('submit', async (ev) => {
    ev.preventDefault();
    $('login-err').classList.add('hidden');
    $('login-btn').disabled = true;
    try {
      const r = await api('login', { username: $('a-user').value, password: $('a-pass').value });
      token = r.token; store.set(token); $('a-pass').value = ''; show(true);
    } catch (e) { err('login-err', e.message); }
    $('login-btn').disabled = false;
  });
  $('out-btn').addEventListener('click', async () => { try { await api('logout', {}); } catch (_) {} token = ''; store.set(''); show(false); });
  $('pw-btn').addEventListener('click', () => { $('sp-err').classList.add('hidden'); $('p-cur').value = ''; $('p-new').value = ''; open('sheet-pw'); });
  $('form-pw').addEventListener('submit', async (ev) => {
    ev.preventDefault();
    try { await api('password', { current: $('p-cur').value, new: $('p-new').value }); close(); toast('Senha trocada.', 'success'); } catch (e) { err('sp-err', e.message); }
  });
  $('form-user').addEventListener('submit', async (ev) => {
    ev.preventDefault();
    try {
      const r = await api('user_save', { id: +$('u-id').value || 0, username: $('u-login').value, display_name: $('u-name').value, verified: $('u-vf').checked ? 1 : 0 });
      close(); toast('Salvo. Para entrar: usuário “' + r.username + '”.', 'success', 5000); load();
    } catch (e) { err('su-err', e.message); }
  });
  $('form-channel').addEventListener('submit', async (ev) => {
    ev.preventDefault();
    const members = [...$('c-members').querySelectorAll('input:checked')].map((i) => +i.value);
    try {
      await api('channel_save', { id: +$('c-id').value || 0, name: $('c-name').value, max_talk_seconds: +$('c-max').value || 60, is_restricted: $('c-restr').checked ? 1 : 0, members });
      close(); toast('Canal salvo.', 'success'); load();
    } catch (e) { err('sc-err', e.message); }
  });
  $('c-restr').addEventListener('change', () => $('c-members-f').classList.toggle('hidden', !$('c-restr').checked));
  $('u-block').addEventListener('click', async () => {
    const u = D.users.find((x) => x.id === +$('u-id').value); if (!u) return;
    if (!u.is_blocked && !confirm('Bloquear ' + u.display_name + '? Ele sai do rádio e não consegue mais entrar.')) return;
    if (await act('user_block', { id: u.id, blocked: u.is_blocked ? 0 : 1 }, u.is_blocked ? 'Desbloqueado.' : 'Bloqueado.')) close();
  });
  $('u-unmute').addEventListener('click', async () => {
    const id = +$('u-id').value;
    await act('mute', { id, minutes: 0 }); if (await act('unkick', { id }, 'Liberado.')) close();
  });
  $('u-del').addEventListener('click', async () => {
    const u = D.users.find((x) => x.id === +$('u-id').value);
    if (!u || !confirm('Apagar ' + u.display_name + '? Para só impedir o acesso, use “Bloquear”.')) return;
    if (await act('user_delete', { id: u.id }, 'Usuário apagado.')) close();
  });
  $('c-del').addEventListener('click', async () => {
    const c = D.channels.find((x) => x.id === +$('c-id').value);
    if (!c || !confirm('Apagar o canal ' + c.name + '? Quem estiver nele vai para o Geral.')) return;
    if (await act('channel_delete', { id: c.id }, 'Canal apagado.')) close();
  });
  document.addEventListener('click', async (e) => {
    const t = e.target.closest('[data-tab],[data-edit-user],[data-edit-channel],[data-close],[data-act]');
    if (!t) { if (e.target.classList.contains('sheet')) close(); return; }
    if (t.dataset.tab) {
      tab = t.dataset.tab;
      document.querySelectorAll('.tabs button').forEach((b) => b.classList.toggle('active', b === t));
      ['online', 'users', 'channels'].forEach((k) => $('tab-' + k).classList.toggle('hidden', k !== tab));
      if (tab === 'online') load();
    } else if (t.dataset.editUser) editUser(D.users.find((u) => u.id === +t.dataset.editUser));
    else if (t.dataset.editChannel) editChannel(D.channels.find((c) => c.id === +t.dataset.editChannel));
    else if (t.hasAttribute('data-close')) close();
    else if (t.dataset.act) {
      const id = +t.dataset.id, u = D.users.find((x) => x.id === id);
      if (t.dataset.act === 'mute') act('mute', { id, minutes: 30 }, (u ? u.display_name : '') + ' silenciado por 30 min.');
      if (t.dataset.act === 'unmute') act('mute', { id, minutes: 0 }, 'Fala liberada.');
      if (t.dataset.act === 'kick' && confirm('Expulsar ' + (u ? u.display_name : '') + '? Ele fica 15 minutos sem conseguir entrar.')) act('kick', { id }, 'Expulso por 15 min.');
    }
  });
  $('new-user').addEventListener('click', () => editUser(null));
  $('new-channel').addEventListener('click', () => editChannel(null));
  $('reload').addEventListener('click', load);
  $('q').addEventListener('input', render);
  $('per').addEventListener('click', (e) => {
    const b = e.target.closest('[data-p]'); if (!b) return;
    per = b.dataset.p; document.querySelectorAll('#per button').forEach((x) => x.classList.toggle('on', x === b));
    $('csv').textContent = '⬇ Baixar planilha (' + PER[per] + ')'; loadStats();
  });
  $('csv').addEventListener('click', () => {
    const q = (v) => '"' + String(v == null ? '' : v).replace(/"/g, '""') + '"';
    const linhas = [['Nome', 'Usuário', 'Período', 'Tempo online (min)', 'Vezes que falou', 'Tempo falando (s)', 'Online agora', 'Visto por último']];
    D.users.forEach((u) => { const x = ST[u.id] || {}; const vt = ultimo(u);
      linhas.push([u.display_name, u.username, PER[per], ((x.on || 0) / 60).toFixed(1).replace('.', ','), x.falas || 0, x.fala_seg || 0, x.agora ? 'sim' : 'não', vt ? new Date(vt.replace(' ', 'T')).toLocaleString('pt-BR') : '']); });
    const blob = new Blob(['\ufeff' + linhas.map((l) => l.map(q).join(';')).join('\r\n')], { type: 'text/csv;charset=utf-8' });
    const a = document.createElement('a'); a.href = URL.createObjectURL(blob); a.download = 'radio-uso-' + per + '-' + new Date().toISOString().slice(0, 10) + '.csv';
    document.body.appendChild(a); a.click(); setTimeout(() => { URL.revokeObjectURL(a.href); a.remove(); }, 500);
  });
  document.addEventListener('keydown', (e) => { if (e.key === 'Escape') close(); });
  const net = () => $('net-banner').classList.toggle('hidden', navigator.onLine);
  window.addEventListener('online', () => { net(); if (token) load(); }); window.addEventListener('offline', net); net();
  show(!!token);
})();
