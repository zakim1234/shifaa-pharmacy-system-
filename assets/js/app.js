'use strict';
(() => {
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => [...r.querySelectorAll(s)];

  /* Sidebar: collapses on desktop, slides in on mobile */
  const body = document.body;
  const mobile = matchMedia('(max-width: 991.98px)');
  if (localStorage.getItem('sidebar') === 'collapsed') body.classList.add('sidebar-collapsed');
  $$('[data-sidebar-toggle]').forEach(b => b.addEventListener('click', () => {
    if (mobile.matches) { body.classList.toggle('sidebar-open'); return; }
    const collapsed = body.classList.toggle('sidebar-collapsed');
    localStorage.setItem('sidebar', collapsed ? 'collapsed' : 'open');
  }));
  document.addEventListener('keydown', ev => { if (ev.key === 'Escape') body.classList.remove('sidebar-open'); });
  $('.sidebar .active')?.scrollIntoView({ block: 'nearest' });

  /* Show or hide a password */
  $$('[data-toggle-password]').forEach(b => b.addEventListener('click', () => {
    const input = b.parentElement.querySelector('input');
    const show = input.type === 'password';
    input.type = show ? 'text' : 'password';
    b.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
    b.firstElementChild.className = 'fa-solid ' + (show ? 'fa-eye-slash' : 'fa-eye');
  }));

  /* Modals that share one form for add and edit */
  function fill(form, data) {
    for (const [name, value] of Object.entries(data)) {
      const el = form.elements[name];
      if (!el || name === '_csrf') continue;
      if (el.type === 'checkbox') el.checked = !!Number(value);
      else el.value = value ?? '';
    }
  }
  function openModal(sel, data, title) {
    const modal = $(sel), form = $('form', modal);
    form.reset();
    form.elements.id.value = '';
    fill(form, data);
    $$('select', form).forEach(s => s.dispatchEvent(new Event('change', { bubbles: true })));
    fill(form, data); // again, now that dependent lists have their options
    $$('[data-text]', modal).forEach(n => { n.textContent = data[n.dataset.text] ?? ''; });
    const h = $('.modal-title', modal);
    h.dataset.original ??= h.textContent;
    h.textContent = title || h.dataset.original;
    bootstrap.Modal.getOrCreateInstance(modal).show();
  }
  document.addEventListener('click', ev => {
    const b = ev.target.closest('[data-modal]');
    if (b) openModal(b.dataset.modal, JSON.parse(b.dataset.fill || '{}'), b.dataset.title);
  });
  $$('.modal').forEach(m => m.addEventListener('shown.bs.modal', () =>
    $('input:not([type=hidden]):not([readonly]), select, textarea', m)?.focus()));

  /* Reopen a form the server rejected, with what was typed */
  const old = $('#old-input');
  if (old) {
    const data = JSON.parse(old.textContent);
    if ($('#' + CSS.escape(data._modal))) openModal('#' + CSS.escape(data._modal), data);
  }

  /* Confirmation dialog, and protection against double submission */
  let pending = null;
  const confirmEl = $('#confirmModal');
  document.addEventListener('submit', ev => {
    const form = ev.target;
    if (form.dataset.confirm && !form.dataset.confirmed) {
      ev.preventDefault();
      pending = form;
      $('#confirmText').textContent = form.dataset.confirm;
      bootstrap.Modal.getOrCreateInstance(confirmEl).show();
      return;
    }
    if (form.method === 'post') {
      if (form.dataset.sent) { ev.preventDefault(); return; }
      form.dataset.sent = '1';
    }
  });
  $('#confirmOk')?.addEventListener('click', () => {
    if (!pending) return;
    pending.dataset.confirmed = '1';
    pending.requestSubmit();
  });
  addEventListener('pageshow', () => $$('form').forEach(f => { delete f.dataset.sent; delete f.dataset.confirmed; }));

  /* Filters apply as soon as a choice changes */
  $$('form[data-auto-submit] select, form[data-auto-submit] input[type=date]').forEach(el =>
    el.addEventListener('change', () => {
      // Each report has its own default dates, so switching starts fresh.
      if (el.dataset.go) location.href = el.dataset.go + encodeURIComponent(el.value); else el.form.requestSubmit();
    }));

  /* Lists search while you type: only the results below the filters are replaced */
  $$('form.filters input[type=search]').forEach(input => {
    const form = input.form;
    let timer, request, last = input.value.trim();
    const search = async () => {
      const term = input.value.trim();
      if (term === last) return;
      last = term;
      request?.abort();
      const mine = request = new AbortController();
      const url = new URL(location.pathname, location.origin);
      new FormData(form).forEach((v, k) => { if (v !== '') url.searchParams.set(k, k === input.name ? term : v); });
      try {
        const res = await fetch(url, { signal: mine.signal });
        const page = new DOMParser().parseFromString(await res.text(), 'text/html');
        const fresh = $$('form.filters', page).find(f => f.elements[input.name]);
        if (mine !== request) return;
        if (!res.ok || !fresh) { location.href = url; return; } // signed out, or an error page to show
        const results = [...fresh.parentNode.childNodes].slice([...fresh.parentNode.childNodes].indexOf(fresh) + 1);
        const range = document.createRange();
        range.setStartAfter(form);
        range.setEndAfter(form.parentNode.lastChild);
        range.deleteContents();
        form.after(...results);
        history.replaceState(null, '', url); // reloading, paging and row actions keep the search
      } catch (ex) {
        if (ex.name !== 'AbortError') last = null; // connection lost: the next key tries again
      }
    };
    input.addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(search, 250); });
    form.addEventListener('submit', () => { clearTimeout(timer); request?.abort(); });
  });

  /* Permission grid */
  document.addEventListener('click', ev => {
    const b = ev.target.closest('[data-toggle-group]');
    if (!b) return;
    const boxes = $$('input:not(:disabled)', b.closest('fieldset'));
    const on = boxes.some(c => !c.checked);
    boxes.forEach(c => { c.checked = on; });
  });
  $('[data-role-template]')?.addEventListener('change', ev => {
    const perms = JSON.parse(ev.target.selectedOptions[0].dataset.permissions || 'null');
    if (perms) $$('.perm-grid input:not(:disabled)').forEach(c => { c.checked = perms.includes(c.value); });
  });

  /* Dependent fields: medicine -> batches, category -> expiry rule, lab status -> result */
  $$('[data-batches]').forEach(sel => {
    const all = JSON.parse($('#batch-data').textContent);
    const target = $('select[name=batch_id]', sel.form);
    const update = () => {
      const keep = target.value;
      target.replaceChildren(new Option('Choose a batch', ''), ...all.filter(b => String(b.medicine_id) === sel.value)
        .map(b => new Option(b.label, b.id)));
      target.value = keep;
      if (target.selectedIndex < 0) target.value = '';
    };
    sel.addEventListener('change', update);
    update();
  });
  $$('[data-fill-from-list]').forEach(input => input.addEventListener('change', () => {
    const opt = $$('option', input.list).find(o => o.value.toLowerCase() === input.value.trim().toLowerCase());
    if (!opt) return;
    for (const name of ['category', 'sample_type', 'unit', 'reference_range']) {
      const el = input.form.elements[name];
      if (el && !el.value && opt.dataset[name]) el.value = opt.dataset[name];
    }
  }));

  /* Medicine picture: preview it, and shrink phone photos so the till stays fast */
  $$('[data-picture]').forEach(input => input.addEventListener('change', async () => {
    const file = input.files[0];
    if (!file) return;
    let bitmap;
    try { bitmap = await createImageBitmap(file); } catch { return; } // not an image: the server explains
    const scale = Math.min(1, 480 / Math.max(bitmap.width, bitmap.height));
    const canvas = document.createElement('canvas');
    canvas.width = Math.max(1, Math.round(bitmap.width * scale));
    canvas.height = Math.max(1, Math.round(bitmap.height * scale));
    const ctx = canvas.getContext('2d');
    ctx.fillStyle = '#fff';
    ctx.fillRect(0, 0, canvas.width, canvas.height);
    ctx.drawImage(bitmap, 0, 0, canvas.width, canvas.height);
    const img = new Image();
    img.src = canvas.toDataURL('image/jpeg', 0.88);
    img.alt = '';
    $('.med-pic', $(input.dataset.picture)).replaceChildren(img);
    const remove = input.form.elements.remove_picture;
    if (remove) remove.checked = false;
    canvas.toBlob(blob => {
      if (!blob || input.files[0] !== file) return;
      const small = new DataTransfer();
      small.items.add(new File([blob], 'picture.jpg', { type: 'image/jpeg' }));
      input.files = small.files;
    }, 'image/jpeg', 0.88);
  }));

  /* Session expiry: warn one minute before, then reload, which leads to the login page and its message */
  if (body.dataset.sessionLeft) {
    const WARN = 60;
    const modalEl = $('#sessionModal');
    let deadline = Date.now() + body.dataset.sessionLeft * 1000, lastSent = Date.now(), checking = false;
    const ask = async extend => {
      const res = await fetch('session_check.php' + (extend ? '?extend=1' : ''));
      const { left } = await res.json();
      deadline = Date.now() + left * 1000;
      return left;
    };
    const modal = () => bootstrap.Modal.getOrCreateInstance(modalEl);
    const stay = async () => {
      lastSent = Date.now();
      try { if (await ask(true) > 0) modal().hide(); else location.reload(); } catch { /* offline: the timer tries again */ }
    };
    $('#sessionStay').addEventListener('click', stay);
    // Typing and clicking count as activity even when no page is loaded.
    ['keydown', 'pointerdown'].forEach(type => document.addEventListener(type, () => {
      if (Date.now() - lastSent > 30000 && !modalEl.classList.contains('show')) stay();
    }));
    setInterval(async () => {
      let left = Math.ceil((deadline - Date.now()) / 1000);
      const open = modalEl.classList.contains('show');
      if (checking || left > WARN) return;
      if (!open || left <= 0) {
        checking = true;
        try { left = await ask(false); } catch { return; } finally { checking = false; } // another tab may have been used
        if (left <= 0) { location.reload(); return; }
        if (left > WARN) { modal().hide(); return; }
        modal().show();
      }
      $('#sessionCount').textContent = left;
    }, 1000);
  }

  $$('[data-print]').forEach(b => b.addEventListener('click', () => print()));
  if ('autoprint' in body.dataset) addEventListener('load', () => print());
})();
