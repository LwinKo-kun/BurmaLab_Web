(() => {
  'use strict';

  const STORAGE_KEYS = {
    username: 'burmalab_username',
    grade: 'burmalab_grade',
    completedLabs: 'burmalab_completed',
    readChapters: 'burmalab_read_chapters',
    streak: 'burmalab_streak',
    lastVisit: 'burmalab_last_visit',
    prefs: 'burmalab_prefs',
    legacyFps: 'burmalab_fps',
    legacyVector: 'burmalab_vector',
  };

  const DEFAULT_PREFS = {
    fps_target: '60',
    vector_color: 'indigo',
    telemetry_theme: 'dark',
    show_guides: true,
    reduced_motion: false,
  };

  function safeParseJSON(raw, fallback) {
    try {
      const parsed = JSON.parse(raw);
      return parsed !== null && typeof parsed === 'object' ? parsed : fallback;
    } catch (_) {
      return fallback;
    }
  }

  function getPrefs() {
    const stored = safeParseJSON(localStorage.getItem(STORAGE_KEYS.prefs) || '{}', {});
    return {
      fps_target: ['60', '30'].includes(stored.fps_target || localStorage.getItem(STORAGE_KEYS.legacyFps))
        ? (stored.fps_target || localStorage.getItem(STORAGE_KEYS.legacyFps))
        : DEFAULT_PREFS.fps_target,
      vector_color: ['indigo', 'emerald', 'amber'].includes(stored.vector_color || localStorage.getItem(STORAGE_KEYS.legacyVector))
        ? (stored.vector_color || localStorage.getItem(STORAGE_KEYS.legacyVector))
        : DEFAULT_PREFS.vector_color,
      telemetry_theme: ['dark', 'light'].includes(stored.telemetry_theme)
        ? stored.telemetry_theme
        : DEFAULT_PREFS.telemetry_theme,
      show_guides: typeof stored.show_guides === 'boolean' ? stored.show_guides : DEFAULT_PREFS.show_guides,
      reduced_motion: typeof stored.reduced_motion === 'boolean' ? stored.reduced_motion : DEFAULT_PREFS.reduced_motion,
    };
  }

  function savePrefs(nextPrefs) {
    const clean = {
      fps_target: ['60', '30'].includes(nextPrefs.fps_target) ? nextPrefs.fps_target : '60',
      vector_color: ['indigo', 'emerald', 'amber'].includes(nextPrefs.vector_color) ? nextPrefs.vector_color : 'indigo',
      telemetry_theme: ['dark', 'light'].includes(nextPrefs.telemetry_theme) ? nextPrefs.telemetry_theme : 'dark',
      show_guides: Boolean(nextPrefs.show_guides),
      reduced_motion: Boolean(nextPrefs.reduced_motion),
    };
    localStorage.setItem(STORAGE_KEYS.prefs, JSON.stringify(clean));
    localStorage.setItem(STORAGE_KEYS.legacyFps, clean.fps_target);
    localStorage.setItem(STORAGE_KEYS.legacyVector, clean.vector_color);
    applyVisualPreferences(clean);
    return clean;
  }

  function applyVisualPreferences(prefs) {
    document.body.classList.remove('accent-indigo', 'accent-emerald', 'accent-amber');
    document.body.classList.add(`accent-${prefs.vector_color}`);
    document.body.classList.toggle('reduced-motion', Boolean(prefs.reduced_motion));

    if (prefs.telemetry_theme === 'light') {
      document.querySelectorAll('.bg-\[\#1a1f2e\]').forEach((panel) => {
        panel.classList.remove('bg-[#1a1f2e]', 'text-white');
        panel.classList.add('bg-white', 'text-slate-900', 'border', 'border-slate-200', 'telemetry-light');
      });
    }
  }

  function updateDailyStreak() {
    const today = new Date().toISOString().slice(0, 10);
    const lastVisit = localStorage.getItem(STORAGE_KEYS.lastVisit);
    let streak = parseInt(localStorage.getItem(STORAGE_KEYS.streak) || '0', 10) || 0;

    if (lastVisit !== today) {
      const yesterday = new Date(Date.now() - 86400000).toISOString().slice(0, 10);
      streak = lastVisit === yesterday ? streak + 1 : 1;
      localStorage.setItem(STORAGE_KEYS.streak, String(streak));
      localStorage.setItem(STORAGE_KEYS.lastVisit, today);
    }
    return streak;
  }

  function getStats() {
    const completedLabs = Array.from(new Set(safeParseJSON(localStorage.getItem(STORAGE_KEYS.completedLabs) || '[]', [])));
    const readChapters = Array.from(new Set(safeParseJSON(localStorage.getItem(STORAGE_KEYS.readChapters) || '[]', [])));
    const streak = updateDailyStreak();
    const xp = completedLabs.length * 50 + readChapters.length * 20;
    return {
      username: (localStorage.getItem(STORAGE_KEYS.username) || 'Student').trim() || 'Student',
      grade: localStorage.getItem(STORAGE_KEYS.grade) || 'all',
      completedLabs,
      readChapters,
      streak,
      xp,
    };
  }

  function markLabCompleted(slug) {
    if (!slug) return false;
    const stats = getStats();
    if (!stats.completedLabs.includes(slug)) {
      stats.completedLabs.push(slug);
      localStorage.setItem(STORAGE_KEYS.completedLabs, JSON.stringify(stats.completedLabs));
      refreshHeaderStats();
      return true;
    }
    return false;
  }

  function refreshHeaderStats() {
    const stats = getStats();
    document.querySelectorAll('[data-bl-username]').forEach((el) => {
      el.textContent = stats.username;
    });
    document.querySelectorAll('[data-bl-initial]').forEach((el) => {
      el.textContent = stats.username.charAt(0).toUpperCase();
    });
    document.querySelectorAll('[data-bl-xp]').forEach((el) => {
      el.textContent = `${stats.xp} XP`;
    });
  }

  window.BurmaLabDemo = {
    getPrefs,
    savePrefs,
    getStats,
    markLabCompleted,
    refreshHeaderStats,
    STORAGE_KEYS,
  };

  const prefs = getPrefs();
  applyVisualPreferences(prefs);

  if (prefs.fps_target === '30' && typeof window.requestAnimationFrame === 'function') {
    const origRAF = window.requestAnimationFrame.bind(window);
    let lastTs = 0;
    const minDelta = 1000 / 32;
    window.requestAnimationFrame = (cb) => {
      return origRAF((ts) => {
        if (ts - lastTs >= minDelta) {
          lastTs = ts;
          cb(ts);
        } else {
          window.requestAnimationFrame(cb);
        }
      });
    };
  }

  function mountSharedChrome() {
    const isLabPage = window.location.pathname.includes('/lab/') || document.body.dataset.pageType === 'lab';
    const prefix = isLabPage ? '../' : '';
    const stats = getStats();
    const currentFile = window.location.pathname.split('/').pop() || 'index.html';

    if (isLabPage) {
      const slug = document.body.dataset.labSlug || currentFile.replace(/\.html$/, '');
      const badge = document.body.dataset.labBadge || 'Mechanics';
      const title = document.body.dataset.labTitle || document.title.replace(' - Physics Simulations Lab', '');
      const subtitle = document.body.dataset.labSubtitle || '';
      const isDone = stats.completedLabs.includes(slug);

      const navHost = document.getElementById('app-header');
      if (navHost) {
        navHost.innerHTML = `
          <nav class="w-full bg-white/90 backdrop-blur-md border-b border-slate-200/80 sticky top-0 z-40">
            <div class="max-w-[1140px] mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-3">
              <a href="../index.html" class="flex items-center gap-2 min-w-0">
                <span class="bg-indigo-600 text-white p-1.5 rounded-xl text-xs font-black shadow-sm flex-shrink-0">⚛</span>
                <span class="text-base sm:text-lg font-black bg-gradient-to-r from-indigo-600 to-violet-600 bg-clip-text text-transparent truncate">Physics Simulations Lab</span>
              </a>
              <div class="flex items-center gap-2 sm:gap-3 flex-shrink-0">
                <span class="hidden sm:inline-block bg-indigo-50 text-indigo-600 border border-indigo-100 font-bold text-[10px] px-2.5 py-1 rounded-md uppercase tracking-wide"></span>
                <a href="../settings.html" class="hidden md:inline-flex items-center gap-1.5 bg-slate-100 hover:bg-indigo-50 text-slate-700 hover:text-indigo-600 font-mono font-bold text-xs px-3 py-1.5 rounded-lg transition" data-bl-xp>${stats.xp} XP</a>
                <a href="../lab.html" class="min-h-[40px] inline-flex items-center px-3 py-1.5 rounded-xl bg-indigo-50 hover:bg-indigo-100 text-indigo-600 font-bold text-xs sm:text-sm transition-colors">&larr; All Labs</a>
              </div>
            </div>
          </nav>
        `;
        const badgeSpan = navHost.querySelector('span.hidden');
        if (badgeSpan) badgeSpan.textContent = badge;
      }

      const labHeaderHost = document.getElementById('lab-page-header');
      if (labHeaderHost) {
        labHeaderHost.innerHTML = `
          <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-6">
            <div>
              <span class="inline-block sm:hidden mb-1.5 bg-indigo-50 text-indigo-600 border border-indigo-100 font-bold text-[10px] px-2.5 py-0.5 rounded-md uppercase tracking-wide"></span>
              <h1 class="text-xl sm:text-[24px] font-extrabold text-slate-900 tracking-tight"></h1>
              ${subtitle ? '<p class="text-xs sm:text-sm text-slate-500 mt-1"></p>' : ''}
            </div>
            <button type="button" id="markLabCompleteBtn" ${isDone ? 'disabled' : ''}
              class="self-start sm:self-center min-h-[42px] px-4 py-2 rounded-xl text-xs sm:text-sm font-bold transition-all flex items-center gap-2 shadow-sm ${
                isDone
                  ? 'bg-emerald-100 text-emerald-800 border border-emerald-200 cursor-default'
                  : 'bg-emerald-600 hover:bg-emerald-700 text-white active:scale-95'
              }">
              ${isDone ? '✓ Completed (+50 XP)' : '✓ Mark Lab Completed (+50 XP)'}
            </button>
          </div>
        `;
        const mobBadge = labHeaderHost.querySelector('span');
        if (mobBadge) mobBadge.textContent = badge;
        const h1El = labHeaderHost.querySelector('h1');
        if (h1El) h1El.textContent = title;
        const subEl = labHeaderHost.querySelector('p');
        if (subEl) subEl.textContent = subtitle;

        const btn = document.getElementById('markLabCompleteBtn');
        if (btn && !btn.disabled) {
          btn.addEventListener('click', () => {
            markLabCompleted(slug);
            btn.disabled = true;
            btn.className =
              'self-start sm:self-center min-h-[42px] px-4 py-2 rounded-xl text-xs sm:text-sm font-bold flex items-center gap-2 bg-emerald-100 text-emerald-800 border border-emerald-200 cursor-default';
            btn.textContent = '✓ Completed (+50 XP)';
          });
        }
      }
    } else {
      const links = [
        { href: 'index.html', label: 'Home' },
        { href: 'home.html', label: 'Dashboard' },
        { href: 'lab.html', label: 'Labs' },
        { href: 'theory.html', label: 'Theory' },
        { href: 'about.html', label: 'About' },
      ];

      const desktopLinksHTML = links
        .map((l) => {
          const active = currentFile === l.href;
          return `<a href="${prefix}${l.href}" class="transition hover:text-indigo-600 ${active ? 'text-indigo-600 font-extrabold' : ''}">${l.label}</a>`;
        })
        .join('');

      const mobileLinksHTML = links
        .map((l) => {
          const active = currentFile === l.href;
          return `<a href="${prefix}${l.href}" class="px-3.5 py-3 rounded-xl transition hover:bg-indigo-50 hover:text-indigo-600 ${active ? 'bg-indigo-50 text-indigo-600' : ''}">${l.label}</a>`;
        })
        .join('');

      const headerHost = document.getElementById('app-header');
      if (headerHost) {
        headerHost.innerHTML = `
          <nav class="w-full bg-white/90 backdrop-blur-md border-b border-[#CEB5EF]/40 sticky top-0 z-40">
            <div class="max-w-[1440px] mx-auto px-4 sm:px-6 h-16 sm:h-20 flex items-center justify-between gap-3">
              <a href="${prefix}index.html" class="flex items-center gap-2.5 group min-w-0">
                <span class="bg-indigo-600 text-white p-2 rounded-xl text-sm font-black shadow-md shadow-indigo-200 group-hover:scale-105 transition-transform flex-shrink-0">⚛</span>
                <span class="text-lg sm:text-2xl font-black bg-gradient-to-r from-indigo-600 to-violet-600 bg-clip-text text-transparent truncate">Physics Simulations Lab</span>
              </a>

              <div class="hidden md:flex items-center gap-6 lg:gap-8 font-semibold text-sm text-slate-600">
                ${desktopLinksHTML}
              </div>

              <div class="hidden md:flex items-center gap-3">
                <a href="${prefix}settings.html" class="flex items-center gap-2 bg-indigo-50 border border-indigo-100 hover:border-indigo-300 px-3 py-1.5 rounded-full transition">
                  <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                  <span data-bl-username class="text-xs font-mono font-bold text-indigo-950 max-w-[110px] truncate"></span>
                  <span data-bl-xp class="text-[11px] font-mono font-extrabold text-indigo-600">${stats.xp} XP</span>
                </a>
                <a href="${prefix}settings.html" class="text-sm font-bold ${currentFile === 'settings.html' ? 'text-indigo-600 font-extrabold' : 'text-slate-700 hover:text-indigo-600'} transition">Settings</a>
                <a href="${prefix}lab.html" class="px-4 py-2.5 text-sm font-extrabold text-white bg-indigo-600 rounded-xl hover:bg-indigo-700 transition shadow-lg shadow-indigo-200 active:scale-95">Open Labs</a>
              </div>

              <button type="button" id="mobileMenuBtn" aria-expanded="false" aria-controls="mobileMenu" aria-label="Toggle Menu"
                class="md:hidden min-w-[44px] min-h-[44px] flex items-center justify-center p-2 text-slate-700 hover:text-indigo-600 hover:bg-indigo-50 rounded-xl transition">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M4 6h16M4 12h16M4 18h16"></path>
                </svg>
              </button>
            </div>
          </nav>

          <div id="mobileMenu" class="fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-sm hidden opacity-0 transition-opacity duration-200 md:hidden">
            <div id="mobileDrawer" class="absolute right-0 top-0 bottom-0 w-4/5 max-w-xs bg-white shadow-2xl p-6 flex flex-col justify-between transform translate-x-full transition-transform duration-200 overflow-y-auto">
              <div>
                <div class="flex items-center justify-between mb-6 pb-4 border-b border-slate-100">
                  <span class="text-xl font-black bg-gradient-to-r from-indigo-600 to-violet-600 bg-clip-text text-transparent">Navigation</span>
                  <button type="button" id="mobileMenuClose" aria-label="Close menu" class="min-w-[44px] min-h-[44px] flex items-center justify-center text-slate-500 hover:text-slate-900 rounded-xl hover:bg-slate-100">✕</button>
                </div>

                <div class="mb-6 p-3.5 bg-indigo-50 border border-indigo-100 rounded-2xl flex items-center gap-3">
                  <div data-bl-initial class="w-9 h-9 bg-indigo-600 text-white font-bold rounded-xl flex items-center justify-center text-sm flex-shrink-0">S</div>
                  <div class="min-w-0">
                    <p data-bl-username class="text-sm font-bold text-slate-900 truncate">Student</p>
                    <p data-bl-xp class="text-xs text-indigo-600 font-mono font-bold">${stats.xp} XP</p>
                  </div>
                </div>

                <div class="flex flex-col gap-2 font-bold text-slate-700">
                  ${mobileLinksHTML}
                  <a href="${prefix}settings.html" class="px-3.5 py-3 rounded-xl transition hover:bg-indigo-50 hover:text-indigo-600 ${currentFile === 'settings.html' ? 'bg-indigo-50 text-indigo-600' : ''}">Settings</a>
                </div>
              </div>

              <div class="pt-6 border-t border-slate-100">
                <a href="${prefix}lab.html" class="block w-full py-3.5 text-center text-sm font-extrabold text-white bg-indigo-600 rounded-xl shadow-md hover:bg-indigo-700 transition">Launch Labs &rarr;</a>
              </div>
            </div>
          </div>
        `;

        refreshHeaderStats();

        const btn = document.getElementById('mobileMenuBtn');
        const closeBtn = document.getElementById('mobileMenuClose');
        const menu = document.getElementById('mobileMenu');
        const drawer = document.getElementById('mobileDrawer');

        const openMenu = () => {
          menu.classList.remove('hidden');
          btn.setAttribute('aria-expanded', 'true');
          document.body.style.overflow = 'hidden';
          requestAnimationFrame(() => {
            menu.classList.remove('opacity-0');
            drawer.classList.remove('translate-x-full');
          });
        };

        const closeMenu = () => {
          menu.classList.add('opacity-0');
          drawer.classList.add('translate-x-full');
          btn.setAttribute('aria-expanded', 'false');
          document.body.style.overflow = '';
          setTimeout(() => menu.classList.add('hidden'), 200);
        };

        if (btn) btn.addEventListener('click', () => (menu.classList.contains('hidden') ? openMenu() : closeMenu()));
        if (closeBtn) closeBtn.addEventListener('click', closeMenu);
        if (menu) menu.addEventListener('click', (e) => { if (e.target === menu) closeMenu(); });
        document.addEventListener('keydown', (e) => {
          if (e.key === 'Escape' && menu && !menu.classList.contains('hidden')) closeMenu();
        });
      }
    }

    const footerHost = document.getElementById('app-footer');
    if (footerHost) {
      footerHost.innerHTML = `
        <footer class="w-full px-4 sm:px-6 py-8 border-t border-[#CEB5EF]/40 bg-white/70 backdrop-blur-md text-slate-400 text-xs font-medium mt-12">
          <div class="max-w-[1440px] mx-auto flex flex-col md:flex-row justify-between items-center gap-4">
            <div class="flex items-center gap-2">
              <span class="bg-indigo-600 text-white p-1.5 rounded-lg text-xs font-bold shadow-sm">⚛</span>
              <span class="font-black text-slate-800 text-sm tracking-tight">Physics Simulations Lab</span>
            </div>
            <p class="text-center md:text-left">&copy; 2026 Physics Simulations Lab. Built for Myanmar high school student physics exploration.</p>
            <div class="flex flex-wrap justify-center items-center gap-5 text-slate-500 font-semibold">
              <a href="${prefix}index.html" class="hover:text-indigo-600 transition-colors">Home</a>
              <a href="${prefix}home.html" class="hover:text-indigo-600 transition-colors">Dashboard</a>
              <a href="${prefix}lab.html" class="hover:text-indigo-600 transition-colors">Labs</a>
              <a href="${prefix}theory.html" class="hover:text-indigo-600 transition-colors">Theory</a>
              <a href="${prefix}settings.html" class="hover:text-indigo-600 transition-colors">Settings</a>
            </div>
          </div>
        </footer>
      `;
    }
  }

  function enhanceSimCanvas() {
    const canvas = document.getElementById('simCanvas');
    if (!canvas) return;

    const logicalW = parseInt(canvas.getAttribute('width') || String(canvas.width || 600), 10);
    const logicalH = parseInt(canvas.getAttribute('height') || String(canvas.height || 300), 10);

    canvas.style.width = '100%';
    canvas.style.height = 'auto';
    canvas.style.aspectRatio = `${logicalW} / ${logicalH}`;
    canvas.style.touchAction = 'none';

    const dpr = Math.min(window.devicePixelRatio || 1, 2);
    if (dpr > 1) {
      const ctx = canvas.getContext('2d');
      canvas.width = logicalW * dpr;
      canvas.height = logicalH * dpr;
      if (ctx) {
        ctx.scale(dpr, dpr);
        const origSetTransform = ctx.setTransform.bind(ctx);
        ctx.setTransform = (a, b, c, d, e, f) => {
          if (typeof a === 'object' && a !== null) {
            origSetTransform(a);
          } else {
            origSetTransform(a * dpr, b * dpr, c * dpr, d * dpr, e * dpr, f * dpr);
          }
        };
      }
      Object.defineProperty(canvas, 'width', {
        get: () => logicalW,
        set: (v) => { canvas.setAttribute('width', String(v)); },
        configurable: true,
      });
      Object.defineProperty(canvas, 'height', {
        get: () => logicalH,
        set: (v) => { canvas.setAttribute('height', String(v)); },
        configurable: true,
      });
    }

    const origGetRect = canvas.getBoundingClientRect.bind(canvas);
    canvas.getBoundingClientRect = () => {
      const r = origGetRect();
      if (!r.width || !r.height) return r;
      return {
        left: r.left,
        top: r.top,
        right: r.left + logicalW,
        bottom: r.top + logicalH,
        width: logicalW,
        height: logicalH,
        x: r.x,
        y: r.y,
      };
    };

    const patchEventCoords = (ev) => {
      const r = origGetRect();
      if (!r.width || !r.height || Math.abs(r.width - logicalW) < 1) return;
      const scaleX = logicalW / r.width;
      const scaleY = logicalH / r.height;
      const mapPoint = (pt) => {
        const mappedX = r.left + (pt.clientX - r.left) * scaleX;
        const mappedY = r.top + (pt.clientY - r.top) * scaleY;
        try {
          Object.defineProperty(pt, 'clientX', { get: () => mappedX, configurable: true });
          Object.defineProperty(pt, 'clientY', { get: () => mappedY, configurable: true });
        } catch (_) {}
      };
      if ('clientX' in ev) mapPoint(ev);
      if (ev.touches) Array.from(ev.touches).forEach(mapPoint);
      if (ev.changedTouches) Array.from(ev.changedTouches).forEach(mapPoint);
    };

    ['mousedown', 'mousemove', 'touchstart', 'touchmove'].forEach((evtName) => {
      window.addEventListener(evtName, patchEventCoords, { capture: true, passive: true });
    });
  }

  mountSharedChrome();
  enhanceSimCanvas();
})();
