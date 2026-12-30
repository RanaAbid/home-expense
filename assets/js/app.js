(function () {
  const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content || window.HE?.csrf;

  // Keep modals on <body> so the backdrop never covers the dialog.
  document.querySelectorAll('.modal').forEach((modal) => document.body.appendChild(modal));

  window.heToast = function (msg, type) {
    const stack = document.getElementById('toastStack');
    if (!stack) { alert(msg); return; }
    const el = document.createElement('div');
    el.className = 'toast-item';
    el.textContent = msg;
    if (type === 'error') el.style.borderColor = '#b76e79';
    stack.appendChild(el);
    setTimeout(() => el.remove(), 3200);
  };

  window.heUrl = function (path) {
    if (!path) return path;
    if (/^https?:\/\//i.test(path) || path.startsWith('/')) return path;
    const base = String(window.HE?.base || '').replace(/\/$/, '');
    return base + '/' + String(path).replace(/^\//, '');
  };

  window.hePost = async function (url, data, isForm) {
    url = heUrl(url);
    const opts = { method: 'POST', headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-Token': csrf(), 'Accept': 'application/json' } };
    if (isForm) {
      if (!(data instanceof FormData)) {
        const fd = new FormData();
        Object.entries(data || {}).forEach(([k, v]) => fd.append(k, v ?? ''));
        data = fd;
      }
      data.append('csrf', csrf());
      opts.body = data;
    } else {
      opts.headers['Content-Type'] = 'application/json';
      opts.body = JSON.stringify(Object.assign({ csrf: csrf() }, data || {}));
    }
    const res = await fetch(url, opts);
    const json = await res.json().catch(() => ({ ok: false, error: 'Save failed. Refresh the page and try again.' }));
    if (!json.ok) throw new Error(json.error || 'Request failed');
    return json;
  };

  window.heConfirm = function (text) {
    return new Promise((resolve) => {
      const modalEl = document.getElementById('confirmModal');
      if (!modalEl) { resolve(window.confirm(text)); return; }
      document.getElementById('confirmText').textContent = text;
      const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
      const yes = document.getElementById('confirmYes');
      const onYes = () => { cleanup(); modal.hide(); resolve(true); };
      const onHide = () => { cleanup(); resolve(false); };
      function cleanup() {
        yes.removeEventListener('click', onYes);
        modalEl.removeEventListener('hidden.bs.modal', onHide);
      }
      yes.addEventListener('click', onYes);
      modalEl.addEventListener('hidden.bs.modal', onHide, { once: true });
      modal.show();
    });
  };

  document.getElementById('themeToggle')?.addEventListener('click', () => {
    const html = document.documentElement;
    const next = html.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
    html.setAttribute('data-theme', next);
    document.cookie = 'he_theme=' + next + ';path=/;max-age=31536000';
  });

  const sidebar = document.getElementById('sidebar');
  document.getElementById('sidebarToggle')?.addEventListener('click', () => sidebar?.classList.toggle('open'));
  document.getElementById('moreNav')?.addEventListener('click', () => sidebar?.classList.toggle('open'));

  document.querySelectorAll('.modal').forEach((modal) => {
    modal.addEventListener('shown.bs.modal', () => {
      const first = modal.querySelector('input, select, textarea');
      first?.focus();
    });
  });

  if (!reduced && window.gsap) {
    gsap.from('.topbar', { y: -12, autoAlpha: 0, duration: 0.45, ease: 'power2.out' });
    gsap.from('.kpi-card, .lux-card, .hero-banner', {
      y: 28, rotateX: 8, autoAlpha: 0, duration: 0.6, stagger: 0.06, ease: 'power3.out', transformPerspective: 900,
      clearProps: 'transform'
    });
  }

  if (!reduced) {
    document.querySelectorAll('.tilt-card, .kpi-card, .hero-banner, .auth-card').forEach((card) => {
      card.addEventListener('mousemove', (e) => {
        const r = card.getBoundingClientRect();
        const x = (e.clientX - r.left) / r.width - 0.5;
        const y = (e.clientY - r.top) / r.height - 0.5;
        card.style.transform = `perspective(900px) rotateY(${x * 10}deg) rotateX(${-y * 10}deg) translateY(-4px)`;
      });
      card.addEventListener('mouseleave', () => { card.style.transform = ''; });
    });
  }

  document.querySelectorAll('[data-counter]').forEach((el) => {
    const target = parseFloat(el.getAttribute('data-counter') || '0');
    const prefix = el.getAttribute('data-prefix') || '';
    const suffix = el.getAttribute('data-suffix') || '';
    if (reduced) {
      el.textContent = prefix + formatPk(target) + suffix;
      return;
    }
    const obj = { n: 0 };
    const dur = 900;
    const start = performance.now();
    function tick(now) {
      const t = Math.min(1, (now - start) / dur);
      const eased = 1 - Math.pow(1 - t, 3);
      el.textContent = prefix + formatPk(target * eased) + suffix;
      if (t < 1) requestAnimationFrame(tick);
    }
    requestAnimationFrame(tick);
  });

  document.querySelectorAll('.progress-lux > span').forEach((bar) => {
    const w = bar.getAttribute('data-width') || '0';
    requestAnimationFrame(() => { bar.style.width = Math.min(100, parseFloat(w)) + '%'; });
  });

  function formatPk(n) {
    n = Math.round(n);
    const neg = n < 0; n = Math.abs(n);
    let s = String(n);
    if (s.length > 3) {
      const last3 = s.slice(-3);
      let rest = s.slice(0, -3);
      rest = rest.replace(/\B(?=(\d{2})+(?!\d))/g, ',');
      s = rest + ',' + last3;
    }
    return (neg ? '-' : '') + s;
  }

  document.querySelectorAll('form[data-ajax]').forEach((form) => {
    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      const btn = form.querySelector('[type="submit"]');
      if (btn) { btn.disabled = true; btn.dataset.old = btn.textContent; btn.textContent = 'Saving...'; }
      try {
        const json = await hePost(form.getAttribute('action'), new FormData(form), true);
        heToast(json.message || 'Saved');
        if (json.month && /^\d{4}-\d{2}$/.test(json.month)) {
          const u = new URL(location.href);
          u.searchParams.set('month', json.month);
          location.href = u.toString();
          return;
        }
        if (json.reload !== false) location.reload();
      } catch (err) {
        heToast(err.message, 'error');
      } finally {
        if (btn) { btn.disabled = false; btn.textContent = btn.dataset.old || 'Save'; }
      }
    });
  });

  document.querySelectorAll('[data-delete]').forEach((btn) => {
    btn.addEventListener('click', async () => {
      const ok = await heConfirm(btn.getAttribute('data-confirm') || 'Delete this item?');
      if (!ok) return;
      try {
        const json = await hePost(btn.getAttribute('data-delete'), { action: 'delete', id: btn.getAttribute('data-id') });
        heToast(json.message || 'Deleted');
        location.reload();
      } catch (err) { heToast(err.message, 'error'); }
    });
  });

  document.querySelectorAll('[data-toggle-paid]').forEach((btn) => {
    btn.addEventListener('click', async () => {
      try {
        const json = await hePost(btn.getAttribute('data-toggle-paid'), { action: 'toggle', id: btn.getAttribute('data-id') });
        heToast(json.message || 'Updated');
        location.reload();
      } catch (err) { heToast(err.message, 'error'); }
    });
  });
})();
