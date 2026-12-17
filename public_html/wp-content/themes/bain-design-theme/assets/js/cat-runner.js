/**
 * Cat runner: the 404 page's mini-game (BD-068).
 *
 * Gala runs along a terminal line, jumping cucumbers and vacuum cleaners and
 * ducking under stray 404s. Everything is drawn as monospace text on a canvas,
 * using the cat frames from assets/data/cats.json (passed in via data-cats).
 *
 * The game never starts by itself: it waits for space, arrow up, a click or a
 * tap, so nothing moves on the page until the visitor asks it to.
 */
(function () {
	'use strict';

	var root = document.querySelector('.e404-game');
	if (!root) { return; }

	var canvas = root.querySelector('.e404-game__canvas');
	var live = root.querySelector('.e404-game__live');
	var ctx = canvas && canvas.getContext ? canvas.getContext('2d') : null;
	if (!ctx) { return; }

	var cats = {};
	try { cats = JSON.parse(root.getAttribute('data-cats') || '{}'); } catch (e) { cats = {}; }

	function lines(str, fallback) {
		return (typeof str === 'string' ? str : fallback).split('\n');
	}

	var gala = (cats.gala && cats.gala.frames) || {};
	var sal = (cats.salvador && cats.salvador.frames) || {};

	var FRAMES = {
		runA:  lines(gala.walkA, ' /\\_/\\\n(^.^)> '),
		runB:  lines(gala.walkB, ' /\\_/\\\n(^-^)> '),
		idle:  lines(gala.idle,  ' /\\_/\\\n (^.^) '),
		blink: lines(gala.sleep, ' /\\_/\\\n(-.-) z').map(function (l) { return l.replace(/ z$/, '  '); }),
		jump:  lines(gala.blink, ' /\\_/\\\n(O.O)! '),
		duck:  ['~(^.^)>'],
		crash: [' /\\_/\\', '(x.x)  '],
		sal:   lines(sal.sleep, ' /\\_/\\\n(-.-) z')
	};

	var OBSTACLES = [
		{ kind: 'cucumber',  art: ['(:::)'] },
		{ kind: 'cucumbers', art: ['(:::)(:::)'] },
		{ kind: 'vacuum',    art: ['   _|', '[=o=]'] }
	];
	var FLYER = [['\\404/'], ['/404\\']];

	// Physics, in CSS pixels and seconds.
	var GRAVITY = 2100;
	var JUMP_V = 680;
	var FAST_FALL = 3;
	var SPEED_START = 330;
	var SPEED_GAIN = 7;
	var SPEED_MAX = 720;
	var HEIGHT = 190;
	var FONT_SIZE = 16;
	var LINE = 19;

	var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
	var styles = getComputedStyle(document.documentElement);
	function token(name, fallback) {
		var v = styles.getPropertyValue(name);
		return v ? v.trim() : fallback;
	}
	var C = {
		gala: token('--clay', '#C96442'),
		sal: token('--graphite', '#3D3D3A'),
		ink: token('--ink', '#141413'),
		pencil: token('--pencil', '#8C8A85'),
		flyer: token('--vermilion', '#C43D2F')
	};
	var FONT = '500 ' + FONT_SIZE + 'px ' + token('--font-mono', 'monospace');

	var STORE = 'bain404Best';
	var best = 0;
	try { best = parseInt(localStorage.getItem(STORE), 10) || 0; } catch (e) { best = 0; }

	var W = 0, groundY = 0, cw = 9.6;
	var state = 'idle'; // idle | running | over | paused
	var cat, obstacles, pebbles, speed, score, distance, nextGap, lastTime, overAt, runClock, blinkClock;

	function size() {
		var w = Math.min(root.clientWidth || 600, 760);
		var dpr = window.devicePixelRatio || 1;
		W = w;
		canvas.style.width = w + 'px';
		canvas.style.height = HEIGHT + 'px';
		canvas.width = Math.round(w * dpr);
		canvas.height = Math.round(HEIGHT * dpr);
		ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
		ctx.font = FONT;
		ctx.textBaseline = 'top';
		cw = ctx.measureText('M').width || 9.6;
		groundY = HEIGHT - 34;
	}

	function artBox(art) {
		var cols = 0;
		art.forEach(function (l) { cols = Math.max(cols, l.replace(/\s+$/, '').length); });
		return { w: cols * cw, h: art.length * LINE };
	}

	function reset() {
		cat = { x: 36, y: 0, vy: 0, ducking: false, fastFall: false };
		obstacles = [];
		pebbles = [];
		for (var i = 0; i < 18; i++) {
			pebbles.push({ x: Math.random() * W, ch: '.,`\''.charAt(Math.floor(Math.random() * 4)), dy: 6 + Math.floor(Math.random() * 3) * 5 });
		}
		speed = SPEED_START;
		score = 0;
		distance = 0;
		nextGap = W * 0.6;
		runClock = 0;
	}

	function catFrame() {
		if (state === 'over') { return FRAMES.crash; }
		if (state === 'idle') { return blinkClock % 4 > 3.75 && !reduceMotion ? FRAMES.blink : FRAMES.idle; }
		if (cat.y > 0) { return FRAMES.jump; }
		if (cat.ducking) { return FRAMES.duck; }
		return Math.floor(runClock * 10) % 2 ? FRAMES.runB : FRAMES.runA;
	}

	function catHitbox() {
		var box = artBox(catFrame());
		return { x: cat.x + 3, y: groundY - cat.y - box.h + 4, w: box.w - 8, h: box.h - 6 };
	}

	function spawn() {
		var flyerAllowed = score > 250;
		var o;
		if (flyerAllowed && Math.random() < 0.3) {
			// Low flyers must be ducked or jumped; high ones only catch a jump.
			var high = Math.random() < 0.4;
			o = { flyer: true, art: FLYER[0], x: W + 10, lift: high ? 58 : 26, flap: 0 };
		} else {
			var pick = OBSTACLES[Math.floor(Math.random() * (score > 120 ? OBSTACLES.length : 1))];
			o = { flyer: false, art: pick.art, x: W + 10, lift: 0 };
		}
		obstacles.push(o);
		var minGap = speed * 0.75 + 140;
		nextGap = minGap + Math.random() * 320;
	}

	function hit(a, b) {
		return a.x < b.x + b.w && a.x + a.w > b.x && a.y < b.y + b.h && a.y + a.h > b.y;
	}

	function jump() {
		if (cat.y === 0) {
			cat.vy = JUMP_V;
			cat.ducking = false;
		}
	}

	function start() {
		reset();
		state = 'running';
		lastTime = null;
		announce('');
		requestAnimationFrame(loop);
	}

	function gameOver() {
		state = 'over';
		overAt = performance.now();
		var s = Math.floor(score);
		var record = s > best;
		if (record) {
			best = s;
			try { localStorage.setItem(STORE, String(best)); } catch (e) { /* private mode */ }
		}
		announce('Game over. Score ' + s + '. ' + (record ? 'New best.' : 'Best ' + best + '.'));
		draw();
	}

	function announce(text) {
		if (live) { live.textContent = text; }
	}

	function update(dt) {
		runClock += dt;
		speed = Math.min(SPEED_MAX, speed + SPEED_GAIN * dt);
		var dx = speed * dt;
		distance += dx;
		score += dt * speed / 30;

		// Cat.
		if (cat.y > 0 || cat.vy > 0) {
			var g = GRAVITY * (cat.fastFall ? FAST_FALL : 1);
			cat.vy -= g * dt;
			cat.y += cat.vy * dt;
			if (cat.y <= 0) { cat.y = 0; cat.vy = 0; }
		}

		// Ground texture.
		pebbles.forEach(function (p) {
			p.x -= dx;
			if (p.x < -cw) { p.x += W + cw * 2; }
		});

		// Obstacles.
		nextGap -= dx;
		if (nextGap <= 0) { spawn(); }
		var me = catHitbox();
		for (var i = obstacles.length - 1; i >= 0; i--) {
			var o = obstacles[i];
			o.x -= dx * (o.flyer ? 1.12 : 1);
			if (o.flyer) {
				o.flap += dt;
				o.art = FLYER[Math.floor(o.flap * 6) % 2];
			}
			var box = artBox(o.art);
			if (o.x + box.w < -10) { obstacles.splice(i, 1); continue; }
			var ob = { x: o.x + 3, y: groundY - o.lift - box.h + 4, w: box.w - 6, h: box.h - 6 };
			if (hit(me, ob)) { gameOver(); return; }
		}
	}

	function text(art, x, bottom, colour) {
		ctx.fillStyle = colour;
		var top = bottom - art.length * LINE;
		for (var i = 0; i < art.length; i++) {
			ctx.fillText(art[i], x, top + i * LINE);
		}
	}

	function pad(n) {
		var s = String(Math.floor(n));
		return ('00000' + s).slice(-5);
	}

	function centred(str, y, colour) {
		ctx.fillStyle = colour;
		ctx.fillText(str, Math.round((W - ctx.measureText(str).width) / 2), y);
	}

	function draw() {
		ctx.clearRect(0, 0, W, HEIGHT);
		ctx.font = FONT;

		// Ground line and texture.
		ctx.fillStyle = C.pencil;
		ctx.fillRect(0, groundY, W, 1);
		pebbles.forEach(function (p) { ctx.fillText(p.ch, p.x, groundY + p.dy); });

		// Score.
		var label = (best ? 'hi ' + pad(best) + '  ' : '') + pad(score);
		ctx.fillStyle = C.sal;
		ctx.fillText(label, W - ctx.measureText(label).width - 8, 8);

		obstacles.forEach(function (o) {
			text(o.art, o.x, groundY - o.lift, o.flyer ? C.flyer : C.ink);
		});

		text(catFrame(), cat.x, groundY - cat.y, C.gala);

		if (state === 'idle') {
			text(FRAMES.sal, W - 8 * cw - 12, groundY, C.sal);
			centred('[ press space or tap to play ]', 52, C.sal);
		} else if (state === 'over') {
			centred('game over', 44, C.ink);
			centred('[ space or tap to go again ]', 70, C.sal);
		} else if (state === 'paused') {
			centred('[ paused: space or tap to carry on ]', 52, C.sal);
		}
	}

	function loop(now) {
		if (state !== 'running') { return; }
		if (lastTime === null) { lastTime = now; }
		var dt = Math.min(0.05, (now - lastTime) / 1000);
		lastTime = now;
		update(dt);
		draw();
		if (state === 'running') { requestAnimationFrame(loop); }
	}

	function idleLoop(now) {
		if (state !== 'idle') { return; }
		blinkClock = now / 1000;
		draw();
		if (!reduceMotion) { requestAnimationFrame(idleLoop); }
	}

	function press() {
		if (state === 'running') { jump(); return; }
		if (state === 'paused') { state = 'running'; lastTime = null; requestAnimationFrame(loop); return; }
		if (state === 'over' && performance.now() - overAt < 450) { return; }
		start();
		jump();
	}

	function busyTarget(el) {
		return el && el !== canvas && el !== document.body && /^(A|BUTTON|INPUT|TEXTAREA|SELECT)$/.test(el.tagName);
	}

	document.addEventListener('keydown', function (e) {
		if (e.altKey || e.ctrlKey || e.metaKey || busyTarget(document.activeElement)) { return; }
		var k = e.key;
		if (k === ' ' || k === 'Spacebar' || k === 'ArrowUp') {
			e.preventDefault();
			if (!e.repeat || state === 'running') { press(); }
		} else if (k === 'ArrowDown' && state === 'running') {
			e.preventDefault();
			if (cat.y > 0) { cat.fastFall = true; } else { cat.ducking = true; }
		}
	});
	document.addEventListener('keyup', function (e) {
		if (e.key === 'ArrowDown' && cat) {
			cat.ducking = false;
			cat.fastFall = false;
		}
	});

	// Touch and mouse: tap to jump, swipe down to duck.
	var touchY = null;
	canvas.addEventListener('pointerdown', function (e) {
		e.preventDefault();
		touchY = e.clientY;
		press();
	});
	canvas.addEventListener('pointermove', function (e) {
		if (touchY !== null && state === 'running' && e.clientY - touchY > 24) {
			if (cat.y > 0) { cat.fastFall = true; } else { cat.ducking = true; }
		}
	});
	function release() {
		touchY = null;
		if (cat) { cat.ducking = false; cat.fastFall = false; }
	}
	canvas.addEventListener('pointerup', release);
	canvas.addEventListener('pointercancel', release);

	document.addEventListener('visibilitychange', function () {
		if (document.hidden && state === 'running') { state = 'paused'; draw(); }
	});

	window.addEventListener('resize', function () {
		size();
		if (state !== 'running') { draw(); }
	});

	function init() {
		root.classList.add('is-game');
		size();
		reset();
		blinkClock = 0;
		requestAnimationFrame(idleLoop);
		draw();
	}

	if (document.fonts && document.fonts.ready) {
		document.fonts.ready.then(init);
	} else {
		init();
	}
})();
