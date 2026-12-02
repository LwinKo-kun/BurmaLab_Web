(() => {
  'use strict';

  const cfg = window.BURMALAB_CONFIG || { csrfToken: '', loggedIn: false, prefs: {} };
  const prefs = cfg.prefs || {};

  // 1. Apply user preferences (Telemetry theme, FPS target, Accent)
  if (prefs.telemetry_theme === 'light') {
    document.querySelectorAll('.bg-\[\#1a1f2e\]').forEach((panel) => {
      panel.classList.remove('bg-[#1a1f2e]', 'text-white');
      panel.classList.add('bg-white', 'text-slate-900', 'border', 'border-slate-200', 'telemetry-light');
    });
  }

  // Optional 30 FPS battery saver throttle for requestAnimationFrame loops
  if (prefs.fps_target === '30' && typeof window.requestAnimationFrame === 'function') {
    const origRAF = window.requestAnimationFrame.bind(window);
    let lastFrameTime = 0;
    const minInterval = 1000 / 32;
    window.requestAnimationFrame = (cb) => {
      return origRAF((ts) => {
        if (ts - lastFrameTime >= minInterval) {
          lastFrameTime = ts;
          cb(ts);
        } else {
          window.requestAnimationFrame(cb);
        }
      });
    };
  }

  // 2. Responsive HiDPI & Mobile Touch Coordinate Mapping for #simCanvas
  const canvas = document.getElementById('simCanvas');
  if (canvas) {
    const logicalW = parseInt(canvas.getAttribute('width') || String(canvas.width || 600), 10);
    const logicalH = parseInt(canvas.getAttribute('height') || String(canvas.height || 300), 10);

    // Ensure responsive fluid sizing on all mobile viewports without clipping logical coordinates
    canvas.style.width = '100%';
    canvas.style.height = 'auto';
    canvas.style.aspectRatio = `${logicalW} / ${logicalH}`;
    canvas.style.display = 'block';
    canvas.style.touchAction = 'none';

    // Crisp Retina backing store while keeping logical coordinate API identical for all 16 scripts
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
      // Expose logical width/height getters if scripts read canvas.width / canvas.height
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

    // Normalize mouse/touch clientX/clientY to logical canvas coordinates on scaled mobile screens
    const origGetRect = canvas.getBoundingClientRect.bind(canvas);
    canvas.getBoundingClientRect = () => {
      const r = origGetRect();
      if (!r.width || !r.height) return r;
      // Return a proxy rect whose width/height match logicalW/logicalH so (clientX - rect.left) scales accurately!
      const scaleX = logicalW / r.width;
      const scaleY = logicalH / r.height;
      return {
        left: r.left,
        top: r.top,
        right: r.left + logicalW,
        bottom: r.top + logicalH,
        width: logicalW,
        height: logicalH,
        x: r.x,
        y: r.y,
        _scaleX: scaleX,
        _scaleY: scaleY,
      };
    };

    // Scale pointer/touch coordinates cleanly when a script computes (e.clientX - rect.left)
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

  // 3. Wire "Mark Lab Completed (+50 XP)" button
  const completeBtn = document.getElementById('markLabCompleteBtn');
  if (completeBtn && !completeBtn.disabled) {
    completeBtn.addEventListener('click', async () => {
      const slug = completeBtn.dataset.slug || '';
      if (!slug) return;
      completeBtn.disabled = true;
      completeBtn.textContent = 'Saving...';

      try {
        const res = await fetch('/api/progress', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'X-CSRF-Token': cfg.csrfToken || '',
          },
          body: JSON.stringify({
            item_type: 'lab',
            item_identifier: slug,
          }),
        });
        if (!res.ok) throw new Error(`HTTP ${res.status}`);
        const data = await res.json();
        if (data.success) {
          completeBtn.className =
            'self-start sm:self-center min-h-[42px] px-4 py-2 rounded-xl text-xs sm:text-sm font-bold flex items-center gap-2 bg-emerald-100 text-emerald-800 border border-emerald-200 cursor-default';
          completeBtn.textContent = '✓ Completed (+50 XP)';
        } else {
          throw new Error(data.message || 'Save failed');
        }
      } catch (err) {
        console.error('Lab completion error:', err);
        completeBtn.disabled = false;
        completeBtn.textContent = 'Retry Save (+50 XP)';
      }
    });
  }
})();
