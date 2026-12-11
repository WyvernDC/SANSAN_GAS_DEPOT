// Public site: product tabs, lineup -> product link, mobile section menu, password toggles, current-section highlight.
(function () {
  'use strict';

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

  // Live Philippine time and open / closed state (the server renders the first values)
  var source = document.querySelector('[data-open-hour]');
  if (source && window.Intl) {
    var openHour = parseInt(source.getAttribute('data-open-hour'), 10);
    var closeHour = parseInt(source.getAttribute('data-close-hour'), 10);
    var tz = 'Asia/Manila';
    var hourFmt = new Intl.DateTimeFormat('en-US', { timeZone: tz, hour: 'numeric', hourCycle: 'h23' });
    var timeFmt = new Intl.DateTimeFormat('en-US', { timeZone: tz, hour: 'numeric', minute: '2-digit' });
    var dateFmt = new Intl.DateTimeFormat('en-US', { timeZone: tz, weekday: 'long', month: 'long', day: 'numeric' });
    var label = function (h) { return (h % 12 || 12) + (h < 12 ? ' am' : ' pm'); };
    var tick = function () {
      var now = new Date();
      var hour = parseInt(hourFmt.format(now), 10) % 24;
      var open = hour >= openHour && hour < closeHour;
      var opens = label(openHour) + (hour >= closeHour ? ' tomorrow' : '');
      document.querySelectorAll('[data-clock]').forEach(function (el) { el.textContent = timeFmt.format(now).toLowerCase(); });
      document.querySelectorAll('[data-clock-date]').forEach(function (el) { el.textContent = dateFmt.format(now); });
      document.querySelectorAll('[data-status]').forEach(function (el) {
        el.classList.toggle('is-open', open);
        el.classList.toggle('is-closed', !open);
        var text = el.querySelector('.status-text');
        if (text) text.textContent = open ? 'Open until ' + label(closeHour) : 'Closed, opens ' + opens;
      });
      document.querySelectorAll('.now-card').forEach(function (card) {
        card.classList.toggle('is-open', open);
        card.classList.toggle('is-closed', !open);
        var state = card.querySelector('[data-now-state]');
        var sub = card.querySelector('[data-now-sub]');
        if (state) state.textContent = open ? 'Open now' : 'Closed now';
        if (sub) sub.textContent = open ? 'Until ' + label(closeHour) + ' today' : 'Opens ' + opens;
      });
    };
    tick();
    setInterval(tick, 15000);
  }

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
