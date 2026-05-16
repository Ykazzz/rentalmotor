<?php
declare(strict_types=1);
?></div>
</main>
<?php if (!empty($GLOBALS['__pegi_layout_has_shell'])): ?>
    </div>
</div>
<?php endif; ?>

<script>
(() => {
  // Global Rupiah Formatter
  function normalizeRupiahInput(value) {
    const s = String(value ?? '').trim();
    return s;
  }

  function formatRupiah(value) {
    if (!value) return '';
    const normalized = normalizeRupiahInput(value);
    const clean = String(normalized).replace(/\D/g, '');
    if (!clean) return '';
    return new Intl.NumberFormat('id-ID').format(clean);
  }

  function unformatRupiah(value) {
    const normalized = normalizeRupiahInput(value);
    return String(normalized).replace(/\D/g, '');
  }

  function applyRupiahFormatting(input) {
    if (!input || input.dataset.rupiahApplied) return;
    input.dataset.rupiahApplied = 'true';

    // Change type to text to allow dots
    if (input.type === 'number') {
        input.type = 'text';
        input.inputMode = 'numeric';
    }

    const update = () => {
      const start = input.selectionStart;
      const oldLen = input.value.length;
      const formatted = formatRupiah(input.value);
      input.value = formatted;
      const newLen = input.value.length;
      
      // Try to maintain cursor position
      if (typeof start === 'number' && input === document.activeElement) {
        const pos = start + (newLen - oldLen);
        input.setSelectionRange(pos, pos);
      }
    };

    input.addEventListener('input', update);
    
    // Initial format if has value
    if (input.value) update();

    // Clean value before form submit
    const form = input.closest('form');
    if (form) {
      form.addEventListener('submit', () => {
        input.value = unformatRupiah(input.value);
      });
    }
  }

  const observer = new MutationObserver((mutations) => {
    for (const m of mutations) {
      for (const node of m.addedNodes) {
        if (node instanceof HTMLElement) {
          if (node.classList.contains('js-rupiah')) applyRupiahFormatting(node);
          const children = node.querySelectorAll('.js-rupiah');
          for (const child of children) applyRupiahFormatting(child);
        }
      }
    }
  });

  observer.observe(document.body, { childList: true, subtree: true });
  
  const existing = document.querySelectorAll('.js-rupiah');
  for (const el of existing) applyRupiahFormatting(el);
})();
</script>

<script>
(() => {
  document.addEventListener('submit', (e) => {
    const form = e.target;
    if (!(form instanceof HTMLFormElement)) return;
    const rawAction = form.getAttribute('action') || window.location.href;
    const actionUrl = new URL(rawAction, window.location.href);
    const path = actionUrl.pathname || window.location.pathname;
    sessionStorage.setItem('pegi:scrollY:' + path, String(window.scrollY || 0));
  }, true);
})();
</script>

<script>
(() => {
  const EXCLUDED_PATHS = new Set([
    '/pegi/login.php',
    '/pegi/register.php',
    '/pegi/logout.php',
  ]);

  let inFlight = false;

  const sameOrigin = (url) => {
    try {
      return new URL(url, window.location.href).origin === window.location.origin;
    } catch {
      return false;
    }
  };

  const isExcluded = (url) => {
    try {
      const u = new URL(url, window.location.href);
      return EXCLUDED_PATHS.has(u.pathname);
    } catch {
      return true;
    }
  };

  const saveReturnFor = (url) => {
    try {
      const u = new URL(url, window.location.href);
      if (u.origin !== window.location.origin) return;
      const key = 'pegi:return:' + (u.pathname || '/');
      sessionStorage.setItem(key, window.location.href);
    } catch {
    }
  };

  const STACK_KEY = 'pegi:navStack';
  const loadStack = () => {
    try {
      const raw = (sessionStorage.getItem(STACK_KEY) || '').trim();
      if (!raw) return [];
      const parsed = JSON.parse(raw);
      return Array.isArray(parsed) ? parsed.filter((v) => typeof v === 'string') : [];
    } catch {
      return [];
    }
  };
  const saveStack = (stack) => {
    try {
      sessionStorage.setItem(STACK_KEY, JSON.stringify(stack.slice(-50)));
    } catch {
    }
  };
  const pushStack = (url) => {
    try {
      const u = new URL(url, window.location.href);
      if (u.origin !== window.location.origin) return;
      const cur = window.location.href;
      if (u.href === cur) return;
      const stack = loadStack();
      const last = stack.length ? stack[stack.length - 1] : '';
      if (last === cur) return;
      stack.push(cur);
      saveStack(stack);
    } catch {
    }
  };

  const navIsActiveHref = (href, currentUrl) => {
    try {
      const hrefUrl = new URL(href, window.location.href);
      const current = new URL(currentUrl, window.location.href);
      if (hrefUrl.pathname !== current.pathname) return false;
      const hrefParams = hrefUrl.searchParams;
      const curParams = current.searchParams;
      if ([...hrefParams.keys()].length === 0) {
        if (curParams.has('view')) return false;
        return true;
      }
      for (const [k, v] of hrefParams.entries()) {
        if (!curParams.has(k)) return false;
        if (String(curParams.get(k) ?? '') !== String(v ?? '')) return false;
      }
      return true;
    } catch {
      return false;
    }
  };

  const updateNavActive = (url) => {
    const links = Array.from(document.querySelectorAll('.sidebar .nav-link, .offcanvas .nav-link'));
    for (const a of links) {
      if (!(a instanceof HTMLAnchorElement)) continue;
      const href = (a.getAttribute('href') || '').trim();
      if (!href) continue;
      a.classList.toggle('active', navIsActiveHref(href, url));
    }
  };

  const runScripts = (root) => {
    const scripts = Array.from(root.querySelectorAll('script'));
    for (const s of scripts) {
      const ns = document.createElement('script');
      for (const attr of s.attributes) {
        ns.setAttribute(attr.name, attr.value);
      }
      ns.text = s.text || '';
      s.replaceWith(ns);
    }
  };

  const applyHtml = (html, url) => {
    const parser = new DOMParser();
    const doc = parser.parseFromString(html, 'text/html');
    const newMain = doc.querySelector('main');
    const curMain = document.querySelector('main');
    if (!newMain || !curMain) {
      window.location.href = url;
      return;
    }
    const curHasShell = !!document.querySelector('.app-shell');
    const newHasShell = !!doc.querySelector('.app-shell');
    if (curHasShell !== newHasShell) {
      window.location.href = url;
      return;
    }
    document.body.className = doc.body.className;
    curMain.innerHTML = newMain.innerHTML;
    runScripts(curMain);
    updateNavActive(url);
  };

  const ajaxLoad = async (url, options, pushState, restoreY) => {
    if (!sameOrigin(url) || isExcluded(url)) {
      window.location.href = url;
      return;
    }
    if (inFlight) return;
    inFlight = true;
    const y = typeof restoreY === 'number' ? restoreY : (window.scrollY || 0);
    try {
      const res = await fetch(url, {
        ...options,
        headers: {
          ...(options && options.headers ? options.headers : {}),
          'X-Requested-With': 'XMLHttpRequest',
          'Accept': 'text/html, */*;q=0.8',
        },
        redirect: 'follow',
      });
      const ct = (res.headers.get('content-type') || '').toLowerCase();
      if (!ct.includes('text/html')) {
        window.location.href = res.url || url;
        return;
      }
      const text = await res.text();
      const finalUrl = res.url || url;
      if (pushState) {
        try {
          const next = new URL(finalUrl, window.location.href);
          const cur = new URL(window.location.href);
          const method = String((options && options.method) ? options.method : 'GET').toUpperCase();
          if (!(method !== 'GET' && next.pathname === cur.pathname)) {
            saveReturnFor(finalUrl);
          }
        } catch {
          saveReturnFor(finalUrl);
        }
      }
      if (pushState) {
        window.history.pushState({}, '', finalUrl);
      } else {
        window.history.replaceState({}, '', finalUrl);
      }
      applyHtml(text, finalUrl);
      window.scrollTo(0, y);
    } catch {
      window.location.href = url;
    } finally {
      inFlight = false;
    }
  };

  const isNavLink = (a) => {
    if (!(a instanceof Element)) return false;
    if (a.classList.contains('nav-link')) return true;
    if (a.closest('.sidebar')) return true;
    if (a.closest('.offcanvas')) return true;
    return false;
  };

  const hideOffcanvas = (el) => {
    const off = (el instanceof Element) ? el.closest('.offcanvas') : null;
    if (!(off instanceof HTMLElement)) return;
    try {
      const bs = window.bootstrap;
      if (bs && bs.Offcanvas) {
        const inst = bs.Offcanvas.getInstance(off) || new bs.Offcanvas(off);
        inst.hide();
        return;
      }
    } catch {
    }

    off.classList.remove('show');
    off.setAttribute('aria-hidden', 'true');
    const backdrops = Array.from(document.querySelectorAll('.offcanvas-backdrop'));
    for (const b of backdrops) b.remove();
    document.body.classList.remove('offcanvas-open', 'modal-open');
    document.body.style.overflow = '';
    document.body.style.paddingRight = '';
  };

  document.addEventListener('click', (e) => {
    if (e.defaultPrevented) return;
    if (e.button !== 0) return;
    if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
    const a = (e.target instanceof Element) ? e.target.closest('a[href]') : null;
    if (!(a instanceof HTMLAnchorElement)) return;
    if (a.classList.contains('js-back')) return;
    const href = (a.getAttribute('href') || '').trim();
    if (!href || href === '#' || href.startsWith('javascript:')) return;
    if ((a.getAttribute('target') || '').toLowerCase() === '_blank') return;
    if (a.hasAttribute('download')) return;
    if (!sameOrigin(href) || isExcluded(href)) return;
    pushStack(href);
    saveReturnFor(href);
    e.preventDefault();
    const keepY = !isNavLink(a);
    if (isNavLink(a)) {
      updateNavActive(href);
      hideOffcanvas(a);
    }
    ajaxLoad(href, { method: 'GET' }, true, keepY ? (window.scrollY || 0) : 0);
  }, true);

  document.addEventListener('submit', (e) => {
    const form = e.target;
    if (!(form instanceof HTMLFormElement)) return;
    if (e.defaultPrevented) return;
    const method = (form.getAttribute('method') || 'get').toLowerCase();
    const rawAction = (form.getAttribute('action') || window.location.href).trim();
    const actionUrl = new URL(rawAction || window.location.href, window.location.href);
    const url = actionUrl.href;
    if (!sameOrigin(url) || isExcluded(url)) return;
    if ((form.getAttribute('target') || '').toLowerCase() === '_blank') return;
    if (form.hasAttribute('data-no-ajax')) return;
    e.preventDefault();
    const y = window.scrollY || 0;
    if (method === 'get') {
      const params = new URLSearchParams(actionUrl.search);
      const fd = new FormData(form);
      for (const [k, v] of fd.entries()) {
        params.set(k, String(v));
      }
      const next = actionUrl.pathname + (params.toString() ? ('?' + params.toString()) : '');
      pushStack(next);
      ajaxLoad(next, { method: 'GET' }, true, y);
      return;
    }
    const fd = new FormData(form);
    pushStack(url);
    ajaxLoad(url, { method: 'POST', body: fd }, true, y);
  }, true);

  window.addEventListener('popstate', () => {
    ajaxLoad(window.location.href, { method: 'GET' }, false, window.scrollY || 0);
  });
})();
</script>

<script>
(() => {
  const getFallback = (el) => {
    if (el instanceof HTMLAnchorElement) {
      return (el.getAttribute('href') || '').trim();
    }
    return (el.getAttribute('data-back-fallback') || '').trim();
  };

  const STACK_KEY = 'pegi:navStack';
  const loadStack = () => {
    try {
      const raw = (sessionStorage.getItem(STACK_KEY) || '').trim();
      if (!raw) return [];
      const parsed = JSON.parse(raw);
      return Array.isArray(parsed) ? parsed.filter((v) => typeof v === 'string') : [];
    } catch {
      return [];
    }
  };
  const saveStack = (stack) => {
    try {
      sessionStorage.setItem(STACK_KEY, JSON.stringify(stack.slice(-50)));
    } catch {
    }
  };
  const popStackDifferent = () => {
    const cur = window.location.href;
    const stack = loadStack();
    while (stack.length) {
      const v = String(stack.pop() || '').trim();
      if (!v) continue;
      if (v === cur) continue;
      try {
        const u = new URL(v, window.location.href);
        if (u.origin !== window.location.origin) continue;
        saveStack(stack);
        return u.href;
      } catch {
        continue;
      }
    }
    saveStack(stack);
    return '';
  };

  const canGoBack = () => {
    if (window.history.length <= 1) return false;
    const ref = (document.referrer || '').trim();
    if (!ref) return false;
    try {
      return new URL(ref, window.location.href).origin === window.location.origin;
    } catch {
      return false;
    }
  };

  const isLikelyPostRedirect = () => {
    const ref = (document.referrer || '').trim();
    if (!ref) return false;
    try {
      const refUrl = new URL(ref, window.location.href);
      if (refUrl.origin !== window.location.origin) return false;
      return refUrl.pathname === window.location.pathname && refUrl.search === window.location.search;
    } catch {
      return false;
    }
  };

  const getStoredReturn = () => {
    try {
      const key = 'pegi:return:' + (window.location.pathname || '/');
      const v = (sessionStorage.getItem(key) || '').trim();
      if (!v) return '';
      const u = new URL(v, window.location.href);
      if (u.origin !== window.location.origin) return '';
      if (u.href === window.location.href) return '';
      return u.href;
    } catch {
      return '';
    }
  };

  document.addEventListener('click', (e) => {
    const target = (e.target instanceof Element) ? e.target.closest('.js-back') : null;
    if (!(target instanceof HTMLElement)) return;
    if (e.defaultPrevented) return;
    if (e.button !== 0) return;
    if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;

    e.preventDefault();
    try {
      const cur = new URL(window.location.href);
      const ret = (cur.searchParams.get('return') || '').trim();
      if (ret && ret.startsWith('/pegi/')) {
        window.location.href = new URL(ret, window.location.origin).href;
        return;
      }
    } catch {
    }
    const stacked = popStackDifferent();
    if (stacked) {
      window.location.href = stacked;
      return;
    }
    const stored = getStoredReturn();
    if (stored) {
      window.location.href = stored;
      return;
    }
    if (canGoBack()) {
      if (isLikelyPostRedirect() && window.history.length > 2) {
        window.history.go(-2);
      } else {
        window.history.back();
      }
      return;
    }

    let fb = getFallback(target);
    if (!fb || fb === '#') {
      const p = window.location.pathname || '';
      if (p.startsWith('/pegi/admin/')) {
        fb = '/pegi/admin/dashboard.php';
      } else if (p.startsWith('/pegi/user/')) {
        fb = '/pegi/user/dashboard.php';
      } else {
        fb = '/pegi/index.php';
      }
    }
    window.location.href = fb;
  }, true);
})();
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</body>
</html>
