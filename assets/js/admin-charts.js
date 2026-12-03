/* Admin dashboard charts (Chart.js) — data injected by admin/index.php. */
(function () {
  'use strict';
  // Wait for full load (CSS + layout settled) so Chart.js measures the
  // final canvas size — initializing earlier can draw collapsed charts.
  window.addEventListener('load', function () {
    requestAnimationFrame(function () {
    if (!window.Chart || !window.FOUNDIT_CHARTS) return;

    var styles = getComputedStyle(document.documentElement);
    var tickColor = styles.getPropertyValue('--bs-secondary-color') || '#666';

    var cat = window.FOUNDIT_CHARTS.categories;
    new Chart(document.getElementById('chart-categories'), {
      type: 'bar',
      data: {
        labels: cat.labels,
        datasets: [{
          label: 'Items',
          data: cat.totals,
          backgroundColor: 'rgba(37, 99, 235, 0.75)',
          borderRadius: 6
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        animation: false,
        plugins: { legend: { display: false } },
        scales: {
          y: { beginAtZero: true, ticks: { precision: 0, color: tickColor } },
          x: { ticks: { color: tickColor } }
        }
      }
    });

    var posts = window.FOUNDIT_CHARTS.posts;
    new Chart(document.getElementById('chart-posts'), {
      type: 'line',
      data: {
        labels: posts.labels,
        datasets: [{
          label: 'Posts',
          data: posts.totals,
          borderColor: '#16a34a',
          backgroundColor: 'rgba(22, 163, 74, 0.15)',
          fill: true,
          tension: 0.3,
          pointRadius: 3
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        animation: false,
        plugins: { legend: { display: false } },
        scales: {
          y: { beginAtZero: true, ticks: { precision: 0, color: tickColor } },
          x: { ticks: { color: tickColor, maxRotation: 0, autoSkip: true, maxTicksLimit: 8 } }
        }
      }
    });
    });
  });
})();
