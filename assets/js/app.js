document.addEventListener('DOMContentLoaded', function () {
  // Off-canvas menu on small screens
  var menu = document.getElementById('menuToggle');
  var sidebar = document.getElementById('sidebar');
  var scrim = document.getElementById('sidebarScrim');
  function setMenu(open) {
    if (!sidebar) return;
    sidebar.classList.toggle('show', open);
    if (scrim) scrim.hidden = !open;
    if (menu) menu.setAttribute('aria-expanded', open ? 'true' : 'false');
    if (open) {
      var first = sidebar.querySelector('a');
      if (first) first.focus();
    }
  }
  if (menu) menu.addEventListener('click', function () { setMenu(!sidebar.classList.contains('show')); });
  if (scrim) scrim.addEventListener('click', function () { setMenu(false); });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && sidebar && sidebar.classList.contains('show')) { setMenu(false); if (menu) menu.focus(); }
  });

  // Bootstrap-style validation for forms marked .needs-validation
  document.querySelectorAll('.needs-validation').forEach(function (form) {
    form.addEventListener('submit', function (event) {
      if (!form.checkValidity()) {
        event.preventDefault();
        event.stopPropagation();
      }
      form.classList.add('was-validated');
    });
  });
});

// Shared Chart.js look for the depot
window.depotChartDefaults = function () {
  if (!window.Chart) return;
  Chart.defaults.font.family = '"Onest", "Segoe UI", system-ui, sans-serif';
  Chart.defaults.color = '#7C5B45';
  Chart.defaults.borderColor = '#F1E3D7';
  Chart.defaults.plugins.legend.labels.usePointStyle = true;
  Chart.defaults.plugins.tooltip.backgroundColor = '#2B1709';
  Chart.defaults.plugins.tooltip.padding = 10;
};
window.depotMoney = function (v) {
  return '₱' + Number(v).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
};

// Low-stock bell: close it on an outside click or Escape
document.addEventListener('click', function (e) {
  document.querySelectorAll('details.notify[open]').forEach(function (d) {
    if (!d.contains(e.target)) d.removeAttribute('open');
  });
});
document.addEventListener('keydown', function (e) {
  if (e.key !== 'Escape') return;
  document.querySelectorAll('details.notify[open]').forEach(function (d) {
    d.removeAttribute('open');
    d.querySelector('summary').focus();
  });
});
