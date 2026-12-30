'use strict';
(async () => {
  // Load the font first: Chart.js measures labels once, and clips them if the font changes later.
  await Promise.allSettled([document.fonts.load('12px Inter'), document.fonts.load('600 12px Inter')]);
  const { currency, charts } = JSON.parse(document.getElementById('chart-data').textContent);
  let RED, INK, MUTED, GRID, SURFACE, STATUS;
  function readTheme() {
    const dark = document.documentElement.dataset.bsTheme === 'dark';
    [RED, INK, MUTED, GRID, SURFACE] = dark ? ['#E8505F', '#ECEDEF', '#A9AEB9', '#32353C', '#1D1F23'] : ['#C91F32', '#252525', '#5E6370', '#E6E8EC', '#FFFFFF'];
    const green = dark ? '#22B357' : '#16A34A', blue = dark ? '#5B8DEF' : '#2563EB', red = dark ? '#F05252' : '#DC2626';
    STATUS = {
      'In stock': green, 'Low stock': '#F59E0B', 'Out of stock': red,
      Positive: green, Negative: blue, Pending: '#F59E0B', Completed: '#868C98',
    };
    Chart.defaults.color = MUTED;
  }
  const full = v => currency + v.toLocaleString('en', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  const compact = v => currency + (Math.abs(v) >= 10000 ? v.toLocaleString('en', { notation: 'compact' }) : v.toLocaleString('en'));
  Chart.defaults.font.family = 'Inter, system-ui, sans-serif';
  Chart.defaults.font.size = 12;

  /* Prints each bar's value at its tip */
  const tipLabels = {
    id: 'tipLabels',
    afterDatasetsDraw(chart) {
      const { ctx } = chart;
      ctx.save();
      ctx.fillStyle = INK;
      ctx.font = '600 12px Inter, sans-serif';
      ctx.textBaseline = 'middle';
      chart.getDatasetMeta(0).data.forEach((bar, i) => ctx.fillText(chart.data.datasets[0].data[i].toLocaleString('en'), bar.x + 6, bar.y));
      ctx.restore();
    },
  };

  const drawn = [];
  function drawAll() {
  readTheme();
  drawn.splice(0).forEach(chart => chart.destroy());
  for (const c of charts) {
    const canvas = document.getElementById('chart-' + c.id);
    if (!canvas) continue;
    const horizontal = c.kind === 'status' || c.kind === 'hbar';
    const line = c.kind === 'line';
    const value = { beginAtZero: true, border: { display: false }, grid: { color: GRID }, ticks: { precision: 0, maxTicksLimit: 6, callback: v => c.money ? compact(v) : v.toLocaleString('en') } };
    const label = { grid: { display: false }, border: { color: GRID }, ticks: { maxRotation: 0, autoSkipPadding: 12, color: horizontal ? INK : MUTED } };
    if (horizontal) {
      value.display = false;
      label.ticks.callback = function (i) { const s = this.getLabelForValue(i); return s.length > 20 ? s.slice(0, 19) + '…' : s; };
    }
    drawn.push(new Chart(canvas, {
      type: line ? 'line' : 'bar',
      data: {
        labels: c.labels,
        datasets: [{
          label: c.series, data: c.values,
          backgroundColor: line ? RED + '1F' : c.kind === 'status' ? c.labels.map(l => STATUS[l]) : RED,
          ...(line
            ? { borderColor: RED, borderWidth: 2, fill: true, tension: 0, pointRadius: 0, pointHoverRadius: 5, pointHoverBackgroundColor: RED, pointHoverBorderColor: SURFACE, pointHoverBorderWidth: 2, borderJoinStyle: 'round' }
            : { maxBarThickness: 22, borderRadius: 4 }),
        }],
      },
      options: {
        indexAxis: horizontal ? 'y' : 'x',
        maintainAspectRatio: false,
        animation: matchMedia('(prefers-reduced-motion: reduce)').matches ? false : { duration: 350 },
        interaction: { mode: 'index', intersect: false, axis: horizontal ? 'y' : 'x' },
        layout: { padding: { right: horizontal ? 44 : 4, top: 6 } },
        plugins: {
          legend: { display: false },
          tooltip: { backgroundColor: '#33363D', padding: 10, displayColors: false, callbacks: { label: t => `${c.series}: ${c.money ? full(t.raw) : t.raw.toLocaleString('en')}` } },
        },
        scales: horizontal ? { x: value, y: label } : { x: label, y: value },
      },
      plugins: horizontal ? [tipLabels] : [],
    }));
  }
  }
  drawAll();
  addEventListener('themechange', drawAll);

  document.querySelectorAll('[data-chart-table]').forEach(b => b.addEventListener('click', () => {
    const card = b.closest('.card'), table = card.querySelector('.chart-table');
    table.hidden = !table.hidden;
    card.querySelector('.chart-box').hidden = !table.hidden;
    card.querySelector('.chart-box').classList.toggle('d-none', !table.hidden);
    b.textContent = table.hidden ? 'Show table' : 'Show chart';
  }));
})();
