'use strict';
(() => {
  const cfg = JSON.parse(document.getElementById('pos-config').textContent);
  const $ = id => document.getElementById(id);
  const form = $('checkout'), search = $('posSearch'), grid = $('posGrid'), lines = $('cartLines');
  const KEY = 'shifaa-cart-' + cfg.user;
  const newToken = () => [...crypto.getRandomValues(new Uint8Array(16))].map(b => b.toString(16).padStart(2, '0')).join('');
  const cents = v => Math.round((parseFloat(v) || 0) * 100);
  const fixed = c => (c / 100).toFixed(2);
  const money = c => cfg.currency + (c / 100).toLocaleString('en', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

  /* The cart survives a page change; its token makes a retried payment count once */
  let state;
  try { state = JSON.parse(sessionStorage.getItem(KEY)); } catch { /* unreadable cart: start fresh */ }
  if (!state?.token) state = { token: newToken(), cart: [] };
  const save = () => sessionStorage.setItem(KEY, JSON.stringify(state));

  function el(tag, props = {}, ...children) {
    const n = Object.assign(document.createElement(tag), props);
    n.append(...children);
    return n;
  }
  function error(message = '') { $('posError').textContent = message; $('posError').hidden = !message; }

  async function api(url, options) {
    const res = await fetch(url, options);
    if (res.status === 401) { location.href = 'login.php'; }
    const data = await res.json();
    if (!res.ok) throw new Error(data.error);
    return data;
  }

  /* ---- Medicines ---- */
  let request = 0;
  async function load(term = '') {
    const mine = ++request;
    try {
      const data = await api('pos_api.php?q=' + encodeURIComponent(term));
      if (mine === request) render(data.items, term);
      return data;
    } catch {
      if (mine === request) grid.replaceChildren(el('p', { className: 'text-secondary mb-0', textContent: 'Medicines could not be loaded. Check the connection and search again.' }));
    }
  }
  function render(items, term) {
    grid.replaceChildren(...items.map(m => {
      const stock = m.stock ? `${m.stock} in stock` : m.expired ? 'Expired' : 'Out of stock';
      const b = el('button', { type: 'button', className: 'pos-item', disabled: !m.stock },
        el('span', { className: 'med-pic' }, m.image ? el('img', { src: m.image, alt: '', loading: 'lazy' }) : el('i', { className: 'fa-solid ' + m.icon })),
        el('span', { className: 'pos-info' },
          el('strong', { textContent: m.name }), el('small', { textContent: m.generic || m.category || '' }),
          el('div', {}, el('b', { textContent: money(cents(m.price)) }), el('small', { textContent: stock, className: m.stock ? '' : 'tone-red' }))));
      if (!m.stock) b.style.opacity = '.55';
      b.addEventListener('click', () => add(m));
      return b;
    }));
    if (!items.length) grid.append(el('p', { className: 'text-secondary mb-0', textContent: term ? `Nothing matches “${term}”.` : 'No medicines have been added yet.' }));
  }
  let timer;
  search.addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(() => load(search.value.trim()), 180); });
  search.addEventListener('keydown', async ev => {
    if (ev.key !== 'Enter') return;
    ev.preventDefault();
    clearTimeout(timer);
    const term = search.value.trim();
    if (!term) return;
    const data = await load(term);
    const hit = data?.exact || (data?.items.length === 1 ? data.items[0] : null);
    if (hit) { if (add(hit)) { search.value = ''; load(); } } else search.select();
  });

  /* ---- Cart ---- */
  function add(m) {
    if (!m.stock) { error(m.expired ? `${m.name} has only expired stock and cannot be sold.` : `${m.name} is out of stock.`); return false; }
    const line = state.cart.find(l => l.id === m.id);
    if (line && line.qty >= m.stock) { error(`Only ${m.stock} of ${m.name} in stock.`); return false; }
    if (line) { line.qty++; line.stock = m.stock; line.price = m.price; } else state.cart.push({ id: m.id, name: m.name, price: m.price, stock: m.stock, qty: 1 });
    error();
    draw();
    return true;
  }
  function setQty(line, qty) {
    if (qty > line.stock) error(`Only ${line.stock} of ${line.name} in stock.`); else error();
    line.qty = Math.min(Math.max(1, qty || 1), line.stock);
    draw();
  }
  function totals() {
    const sub = state.cart.reduce((s, l) => s + cents(l.price) * l.qty, 0);
    const input = cents(form.discount.value);
    const discount = form.discount_type.value === 'percent' ? Math.round(sub * input / 10000) : input;
    return { sub, discount, total: sub - discount };
  }
  function sums() {
    const t = totals();
    $('tSub').textContent = money(t.sub);
    $('tDisc').textContent = (t.discount ? '-' : '') + money(t.discount);
    $('tTotal').textContent = money(Math.max(0, t.total));
  }
  function draw() {
    lines.replaceChildren(...state.cart.map(l => {
      const input = el('input', { type: 'number', min: 1, max: l.stock, value: l.qty, ariaLabel: `Quantity of ${l.name}` });
      input.addEventListener('change', () => setQty(l, parseInt(input.value, 10)));
      input.addEventListener('keydown', ev => { if (ev.key === 'Enter') { ev.preventDefault(); input.blur(); } });
      const less = el('button', { type: 'button', textContent: '−', ariaLabel: `Remove one ${l.name}` });
      const more = el('button', { type: 'button', textContent: '+', ariaLabel: `Add one ${l.name}` });
      const remove = el('button', { type: 'button', className: 'btn-row danger', title: 'Remove', ariaLabel: `Remove ${l.name}` }, el('i', { className: 'fa-solid fa-trash' }));
      less.disabled = l.qty <= 1;
      less.addEventListener('click', () => setQty(l, l.qty - 1));
      more.addEventListener('click', () => setQty(l, l.qty + 1));
      remove.addEventListener('click', () => { state.cart = state.cart.filter(x => x !== l); error(); draw(); });
      return el('div', { className: 'cart-line' },
        el('strong', { textContent: l.name }), el('strong', { className: 'num', textContent: money(cents(l.price) * l.qty) }),
        el('small', { className: 'text-secondary align-self-center', textContent: money(cents(l.price)) + ' each' }),
        el('div', { className: 'd-flex gap-1' }, el('div', { className: 'qty' }, less, input, more), remove));
    }));
    if (!state.cart.length) lines.append(el('p', { className: 'empty-cell m-0', textContent: 'The cart is empty.' }));
    save();
    sums();
  }
  async function refreshCart() {
    if (!state.cart.length) return;
    try {
      const { items } = await api('pos_api.php?ids=' + state.cart.map(l => l.id).join(','));
      state.cart = state.cart.filter(l => {
        const m = items.find(i => i.id === l.id);
        if (!m || !m.stock) return false;
        Object.assign(l, { price: m.price, stock: m.stock, name: m.name, qty: Math.min(l.qty, m.stock) });
        return true;
      });
      draw();
    } catch { /* the server checks everything again at payment */ }
  }
  $('clearCart').addEventListener('click', () => { state = { token: newToken(), cart: [] }; form.reset(); error(); draw(); search.focus(); });
  form.addEventListener('input', sums);
  form.addEventListener('change', sums);

  /* ---- Payment ---- */
  form.addEventListener('submit', async ev => {
    ev.preventDefault();
    ev.stopPropagation();
    const t = totals();
    if (!state.cart.length) return error('Add at least one medicine to the cart.');
    if (t.discount < 0 || t.total < 0) return error('Discount cannot be more than the subtotal.');
    error();
    const btn = $('payBtn');
    btn.disabled = true;
    btn.textContent = 'Saving…';
    try {
      const { sale } = await api('pos_api.php', {
        method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': cfg.csrf },
        body: JSON.stringify({
          token: state.token, items: state.cart.map(l => ({ id: l.id, qty: l.qty })), expected_total: fixed(t.total),
          discount: fixed(cents(form.discount.value)), discount_type: form.discount_type.value, payment_method: form.payment_method.value,
          payment_reference: form.payment_reference.value,
          customer_name: form.customer_name.value, customer_phone: form.customer_phone.value,
        }),
      });
      state = { token: newToken(), cart: [] };
      form.reset();
      draw();
      $('doneInvoice').textContent = sale.invoice;
      $('doneTotal').textContent = sale.total;
      $('doneReceipt').href = 'receipt.php?print=1&id=' + sale.id;
      $('doneReceipt').classList.toggle('d-none', !cfg.canPrint);
      bootstrap.Modal.getOrCreateInstance($('doneModal')).show();
      load();
    } catch (ex) {
      error(ex instanceof TypeError ? 'The server could not be reached. Try again; the sale will only be recorded once.' : ex.message);
      refreshCart();
    } finally {
      btn.disabled = !cfg.canSell;
      btn.textContent = 'Complete sale';
    }
  });
  $('doneModal').addEventListener('hidden.bs.modal', () => search.focus());

  draw();
  refreshCart();
  load();
})();
