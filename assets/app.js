(function () {
  var d = document, root = d.documentElement;
  root.classList.add('js');
  var top = d.getElementById('top');
  function stick() { top.classList.toggle('stuck', top.getBoundingClientRect().top <= 0 && window.scrollY > 30); }
  stick(); window.addEventListener('scroll', stick, { passive: true });

  var burger = d.querySelector('.burger'), nav = d.getElementById('nav');
  var here = location.pathname.split('/').pop() || 'index.html';
  [].forEach.call(nav.querySelectorAll('a'), function (x) { if ((x.getAttribute('href') || '') === here) x.setAttribute('aria-current', 'page'); });
  burger.addEventListener('click', function () {
    var open = nav.classList.toggle('open');
    burger.setAttribute('aria-expanded', open);
    d.body.style.overflow = open ? 'hidden' : '';
  });
  nav.addEventListener('click', function (e) {
    if (e.target.tagName === 'A') { nav.classList.remove('open'); burger.setAttribute('aria-expanded', false); d.body.style.overflow = ''; }
  });

  var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  function count(el) {
    var end = +el.dataset.count, start = end > 1000 ? end - 40 : 0, t0 = null;
    if (reduce) return;
    function step(t) {
      if (!t0) t0 = t;
      var p = Math.min((t - t0) / 1400, 1), k = 1 - Math.pow(1 - p, 3);
      el.textContent = Math.round(start + (end - start) * k);
      if (p < 1) requestAnimationFrame(step);
    }
    requestAnimationFrame(step);
  }
  var rv = d.querySelectorAll('.rv');
  if ('IntersectionObserver' in window) {
    var io = new IntersectionObserver(function (es) {
      es.forEach(function (x) {
        if (!x.isIntersecting) return;
        x.target.classList.add('in');
        var c = x.target.querySelector('[data-count]'); if (c) count(c);
        io.unobserve(x.target);
      });
    }, { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });
    rv.forEach(function (x) { io.observe(x); });
  } else { rv.forEach(function (x) { x.classList.add('in'); }); }

  var list = d.getElementById('people');
  if (list) {
    var cards = [].filter.call(list.children, function (c) { return c.tagName !== 'TEMPLATE'; }), q = d.getElementById('q'), btns = d.querySelectorAll('.fbtns button'),
        cnt = d.getElementById('count'), empty = d.getElementById('empty'), f = 'all';
    function norm(s) { return s.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, ''); }
    function apply() {
      var term = norm(q.value.trim()), n = 0;
      cards.forEach(function (c) {
        var ok = (f === 'all' || (f === 'doc' ? c.dataset.kind === 'doc' : c.dataset.team === f)) && (!term || norm(c.dataset.q).indexOf(term) > -1);
        c.hidden = !ok; if (ok) n++;
      });
      cnt.textContent = n + (n > 1 ? ' membres' : ' membre');
      empty.hidden = n > 0;
    }
    btns.forEach(function (b) {
      b.addEventListener('click', function () {
        btns.forEach(function (x) { x.classList.remove('on'); });
        b.classList.add('on'); f = b.dataset.f; apply();
      });
    });
    q.addEventListener('input', apply);
    apply();
  }
})();
