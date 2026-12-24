/* Storiva setup: one-click plugin install, demo import / removal, pages & menus. Used by the popup and the Setup page. */
(function () {
	'use strict';
	var D = window.SF_SETUP;
	if (!D) { return; }

	function post(action) {
		var f = new FormData();
		f.append('action', action);
		f.append('nonce', D.nonce);
		return fetch(D.ajax, { method: 'POST', credentials: 'same-origin', body: f }).then(function (r) {
			return r.text().then(function (t) {
				var j; try { j = JSON.parse(t); } catch (e) { throw new Error('The server answered with an unexpected response. Reload the page and check Plugins — the step may have finished.'); }
				if (!j.success) { throw new Error((j.data && j.data.message) || 'Something went wrong.'); }
				return j.data;
			});
		});
	}

	var modal = document.getElementById('sf-modal');
	var modalMsg = document.getElementById('sf-modal-msg');
	var modalAct = document.getElementById('sf-modal-actions');
	var modalTitle = document.getElementById('sf-modal-t');
	var modalText = modal && modal.querySelector('.sf-modal-text');

	function msgFor(btn) {
		if (modal && modal.contains(btn)) { return modalMsg; }
		var s = btn.closest('.sf-step');
		return s && s.querySelector('.sf-msg');
	}
	function say(el, text, err) { if (el) { el.textContent = text; el.classList.toggle('is-err', !!err); } }

	function run(btn, action, working, done) {
		var el = msgFor(btn);
		btn.classList.add('sf-busy'); btn.disabled = true;
		say(el, working, false);
		return post(action).then(function (d) {
			say(el, d.message, false);
			btn.classList.remove('sf-busy'); btn.disabled = false;
			return d;
		}).catch(function (e) {
			say(el, e.message, true);
			btn.classList.remove('sf-busy'); btn.disabled = false;
			if (modal && modal.contains(btn)) { addLink(); }
			throw e;
		});
	}

	function addLink() {
		if (modalAct.querySelector('.sf-zip')) { return; }
		var a = document.createElement('a');
		a.className = 'button sf-zip'; a.href = D.zip; a.textContent = 'Download the plugin file (install it manually)';
		modalAct.appendChild(a);
	}

	function modalStep2() {
		modalTitle.textContent = 'Story Engine is ready 🎉';
		modalText.textContent = 'Want to see the theme with real content? Import three finished demo stories with all their images, categories, default settings and example ad units. You can remove or edit everything later.';
		say(modalMsg, '', false);
		modalAct.innerHTML = '<button type="button" class="button button-primary button-hero" data-sf="import">Yes, import the demo content</button><button type="button" class="button button-link" data-sf="skipdemo">No thanks, I will start empty</button>';
	}
	function modalDone(text) {
		modalTitle.textContent = 'All set!';
		modalText.textContent = text;
		say(modalMsg, '', false);
		modalAct.innerHTML = '<a class="button button-primary button-hero" href="' + D.engine + '">Add your OpenRouter API key</a><a class="button" href="' + D.home + '">View my site</a>';
	}

	document.addEventListener('click', function (e) {
		var btn = e.target.closest('[data-sf]');
		if (!btn) { return; }
		var what = btn.getAttribute('data-sf');
		var inModal = modal && modal.contains(btn);

		if (what === 'later') { modal.hidden = true; try { sessionStorage.setItem('sf_later', '1'); } catch (x) {} return; }
		if (what === 'skipdemo') { modalDone('Your site is ready. Next, add your OpenRouter API key to start generating stories.'); return; }

		if (what === 'install' || what === 'update') {
			run(btn, 'sf_install_plugin', 'Installing… this takes a few seconds.').then(function () {
				if (inModal) { modalStep2(); } else { setTimeout(function () { location.reload(); }, 900); }
			}).catch(function () {});
		} else if (what === 'import') {
			run(btn, 'sf_import_demo', 'Importing stories and images… (about 20 seconds)').then(function () {
				if (inModal) { modalDone('The demo content is on your site. Next, add your OpenRouter API key to start generating your own stories.'); }
				else { setTimeout(function () { location.reload(); }, 900); }
			}).catch(function () {});
		} else if (what === 'remove') {
			if (!window.confirm('Remove the demo stories, images and categories? Your own content is not touched.')) { return; }
			run(btn, 'sf_remove_demo', 'Removing…').then(function () { setTimeout(function () { location.reload(); }, 900); }).catch(function () {});
		} else if (what === 'pages') {
			run(btn, 'sf_run_setup', 'Creating…').then(function () { setTimeout(function () { location.reload(); }, 900); }).catch(function () {});
		}
	});

	if (modal) {
		var later = false;
		try { later = sessionStorage.getItem('sf_later') === '1'; } catch (x) {}
		if (!later) { modal.hidden = false; var b = modal.querySelector('[data-sf=install]'); if (b) { b.focus(); } }
	}
})();
