(function () {
	'use strict';
	var app = document.getElementById('gbl-app');
	if (!app) { return; }
	var ajaxUrl = app.getAttribute('data-ajax');
	var nonce = app.getAttribute('data-nonce');
	var modal = document.getElementById('gbl-modal');
	var box = modal.querySelector('.gbl-modal__box');
	var body = document.getElementById('gbl-modal-body');
	var toastEl = document.getElementById('gbl-toast');
	var toastTimer = null;

	/* ---------------------------------------------------------- helpers */
	function toast(msg, isError, sticky) {
		toastEl.textContent = msg;
		toastEl.className = 'gbl-toast is-on' + (isError ? ' is-err' : '');
		clearTimeout(toastTimer);
		toastTimer = setTimeout(function () { toastEl.className = 'gbl-toast'; }, sticky ? 12000 : 3200);
	}
	function parse(r) {
		return r.json().catch(function () { return { success: false, data: { message: 'Unexpected response from the server.' } }; });
	}
	function post(action, data) {
		var fd = new FormData();
		fd.append('action', action);
		fd.append('nonce', nonce);
		Object.keys(data || {}).forEach(function (k) { fd.append(k, data[k]); });
		return fetch(ajaxUrl, { method: 'POST', credentials: 'same-origin', body: fd }).then(parse);
	}
	function postForm(action, form) {
		var fd = new FormData(form);
		fd.append('action', action);
		fd.append('nonce', nonce);
		return fetch(ajaxUrl, { method: 'POST', credentials: 'same-origin', body: fd }).then(parse);
	}
	function failMsg(res) { return (res && res.data && res.data.message) ? res.data.message : 'Something went wrong.'; }
	function reloadSoon(ms) { setTimeout(function () { window.location.reload(); }, ms || 700); }
	function closeMenus() {
		var pops = app.querySelectorAll('.gbl-pop');
		for (var i = 0; i < pops.length; i++) { pops[i].hidden = true; }
	}

	// Small confirm dialog (replaces window.confirm).
	function ask(message, okLabel, danger) {
		return new Promise(function (resolve) {
			var wrap = document.createElement('div');
			wrap.className = 'gbl-ask';
			wrap.innerHTML = '<div class="gbl-ask__box" role="alertdialog" aria-modal="true"><p></p><div><button type="button" class="gbl-btn gbl-btn--ghost" data-no>Cancel</button><button type="button" class="gbl-btn' + (danger ? ' gbl-btn--red' : '') + '" data-yes></button></div></div>';
			wrap.querySelector('p').textContent = message;
			wrap.querySelector('[data-yes]').textContent = okLabel || 'Confirm';
			function done(v) { document.removeEventListener('keydown', onKey); wrap.remove(); resolve(v); }
			function onKey(e) { if (e.key === 'Escape') { done(false); } }
			wrap.addEventListener('click', function (e) {
				if (e.target.hasAttribute('data-yes')) { done(true); }
				else if (e.target.hasAttribute('data-no') || e.target === wrap) { done(false); }
			});
			document.addEventListener('keydown', onKey);
			app.appendChild(wrap);
			wrap.querySelector('[data-yes]').focus();
		});
	}

	/* ------------------------------------------------------------ modal */
	function openModal(wide) {
		box.classList.toggle('is-wide', !!wide);
		modal.hidden = false;
	}
	function closeModal() { modal.hidden = true; body.innerHTML = ''; box.classList.remove('is-wide'); }

	function openDetail(id) {
		body.innerHTML = '<div class="gbl-d"><p>Loading...</p></div>';
		openModal(false);
		post('gbl_fd_detail', { id: id }).then(function (res) {
			if (res.success) { body.innerHTML = res.data.html; } else { closeModal(); toast(failMsg(res), true); }
		}).catch(function () { closeModal(); toast('Network error.', true); });
	}

	function openEditor(type, id) {
		body.innerHTML = '<div class="gbl-d"><p>Loading...</p></div>';
		openModal(true);
		post('gbl_fd_editor_form', { type: type, id: id }).then(function (res) {
			if (res.success) { body.innerHTML = res.data.html; var t = body.querySelector('[name="post_title"]'); if (t) { t.focus(); } }
			else { closeModal(); toast(failMsg(res), true); }
		}).catch(function () { closeModal(); toast('Network error.', true); });
	}

	function review(id, decision, note, button) {
		if (button) { button.disabled = true; }
		post('gbl_fd_review', { id: id, decision: decision, note: note || '' }).then(function (res) {
			if (res.success) { toast(res.data.message); reloadSoon(); }
			else { if (button) { button.disabled = false; } toast(failMsg(res), true); }
		}).catch(function () { if (button) { button.disabled = false; } toast('Network error.', true); });
	}

	function removeItem(id, mode) {
		var text = { trash: 'Move this item to the Trash?', restore: 'Restore this item as a draft?', purge: 'Delete this item permanently? This cannot be undone.' }[mode];
		var label = { trash: 'Move to Trash', restore: 'Restore', purge: 'Delete permanently' }[mode];
		ask(text, label, mode !== 'restore').then(function (yes) {
			if (!yes) { return; }
			post('gbl_fd_editor_delete', { id: id, mode: mode }).then(function (res) {
				if (res.success) { toast(res.data.message); reloadSoon(); } else { toast(failMsg(res), true); }
			});
		});
	}

	/* ----------------------------------------------------------- clicks */
	document.addEventListener('click', function (e) {
		var t = e.target;
		if (!t || !t.closest) { return; }
		var el;

		if ((el = t.closest('[data-gbl-toggle]'))) {
			e.preventDefault();
			var pop = document.getElementById(el.getAttribute('data-gbl-toggle'));
			var wasHidden = pop && pop.hidden;
			closeMenus();
			if (pop && wasHidden) { pop.hidden = false; }
			return;
		}
		if (!t.closest('.gbl-pop')) { closeMenus(); }

		if ((el = t.closest('[data-gbl-open]'))) { e.preventDefault(); closeMenus(); openDetail(el.getAttribute('data-gbl-open')); return; }
		if ((el = t.closest('[data-gbl-edit]'))) { e.preventDefault(); closeMenus(); openEditor(el.getAttribute('data-type'), el.getAttribute('data-gbl-edit')); return; }
		if ((el = t.closest('[data-gbl-trash]'))) { e.preventDefault(); closeMenus(); removeItem(el.getAttribute('data-gbl-trash'), 'trash'); return; }
		if ((el = t.closest('[data-gbl-restore]'))) { e.preventDefault(); closeMenus(); removeItem(el.getAttribute('data-gbl-restore'), 'restore'); return; }
		if ((el = t.closest('[data-gbl-purge]'))) { e.preventDefault(); closeMenus(); removeItem(el.getAttribute('data-gbl-purge'), 'purge'); return; }

		if ((el = t.closest('[data-gbl-quick]'))) {
			e.preventDefault(); closeMenus();
			var qid = el.getAttribute('data-gbl-quick');
			ask('Approve and publish this item?', 'Approve').then(function (yes) { if (yes) { review(qid, 'approve', '', null); } });
			return;
		}
		if ((el = t.closest('[data-decision]'))) {
			var rv = t.closest('.gbl-d__review');
			var note = rv ? rv.querySelector('textarea').value : '';
			var decision = el.getAttribute('data-decision');
			var rid = rv.getAttribute('data-id');
			if (decision === 'remove') {
				ask('Move this item to the Trash?', 'Move to Trash', true).then(function (yes) { if (yes) { review(rid, decision, note, el); } });
			} else { review(rid, decision, note, el); }
			return;
		}
		if (t.closest('[data-gbl-close]') || t === modal) { closeModal(); return; }
		if ((el = t.closest('[data-gbl-resolve]'))) {
			el.disabled = true;
			post('gbl_fd_resolve', { id: el.getAttribute('data-gbl-resolve') }).then(function (res) {
				if (res.success) { toast(res.data.message); reloadSoon(600); } else { el.disabled = false; toast(failMsg(res), true); }
			});
			return;
		}
		if ((el = t.closest('[data-gbl-saveuser]'))) {
			var row = t.closest('tr');
			el.disabled = true;
			post('gbl_fd_user_update', {
				user_id: el.getAttribute('data-gbl-saveuser'),
				role: row.querySelector('[data-f="role"]').value,
				club: row.querySelector('[data-f="club"]').value
			}).then(function (res) { el.disabled = false; toast(res.success ? res.data.message : failMsg(res), !res.success); });
			return;
		}

		if ((el = t.closest('[data-gbl-deleteuser]'))) {
			var deleteId = el.getAttribute('data-gbl-deleteuser');
			var deleteName = el.getAttribute('data-gbl-username') || 'this user';
			ask('Delete ' + deleteName + '? Their submitted content will be reassigned to the site administrator. This action cannot be undone.', 'Delete user', true).then(function (yes) {
				if (!yes) { return; }
				el.disabled = true;
				post('gbl_fd_user_delete', { user_id: deleteId }).then(function (res) {
					if (res.success) { toast(res.data.message); reloadSoon(700); }
					else { el.disabled = false; toast(failMsg(res), true); }
				}).catch(function () { el.disabled = false; toast('Network error.', true); });
			});
			return;
		}
		if ((el = t.closest('[data-gbl-genpass]'))) {
			var chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789!@#$%&*?';
			var out = '';
			var rnd = new Uint32Array(16);
			(window.crypto || window.msCrypto).getRandomValues(rnd);
			for (var i = 0; i < rnd.length; i++) { out += chars.charAt(rnd[i] % chars.length); }
			var pw = document.getElementById('gbl-pass');
			pw.value = out; pw.type = 'text';
			return;
		}
		if ((el = t.closest('[data-gbl-showpass]'))) {
			var p2 = document.getElementById('gbl-pass');
			p2.type = p2.type === 'password' ? 'text' : 'password';
			el.textContent = p2.type === 'password' ? 'Show' : 'Hide';
			return;
		}
		if ((el = t.closest('[data-gbl-repair]'))) {
			el.disabled = true;
			post('gbl_fd_repair_clubs', {}).then(function (res) { el.disabled = false; toast(res.success ? res.data.message : failMsg(res), !res.success); });
			return;
		}
		if (t.closest('[data-gbl-menu]')) { app.classList.toggle('is-nav'); return; }
		if (app.classList.contains('is-nav') && !t.closest('.gbl-side')) { app.classList.remove('is-nav'); }
	});

	document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { closeModal(); closeMenus(); } });

	/* ---------------------------------------------------------- forms */
	document.addEventListener('submit', function (e) {
		var form = e.target;
		if (!form || !form.classList) { return; }

		if (form.classList.contains('gbl-ed__form')) {
			e.preventDefault();
			var title = form.querySelector('[name="post_title"]');
			if (!title.value.trim()) { toast('A title is required.', true); title.focus(); return; }
			var sub = form.querySelector('button[type="submit"]');
			sub.disabled = true;
			postForm('gbl_fd_editor_save', form).then(function (res) {
				if (res.success) { toast(res.data.message); closeModal(); reloadSoon(500); }
				else { sub.disabled = false; toast(failMsg(res), true); }
			}).catch(function () { sub.disabled = false; toast('Network error.', true); });
			return;
		}
		if (form.id === 'gbl-userform') {
			e.preventDefault();
			var btn = form.querySelector('button[type="submit"]');
			btn.disabled = true;
			postForm('gbl_fd_user_create', form).then(function (res) {
				btn.disabled = false;
				if (res.success) { toast(res.data.message, false, res.data.persist); form.reset(); syncRole(); }
				else { toast(failMsg(res), true); }
			}).catch(function () { btn.disabled = false; toast('Network error.', true); });
			return;
		}

		if (form.id === 'gbl-user-edit-form') {
			e.preventDefault();
			var editBtn = form.querySelector('button[type="submit"]');
			editBtn.disabled = true;
			postForm('gbl_fd_user_edit', form).then(function (res) {
				editBtn.disabled = false;
				if (res.success) {
					toast(res.data.message);
					reloadSoon(700);
				} else {
					toast(failMsg(res), true);
				}
			}).catch(function () { editBtn.disabled = false; toast('Network error.', true); });
			return;
		}
		if (form.id === 'gbl-clubform') {
			e.preventDefault();
			var cb = form.querySelector('button[type="submit"]');
			var fd = new FormData(form);
			fd.append('action', 'gbl_fd_club_profile');
			fd.append('nonce', nonce);
			fd.append('club', form.getAttribute('data-club'));
			cb.disabled = true;
			fetch(ajaxUrl, { method: 'POST', credentials: 'same-origin', body: fd }).then(parse).then(function (res) {
				cb.disabled = false;
				toast(res.success ? res.data.message : failMsg(res), !res.success);
				if (res.success) { reloadSoon(900); }
			}).catch(function () { cb.disabled = false; toast('Network error.', true); });
			return;
		}
		if (form.id === 'gbl-settings') {
			e.preventDefault();
			var data = {};
			Array.prototype.forEach.call(form.elements, function (f) { if (f.name) { data[f.name] = f.value; } });
			post('gbl_fd_settings', data).then(function (res) { toast(res.success ? res.data.message : failMsg(res), !res.success); });
		}
	});

	// Add User: the club row only matters for club roles.
	function syncRole() {
		var role = document.getElementById('gbl-role');
		var row = document.getElementById('gbl-clubrow');
		if (!role || !row) { return; }
		var club = role.value === 'gbl_club_member' || role.value === 'gbl_club_contributor';
		row.style.display = club ? '' : 'none';
	}
	var roleSel = document.getElementById('gbl-role');
	if (roleSel) { roleSel.addEventListener('change', syncRole); syncRole(); }
}());
