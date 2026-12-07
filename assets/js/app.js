(function () {
  const csrf = document.querySelector('meta[name=csrf]')?.content || '';
  const $ = (s, r = document) => r.querySelector(s);
  const esc = s => String(s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const store = {
    get(k) { try { return localStorage.getItem(k); } catch (e) { return null; } },
    set(k, v) { try { localStorage.setItem(k, v); } catch (e) { /* storage blocked */ } }
  };

  /* ------------------------------------------------------------------
     Toasts
     ------------------------------------------------------------------ */
  function toast(o) {
    const stack = document.getElementById('toastStack'); if (!stack) { return; }
    const tone = o.tone || 'primary', border = { primary: '#0f6cbd', success: '#107c10', danger: '#c50f1f', warning: '#d83b01', secondary: '#616161', info: '#0099bc' }[tone] || '#0f6cbd';
    const el = document.createElement(o.href ? 'a' : 'div');
    el.className = 'ptoast'; el.style.borderLeftColor = border; el.setAttribute('role', 'status');
    if (o.href) el.href = o.href;
    el.innerHTML = '<span class="notif-ico tone-' + tone + '"><i class="bi ' + (o.icon || 'bi-bell-fill') + '"></i></span>' +
      '<span style="min-width:0"><div class="t-title">' + esc(o.title || '') + '</div><div class="t-msg">' + esc(o.msg || '') + '</div></span>' +
      '<button type="button" class="t-x" aria-label="Dismiss">&times;</button>';
    const close = () => { el.classList.add('out'); setTimeout(() => el.remove(), 220); };
    el.querySelector('.t-x').addEventListener('click', e => { e.preventDefault(); e.stopPropagation(); close(); });
    stack.appendChild(el);
    while (stack.children.length > 4) stack.firstChild.remove();
    let t = setTimeout(close, o.ms || 7000);
    el.addEventListener('mouseenter', () => clearTimeout(t));
    el.addEventListener('mouseleave', () => { t = setTimeout(close, 3000); });
  }

  /* ------------------------------------------------------------------
     Notification tone (synthesised with Web Audio - no audio file needed)
     ------------------------------------------------------------------ */
  let actx = null;
  function audio() {
    if (!actx) { const C = window.AudioContext || window.webkitAudioContext; if (!C) return null; try { actx = new C(); } catch (e) { return null; } }
    if (actx.state === 'suspended') actx.resume().catch(() => {});
    return actx;
  }
  // Browsers only allow sound after the person has interacted with the page once.
  ['pointerdown', 'keydown', 'touchstart'].forEach(ev => document.addEventListener(ev, () => audio(), { once: true, passive: true }));
  const soundOn = () => store.get('ptms_sound') !== 'off';
  function chime() {
    const c = audio(); if (!c || c.state !== 'running') return false;
    const t0 = c.currentTime + 0.02, master = c.createGain();
    master.gain.value = 0.9; master.connect(c.destination);
    // Two rising notes (G5 -> C6) with a soft octave overtone, Teams/Outlook-style "ding-ding".
    [[783.99, 0, 0.5], [1046.5, 0.14, 0.9]].forEach(([f, at, len]) => {
      [[f, 0.22, 'sine'], [f * 2, 0.05, 'triangle']].forEach(([fr, vol, type]) => {
        const o = c.createOscillator(), g = c.createGain();
        o.type = type; o.frequency.value = fr;
        g.gain.setValueAtTime(0.0001, t0 + at);
        g.gain.exponentialRampToValueAtTime(vol, t0 + at + 0.012);
        g.gain.exponentialRampToValueAtTime(0.0001, t0 + at + len);
        o.connect(g); g.connect(master); o.start(t0 + at); o.stop(t0 + at + len + 0.05);
      });
    });
    return true;
  }

  /* ------------------------------------------------------------------
     Live notifications (polling)
     ------------------------------------------------------------------ */
  (function notifications() {
    const body = document.body, uid = body.dataset.uid, pollUrl = body.dataset.poll;
    if (!uid || !pollUrl) return;
    const KEY = 'ptms_seen_' + uid, serverLast = parseInt(body.dataset.lastNotif || '0', 10);
    const badge = $('#bellBadge'), list = $('#notifList'), empty = $('#notifEmpty'), bell = $('#bellBtn'), sbtn = $('#soundBtn');
    const getSeen = () => { const v = parseInt(store.get(KEY) ?? '', 10); return isNaN(v) ? -1 : v; };
    let seen = getSeen();
    if (seen < 0 || seen > serverLast) { seen = serverLast; store.set(KEY, seen); }   // first visit: don't announce old items

    function paintSound() {
      if (!sbtn) return; const on = soundOn();
      sbtn.innerHTML = '<i class="bi ' + (on ? 'bi-volume-up-fill' : 'bi-volume-mute-fill') + '"></i>';
      sbtn.title = 'Notification sound: ' + (on ? 'on' : 'off'); sbtn.setAttribute('aria-pressed', String(on));
    }
    paintSound();
    sbtn?.addEventListener('click', () => { store.set('ptms_sound', soundOn() ? 'off' : 'on'); paintSound(); if (soundOn()) chime(); });
    document.getElementById('soundTest')?.addEventListener('click', () => {
      if (!chime()) toast({ title: 'Sound blocked', msg: 'Click anywhere on the page once, then try again.', tone: 'warning', icon: 'bi-volume-mute-fill' });
    });

    function setBadge(n) { if (!badge) return; badge.textContent = n > 99 ? '99+' : n; badge.classList.toggle('d-none', !n); }
    function ring() { if (!bell) return; bell.classList.remove('bell-ring'); void bell.offsetWidth; bell.classList.add('bell-ring'); }
    function show(items, unread) {
      if (list) {
        items.forEach(it => { if (!list.querySelector('[data-id="' + it.id + '"]')) list.insertAdjacentHTML('afterbegin', it.html); });
        list.querySelectorAll('.notif-item').forEach((n, i) => { if (i >= 8) n.remove(); });
        if (empty) empty.hidden = true;
      }
      setBadge(unread); ring();
      if (soundOn()) chime();
      if (items.length > 3) toast({ title: items.length + ' new notifications', msg: 'Open the bell to see them.', href: body.dataset.base + '/notifications/index.php', icon: 'bi-bell-fill' });
      else items.forEach(it => toast({ title: 'New notification', msg: it.message, tone: it.tone, icon: it.icon, href: it.url }));
      if (document.hidden) document.title = '(' + unread + ') ' + document.title.replace(/^\(\d+\)\s/, '');
    }

    let timer = null, busy = false, dead = false;
    async function poll() {
      if (busy || dead) return; busy = true;
      try {
        seen = Math.max(seen, getSeen());
        const r = await fetch(pollUrl + '?after=' + seen, { headers: { 'X-Requested-With': 'fetch' }, cache: 'no-store', credentials: 'same-origin' });
        if (r.status === 401) { dead = true; return; }
        const d = await r.json();
        if (d.ok) {
          setBadge(d.unread);
          if (d.items.length) { seen = Math.max(seen, ...d.items.map(i => i.id)); store.set(KEY, seen); show(d.items, d.unread); }
        }
      } catch (e) { /* offline - try again next tick */ }
      busy = false;
    }
    function loop() { clearTimeout(timer); if (dead) return; timer = setTimeout(async () => { await poll(); loop(); }, 10000); }
    setTimeout(poll, 700); loop();
    document.addEventListener('visibilitychange', () => { if (!document.hidden) { document.title = document.title.replace(/^\(\d+\)\s/, ''); poll(); } });
  })();

  /* ------------------------------------------------------------------
     AJAX forms, modals, filters
     ------------------------------------------------------------------ */
  async function send(form, btn) {
    const orig = btn ? btn.innerHTML : '';
    if (btn) { btn.disabled = true; btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" aria-hidden="true"></span>' + orig; }
    const restore = () => { if (btn) { btn.disabled = false; btn.innerHTML = orig; } };
    try {
      const r = await fetch(form.action, { method: 'POST', body: new FormData(form), headers: { 'X-Requested-With': 'fetch', 'X-CSRF-Token': csrf } });
      const d = await r.json().catch(() => ({ ok: false, msg: 'Unexpected server response.' }));
      if (d.ok) { d.redirect ? (location.href = d.redirect) : location.reload(); return; }
      const box = $('.form-msg', form);
      if (box) box.innerHTML = '<div class="alert alert-danger py-2"><i class="bi bi-exclamation-circle-fill me-1"></i>' + esc(d.msg) + '</div>';
      else toast({ title: 'Action failed', msg: d.msg, tone: 'danger', icon: 'bi-x-octagon-fill' });
    } catch (e) { toast({ title: 'Network error', msg: 'Please check your connection and try again.', tone: 'danger', icon: 'bi-wifi-off' }); }
    restore();
  }
  document.addEventListener('submit', e => {
    const f = e.target;
    if (f.classList.contains('ajax')) {
      e.preventDefault();
      const go = () => send(f, f.querySelector('button:not([type=button])'));
      if (f.dataset.confirm) confirmDialog(f.dataset.confirm).then(ok => { if (ok) go(); }); else go();
    }
  });
  /* Fluent-style confirmation dialog (replaces window.confirm) */
  function confirmDialog(msg, yes) {
    const m = document.getElementById('confirmModal');
    if (!m || !window.bootstrap) return Promise.resolve(window.confirm(msg));
    return new Promise(res => {
      let ok = false; const y = $('#confirmYes', m);
      $('#confirmMsg', m).textContent = msg; y.textContent = yes || 'Confirm';
      const inst = bootstrap.Modal.getOrCreateInstance(m);
      const onYes = () => { ok = true; inst.hide(); };
      const onHide = () => { y.removeEventListener('click', onYes); m.removeEventListener('hidden.bs.modal', onHide); res(ok); };
      y.addEventListener('click', onYes); m.addEventListener('hidden.bs.modal', onHide); inst.show();
    });
  }
  /* Collapsible sidebar (remembered per browser) */
  (function () {
    const b = document.getElementById('sideToggle'); if (!b) return;
    const apply = on => { document.body.classList.toggle('side-collapsed', on); b.setAttribute('aria-pressed', String(on)); b.setAttribute('aria-label', on ? 'Expand menu' : 'Collapse menu'); };
    apply(store.get('ptms_side') === 'collapsed');
    b.addEventListener('click', () => { const on = !document.body.classList.contains('side-collapsed'); store.set('ptms_side', on ? 'collapsed' : 'open'); apply(on); });
  })();
  /* Audience picker on the broadcast form */
  document.querySelectorAll('.aud-radio').forEach(r => r.addEventListener('change', () => {
    document.querySelectorAll('.aud-box').forEach(b => { b.hidden = b.dataset.aud !== r.value || !r.checked; });
  }));
  document.querySelectorAll('.pick-filter').forEach(i => i.addEventListener('input', () => {
    const q = i.value.toLowerCase(); i.parentElement.querySelectorAll('.pick-list .form-check').forEach(c => { c.style.display = c.textContent.toLowerCase().includes(q) ? '' : 'none'; });
  }));
  /* Click-to-sort for tables with class "sortable" (use data-v on a cell for a custom sort value; data-sort="num" for numbers) */
  document.querySelectorAll('table.sortable').forEach(t => {
    const body = t.tBodies[0]; if (!body) return;
    t.querySelectorAll('thead th').forEach((th, ci) => {
      th.classList.add('sort-th'); th.tabIndex = 0; th.setAttribute('role', 'button');
      const run = () => {
        const dir = th.dataset.dir === 'asc' ? 'desc' : 'asc', num = th.dataset.sort === 'num';
        t.querySelectorAll('thead th').forEach(x => { x.dataset.dir = ''; x.removeAttribute('aria-sort'); }); th.dataset.dir = dir; th.setAttribute('aria-sort', dir === 'asc' ? 'ascending' : 'descending');
        const val = r => { const c = r.cells[ci]; const v = c?.dataset.v ?? c?.textContent.trim() ?? ''; return num || (c?.dataset.v !== undefined && v !== '' && !isNaN(v)) ? parseFloat(v) || 0 : v.toLowerCase(); };
        [...body.rows].sort((a, b) => { const x = val(a), y = val(b); return (x > y ? 1 : x < y ? -1 : 0) * (dir === 'asc' ? 1 : -1); }).forEach(r => body.appendChild(r));
      };
      th.addEventListener('click', run); th.addEventListener('keydown', e => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); run(); } });
    });
  });
  function fill(m, d) { for (const k in d) { const i = m.querySelector('[name=' + k + ']'); if (i) i.value = d[k] ?? ''; } m.querySelector('.form-msg').innerHTML = ''; bootstrap.Modal.getOrCreateInstance(m).show(); }
  document.addEventListener('click', e => {
    const b = e.target.closest('.task-act');
    if (b) {
      const tpl = document.getElementById('tpl-' + b.dataset.act); if (!tpl) return;
      const m = document.getElementById('actModal');
      m.querySelector('[name=act]').value = b.dataset.act; m.querySelector('[name=id]').value = b.dataset.id;
      m.querySelector('.modal-title').textContent = tpl.dataset.title + ' - ' + b.dataset.code;
      m.querySelector('.fields').innerHTML = tpl.innerHTML; m.querySelector('.form-msg').innerHTML = '';
      bootstrap.Modal.getOrCreateInstance(m).show(); return;
    }
    const ed = e.target.closest('.task-edit');
    if (ed) { fill(document.getElementById('editModal'), JSON.parse(ed.dataset.task)); return; }
    const rs = e.target.closest('[data-fill]');
    if (rs) { const m = document.querySelector(rs.dataset.target); m.querySelector('form').reset(); fill(m, JSON.parse(rs.dataset.fill)); }
  });
  /* Comment replies: inline reply form under the comment, deep-link highlight */
  document.addEventListener('click', e => {
    const b = e.target.closest('.cmt-reply-btn'), x = e.target.closest('.cmt-reply-cancel');
    if (x) { x.closest('.cmt-reply-slot').innerHTML = ''; return; }
    if (!b) return;
    const tpl = document.getElementById('tpl-reply'); if (!tpl) return;
    document.querySelectorAll('.cmt-reply-slot').forEach(s => { s.innerHTML = ''; });
    const slot = b.parentElement.querySelector('.cmt-reply-slot');
    slot.appendChild(tpl.content.cloneNode(true));
    slot.querySelector('[name=parent_id]').value = b.dataset.cid;
    const ta = slot.querySelector('textarea'); ta.placeholder = 'Reply to ' + b.dataset.name + '...'; ta.focus();
  });
  (function () {
    const m = location.hash.match(/^#comment-(\d+)$/), el = m && document.getElementById('comment-' + m[1]);
    if (el) { el.scrollIntoView({ block: 'center' }); el.classList.add('cmt-flash'); }
  })();
  document.querySelectorAll('input.table-search').forEach(i => i.addEventListener('input', () => {
    const q = i.value.toLowerCase();
    document.querySelectorAll(i.dataset.table + ' tbody tr').forEach(r => r.style.display = r.textContent.toLowerCase().includes(q) ? '' : 'none');
  }));
  document.querySelectorAll('form.auto-filter select, form.auto-filter input[type=date]').forEach(i => i.addEventListener('change', () => i.form.submit()));
  setTimeout(() => document.querySelectorAll('.flash.alert-success').forEach(a => bootstrap.Alert.getOrCreateInstance(a).close()), 4000);
  window.PTMS = { toast, chime };
})();
