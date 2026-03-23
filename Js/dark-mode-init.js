/**
 * Run before first paint so dark/light theme has no flash.
 * Syncs html class and localStorage so Alpine and other pages stay consistent.
 */
(function () {
  var v = localStorage.getItem('darkMode');
  var dark = v === 'true' || (v !== 'false' && v !== null && window.matchMedia('(prefers-color-scheme: dark)').matches);
  document.documentElement.classList.toggle('dark', !!dark);
  if (v === null) localStorage.setItem('darkMode', dark ? 'true' : 'false');
})();
