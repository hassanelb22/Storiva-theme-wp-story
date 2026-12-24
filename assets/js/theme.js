/* Storiva — light / dark toggle. Choice is remembered; with no choice the visitor's system setting is followed. */
(function () {
	'use strict';
	var root = document.documentElement;
	function current() { return root.getAttribute('data-theme') === 'dark' ? 'dark' : 'light'; }
	function paint() {
		var dark = current() === 'dark';
		Array.prototype.forEach.call(document.querySelectorAll('.sf-toggle'), function (b) {
			b.setAttribute('aria-pressed', dark ? 'true' : 'false');
			b.setAttribute('aria-label', dark ? 'Switch to light mode' : 'Switch to dark mode');
		});
	}
	document.addEventListener('click', function (e) {
		var b = e.target.closest('.sf-toggle');
		if (!b) { return; }
		var next = current() === 'dark' ? 'light' : 'dark';
		root.setAttribute('data-theme', next);
		try { localStorage.setItem('sf_theme', next); } catch (err) { /* storage blocked */ }
		paint();
		document.dispatchEvent(new CustomEvent('sf:theme', { detail: next }));
	});
	if (window.matchMedia) {
		var mq = matchMedia('(prefers-color-scheme: dark)');
		var onSys = function (e) {
			if ((root.getAttribute('data-sf-default') || 'system') !== 'system') { return; }
			try { if (localStorage.getItem('sf_theme')) { return; } } catch (err) { /* ignore */ }
			root.setAttribute('data-theme', e.matches ? 'dark' : 'light');
			paint();
		};
		if (mq.addEventListener) { mq.addEventListener('change', onSys); }
	}
	paint();
}());

/* Tap on the dimmed area next to the side panel closes it. */
document.addEventListener('click', function (e) {
	var t = e.target;
	if (t && t.classList && (t.classList.contains('wp-block-navigation__responsive-close') || t.classList.contains('is-menu-open'))) {
		var c = t.closest('.wp-block-navigation__responsive-container');
		var b = c && c.querySelector('.wp-block-navigation__responsive-container-close');
		if (b) { b.click(); }
	}
});
