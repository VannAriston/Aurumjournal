document.addEventListener('DOMContentLoaded', () => {
  initCharts();
  initFlashDismiss();
});

function initCharts() {
  if (typeof Chart === 'undefined') return;

  Chart.defaults.color       = '#71717a';
  Chart.defaults.font.family = "'DM Mono', monospace";
  Chart.defaults.font.size   = 11;
  Chart.defaults.plugins.legend.display = false;

  const GRID  = 'rgba(255,255,255,0.05)';
  const GREEN = '#3ecf8e';
  const RED   = '#f87171';

  // ── Équité cumulée ────────────────────────────────────────
  const eCtx = document.getElementById('equityChart');
  if (eCtx && typeof equityData !== 'undefined' && equityData.length) {
    const labels = equityData.map(d => fmtDate(d.date));
    const values = equityData.map(d => parseFloat(d.equity));
    const color  = values[values.length-1] >= (typeof capital!=='undefined'?capital:values[0]) ? GREEN : RED;

    new Chart(eCtx, {
      type: 'line',
      data: {
        labels,
        datasets: [{
          data: values,
          borderColor: color,
          borderWidth: 2,
          pointRadius: values.length > 30 ? 0 : 3,
          pointBackgroundColor: color,
          pointHoverRadius: 5,
          tension: 0.35,
          fill: true,
          backgroundColor: ctx => {
            const g = ctx.chart.ctx.createLinearGradient(0, 0, 0, ctx.chart.height);
            g.addColorStop(0, color + '33');
            g.addColorStop(1, color + '00');
            return g;
          },
        }],
      },
      options: chartOpts('$', GRID),
    });
  }

  // ── P&L mensuel ──────────────────────────────────────────
  const mCtx = document.getElementById('monthlyChart');
  if (mCtx && typeof monthlyData !== 'undefined' && monthlyData.length) {
    const labels = monthlyData.map(d => d.month);
    const values = monthlyData.map(d => parseFloat(d.pnl));

    new Chart(mCtx, {
      type: 'bar',
      data: {
        labels,
        datasets: [{
          data: values,
          backgroundColor: values.map(v => v >= 0 ? GREEN+'bb' : RED+'bb'),
          borderColor:     values.map(v => v >= 0 ? GREEN      : RED),
          borderWidth: 1,
          borderRadius: 5,
          borderSkipped: false,
        }],
      },
      options: chartOpts('$', GRID, true),
    });
  }
}

function chartOpts(prefix, grid, bar=false) {
  return {
    responsive: true,
    maintainAspectRatio: true,
    interaction: { mode: 'index', intersect: false },
    plugins: {
      tooltip: {
        backgroundColor: '#18181b',
        borderColor: 'rgba(255,255,255,0.1)',
        borderWidth: 1,
        padding: 10,
        callbacks: {
          label: ctx => ' ' + (ctx.parsed.y >= 0 ? '+' : '') + prefix + ctx.parsed.y.toFixed(2),
        },
      },
    },
    scales: {
      x: { grid: { color: grid }, ticks: { maxTicksLimit: 8, maxRotation: 0 } },
      y: {
        grid: { color: grid },
        ticks: { callback: v => (v >= 0 && bar ? '+' : '') + prefix + v.toFixed(0) },
      },
    },
  };
}

function initFlashDismiss() {
  const f = document.querySelector('.flash');
  if (!f) return;
  setTimeout(() => {
    f.style.transition = 'opacity .5s';
    f.style.opacity    = '0';
    setTimeout(() => f.remove(), 500);
  }, 4000);
}

function fmtDate(s) {
  if (!s) return '';
  const [,m,d] = s.split('-');
  return d + '/' + m;
}

// ── Camembert WIN/LOSS/BE ─────────────────────────────────────
function initDistChart() {
  const ctx = document.getElementById('distChart');
  if (!ctx || typeof distData === 'undefined') return;
  const total = distData.wins + distData.losses + distData.bes;
  if (!total) { ctx.parentElement.innerHTML += '<p class="mono muted" style="font-size:11px;text-align:center">Aucun trade</p>'; return; }
  new Chart(ctx, {
    type: 'doughnut',
    data: {
      labels: ['WIN', 'LOSS', 'B.E'],
      datasets: [{
        data: [distData.wins, distData.losses, distData.bes],
        backgroundColor: ['rgba(62,207,142,.7)','rgba(248,113,113,.7)','rgba(96,165,250,.7)'],
        borderColor:     ['#3ecf8e','#f87171','#60a5fa'],
        borderWidth: 1.5,
        hoverOffset: 6,
      }],
    },
    options: {
      responsive: true,
      cutout: '65%',
      plugins: {
        legend: { display: false },
        tooltip: {
          backgroundColor: '#18181b',
          borderColor: 'rgba(255,255,255,0.1)',
          borderWidth: 1,
          callbacks: {
            label: ctx => ` ${ctx.label} : ${ctx.parsed} (${Math.round(ctx.parsed/total*100)}%)`,
          },
        },
      },
    },
  });
}

// Override initCharts pour ajouter le camembert
const _origInit = initCharts;
initCharts = function() { _origInit(); initDistChart(); };

// ── Camembert WIN/LOSS/BE ──────────────────────────────────────
function initDistChart() {
  const ctx = document.getElementById('distChart');
  if (!ctx || typeof distData === 'undefined') return;
  const total = distData.wins + distData.losses + distData.bes;
  if (!total) return;
  new Chart(ctx, {
    type: 'doughnut',
    data: {
      labels: ['WIN','LOSS','B.E'],
      datasets: [{
        data: [distData.wins, distData.losses, distData.bes],
        backgroundColor: ['rgba(62,207,142,.7)','rgba(248,113,113,.7)','rgba(96,165,250,.7)'],
        borderColor:     ['#3ecf8e','#f87171','#60a5fa'],
        borderWidth: 1.5,
        hoverOffset: 6,
      }],
    },
    options: {
      responsive: true,
      cutout: '65%',
      plugins: {
        legend: { display: false },
        tooltip: {
          backgroundColor: '#18181b',
          borderColor: 'rgba(255,255,255,0.1)',
          borderWidth: 1,
          padding: 10,
          callbacks: {
            label: ctx => ` ${ctx.label} : ${ctx.parsed} (${Math.round(ctx.parsed/total*100)}%)`,
          },
        },
      },
    },
  });
}

// Appel automatique au chargement
document.addEventListener('DOMContentLoaded', () => { initDistChart(); });

// ── Afficher / masquer mot de passe ──────────────────────────
function togglePw(inputId, btn) {
  const input = document.getElementById(inputId);
  if (!input) return;
  const show = input.type === 'password';
  input.type = show ? 'text' : 'password';
  btn.textContent = show ? '🙈' : '👁';
  btn.title = show ? 'Masquer le mot de passe' : 'Afficher le mot de passe';
}
