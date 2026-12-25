(function () {
  'use strict';

  var art = document.querySelector('.imm-wave-hero__art');
  if (!art) return;
  var hero = art.closest('.imm-wave-hero');
  var lines = Array.prototype.slice.call(art.querySelectorAll('[data-wave-line]'));
  var surface = art.querySelector('[data-wave-surface]');
  if (!lines.length) return;

  var reduced = window.matchMedia('(prefers-reduced-motion: reduce)');
  // Телефон и планшет: волны стоят на месте. Перерисовка десятков линий 30 раз в секунду
  // забивала Safari на iPhone, и меню не успевало раскрыться (клиент, 25.12.2026).
  var touch = window.matchMedia('(max-width: 1023px), (hover: none)');
  function still() { return reduced.matches || touch.matches; }
  var visible = true;
  var frame = 0;
  var last = 0;
  var time = 0;
  var target = { x: .5, y: .5, strength: 0 };
  var current = { x: .5, y: .5, strength: 0 };
  var velocity = { x: 0, y: 0, strength: 0 };

  function bell(value, center, width) {
    return Math.exp(-Math.pow((value - center) / width, 2));
  }

  // Time-based damping makes entering and leaving as soft as movement itself.
  function follow(dt) {
    ['x', 'y', 'strength'].forEach(function (axis) {
      velocity[axis] += (target[axis] - current[axis]) * 14 * dt;
      velocity[axis] *= Math.exp(-7.5 * dt);
      current[axis] += velocity[axis] * dt;
    });
  }

  function draw() {
    var t = still() ? 0 : time;
    var interaction = still() ? 0 : current.strength;
    var front = [];
    var back = [];
    var samples = [];

    // Unequal moving folds and varying ribbon depth, rather than repeated sine peaks.
    for (var x = 0; x <= 1440; x += 6) {
      var s = x / 1440;
      var left = bell(s, .285 + Math.sin(t * .21) * .018, .135);
      var valley = bell(s, .485 + Math.sin(t * .16 + 1) * .023, .115);
      var right = bell(s, .735 + Math.sin(t * .18 + 2) * .025, .17);
      var edge = Math.pow(Math.sin(Math.PI * s), .8);
      var center = 286 - left * (108 + Math.sin(t * .31) * 17)
        + valley * (93 + Math.cos(t * .24) * 13)
        - right * (142 + Math.sin(t * .27 + 1.7) * 22);
      var depth = 9 + edge * (32 + left * 135 + right * 240 + valley * 12);
      var local = bell(s, current.x, .16) * interaction * edge;
      center += Math.max(-38, Math.min(38, (current.y * 500 - center) * .22)) * local;
      depth += local * 22;
      samples.push({ x: x, center: center, depth: depth, edge: edge });
    }

    lines.forEach(function (line, index) {
      var u = index / (lines.length - 1);
      var v = u - .5;
      var points = samples.map(function (sample) {
        // Perspective compresses one face and opens the other into a translucent fan.
        var face = v + Math.sin(u * Math.PI) * .26 * Math.sin(sample.x * .005 - t * .19);
        var y = sample.center + face * sample.depth
          + Math.sin(u * Math.PI * 2 + sample.x * .003 + t * .22) * 8 * sample.edge;
        var x = sample.x + Math.sin(u * Math.PI) * sample.edge * 42 * Math.sin(sample.x * .004 - t * .16);
        return x.toFixed(2) + ' ' + y.toFixed(2);
      });
      line.setAttribute('d', 'M' + points.join(' L'));
      if (index === 0) front = points;
      if (index === lines.length - 1) back = points;
    });
    if (surface) surface.setAttribute('d', 'M' + front.join(' L') + ' L' + back.reverse().join(' L') + ' Z');
  }

  function stop() {
    if (frame) window.cancelAnimationFrame(frame);
    frame = 0;
    last = 0;
  }

  function tick(timestamp) {
    if (!visible || document.hidden || still()) { stop(); return; }
    if (!last) last = timestamp;
    var dt = (timestamp - last) / 1000;
    if (dt >= 1 / 30) {
      dt = Math.min(dt, .06);
      time += dt;
      follow(dt);
      draw();
      last = timestamp;
    }
    frame = window.requestAnimationFrame(tick);
  }

  function start() {
    if (!frame && visible && !document.hidden && !still()) frame = window.requestAnimationFrame(tick);
  }

  hero.addEventListener('pointermove', function (event) {
    if (still() || event.pointerType === 'touch') return;
    var bounds = art.getBoundingClientRect();
    target.x = Math.max(0, Math.min(1, (event.clientX - bounds.left) / bounds.width));
    target.y = Math.max(0, Math.min(1, (event.clientY - bounds.top) / bounds.height));
    target.strength = Math.max(0, Math.min(1, (event.clientY - bounds.top + 30) / 120));
  }, { passive: true });
  hero.addEventListener('pointerleave', function () { target.strength = 0; });

  if ('IntersectionObserver' in window) {
    new IntersectionObserver(function (entries) {
      visible = entries[0].isIntersecting;
      if (visible) start(); else stop();
    }, { threshold: 0 }).observe(hero);
  }
  document.addEventListener('visibilitychange', function () {
    if (document.hidden) stop(); else start();
  });
  function onMotionChange() {
    stop();
    if (still()) draw(); else start();
  }
  if (reduced.addEventListener) reduced.addEventListener('change', onMotionChange);
  else if (reduced.addListener) reduced.addListener(onMotionChange);
  if (touch.addEventListener) touch.addEventListener('change', onMotionChange);
  draw();
  start();
})();
