(function () {
	'use strict';
	var root = document.getElementById('gbl-cp');
	if (!root || !document.querySelector) { return; }
	root.classList.add('is-js');

	var tabs = Array.prototype.slice.call(root.querySelectorAll('[data-tab]'));
	var panels = Array.prototype.slice.call(root.querySelectorAll('.gbl-cp__panel'));
	var ids = tabs.map(function (t) { return t.getAttribute('data-tab'); });
	var STEP = 12;

	/* ------------------------------------------------------------- tabs */
	function show(id, scroll) {
		if (ids.indexOf(id) < 0) { id = ids[0]; }
		tabs.forEach(function (t) {
			var on = t.getAttribute('data-tab') === id;
			t.classList.toggle('is-active', on);
			t.setAttribute('aria-selected', on ? 'true' : 'false');
			t.setAttribute('tabindex', on ? '0' : '-1');
		});
		panels.forEach(function (p) { p.hidden = p.id !== id; });
		if (scroll) {
			var bar = root.querySelector('.gbl-cp__tabs');
			if (bar) { window.scrollTo({ top: bar.getBoundingClientRect().top + window.pageYOffset - 0, behavior: 'smooth' }); }
		}
	}

	tabs.forEach(function (t, i) {
		t.addEventListener('click', function (e) {
			e.preventDefault();
			var id = t.getAttribute('data-tab');
			if (window.history && history.replaceState) { history.replaceState(null, '', '#' + id); }
			show(id, true);
		});
		t.addEventListener('keydown', function (e) {
			var n = null;
			if (e.key === 'ArrowRight') { n = tabs[(i + 1) % tabs.length]; }
			if (e.key === 'ArrowLeft') { n = tabs[(i - 1 + tabs.length) % tabs.length]; }
			if (n) { e.preventDefault(); n.focus(); n.click(); }
		});
	});
	/* ------------------------------------------------ All Star: Men / Women */
	var asGroups = Array.prototype.slice.call(root.querySelectorAll('.gbl-as__group'));
	var asTiles = Array.prototype.slice.call(root.querySelectorAll('[data-as-group]'));
	function openGroup(key, scroll) {
		asGroups.forEach(function (g) { g.hidden = g.getAttribute('data-group') !== key; });
		asTiles.forEach(function (t) {
			var on = t.getAttribute('data-as-group') === key;
			t.classList.toggle('is-active', on);
			t.setAttribute('aria-pressed', on ? 'true' : 'false');
		});
		if (scroll && key) {
			var g = root.querySelector('.gbl-as__group[data-group="' + key + '"]');
			if (g && g.scrollIntoView) { g.scrollIntoView({ behavior: 'smooth', block: 'start' }); }
		}
	}
	asGroups.forEach(function (g) { g.hidden = true; });   // without JavaScript both groups stay visible
	asTiles.forEach(function (t) {
		t.addEventListener('click', function () {
			var key = t.getAttribute('data-as-group');
			var already = t.classList.contains('is-active');
			openGroup(already ? '' : key, !already);
			if (window.history && history.replaceState) { history.replaceState(null, '', already ? '#allstar' : '#allstar-' + key); }
		});
	});

	function route(scroll) {
		var h = location.hash.replace('#', '');
		var m = h.match(/^allstar-(men|women)$/);
		if (m) { show('allstar', false); openGroup(m[1], scroll); return; }
		show(h, scroll);
	}
	window.addEventListener('hashchange', function () { route(true); });
	var start = location.hash.replace('#', '');
	route(false);
	if (ids.indexOf(start) >= 0 || /^allstar-(men|women)$/.test(start)) { setTimeout(function () { route(true); }, 60); }

	/* ----------------------------------------------- filter + show more */
	function setupPanel(panel) {
		var q = panel.querySelector('[data-f="q"]');
		var type = panel.querySelector('[data-f="type"]');
		var year = panel.querySelector('[data-f="year"]');
		var count = panel.querySelector('.gbl-pf__count');
		var none = panel.querySelector('.gbl-cp__none');
		var groups = Array.prototype.slice.call(panel.querySelectorAll('.gbl-pgroup'));
		var limits = groups.map(function () { return STEP; });

		function run() {
			var words = q ? q.value.toLowerCase().split(/\s+/).filter(Boolean) : [];
			var tv = type ? type.value : '';
			var yv = year ? year.value : '';
			var total = 0, shown = 0;
			groups.forEach(function (g, gi) {
				var cards = Array.prototype.slice.call(g.querySelectorAll('.gbl-pc'));
				var matches = 0, visible = 0;
				cards.forEach(function (c) {
					var s = c.getAttribute('data-search') || '';
					var ok = (!tv || c.getAttribute('data-type') === tv) &&
						(!yv || c.getAttribute('data-year') === yv) &&
						words.every(function (w) { return s.indexOf(w) > -1; });
					if (ok) { matches++; }
					var show = ok && matches <= limits[gi];
					c.hidden = !show;
					if (show) { visible++; }
				});
				total += matches; shown += visible;
				g.hidden = matches === 0;
				var more = g.querySelector('.gbl-more');
				if (more) {
					more.hidden = matches <= limits[gi];
					more.textContent = 'Show more (' + (matches - limits[gi]) + ')';
				}
			});
			if (none) { none.hidden = total > 0; }
			if (count) { count.textContent = total + (total === 1 ? ' result' : ' results'); }
		}

		groups.forEach(function (g, gi) {
			var more = g.querySelector('.gbl-more');
			if (more) { more.addEventListener('click', function () { limits[gi] += STEP; run(); }); }
		});
		[q, type, year].forEach(function (el) {
			if (el) { el.addEventListener('input', function () { groups.forEach(function (g, i) { limits[i] = STEP; }); run(); }); el.addEventListener('change', run); }
		});
		run();
	}
	panels.forEach(setupPanel);

	/* ---------------------------------------------------------- lightbox */
	var lb = document.getElementById('gbl-lb');
	var body = document.getElementById('gbl-lb-body');
	var prevBtn = lb.querySelector('[data-lb-prev]');
	var nextBtn = lb.querySelector('[data-lb-next]');
	var current = null, list = [], lastFocus = null;

	function open(btn) {
		var panel = btn.closest('.gbl-cp__panel');
		var scope = btn.closest('.gbl-as__group') || panel;   // All Star: previous / next stays inside the opened group
		list = Array.prototype.slice.call(scope.querySelectorAll('.gbl-pc:not([hidden]) [data-gbl-lb], .gbl-as__cert[data-gbl-lb]'));
		current = list.indexOf(btn);
		fill();
		lastFocus = btn;
		lb.hidden = false;
		document.documentElement.style.overflow = 'hidden';
		lb.querySelector('.gbl-lb__x').focus();
	}
	function fill() {
		var src = document.getElementById('lb-' + list[current].getAttribute('data-gbl-lb'));
		body.innerHTML = src ? src.innerHTML : '';
		prevBtn.hidden = current <= 0;
		nextBtn.hidden = current >= list.length - 1;
		lb.scrollTop = 0;
	}
	function close() {
		if (typeof zClose === 'function') { zClose(); }
		lb.hidden = true; body.innerHTML = '';
		document.documentElement.style.overflow = '';
		if (lastFocus) { lastFocus.focus(); }
	}

	/* ------------------------------------------------- image zoom viewer */
	var zv = document.createElement('div');
	zv.className = 'gbl-zv';
	zv.hidden = true;
	zv.setAttribute('role', 'dialog');
	zv.setAttribute('aria-modal', 'true');
	zv.setAttribute('aria-label', 'Image viewer');
	zv.innerHTML = '<div class="gbl-zv__stage"><img class="gbl-zv__img" alt="" draggable="false"></div>' +
		'<div class="gbl-zv__bar">' +
		'<button type="button" data-zv="out" aria-label="Zoom out">&minus;</button>' +
		'<button type="button" data-zv="reset" aria-label="Reset zoom">100%</button>' +
		'<button type="button" data-zv="in" aria-label="Zoom in">+</button>' +
		'<button type="button" data-zv="close" aria-label="Close image">&times;</button></div>';
	lb.appendChild(zv);
	var zStage = zv.querySelector('.gbl-zv__stage');
	var zImg = zv.querySelector('.gbl-zv__img');
	var zReset = zv.querySelector('[data-zv="reset"]');
	var z = { s: 1, x: 0, y: 0 }, MIN = 1, MAX = 8;
	var pts = {}, drag = null, pinch = null, moved = false;

	function zApply() {
		zImg.style.transform = 'translate(' + z.x + 'px,' + z.y + 'px) scale(' + z.s + ')';
		zReset.textContent = Math.round(z.s * 100) + '%';
		zStage.classList.toggle('is-zoomed', z.s > 1);
	}
	function zClamp() {
		var w = zImg.offsetWidth * z.s, h = zImg.offsetHeight * z.s;
		var mx = Math.max(0, (w - zStage.clientWidth) / 2);
		var my = Math.max(0, (h - zStage.clientHeight) / 2);
		z.x = Math.min(mx, Math.max(-mx, z.x));
		z.y = Math.min(my, Math.max(-my, z.y));
	}
	/* zoom to scale ns keeping point (cx,cy) (relative to stage centre) fixed */
	function zTo(ns, cx, cy) {
		ns = Math.min(MAX, Math.max(MIN, ns));
		var r = ns / z.s;
		z.x = cx - (cx - z.x) * r;
		z.y = cy - (cy - z.y) * r;
		z.s = ns;
		if (z.s === 1) { z.x = 0; z.y = 0; }
		zClamp(); zApply();
	}
	function zRel(e) {
		var r = zStage.getBoundingClientRect();
		return { x: e.clientX - r.left - r.width / 2, y: e.clientY - r.top - r.height / 2 };
	}
	function zOpen(src) {
		z = { s: 1, x: 0, y: 0 }; pts = {}; drag = null; pinch = null;
		zImg.src = src;
		zApply();
		zv.hidden = false;
		zv.querySelector('[data-zv="close"]').focus();
	}
	function zClose() {
		zv.hidden = true; zImg.removeAttribute('src');
		pts = {}; drag = null; pinch = null;
	}
	function zoomKey(e) {
		if (e.key === 'Escape') { zClose(); e.stopPropagation(); }
		else if (e.key === '+' || e.key === '=') { zTo(z.s * 1.4, 0, 0); }
		else if (e.key === '-') { zTo(z.s / 1.4, 0, 0); }
		else if (e.key === '0') { zTo(1, 0, 0); }
	}

	/* open from any image inside the lightbox */
	body.addEventListener('click', function (e) {
		var img = e.target;
		if (img && img.tagName === 'IMG' && img.closest('.gbl-lb__imgs')) { zOpen(img.currentSrc || img.src); }
	});

	zv.addEventListener('click', function (e) {
		e.stopPropagation();
		var b = e.target.closest ? e.target.closest('[data-zv]') : null;
		if (b) {
			var a = b.getAttribute('data-zv');
			if (a === 'in') { zTo(z.s * 1.5, 0, 0); }
			else if (a === 'out') { zTo(z.s / 1.5, 0, 0); }
			else if (a === 'reset') { zTo(1, 0, 0); }
			else if (a === 'close') { zClose(); }
			return;
		}
		if (!moved && z.s === 1 && e.target !== zImg) { zClose(); }   // click on the dark backdrop
	});
	zStage.addEventListener('wheel', function (e) {
		e.preventDefault();
		var p = zRel(e);
		zTo(z.s * (e.deltaY < 0 ? 1.15 : 1 / 1.15), p.x, p.y);
	}, { passive: false });
	zStage.addEventListener('dblclick', function (e) {
		var p = zRel(e);
		if (z.s > 1) { zTo(1, 0, 0); } else { zTo(2.5, p.x, p.y); }
	});
	zStage.addEventListener('pointerdown', function (e) {
		zStage.setPointerCapture(e.pointerId);
		pts[e.pointerId] = { x: e.clientX, y: e.clientY };
		moved = false;
		var ids = Object.keys(pts);
		if (ids.length === 2) {
			var a = pts[ids[0]], b = pts[ids[1]];
			pinch = { d: Math.hypot(a.x - b.x, a.y - b.y), s: z.s };
			drag = null;
		} else {
			drag = { x: e.clientX, y: e.clientY, ox: z.x, oy: z.y };
		}
	});
	zStage.addEventListener('pointermove', function (e) {
		if (!pts[e.pointerId]) { return; }
		pts[e.pointerId] = { x: e.clientX, y: e.clientY };
		var ids = Object.keys(pts);
		if (pinch && ids.length === 2) {
			var a = pts[ids[0]], b = pts[ids[1]];
			var r = zStage.getBoundingClientRect();
			var cx = (a.x + b.x) / 2 - r.left - r.width / 2;
			var cy = (a.y + b.y) / 2 - r.top - r.height / 2;
			zTo(pinch.s * Math.hypot(a.x - b.x, a.y - b.y) / pinch.d, cx, cy);
			moved = true;
		} else if (drag && z.s > 1) {
			var dx = e.clientX - drag.x, dy = e.clientY - drag.y;
			if (Math.abs(dx) + Math.abs(dy) > 3) { moved = true; }
			z.x = drag.ox + dx; z.y = drag.oy + dy;
			zClamp(); zApply();
		}
	});
	function zUp(e) {
		delete pts[e.pointerId];
		pinch = null;
		var ids = Object.keys(pts);
		drag = ids.length === 1 ? { x: pts[ids[0]].x, y: pts[ids[0]].y, ox: z.x, oy: z.y } : null;
	}
	zStage.addEventListener('pointerup', zUp);
	zStage.addEventListener('pointercancel', zUp);
	window.addEventListener('resize', function () { if (!zv.hidden) { zClamp(); zApply(); } });
	root.addEventListener('click', function (e) {
		var b = e.target.closest ? e.target.closest('[data-gbl-lb]') : null;
		if (b && !lb.contains(b)) { open(b); return; }
		if (e.target === lb || (e.target.closest && e.target.closest('[data-lb-close]'))) { close(); return; }
		if (e.target.closest && e.target.closest('[data-lb-prev]') && current > 0) { current--; fill(); }
		if (e.target.closest && e.target.closest('[data-lb-next]') && current < list.length - 1) { current++; fill(); }
	});
	document.addEventListener('keydown', function (e) {
		if (lb.hidden) { return; }
		if (zv && !zv.hidden) { zoomKey(e); return; }
		if (e.key === 'Escape') { close(); }
		if (e.key === 'ArrowLeft' && current > 0) { current--; fill(); }
		if (e.key === 'ArrowRight' && current < list.length - 1) { current++; fill(); }
	});
}());
