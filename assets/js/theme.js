/* PTMS theme switcher: light | dark | auto (follow the device). Loaded in <head> so the theme is applied before the page paints (no white flash). */
(function () {
  var KEY = 'ptms_theme', root = document.documentElement;
  var mq = window.matchMedia ? window.matchMedia('(prefers-color-scheme: dark)') : null;
  function get() { try { var v = localStorage.getItem(KEY); return v === 'dark' || v === 'auto' ? v : 'light'; } catch (e) { return 'light'; } }
  function set(m) { try { localStorage.setItem(KEY, m); } catch (e) { /* storage blocked: theme still applies for this page view */ } apply(m); }
  function isDark(m) { return m === 'dark' || (m === 'auto' && !!mq && mq.matches); }
  function paint(m, d) {
    document.querySelectorAll('[data-theme-set]').forEach(function (b) { var on = b.getAttribute('data-theme-set') === m; b.classList.toggle('active', on); b.setAttribute('aria-pressed', String(on)); });
    var t = document.getElementById('themeToggle');
    if (t) { var label = d ? 'Switch to light theme' : 'Switch to dark theme'; t.innerHTML = '<i class="bi ' + (d ? 'bi-sun' : 'bi-moon-stars') + '"></i>'; t.title = label; t.setAttribute('aria-label', label); }
  }
  function apply(m) {
    m = m || get(); var d = isDark(m);
    root.setAttribute('data-bs-theme', d ? 'dark' : 'light');
    var meta = document.querySelector('meta[name=theme-color]'); if (meta) meta.setAttribute('content', d ? '#0b3556' : '#0f548c');
    paint(m, d);
  }
  apply();
  document.addEventListener('DOMContentLoaded', function () { apply(); });
  document.addEventListener('click', function (e) {
    var b = e.target.closest ? e.target.closest('[data-theme-set]') : null;
    if (b) { set(b.getAttribute('data-theme-set')); return; }
    if (e.target.closest && e.target.closest('#themeToggle')) set(root.getAttribute('data-bs-theme') === 'dark' ? 'light' : 'dark');
  });
  if (mq) { var onSys = function () { if (get() === 'auto') apply(); }; if (mq.addEventListener) mq.addEventListener('change', onSys); else if (mq.addListener) mq.addListener(onSys); }
  window.addEventListener('storage', function (e) { if (e.key === KEY) apply(); });   // keep other open tabs in sync
  window.PTMSTheme = { get: get, set: set };
})();
