// Public site: product tabs, lineup -> product link, mobile section menu, password toggles, current-section highlight.
(function () {
  'use strict';
  var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  // Product tabs
  var tabs = document.querySelectorAll('.tab[data-filter]');
  var items = document.querySelectorAll('.product[data-type]');
  function showType(type) {
    tabs.forEach(function (t) {
      var on = t.getAttribute('data-filter') === type;
      t.classList.toggle('is-active', on);
      t.setAttribute('aria-pressed', on ? 'true' : 'false');
    });
    items.forEach(function (item) {
      item.hidden = type !== 'all' && item.getAttribute('data-type') !== type;
    });
  }
  tabs.forEach(function (t) {
    t.addEventListener('click', function () { showType(t.getAttribute('data-filter')); });
  });

  // Picking a size in the lineup shows that product
  document.querySelectorAll('.lineup-item[data-target]').forEach(function (link) {
    link.addEventListener('click', function (e) {
      var target = document.getElementById(link.getAttribute('data-target'));
      if (!target) return;
      e.preventDefault();
      if (target.hidden) showType('all');
      target.scrollIntoView({ behavior: reduce ? 'auto' : 'smooth', block: 'center' });
      target.classList.add('is-flash');
      setTimeout(function () { target.classList.remove('is-flash'); }, 1600);
    });
  });

  // Mobile section menu
  var toggle = document.querySelector('.nav-toggle');
  var nav = document.getElementById('siteNav');
  function setNav(open) {
    if (!nav || !toggle) return;
    nav.classList.toggle('is-open', open);
    toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
  }
  if (toggle && nav) {
    toggle.addEventListener('click', function () { setNav(!nav.classList.contains('is-open')); });
    nav.querySelectorAll('a').forEach(function (a) { a.addEventListener('click', function () { setNav(false); }); });
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && nav.classList.contains('is-open')) { setNav(false); toggle.focus(); }
    });
  }

  // Show / hide password
  document.querySelectorAll('.pw-toggle').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var input = document.getElementById(btn.getAttribute('aria-controls'));
      if (!input) return;
      var show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      btn.textContent = show ? 'Hide' : 'Show';
      btn.setAttribute('aria-pressed', show ? 'true' : 'false');
    });
  });

  // Underline the section in view
  var links = document.querySelectorAll('.site-nav a[href^="#"]');
  if ('IntersectionObserver' in window && links.length) {
    var byId = {};
    links.forEach(function (a) { byId[a.getAttribute('href').slice(1)] = a; });
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (!entry.isIntersecting) return;
        links.forEach(function (a) { a.classList.remove('is-current'); });
        if (byId[entry.target.id]) byId[entry.target.id].classList.add('is-current');
      });
    }, { rootMargin: '-45% 0px -50% 0px' });
    Object.keys(byId).forEach(function (id) {
      var el = document.getElementById(id);
      if (el) io.observe(el);
    });
  }
})();
