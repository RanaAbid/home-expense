(function () {
  if (!window.Chart || !window.HE_CHARTS) return;
  const gold = '#c4a36a';
  const ink = getComputedStyle(document.documentElement).getPropertyValue('--ink').trim() || '#3b3228';
  const muted = '#8a7b6a';
  Chart.defaults.font.family = 'Outfit, sans-serif';
  Chart.defaults.color = muted;

  const c = window.HE_CHARTS;
  if (c.bar && document.getElementById('chartIncomeExpense')) {
    new Chart(document.getElementById('chartIncomeExpense'), {
      type: 'bar',
      data: {
        labels: c.bar.labels,
        datasets: [
          { label: 'Income', data: c.bar.income, backgroundColor: '#c4a36a', borderRadius: 8 },
          { label: 'Expense', data: c.bar.expense, backgroundColor: '#d9c4a0', borderRadius: 8 }
        ]
      },
      options: { responsive: true, maintainAspectRatio: true, plugins: { legend: { position: 'bottom' } }, scales: { y: { beginAtZero: true } } }
    });
  }
  if (c.doughnut && document.getElementById('chartCategory')) {
    new Chart(document.getElementById('chartCategory'), {
      type: 'doughnut',
      data: { labels: c.doughnut.labels, datasets: [{ data: c.doughnut.values, backgroundColor: c.doughnut.colors }] },
      options: { responsive: true, maintainAspectRatio: true, plugins: { legend: { position: 'bottom' } }, cutout: '62%' }
    });
  }
  if (c.line && document.getElementById('chartDaily')) {
    new Chart(document.getElementById('chartDaily'), {
      type: 'line',
      data: { labels: c.line.labels, datasets: [{ label: 'Daily spend', data: c.line.values, borderColor: gold, backgroundColor: 'rgba(196,163,106,.18)', fill: true, tension: .35 }] },
      options: { responsive: true, maintainAspectRatio: true, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } }
    });
  }
  if (c.report && document.getElementById('chartReport')) {
    new Chart(document.getElementById('chartReport'), {
      type: c.report.type || 'bar',
      data: c.report.data,
      options: { responsive: true, maintainAspectRatio: true, plugins: { legend: { position: 'bottom' } }, scales: c.report.type === 'doughnut' ? {} : { y: { beginAtZero: true } } }
    });
  }
})();
