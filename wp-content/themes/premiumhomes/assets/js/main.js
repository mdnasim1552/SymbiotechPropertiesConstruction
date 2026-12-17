/* Premium Homes — front-end behaviour (no dependencies). */
(function () {
  'use strict';

  const $ = (sel, ctx = document) => ctx.querySelector(sel);
  const $$ = (sel, ctx = document) => Array.from(ctx.querySelectorAll(sel));
  const PHD = window.PH || { ajax: '', nonce: '', i18n: {} };
  const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  /* ---------- Header shadow on scroll ---------- */
  const header = $('[data-header]');
  const onScroll = () => header && header.classList.toggle('is-scrolled', window.scrollY > 10);
  window.addEventListener('scroll', onScroll, { passive: true });
  onScroll();

  /* ---------- Mobile navigation ---------- */
  const toggle = $('[data-nav-toggle]');
  const nav = $('#main-nav');
  function setNav(open) {
    if (!toggle || !nav) return;
    if (open) nav.style.top = Math.max(0, header.getBoundingClientRect().bottom) + 'px';
    document.body.classList.toggle('nav-open', open);
    toggle.setAttribute('aria-expanded', String(open));
  }
  if (toggle) {
    toggle.addEventListener('click', () => setNav(!document.body.classList.contains('nav-open')));
    nav.addEventListener('click', (e) => {
      const a = e.target.closest('a');
      if (!a) return;
      const item = a.parentElement;
      // On phones, tapping a parent item (e.g. Division) opens its sub-items instead of leaving the page
      if (item.classList.contains('menu-item-has-children') && window.matchMedia('(max-width: 1024px)').matches) {
        e.preventDefault();
        a.setAttribute('aria-expanded', String(item.classList.toggle('is-open')));
        return;
      }
      if (a.getAttribute('href') === '#') { e.preventDefault(); return; }
      setNav(false);
    });
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape') setNav(false); });
    window.matchMedia('(min-width: 1025px)').addEventListener('change', (m) => { if (m.matches) { setNav(false); nav.style.top = ''; } });
  }

  /* ---------- Colour palette picker (choice remembered on this device) ---------- */
  $$('[data-palette-picker]').forEach((picker) => {
    const btn = $('.palette-picker__toggle', picker);
    const menu = $('.palette-picker__menu', picker);
    const items = $$('[data-palette-set]', picker);
    const mark = () => {
      const cur = document.documentElement.getAttribute('data-palette');
      items.forEach((i) => i.setAttribute('aria-checked', String(i.dataset.paletteSet === cur)));
    };
    const open = (show) => {
      menu.hidden = !show;
      btn.setAttribute('aria-expanded', String(show));
      if (show) ($('[aria-checked="true"]', menu) || items[0]).focus();
    };
    mark();
    btn.addEventListener('click', (e) => { e.stopPropagation(); open(menu.hidden); });
    items.forEach((item) => item.addEventListener('click', () => {
      document.documentElement.setAttribute('data-palette', item.dataset.paletteSet);
      const meta = $('meta[name="theme-color"]');
      if (meta) meta.content = item.dataset.color;
      try { localStorage.setItem('ph_palette', item.dataset.paletteSet); } catch (err) { /* private mode */ }
      mark();
      open(false);
      btn.focus();
    }));
    menu.addEventListener('keydown', (e) => {
      const i = items.indexOf(document.activeElement);
      if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
        e.preventDefault();
        items[(i + (e.key === 'ArrowDown' ? 1 : -1) + items.length) % items.length].focus();
      }
    });
    document.addEventListener('click', (e) => { if (!picker.contains(e.target)) open(false); });
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && !menu.hidden) { open(false); btn.focus(); } });
  });

  /* ---------- Modals (native <dialog>) ---------- */
  document.addEventListener('click', (e) => {
    const opener = e.target.closest('[data-open-modal]');
    if (opener) {
      const dialog = document.getElementById('modal-' + opener.dataset.openModal);
      if (!dialog) return;
      setNav(false);
      const project = opener.dataset.project;
      const select = $('select[name="project"]', dialog);
      if (select && project) select.value = project;
      // "Ask about this unit": send which unit, and show it in the form.
      const unitInput = $('[data-lead-unit-input]', dialog);
      const unitNote = $('[data-lead-unit]', dialog);
      if (unitInput) unitInput.value = opener.dataset.unit || '';
      if (unitNote) {
        unitNote.textContent = opener.dataset.unitLabel ? (PHD.i18n.aboutUnit || 'Enquiring about:') + ' ' + opener.dataset.unitLabel : '';
        unitNote.hidden = !opener.dataset.unitLabel;
      }
      dialog.showModal();
      const first = $('input:not([type="hidden"]):not([tabindex="-1"])', dialog);
      if (first) setTimeout(() => first.focus(), 50);
      return;
    }
    if (e.target.closest('[data-close-modal]')) {
      const d = e.target.closest('dialog');
      if (d) d.close();
    }
  });
  // Click on the backdrop closes the dialog.
  $$('dialog.modal').forEach((d) => d.addEventListener('click', (e) => { if (e.target === d) d.close(); }));

  /* ---------- Hero slider (fade, or slide right-to-left with data-transition="slide") ---------- */
  $$('[data-slider]').forEach((root) => {
    const slides = $$('[data-slide]', root);
    if (slides.length < 2) return;
    const dotsWrap = $('[data-slider-dots]', root);
    let index = 0;
    let timer = null;
    const delay = parseInt(root.dataset.autoplay || '0', 10);
    const sliding = root.dataset.transition === 'slide';

    const dots = slides.map((_, i) => {
      const b = document.createElement('button');
      b.type = 'button';
      b.setAttribute('aria-label', (PHD.i18n.slide || 'Slide') + ' ' + (i + 1));
      b.addEventListener('click', () => { go(i, i < index ? -1 : 1); restart(); });
      dotsWrap && dotsWrap.appendChild(b);
      return b;
    });

    function go(i, dir = 1) {
      const from = index;
      index = (i + slides.length) % slides.length;
      if (sliding && index !== from) {
        // New slide starts just off-screen (right when moving forward, left when going back),
        // the current one slides out the other way.
        const back = dir < 0;
        root.classList.toggle('is-reverse', back);
        const incoming = slides[index];
        incoming.classList.remove('is-leaving');
        incoming.style.transition = 'none';
        incoming.style.transform = 'translateX(' + (back ? '-100%' : '100%') + ')';
        void incoming.offsetWidth; // apply the start position before animating
        incoming.style.transition = '';
        incoming.style.transform = '';
        slides.forEach((s, n) => s.classList.toggle('is-leaving', n === from));
      }
      slides.forEach((s, n) => {
        const active = n === index;
        s.classList.toggle('is-active', active);
        s.setAttribute('aria-hidden', String(!active));
        $$('a, button', s).forEach((el) => (active ? el.removeAttribute('tabindex') : el.setAttribute('tabindex', '-1')));
      });
      dots.forEach((d, n) => d.setAttribute('aria-current', String(n === index)));
    }
    function restart() {
      if (!delay || reducedMotion) return;
      clearInterval(timer);
      timer = setInterval(() => go(index + 1), delay);
    }

    const prev = $('[data-slider-prev]', root);
    const next = $('[data-slider-next]', root);
    prev && prev.addEventListener('click', () => { go(index - 1, -1); restart(); });
    next && next.addEventListener('click', () => { go(index + 1); restart(); });
    // Pause while hovered or keyboard-focused, except image-only sliding banners, which keep moving.
    if (!sliding) {
      root.addEventListener('mouseenter', () => clearInterval(timer));
      root.addEventListener('mouseleave', restart);
      root.addEventListener('focusin', () => clearInterval(timer));
      root.addEventListener('focusout', (e) => { if (!root.contains(e.relatedTarget)) restart(); });
    }
    // Browsers throttle timers in background tabs; start a fresh cycle when the tab is shown again.
    document.addEventListener('visibilitychange', () => { if (document.hidden) clearInterval(timer); else restart(); });

    // Swipe on touch screens.
    let startX = null;
    root.addEventListener('touchstart', (e) => { startX = e.touches[0].clientX; }, { passive: true });
    root.addEventListener('touchend', (e) => {
      if (startX === null) return;
      const dx = e.changedTouches[0].clientX - startX;
      if (Math.abs(dx) > 50) { go(index + (dx < 0 ? 1 : -1), dx < 0 ? 1 : -1); restart(); }
      startX = null;
    });

    go(0);
    restart();
  });

  /* ---------- Scroll carousels (reviews) ---------- */
  $$('[data-carousel]').forEach((track) => {
    const name = track.dataset.carousel;
    const step = () => {
      const item = Array.from(track.children).find((c) => c.offsetWidth > 0);
      const gap = parseFloat(getComputedStyle(track).columnGap) || 20;
      return item ? item.getBoundingClientRect().width + gap : track.clientWidth;
    };
    $$('[data-carousel-prev="' + name + '"]').forEach((b) => b.addEventListener('click', () => track.scrollBy({ left: -step(), behavior: 'smooth' })));
    $$('[data-carousel-next="' + name + '"]').forEach((b) => b.addEventListener('click', () => {
      const atEnd = track.scrollLeft + track.clientWidth >= track.scrollWidth - 4;
      track.scrollTo({ left: atEnd ? 0 : track.scrollLeft + step(), behavior: 'smooth' });
    }));
  });

  /* ---------- Status tabs on the homepage ---------- */
  $$('[data-filter-tabs]').forEach((tabs) => {
    const section = tabs.closest('section');
    const grid = $('[data-filter-grid]', section);
    const empty = $('[data-filter-empty]', section);
    tabs.addEventListener('click', (e) => {
      const btn = e.target.closest('[data-filter]');
      if (!btn) return;
      $$('[data-filter]', tabs).forEach((b) => {
        b.classList.toggle('is-active', b === btn);
        b.setAttribute('aria-selected', String(b === btn));
      });
      const value = btn.dataset.filter;
      let shown = 0;
      $$('[data-status]', grid).forEach((card) => {
        const match = !value || card.dataset.status === value;
        card.classList.toggle('is-hidden', !match);
        if (match) shown++;
      });
      if (empty) empty.hidden = shown > 0;
    });
  });

  /* ---------- Homepage: "Projects by Community" tabs ---------- */
  $$('[data-community-tabs]').forEach((tabs) => {
    const track = $('[data-carousel="' + tabs.dataset.communityTabs + '"]');
    if (!track) return;
    tabs.addEventListener('click', (e) => {
      const btn = e.target.closest('[data-community]');
      if (!btn) return;
      $$('[data-community]', tabs).forEach((b) => b.classList.toggle('is-active', b === btn));
      const value = btn.dataset.community;
      $$('[data-community-item]', track).forEach((item) => {
        item.classList.toggle('is-hidden', !!value && item.dataset.communityItem !== value);
      });
      track.scrollTo({ left: 0 });
    });
  });

  /* ---------- FAQ page: category tabs ---------- */
  $$('[data-faq]').forEach((root) => {
    root.addEventListener('click', (e) => {
      const btn = e.target.closest('[data-faq-tab]');
      if (!btn) return;
      $$('[data-faq-tab]', root).forEach((b) => {
        b.classList.toggle('is-active', b === btn);
        b.setAttribute('aria-pressed', String(b === btn));
      });
      $$('[data-faq-panel]', root).forEach((p) => { p.hidden = p.dataset.faqPanel !== btn.dataset.faqTab; });
      const panel = $('[data-faq-panel="' + btn.dataset.faqTab + '"]', root);
      const firstQ = panel && $('details', panel);
      if (firstQ) firstQ.open = true;
      if (window.innerWidth < 1024 && panel) panel.scrollIntoView({ behavior: reducedMotion ? 'auto' : 'smooth', block: 'start' });
    });
  });

  /* ---------- Show / hide password ---------- */
  document.addEventListener('click', (e) => {
    const btn = e.target.closest('[data-toggle-password]');
    if (!btn) return;
    const input = btn.parentElement.querySelector('input');
    const show = input.type === 'password';
    input.type = show ? 'text' : 'password';
    btn.setAttribute('aria-pressed', String(show));
  });

  /* ---------- Contact page: office tabs ---------- */
  $$('[data-office-tabs]').forEach((root) => {
    root.addEventListener('click', (e) => {
      const btn = e.target.closest('[data-office]');
      if (!btn) return;
      $$('[data-office]', root).forEach((b) => {
        b.classList.toggle('is-active', b === btn);
        b.setAttribute('aria-selected', String(b === btn));
      });
      $$('[data-office-panel]', root).forEach((p) => { p.hidden = p.dataset.officePanel !== btn.dataset.office; });
    });
  });

  /* ---------- Review videos (YouTube) in a pop-up ---------- */
  const videoModal = $('[data-video-modal]');
  if (videoModal) {
    const frame = $('[data-video-frame]', videoModal);
    document.addEventListener('click', (e) => {
      const btn = e.target.closest('[data-video]');
      if (!btn) return;
      const iframe = document.createElement('iframe');
      iframe.src = 'https://www.youtube-nocookie.com/embed/' + encodeURIComponent(btn.dataset.video) + '?autoplay=1&rel=0';
      iframe.allow = 'accelerometer; autoplay; encrypted-media; gyroscope; picture-in-picture; fullscreen';
      iframe.allowFullscreen = true;
      iframe.title = btn.getAttribute('aria-label') || 'Video';
      frame.replaceChildren(iframe);
      videoModal.showModal();
    });
    videoModal.addEventListener('click', (e) => { if (e.target === videoModal) videoModal.close(); });
    videoModal.addEventListener('close', () => frame.replaceChildren());
  }

  /* ---------- Footer newsletter ---------- */
  $$('[data-newsletter-form]').forEach((form) => {
    const status = $('[data-newsletter-status]', form);
    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      const email = form.elements.email;
      if (!email.value || !email.checkValidity()) {
        status.textContent = PHD.i18n.emailInvalid || 'Please enter a valid email address.';
        status.className = 'newsletter__status is-error';
        email.focus();
        return;
      }
      const btn = $('button[type="submit"]', form);
      btn.disabled = true;
      try {
        const res = await fetch(PHD.ajax, { method: 'POST', body: new FormData(form), credentials: 'same-origin' });
        const json = await res.json().catch(() => null);
        const ok = !!(json && json.success);
        status.textContent = (json && json.data && json.data.message) || PHD.i18n.error;
        status.className = 'newsletter__status ' + (ok ? 'is-success' : 'is-error');
        if (ok) form.reset();
      } catch (err) {
        status.textContent = PHD.i18n.error;
        status.className = 'newsletter__status is-error';
      } finally {
        btn.disabled = false;
      }
    });
  });

  /* ---------- Archive filter: submit when a select changes ---------- */
  $$('form[data-autosubmit] select').forEach((s) => s.addEventListener('change', () => s.form.submit()));

  /* ---------- Lead forms (AJAX) ---------- */
  $$('[data-lead-form]').forEach((form) => {
    const status = $('[data-lead-status]', form);
    // A unit belongs to one project: choosing another project drops it.
    const unitInput = $('[data-lead-unit-input]', form);
    form.elements.project && form.elements.project.addEventListener('change', () => {
      if (!unitInput || !unitInput.value) return;
      unitInput.value = '';
      const note = $('[data-lead-unit]', form);
      if (note) { note.textContent = ''; note.hidden = true; }
    });
    const button = $('button[type="submit"]', form);

    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      if (!window.fetch) { form.submit(); return; }

      // Client-side checks (server validates again).
      let firstBad = null;
      $$('.is-invalid', form).forEach((el) => el.classList.remove('is-invalid'));
      const name = form.elements.name;
      const phone = form.elements.phone;
      if (name.value.trim().length < 2) { name.classList.add('is-invalid'); firstBad = firstBad || name; }
      const digits = phone.value.replace(/\D/g, '').length;
      if (digits < 10 || digits > 15) { phone.classList.add('is-invalid'); firstBad = firstBad || phone; }
      if (firstBad) {
        showStatus(firstBad === name ? (PHD.i18n.nameRequired || 'Please enter your name.') : (PHD.i18n.phoneInvalid || 'Please enter a valid phone number.'), false);
        firstBad.focus();
        return;
      }

      const label = button.innerHTML;
      button.disabled = true;
      button.textContent = PHD.i18n.sending || 'Sending…';
      try {
        const res = await fetch(PHD.ajax, { method: 'POST', body: new FormData(form), credentials: 'same-origin' });
        const json = await res.json().catch(() => null);
        if (json && json.success) {
          showStatus(json.data.message, true);
          form.reset();
          if (window.dataLayer) window.dataLayer.push({ event: 'lead_submit', form_id: form.closest('[id]') ? form.closest('[id]').id : '' });
          if (typeof window.fbq === 'function') window.fbq('track', 'Lead');
        } else {
          showStatus((json && json.data && json.data.message) || PHD.i18n.error, false);
        }
      } catch (err) {
        showStatus(PHD.i18n.error, false);
      } finally {
        button.disabled = false;
        button.innerHTML = label;
      }
    });

    function showStatus(msg, ok) {
      status.textContent = msg;
      status.classList.toggle('is-success', ok);
      status.classList.toggle('is-error', !ok);
    }
  });

  /* ---------- Wishlist (stored on this device) ---------- */
  const KEY = 'ph_wishlist';
  const readList = () => {
    try { return (JSON.parse(localStorage.getItem(KEY)) || []).map(Number).filter(Boolean); } catch (e) { return []; }
  };
  const writeList = (list) => { try { localStorage.setItem(KEY, JSON.stringify(list)); } catch (e) { /* storage blocked */ } };

  // Signed-in customers: keep the wishlist in their account too (works across devices).
  const syncAccount = (list, replace) => {
    if (!PHD.loggedIn) return Promise.resolve(null);
    const body = new FormData();
    body.append('action', 'ph_wishlist_sync');
    body.append('nonce', PHD.nonce);
    body.append('ids', list.join(','));
    if (replace) body.append('replace', '1');
    return fetch(PHD.ajax, { method: 'POST', body, credentials: 'same-origin' })
      .then((r) => r.json()).then((j) => (j && j.success ? j.data.ids.map(Number) : null)).catch(() => null);
  };

  function paintWishlist() {
    const list = readList();
    $$('[data-wish]').forEach((btn) => {
      const on = list.includes(Number(btn.dataset.wish));
      btn.setAttribute('aria-pressed', String(on));
      const label = $('[data-wish-label]', btn);
      if (label) label.textContent = on ? (PHD.i18n.saved || 'Saved') : (PHD.i18n.save || 'Save to wishlist');
    });
    $$('[data-wishlist-count]').forEach((el) => {
      el.textContent = list.length;
      el.hidden = list.length === 0;
    });
  }

  document.addEventListener('click', (e) => {
    const btn = e.target.closest('[data-wish]');
    if (!btn) return;
    e.preventDefault();
    const id = Number(btn.dataset.wish);
    let list = readList();
    list = list.includes(id) ? list.filter((x) => x !== id) : [id, ...list];
    writeList(list);
    paintWishlist();
    syncAccount(list, true);
    const grid = $('[data-wishlist-grid]');
    if (grid && !list.includes(id)) {
      const card = btn.closest('.project-card');
      if (card) card.remove();
      if (!list.length) $('[data-wishlist-empty]').hidden = false;
    }
  });
  window.addEventListener('storage', (e) => { if (e.key === KEY) paintWishlist(); });
  paintWishlist();
  // On each page load, merge this device's list with the account's list.
  syncAccount(readList(), false).then((merged) => {
    if (merged) { writeList(merged); paintWishlist(); }
  });

  /* ---------- Member Portal (My Account) ---------- */
  const portal = $('[data-mp]');
  if (portal) {
    const show = (tab) => {
      if (!$('[data-mp-panel="' + tab + '"]', portal)) return;
      $$('[data-mp-panel]', portal).forEach((p) => { p.hidden = p.dataset.mpPanel !== tab; });
      $$('.mp-nav [data-mp-tab]', portal).forEach((a) => {
        const on = a.dataset.mpTab === tab;
        a.classList.toggle('is-active', on);
        if (on) a.setAttribute('aria-current', 'page'); else a.removeAttribute('aria-current');
      });
      const url = new URL(window.location.href);
      url.searchParams.set('tab', tab);
      url.searchParams.delete('welcome');
      history.replaceState(null, '', url);
      if (window.innerWidth < 1024) $('.mp-main', portal).scrollIntoView({ behavior: reducedMotion ? 'auto' : 'smooth', block: 'start' });
    };
    portal.addEventListener('click', (e) => {
      const link = e.target.closest('[data-mp-tab]');
      if (link) { e.preventDefault(); show(link.dataset.mpTab); return; }
      const rm = e.target.closest('[data-wish-remove]');
      if (!rm) return;
      const id = Number(rm.dataset.wishRemove);
      const list = readList().filter((x) => x !== id);
      writeList(list);
      paintWishlist();
      syncAccount(list, true);
      $$('.mp-card[data-project-id="' + id + '"]', portal).forEach((c) => c.remove());
      const left = $$('[data-mp-saved-list] .mp-card', portal).length;
      $$('[data-mp-saved-count]', portal).forEach((el) => { el.textContent = String(left); });
      const empty = $('[data-mp-saved-empty]', portal);
      if (empty) empty.hidden = left > 0;
    });
  }

  const wishGrid = $('[data-wishlist-grid]');
  if (wishGrid) {
    const list = readList();
    const empty = $('[data-wishlist-empty]');
    if (!list.length) {
      empty.hidden = false;
    } else {
      const body = new FormData();
      body.append('action', 'ph_wishlist');
      body.append('ids', list.join(','));
      if (PHD.lang) body.append('lang', PHD.lang);
      fetch(PHD.ajax, { method: 'POST', body, credentials: 'same-origin' })
        .then((r) => r.json())
        .then((json) => {
          wishGrid.innerHTML = (json && json.success && json.data.html) || '';
          empty.hidden = !!wishGrid.children.length;
          paintWishlist();
        })
        .catch(() => { empty.hidden = false; });
    }
  }

  /* ---------- Lightbox for gallery & floor plans ---------- */
  const lb = $('[data-lightbox]');
  if (lb) {
    const img = $('[data-lightbox-img]', lb);
    const cap = $('[data-lightbox-caption]', lb);
    let items = [];
    let pos = 0;
    const show = (i) => {
      pos = (i + items.length) % items.length;
      img.src = items[pos].href;
      cap.textContent = items[pos].dataset.caption || '';
      $$('[data-lightbox-prev], [data-lightbox-next]', lb).forEach((b) => (b.hidden = items.length < 2));
    };
    document.addEventListener('click', (e) => {
      const link = e.target.closest('[data-lightbox-group] a');
      if (!link) return;
      e.preventDefault();
      items = $$('a', link.closest('[data-lightbox-group]'));
      show(items.indexOf(link));
      lb.showModal();
    });
    $('[data-lightbox-close]', lb).addEventListener('click', () => lb.close());
    $('[data-lightbox-prev]', lb).addEventListener('click', () => show(pos - 1));
    $('[data-lightbox-next]', lb).addEventListener('click', () => show(pos + 1));
    lb.addEventListener('click', (e) => { if (e.target === lb) lb.close(); });
    lb.addEventListener('keydown', (e) => {
      if (e.key === 'ArrowLeft') show(pos - 1);
      if (e.key === 'ArrowRight') show(pos + 1);
    });
    lb.addEventListener('close', () => { img.removeAttribute('src'); });
  }

  /* ---------- YouTube: load the player only when clicked ---------- */
  $$('[data-yt]').forEach((box) => {
    box.addEventListener('click', () => {
      const iframe = document.createElement('iframe');
      iframe.src = 'https://www.youtube-nocookie.com/embed/' + encodeURIComponent(box.dataset.yt) + '?autoplay=1&rel=0';
      iframe.allow = 'accelerometer; autoplay; encrypted-media; gyroscope; picture-in-picture; fullscreen';
      iframe.allowFullscreen = true;
      iframe.title = 'Video';
      box.replaceChildren(iframe);
    }, { once: true });
  });

  /* ---------- Count-up numbers & reveal on scroll ---------- */
  const counters = $$('[data-count]');
  const revealables = $$('.project-card, .feature, .post-card, .member, .stats__item, .progress-item');
  if ('IntersectionObserver' in window && !reducedMotion) {
    const countIO = new IntersectionObserver((entries) => {
      entries.forEach((entry) => {
        if (!entry.isIntersecting) return;
        const el = entry.target;
        countIO.unobserve(el);
        const m = el.textContent.trim().match(/^([^\d]*)([\d,.]+)(.*)$/);
        if (!m) return;
        const target = parseFloat(m[2].replace(/,/g, ''));
        const start = performance.now();
        const dur = 1400;
        const tick = (now) => {
          const p = Math.min(1, (now - start) / dur);
          const eased = 1 - Math.pow(1 - p, 3);
          el.textContent = m[1] + Math.round(target * eased).toLocaleString('en-US') + m[3];
          if (p < 1) requestAnimationFrame(tick);
        };
        requestAnimationFrame(tick);
      });
    }, { threshold: 0.4 });
    counters.forEach((c) => countIO.observe(c));

    const revealIO = new IntersectionObserver((entries) => {
      entries.forEach((entry) => {
        if (entry.isIntersecting) {
          entry.target.classList.add('is-visible');
          revealIO.unobserve(entry.target);
        }
      });
    }, { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });
    revealables.forEach((el) => {
      if (el.getBoundingClientRect().top > window.innerHeight) {
        el.classList.add('reveal');
        revealIO.observe(el);
      }
    });
  }

  /* ---------- Highlight current section in the project sub-menu ---------- */
  const subLinks = $$('.subnav a');
  if (subLinks.length && 'IntersectionObserver' in window) {
    const map = new Map(subLinks.map((a) => [a.getAttribute('href').slice(1), a]));
    const io = new IntersectionObserver((entries) => {
      entries.forEach((entry) => {
        if (entry.isIntersecting) {
          subLinks.forEach((a) => a.classList.remove('is-active'));
          const link = map.get(entry.target.id);
          if (link) link.classList.add('is-active');
        }
      });
    }, { rootMargin: '-40% 0px -55% 0px' });
    map.forEach((_, id) => { const s = document.getElementById(id); if (s) io.observe(s); });
  }
})();
