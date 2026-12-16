/* =====================================================================
   PlantCare — interaksi bersama (vanilla JS, tanpa framework)
   Pola: elemen HTML memakai atribut data-* → modul di bawah mengikatnya.
   ===================================================================== */
(() => {
  'use strict';

  const BASE = document.body.dataset.base || '';
  const CSRF = document.querySelector('meta[name="csrf-token"]')?.content || '';
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => Array.from(r.querySelectorAll(s));
  const appUrl = (p) => (/^(https?:)?\//.test(p) ? p : `${BASE}/${p.replace(/^\.?\//, '')}`);
  const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

  /* Ikon ---------------------------------------------------------------- */
  function refreshIcons() {
    if (window.lucide) window.lucide.createIcons({ icons: window.lucide.icons, nameAttr: 'data-lucide' });
  }

  /* Toast --------------------------------------------------------------- */
  function toast(message, type = 'ok') {
    if (!message) return;
    const box = $('[data-toasts]');
    if (!box) return;
    const el = document.createElement('div');
    el.className = `toast${type === 'error' ? ' toast--error' : ''}`;
    el.setAttribute('role', type === 'error' ? 'alert' : 'status');
    el.innerHTML = `<i data-lucide="${type === 'error' ? 'circle-alert' : 'circle-check'}" class="icon"></i><span>${esc(message)}</span>`;
    box.appendChild(el);
    refreshIcons();
    setTimeout(() => {
      el.classList.add('is-leaving');
      setTimeout(() => el.remove(), 220);
    }, type === 'error' ? 5200 : 3200);
  }

  // Pesan yang dibawa melewati reload / redirect.
  function toastAfterReload(message, type = 'ok') {
    if (message) sessionStorage.setItem('pc-toast', JSON.stringify({ message, type }));
  }

  function showPendingToasts() {
    try {
      const flashes = JSON.parse(document.body.dataset.flash || '[]');
      flashes.forEach((f) => toast(f.message, f.type === 'error' ? 'error' : 'ok'));
    } catch (_) { /* abaikan */ }
    const pending = sessionStorage.getItem('pc-toast');
    if (pending) {
      sessionStorage.removeItem('pc-toast');
      try {
        const t = JSON.parse(pending);
        toast(t.message, t.type);
      } catch (_) { /* abaikan */ }
    }
  }

  /* API ----------------------------------------------------------------- */
  async function api(path, data) {
    const init = {
      method: data ? 'POST' : 'GET',
      headers: { 'X-CSRF-Token': CSRF, Accept: 'application/json' },
      credentials: 'same-origin',
    };
    if (data) {
      if (data instanceof FormData) {
        init.body = data;
      } else {
        const fd = new FormData();
        Object.entries(data).forEach(([k, v]) => fd.append(k, v));
        init.body = fd;
      }
    }
    let res;
    let json;
    try {
      res = await fetch(appUrl(path), init);
    } catch (_) {
      throw Object.assign(new Error('Koneksi ke server terputus. Coba lagi.'), { errors: {} });
    }
    try {
      json = await res.json();
    } catch (_) {
      throw Object.assign(new Error(`Server mengirim respons tak terduga (${res.status}).`), { errors: {} });
    }
    if (!res.ok || json.ok === false) {
      if (res.status === 401) setTimeout(() => { location.href = appUrl('login.php'); }, 1200);
      throw Object.assign(new Error(json.message || 'Terjadi kesalahan.'), { errors: json.errors || {}, status: res.status });
    }
    return json;
  }

  function setLoading(btn, on) {
    if (!btn) return;
    btn.classList.toggle('is-loading', on);
    btn.disabled = on;
  }

  /* Dropdown ------------------------------------------------------------ */
  function closeDropdowns(except) {
    $$('[data-dropdown]').forEach((dd) => {
      if (dd === except) return;
      const menu = $('[data-dropdown-menu]', dd);
      const btn = $('[data-dropdown-toggle]', dd);
      if (menu && !menu.hidden) {
        menu.hidden = true;
        btn?.setAttribute('aria-expanded', 'false');
      }
    });
  }

  document.addEventListener('click', (e) => {
    const toggle = e.target.closest('[data-dropdown-toggle]');
    if (toggle) {
      const dd = toggle.closest('[data-dropdown]');
      const menu = $('[data-dropdown-menu]', dd);
      closeDropdowns(dd);
      menu.hidden = !menu.hidden;
      toggle.setAttribute('aria-expanded', String(!menu.hidden));
      return;
    }
    if (!e.target.closest('[data-dropdown-menu]')) closeDropdowns();
  });

  /* Modal (dialog) ------------------------------------------------------ */
  function fillForm(form, data) {
    Object.entries(data).forEach(([key, val]) => {
      const el = form.elements.namedItem(key);
      if (!el) return;
      if (el instanceof RadioNodeList) {
        Array.from(el).forEach((r) => { r.checked = String(r.value) === String(val); });
      } else if (el.type === 'checkbox') {
        el.checked = val === true || val === 1 || val === '1';
      } else if (el.type !== 'file') {
        el.value = val ?? '';
      }
    });
  }

  function openModal(id, trigger) {
    const dlg = document.getElementById(id);
    if (!dlg) return;
    const form = $('form', dlg);
    if (form) {
      form.reset();
      clearErrors(form);
      $$('[data-preview-target]', form).forEach((box) => { box.innerHTML = box.dataset.empty || ''; });
      const data = trigger?.dataset.modalData ? JSON.parse(trigger.dataset.modalData) : null;
      if (data) fillForm(form, data);
      const mode = data && data.id ? 'edit' : 'create';
      $$('[data-mode]', dlg).forEach((el) => { el.hidden = el.dataset.mode !== mode; });
      // Tombol hapus di dalam modal: payload diambil dari template + id baris yang dibuka.
      $$('[data-payload-id]', dlg).forEach((el) => {
        el.dataset.payload = JSON.stringify({ ...JSON.parse(el.dataset.payloadId || '{}'), id: data?.id || 0 });
      });
      $$('[data-hide-if-self]', dlg).forEach((el) => { if (data && data._self) el.hidden = true; });
      if (data && data._image) {
        const box = $('[data-preview-target]', form);
        if (box) box.innerHTML = `<img src="${esc(data._image)}" alt="">`;
      }
      form.dispatchEvent(new CustomEvent('modal:open', { detail: { data, trigger } }));
    }
    const heading = $('[data-modal-heading]', dlg);
    if (heading && trigger?.dataset.modalTitle) heading.textContent = trigger.dataset.modalTitle;
    dlg.showModal();
    refreshIcons();
    const first = $('input:not([type=hidden]):not([disabled]), select, textarea', dlg);
    if (first && window.matchMedia('(min-width: 901px)').matches) first.focus();
  }

  document.addEventListener('click', (e) => {
    const opener = e.target.closest('[data-modal-open]');
    if (opener) {
      e.preventDefault();
      closeDropdowns();
      openModal(opener.dataset.modalOpen, opener);
      return;
    }
    const closer = e.target.closest('[data-modal-close]');
    if (closer) closer.closest('dialog')?.close();
  });

  // Klik di luar kotak dialog (backdrop) menutup modal.
  document.addEventListener('mousedown', (e) => {
    if (e.target instanceof HTMLDialogElement && e.target.open) {
      const r = e.target.getBoundingClientRect();
      const inside = e.clientX >= r.left && e.clientX <= r.right && e.clientY >= r.top && e.clientY <= r.bottom;
      if (!inside) e.target.close();
    }
  });

  /* Form AJAX ----------------------------------------------------------- */
  function clearErrors(form) {
    $$('[data-error-for]', form).forEach((el) => { el.hidden = true; el.textContent = ''; });
    $$('.is-invalid', form).forEach((el) => el.classList.remove('is-invalid'));
    const alert = $('[data-form-alert]', form);
    if (alert) alert.hidden = true;
  }

  function showErrors(form, err) {
    const errors = err.errors || {};
    const keys = Object.keys(errors);
    keys.forEach((k) => {
      const slot = $(`[data-error-for="${k}"]`, form);
      if (slot) { slot.textContent = errors[k]; slot.hidden = false; }
      const input = form.elements.namedItem(k);
      if (input && input.classList) input.classList.add('is-invalid');
    });
    const alert = $('[data-form-alert]', form);
    if (alert && (!keys.length || err.message)) {
      $('[data-form-alert-text]', alert).textContent = err.message;
      alert.hidden = false;
    } else if (!keys.length) {
      toast(err.message, 'error');
    }
    const firstBad = $('.is-invalid', form);
    firstBad?.focus?.();
  }

  document.addEventListener('submit', async (e) => {
    const form = e.target.closest('form[data-ajax]');
    if (!form) return;
    e.preventDefault();
    clearErrors(form);
    const btn = e.submitter || $('[type=submit]', form);
    const fd = new FormData(form);
    if (e.submitter?.name) fd.append(e.submitter.name, e.submitter.value);
    setLoading(btn, true);
    try {
      const res = await api(form.getAttribute('action'), fd);
      if (res.redirect) {
        toastAfterReload(res.message);
        location.href = appUrl(res.redirect);
      } else if (form.dataset.ajax === 'reload' || res.reload) {
        toastAfterReload(res.message);
        location.reload();
      } else {
        toast(res.message);
        form.closest('dialog')?.close();
        form.dispatchEvent(new CustomEvent('ajax:success', { detail: res }));
        setLoading(btn, false);
      }
    } catch (err) {
      showErrors(form, err);
      setLoading(btn, false);
    }
  });

  /* Konfirmasi tindakan berbahaya --------------------------------------- */
  document.addEventListener('click', (e) => {
    const trigger = e.target.closest('[data-confirm]');
    if (!trigger) return;
    e.preventDefault();
    closeDropdowns();
    const dlg = $('#confirm-dialog');
    $('[data-confirm-title]', dlg).textContent = trigger.dataset.confirmTitle || 'Yakin?';
    $('[data-confirm-text]', dlg).textContent = trigger.dataset.confirm;
    const ok = $('[data-confirm-ok]', dlg);
    ok.textContent = trigger.dataset.confirmOk || 'Hapus';
    const fresh = ok.cloneNode(true);
    ok.replaceWith(fresh);
    fresh.addEventListener('click', async () => {
      setLoading(fresh, true);
      try {
        const res = await api(trigger.dataset.actionUrl, JSON.parse(trigger.dataset.payload || '{}'));
        toastAfterReload(res.message);
        if (res.redirect) location.href = appUrl(res.redirect);
        else location.reload();
      } catch (err) {
        setLoading(fresh, false);
        dlg.close();
        toast(err.message, 'error');
      }
    });
    dlg.showModal();
    refreshIcons();
  });

  /* Tugas perawatan: centang selesai ------------------------------------ */
  function updateProgress(p) {
    if (!p) return;
    $$('[data-progress-done]').forEach((el) => { el.textContent = p.done; });
    $$('[data-progress-total]').forEach((el) => { el.textContent = p.total; });
    $$('[data-progress-pending]').forEach((el) => { el.textContent = p.pending; });
    $$('[data-progress-bar]').forEach((el) => { el.style.width = `${p.percent}%`; });
    $$('[data-progress-text]').forEach((el) => { el.textContent = p.text; });
    $$('[data-pending-label]').forEach((el) => { el.textContent = p.pending_label; });
  }

  document.addEventListener('click', async (e) => {
    const btn = e.target.closest('[data-task-toggle]');
    if (!btn || btn.disabled) return;
    const id = btn.dataset.taskToggle;
    const done = btn.getAttribute('aria-pressed') !== 'true';
    btn.classList.add('is-busy');
    try {
      const res = await api('api/tasks.php', { action: 'toggle', task_id: id, done: done ? 1 : 0 });
      const t = res.task;
      $$(`[data-task-toggle="${id}"]`).forEach((b) => {
        b.setAttribute('aria-pressed', String(done));
        b.setAttribute('aria-label', `${done ? 'Batalkan selesai' : 'Tandai selesai'}: ${t.title}`);
      });
      $$(`[data-task-row="${id}"]`).forEach((row) => {
        if (row.classList.contains('task--link')) {
          if (done) row.remove();
          return;
        }
        row.classList.toggle('is-done', done);
        row.classList.remove('is-overdue');
        const tile = $('.tile', row);
        if (tile) {
          tile.classList.toggle('is-done', done);
          tile.innerHTML = `<i data-lucide="${done ? 'check' : t.icon}" class="icon"></i>`;
        }
        const status = $('[data-task-status]', row);
        if (status) {
          if (row.classList.contains('task--list')) {
            status.textContent = done ? t.status_text : row.dataset.location || '';
          } else {
            status.textContent = t.status_text;
            status.className = `task__status tone-${t.status_tone}`;
          }
        }
      });
      updateProgress(res.progress);
      refreshIcons();
      toast(res.message);
    } catch (err) {
      toast(err.message, 'error');
    } finally {
      btn.classList.remove('is-busy');
    }
  });

  /* Tombol "Tandai sudah disiram" di detail tanaman --------------------- */
  document.addEventListener('click', async (e) => {
    const btn = e.target.closest('[data-water-plant]');
    if (!btn || btn.classList.contains('is-done')) return;
    setLoading(btn, true);
    try {
      const res = await api('api/tasks.php', { action: 'water', plant_id: btn.dataset.waterPlant });
      toastAfterReload(res.message);
      location.reload();
    } catch (err) {
      setLoading(btn, false);
      toast(err.message, 'error');
    }
  });

  /* Saklar aktif/nonaktif ---------------------------------------------- */
  document.addEventListener('change', async (e) => {
    const input = e.target.closest('input[data-toggle-url]');
    if (!input) return;
    const payload = { ...JSON.parse(input.dataset.payload || '{}'), active: input.checked ? 1 : 0 };
    input.disabled = true;
    try {
      const res = await api(input.dataset.toggleUrl, payload);
      toast(res.message);
      input.closest('[data-toggle-row]')?.classList.toggle('is-off', !input.checked);
    } catch (err) {
      input.checked = !input.checked;
      toast(err.message, 'error');
    } finally {
      input.disabled = false;
    }
  });

  /* Notifikasi ---------------------------------------------------------- */
  const NOTIF_STYLE = {
    tugas: ['calendar-days', 'brand'],
    peringatan: ['triangle-alert', 'warm'],
    pencapaian: ['sprout', 'leaf'],
    sistem: ['info', 'mist'],
  };
  const panel = $('[data-notif-panel]');

  function setUnread(n) {
    $$('[data-notif-dot]').forEach((d) => { d.hidden = n === 0; });
  }

  async function loadNotifications() {
    const list = $('[data-notif-list]', panel);
    try {
      const res = await api('api/notifications.php');
      setUnread(res.unread);
      if (!res.items.length) {
        list.innerHTML = '<p class="notif-panel__empty">Belum ada notifikasi. Kami akan mengabari saat tanamanmu butuh perhatian.</p>';
        return;
      }
      list.innerHTML = res.items.map((n) => {
        const [ic, tone] = NOTIF_STYLE[n.type] || NOTIF_STYLE.sistem;
        return `<button type="button" class="notif${n.is_read ? '' : ' is-unread'}" data-notif-id="${n.id}" data-href="${esc(n.link || '')}">
          <span class="tile tile--${tone}"><i data-lucide="${ic}" class="icon"></i></span>
          <span><span class="notif__title">${esc(n.title)}</span><span class="notif__msg" style="display:block">${esc(n.message)}</span>
          <span class="notif__time" style="display:block">${esc(n.time)}</span></span></button>`;
      }).join('');
      refreshIcons();
    } catch (err) {
      list.innerHTML = `<p class="notif-panel__empty">${esc(err.message)}</p>`;
    }
  }

  function placePanel(btn) {
    if (window.matchMedia('(max-width: 900px)').matches) {
      panel.style.top = ''; panel.style.right = '';
      return;
    }
    const r = btn.getBoundingClientRect();
    panel.style.top = `${r.bottom + 10}px`;
    panel.style.right = `${Math.max(16, window.innerWidth - r.right - 12)}px`;
  }

  document.addEventListener('click', async (e) => {
    if (!panel) return;
    const toggle = e.target.closest('[data-notif-toggle]');
    if (toggle) {
      const willOpen = panel.hidden;
      panel.hidden = !willOpen;
      if (willOpen) {
        placePanel(toggle);
        loadNotifications();
      }
      return;
    }
    const item = e.target.closest('[data-notif-id]');
    if (item) {
      api('api/notifications.php', { action: 'read', id: item.dataset.notifId }).catch(() => {});
      item.classList.remove('is-unread');
      if (item.dataset.href) location.href = appUrl(item.dataset.href);
      return;
    }
    if (e.target.closest('[data-notif-readall]')) {
      try {
        const res = await api('api/notifications.php', { action: 'read_all' });
        $$('.notif.is-unread', panel).forEach((n) => n.classList.remove('is-unread'));
        setUnread(0);
        toast(res.message);
      } catch (err) { toast(err.message, 'error'); }
      return;
    }
    if (!panel.hidden && !e.target.closest('[data-notif-panel]')) panel.hidden = true;
  });

  /* Pencarian topbar ---------------------------------------------------- */
  const search = $('[data-search]');
  if (search) {
    const input = $('[data-search-input]', search);
    const box = $('[data-search-results]', search);
    let timer;
    let seq = 0;
    let focusIdx = -1;

    const render = (groups, q) => {
      focusIdx = -1;
      if (!groups.length) {
        box.innerHTML = `<p class="search-empty">Tidak ada hasil untuk “${esc(q)}”.</p>`;
      } else {
        box.innerHTML = groups.map((g) => `<p class="search-group__label">${esc(g.label)}</p>` + g.items.map((it) => `
          <a class="search-item" href="${esc(appUrl(it.href))}">
            ${it.image ? `<img class="search-item__thumb" src="${esc(appUrl(it.image))}" alt="">` : `<span class="search-item__thumb"><i data-lucide="${esc(it.icon || 'leaf')}" class="icon"></i></span>`}
            <span><span class="search-item__title" style="display:block">${esc(it.title)}</span><span class="search-item__meta">${esc(it.meta || '')}</span></span>
          </a>`).join('')).join('');
      }
      box.hidden = false;
      refreshIcons();
    };

    input.addEventListener('input', () => {
      clearTimeout(timer);
      const q = input.value.trim();
      if (q.length < 2) { box.hidden = true; return; }
      timer = setTimeout(async () => {
        const my = ++seq;
        try {
          const res = await api(`api/search.php?q=${encodeURIComponent(q)}`);
          if (my === seq) render(res.groups, q);
        } catch (err) { if (my === seq) { box.innerHTML = `<p class="search-empty">${esc(err.message)}</p>`; box.hidden = false; } }
      }, 180);
    });

    input.addEventListener('keydown', (e) => {
      const items = $$('.search-item', box);
      if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
        if (!items.length) return;
        e.preventDefault();
        focusIdx = (focusIdx + (e.key === 'ArrowDown' ? 1 : -1) + items.length) % items.length;
        items.forEach((it, i) => it.classList.toggle('is-focus', i === focusIdx));
      } else if (e.key === 'Enter') {
        const target = items[Math.max(0, focusIdx)];
        if (target) { e.preventDefault(); location.href = target.href; }
      } else if (e.key === 'Escape') {
        box.hidden = true; input.blur();
      }
    });

    document.addEventListener('click', (e) => { if (!e.target.closest('[data-search]')) box.hidden = true; });
    document.addEventListener('keydown', (e) => {
      if (e.key === '/' && !/input|textarea|select/i.test(document.activeElement?.tagName || '')) {
        e.preventDefault();
        input.focus();
      }
    });
  }

  /* Escape menutup popover --------------------------------------------- */
  document.addEventListener('keydown', (e) => {
    if (e.key !== 'Escape') return;
    closeDropdowns();
    if (panel) panel.hidden = true;
  });

  /* Pratinjau foto ------------------------------------------------------ */
  document.addEventListener('change', (e) => {
    const input = e.target.closest('input[type=file][data-preview]');
    if (!input || !input.files?.[0]) return;
    const box = document.querySelector(input.dataset.preview);
    if (!box) return;
    const file = input.files[0];
    if (!/^image\//.test(file.type)) { toast('File harus berupa gambar.', 'error'); input.value = ''; return; }
    const reader = new FileReader();
    reader.onload = () => { box.innerHTML = `<img src="${reader.result}" alt="Pratinjau foto">`; input.dispatchEvent(new CustomEvent('preview:ready', { bubbles: true, detail: reader.result })); };
    reader.readAsDataURL(file);
  });

  /* Filter otomatis ----------------------------------------------------- */
  document.addEventListener('change', (e) => {
    const el = e.target.closest('[data-autosubmit]');
    if (el && el.form) el.form.requestSubmit();
  });
  let filterTimer;
  document.addEventListener('input', (e) => {
    const el = e.target.closest('[data-autosubmit-typing]');
    if (!el) return;
    clearTimeout(filterTimer);
    filterTimer = setTimeout(() => el.form.requestSubmit(), 400);
  });

  /* Lihat/sembunyikan kata sandi --------------------------------------- */
  document.addEventListener('click', (e) => {
    const btn = e.target.closest('[data-toggle-password]');
    if (!btn) return;
    const input = btn.parentElement.querySelector('input');
    const show = input.type === 'password';
    input.type = show ? 'text' : 'password';
    btn.setAttribute('aria-label', show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
    btn.innerHTML = `<i data-lucide="${show ? 'eye-off' : 'eye'}" class="icon"></i>`;
    refreshIcons();
  });

  /* Isi akun demo di halaman masuk -------------------------------------- */
  document.addEventListener('click', (e) => {
    const btn = e.target.closest('[data-fill-login]');
    if (!btn) return;
    const form = btn.closest('.auth__form').querySelector('form');
    form.elements.email.value = btn.dataset.fillLogin;
    form.elements.password.value = 'password123';
    form.querySelector('[type=submit]').focus();
  });

  /* Mulai --------------------------------------------------------------- */
  refreshIcons();
  showPendingToasts();

  window.PlantCare = { api, toast, toastAfterReload, refreshIcons, openModal, appUrl, esc };
})();
