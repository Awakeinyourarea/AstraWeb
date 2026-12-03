(() => {
  const html = document.documentElement;
  const nav = document.getElementById('mainNav');

  // Single Vivid Blue Dark Mode (no Light Mode)
  html.classList.add('dark');
  if (nav) nav.classList.add('is-dark');

  // Navbar scroll glass effect
  const onScroll = () => {
    if (!nav) return;
    nav.classList.toggle('scrolled', window.scrollY > 24);
  };
  window.addEventListener('scroll', onScroll, { passive: true });
  onScroll();

  // Dropdown menus
  document.querySelectorAll('.has-menu').forEach((menu) => {
    const trigger = menu.querySelector('.menu-trigger');
    if (!trigger) return;
    trigger.addEventListener('click', (e) => {
      e.stopPropagation();
      const willOpen = !menu.classList.contains('open');
      document.querySelectorAll('.has-menu.open').forEach((m) => m.classList.remove('open'));
      if (willOpen) menu.classList.add('open');
    });
  });

  document.addEventListener('click', () => {
    document.querySelectorAll('.has-menu.open').forEach((m) => m.classList.remove('open'));
  });

  // Mobile menu toggle
  const mobBtn = document.getElementById('mobileMenuBtn');
  const mobMenu = document.getElementById('mobileMenu');
  if (mobBtn && mobMenu) {
    mobBtn.addEventListener('click', (e) => {
      e.stopPropagation();
      const open = mobMenu.classList.toggle('open');
      mobBtn.classList.toggle('open', open);
      mobBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
  }

  // Language switcher (TH primary / EN secondary) with Dropdown Menu
  const langWrap = document.getElementById('langMenuWrap');
  const deskLangBtn = document.getElementById('desktopLangBtn');
  const deskLangOpts = document.querySelectorAll('.lang-opt');
  const mobLangBtns = document.querySelectorAll('.mobile-lang');
  function applyLang(lang) {
    const code = lang === 'en' ? 'en' : 'th';
    try { localStorage.setItem('astra_lang', code); } catch (_) {}
    document.documentElement.setAttribute('lang', code);
    mobLangBtns.forEach(b => b.classList.toggle('active', b.dataset.lang === code));
    deskLangOpts.forEach(b => b.classList.toggle('active', b.dataset.lang === code));
    if (deskLangBtn) {
      deskLangBtn.dataset.lang = code;
      const lbl = deskLangBtn.querySelector('.lang-code');
      if (lbl) lbl.textContent = code.toUpperCase();
    }
    if (typeof window.astraApplyLang === 'function') {
      window.astraApplyLang(code);
    }
  }
  try { applyLang(localStorage.getItem('astra_lang') || 'th'); } catch (_) { applyLang('th'); }
  mobLangBtns.forEach(b => b.addEventListener('click', () => applyLang(b.dataset.lang)));
  deskLangOpts.forEach(b => b.addEventListener('click', () => {
    applyLang(b.dataset.lang);
    if (langWrap) langWrap.classList.remove('open');
  }));

  // Live Wallpaper Golden Bokeh & Confetti Particles
  const canvases = document.querySelectorAll('.live-bg-canvas');
  const reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  if (canvases.length && !reducedMotion) {
    canvases.forEach((canvas) => {
      const ctx = canvas.getContext('2d');
      if (!ctx) return;
      let w = 0, h = 0, dpr = Math.min(window.devicePixelRatio || 1, 2);
      function resize() {
        const rect = canvas.getBoundingClientRect();
        w = Math.max(300, Math.floor(rect.width || window.innerWidth));
        h = Math.max(300, Math.floor(rect.height || window.innerHeight));
        canvas.width = w * dpr;
        canvas.height = h * dpr;
        ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
      }
      resize();
      window.addEventListener('resize', resize);

      const particles = Array.from({ length: 38 }, (_, i) => {
        const isConfetti = i % 3 === 0;
        return {
          x: Math.random() * w,
          y: Math.random() * h,
          vx: (Math.random() - 0.5) * 0.28,
          vy: isConfetti ? (0.18 + Math.random() * 0.35) : -(0.15 + Math.random() * 0.32),
          r: isConfetti ? (2.2 + Math.random() * 2.5) : (1.2 + Math.random() * 2.6),
          alpha: 0.25 + Math.random() * 0.55,
          phase: Math.random() * Math.PI * 2,
          confetti: isConfetti,
          rot: Math.random() * Math.PI * 2,
          vrot: (Math.random() - 0.5) * 0.03
        };
      });

      function tick(now) {
        ctx.clearRect(0, 0, w, h);
        const t = now * 0.001;
        for (const p of particles) {
          p.x += p.vx + Math.sin(t + p.phase) * 0.14;
          p.y += p.vy;
          p.rot += p.vrot;
          if (p.y < -12) { p.y = h + 12; p.x = Math.random() * w; }
          if (p.y > h + 12) { p.y = -12; p.x = Math.random() * w; }
          if (p.x < -12) p.x = w + 12;
          if (p.x > w + 12) p.x = -12;

          const pulse = p.alpha * (0.65 + 0.35 * Math.sin(t * 2.1 + p.phase));
          if (p.confetti) {
            ctx.save();
            ctx.translate(p.x, p.y);
            ctx.rotate(p.rot);
            ctx.fillStyle = `rgba(56, 189, 248, ${pulse.toFixed(3)})`;
            ctx.fillRect(-p.r, -p.r * 0.45, p.r * 2, p.r * 0.9);
            ctx.restore();
          } else {
            const g = ctx.createRadialGradient(p.x, p.y, 0, p.x, p.y, p.r * 2.6);
            g.addColorStop(0, `rgba(186, 230, 253, ${pulse.toFixed(3)})`);
            g.addColorStop(1, 'rgba(14, 165, 233, 0)');
            ctx.fillStyle = g;
            ctx.beginPath();
            ctx.arc(p.x, p.y, p.r * 2.6, 0, Math.PI * 2);
            ctx.fill();
          }
        }
        requestAnimationFrame(tick);
      }
      requestAnimationFrame(tick);
    });
  }

  // Reveal on scroll
  const reveals = document.querySelectorAll('.reveal');
  if ('IntersectionObserver' in window && reveals.length) {
    const io = new IntersectionObserver((entries) => {
      entries.forEach((entry) => {
        if (entry.isIntersecting) {
          entry.target.classList.add('in');
          io.unobserve(entry.target);
        }
      });
    }, { threshold: 0.12 });
    reveals.forEach((el) => io.observe(el));
  } else {
    reveals.forEach((el) => el.classList.add('in'));
  }

  // Interactive Server Features Switcher (01..04)
  const fsRoot = document.getElementById('featuresSwitcher');
  if (fsRoot) {
    const systems = JSON.parse(fsRoot.dataset.systems || '[]');
    let idx = 0;

    const tabs = fsRoot.querySelectorAll('.fs-tab');
    const stage = fsRoot.querySelector('.fs-stage');
    const counter = fsRoot.querySelector('[data-fs-counter]');
    const title = fsRoot.querySelector('[data-fs-title]');
    const desc = fsRoot.querySelector('[data-fs-desc]');
    const specs = fsRoot.querySelector('[data-fs-specs]');
    const link = fsRoot.querySelector('[data-fs-link]');
    const img = fsRoot.querySelector('[data-fs-img]');

    const renderSystem = (nextIdx) => {
      if (!systems.length) return;
      idx = (nextIdx + systems.length) % systems.length;
      const sys = systems[idx];

      tabs.forEach((t, i) => t.classList.toggle('active', i === idx));
      if (stage) stage.style.setProperty('--c', sys.color || '#0ea5e9');
      if (counter) counter.textContent = String(idx + 1).padStart(2, '0') + ' / ' + String(systems.length).padStart(2, '0');
      if (title) title.textContent = sys.title;
      if (desc) desc.textContent = sys.desc;
      if (link) link.href = sys.href;
      if (img) {
        img.src = sys.img;
        img.alt = sys.title;
      }
      if (specs) {
        specs.innerHTML = (sys.specs || [])
          .map(([k, v]) => `<div class="fs-spec"><span>${k}</span><b>${v}</b></div>`)
          .join('');
      }
    };

    tabs.forEach((tab, i) => tab.addEventListener('click', () => renderSystem(i)));
    fsRoot.querySelector('[data-fs-prev]')?.addEventListener('click', () => renderSystem(idx - 1));
    fsRoot.querySelector('[data-fs-next]')?.addEventListener('click', () => renderSystem(idx + 1));
  }

  // RO Item Tooltip on hover/focus (Battle Pass & Monster Drops)
  const bpTip = document.getElementById('bpTooltip');
  const bpSlots = document.querySelectorAll('[data-bp-item]');
  if (bpTip && bpSlots.length) {
    const tipImg = document.getElementById('bpTipImg');
    const tipName = document.getElementById('bpTipName');
    const tipDesc = document.getElementById('bpTipDesc');
    const tipDb = document.getElementById('bpTipDb');
    const tipStats = document.getElementById('bpTipStats');

    const positionTip = (slot) => {
      const rect = slot.getBoundingClientRect();
      const tipW = bpTip.offsetWidth || 340;
      const tipH = bpTip.offsetHeight || 220;
      const pad = 12;

      let left = rect.left - tipW - 14;
      if (left < pad) {
        left = rect.right + 14;
      }
      if (left + tipW > window.innerWidth - pad) {
        left = Math.max(pad, window.innerWidth - tipW - pad);
      }

      let top = rect.top + rect.height / 2 - tipH / 2;
      if (top < pad) top = pad;
      if (top + tipH > window.innerHeight - pad) {
        top = Math.max(pad, window.innerHeight - tipH - pad);
      }

      bpTip.style.left = `${Math.round(left)}px`;
      bpTip.style.top = `${Math.round(top)}px`;
    };

    const showTip = (slot) => {
      let data;
      try {
        data = JSON.parse(slot.getAttribute('data-bp-item') || '{}');
      } catch {
        return;
      }
      if (tipImg) {
        tipImg.src = data.img || '';
        tipImg.alt = data.name || '';
      }
      if (tipName) tipName.textContent = data.name || '';
      if (tipDesc) tipDesc.innerHTML = data.desc || '';
      if (tipDb) tipDb.textContent = `Database: ${data.id || ''}`;
      if (tipStats) {
        const lines = [
          `Class: ${data.class || 'Usable'}`,
          `Defense: ${data.defense ?? '0'}`,
          `Weight: ${data.weight ?? '0'}`,
          `Requires Level: ${data.reqLevel ?? '0'}`,
        ];
        tipStats.innerHTML = lines.join('<br>');
      }
      bpTip.classList.add('show');
      bpTip.setAttribute('aria-hidden', 'false');
      positionTip(slot);
    };

    const hideTip = () => {
      bpTip.classList.remove('show');
      bpTip.setAttribute('aria-hidden', 'true');
    };

    bpSlots.forEach((slot) => {
      slot.addEventListener('mouseenter', () => showTip(slot));
      slot.addEventListener('mouseleave', hideTip);
      slot.addEventListener('focus', () => showTip(slot));
      slot.addEventListener('blur', hideTip);
    });
    window.addEventListener('scroll', hideTip, { passive: true });
  }

  // Copy helper (WhoSell /navi)
  window.copyText = (text) => {
    navigator.clipboard?.writeText(text).then(() => {
      const toast = document.getElementById('copyToast');
      if (!toast) return;
      toast.textContent = 'Copied: ' + text;
      toast.classList.add('show');
      setTimeout(() => toast.classList.remove('show'), 2200);
    });
  };
})();
