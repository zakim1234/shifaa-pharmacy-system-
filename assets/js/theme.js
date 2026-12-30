'use strict';
/* Loaded in <head> so the saved mode applies before the page is painted. */
(() => {
  const root = document.documentElement;
  const system = matchMedia('(prefers-color-scheme: dark)');
  const saved = () => { try { return localStorage.getItem('theme'); } catch { return null; } };
  function apply(theme) {
    if (root.dataset.bsTheme === theme) return;
    root.dataset.bsTheme = theme;
    dispatchEvent(new Event('themechange'));
  }
  const current = () => saved() || (system.matches ? 'dark' : 'light');
  apply(current());
  system.addEventListener('change', () => apply(current()));
  addEventListener('storage', ev => { if (ev.key === 'theme') apply(current()); });
  document.addEventListener('click', ev => {
    if (!ev.target.closest('[data-theme-toggle]')) return;
    const next = root.dataset.bsTheme === 'dark' ? 'light' : 'dark';
    try { localStorage.setItem('theme', next); } catch { /* private window: applies to this page only */ }
    apply(next);
  });
  // Paper is white, whatever the screen shows.
  addEventListener('beforeprint', () => apply('light'));
  addEventListener('afterprint', () => apply(current()));
})();
