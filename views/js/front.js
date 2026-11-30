/**
 * Josra Ficha de producto
 * @author Josra
 */
(function () {
  'use strict';

  var cfg = window.josraficha || {};
  var txt = cfg.txt || {};
  var state = { rates: [], months: 0, req: 0, minCuota: null, userTab: false, apzFail: false, apzTimer: null };

  function $(sel, ctx) { return (ctx || document).querySelector(sel); }
  function $$(sel, ctx) { return Array.prototype.slice.call((ctx || document).querySelectorAll(sel)); }

  function money(v) {
    var n = Number(v || 0);
    var iso = (window.prestashop && prestashop.currency && prestashop.currency.iso_code) || 'EUR';
    var locale = (window.prestashop && prestashop.language && prestashop.language.locale) || 'es-ES';
    if (iso === 'EUR' && /^es|^ca|^gl|^eu/i.test(locale)) {
      // como PrestaShop: 2.403,00 € (Intl en español no pone el punto en cifras de 4)
      var parts = Math.abs(n).toFixed(2).split('.');
      return (n < 0 ? '-' : '') + parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, '.') + ',' + parts[1] + '\u00a0€';
    }
    try {
      return new Intl.NumberFormat(locale, { style: 'currency', currency: iso }).format(n);
    } catch (e) {
      return n.toFixed(2).replace('.', ',') + ' €';
    }
  }
  function pct(v) { return String(Number(v || 0).toFixed(2)).replace('.', ',').replace(/,00$/, '') + '%'; }

  /* ---------------- precio actual (para la barra y el menú) ---------------- */

  function currentPriceText() {
    var el = $('.product-prices .current-price-value') || $('.product-prices .current-price') || $('.current-price-value');
    return el ? el.textContent.replace(/\s+/g, ' ').trim() : '';
  }
  function paintPrices() {
    var p = currentPriceText();
    $$('[data-jf-price]').forEach(function (el) { el.textContent = p; });
    var m = state.minCuota !== null ? (txt.from || 'o desde %s/mes').replace('%s', money(state.minCuota)) : '';
    $$('[data-jf-month]').forEach(function (el) { el.textContent = m; });
    $$('.jf-from').forEach(function (el) {
      if (!cfg.from || state.minCuota === null) { el.hidden = true; return; }
      el.innerHTML = '';
      var s = document.createElement('span');
      var parts = (txt.from || 'o desde %s/mes').split('%s');
      s.appendChild(document.createTextNode(parts[0]));
      var b = document.createElement('b'); b.textContent = money(state.minCuota); s.appendChild(b);
      s.appendChild(document.createTextNode(parts[1] || ''));
      el.appendChild(s);
      var a = document.createElement('a'); a.href = '#'; a.className = 'jf-from__calc'; a.textContent = txt.calc || 'calcular';
      a.addEventListener('click', function (e) {
        e.preventDefault();
        var fin = $('[data-jf-fin]'); if (fin) { fin.scrollIntoView({ behavior: 'smooth', block: 'center' }); }
      });
      el.appendChild(document.createTextNode(' · ')); el.appendChild(a);
      el.hidden = false;
    });
  }

  /* ---------------- comprar desde la barra / el menú ---------------- */

  function realButton() { return $('.product-add-to-cart [data-button-action="add-to-cart"]') || $('[data-button-action="add-to-cart"]'); }
  document.addEventListener('click', function (e) {
    var t = e.target.closest ? e.target.closest('[data-jf-buy]') : null;
    if (!t) { return; }
    e.preventDefault();
    var b = realButton();
    if (b && !b.disabled) { b.click(); return; }
    var v = $('.product-variants') || b;
    if (v) { v.scrollIntoView({ behavior: 'smooth', block: 'center' }); }
  });

  /* ---------------- tarjetas de variantes: marcar al momento ---------------- */

  document.addEventListener('change', function (e) {
    var input = e.target;
    if (!input.classList || !input.classList.contains('jf-opt__input')) { return; }
    $$('input[name="' + input.name + '"]').forEach(function (i) {
      var l = i.closest('.jf-opt'); if (l) { l.classList.toggle('is-selected', i.checked); }
    });
    var card = $('.jf-variant') && $('.jf-variant').closest('.product-variants');
    if (card) { card.classList.add('jf-loading'); }
  }, true);

  /* ---------------- simulador ---------------- */

  function fin() { return $('[data-jf-fin]'); }

  function showTab(name) {
    var f = fin(); if (!f) { return; }
    $$('[data-jf-tab]', f).forEach(function (t) {
      var on = t.getAttribute('data-jf-tab') === name;
      t.classList.toggle('is-active', on);
      t.setAttribute('aria-selected', on ? 'true' : 'false');
    });
    $$('[data-jf-pane]', f).forEach(function (p) { p.hidden = p.getAttribute('data-jf-pane') !== name; });
  }

  function refreshTabs() {
    var f = fin(); if (!f) { return; }
    var tabs = $$('[data-jf-tab]', f).filter(function (t) { return !t.hidden; });
    f.hidden = tabs.length === 0;
    // el simulador original de CaixaBank solo se oculta cuando las tarifas propias han llegado
    document.documentElement.classList.toggle('jf-has-ccf', state.rates.length > 0 && !!$('[data-jf-tab="ccf"]:not([hidden])', f));
    $('.jf-fin__tabs', f).classList.toggle('is-single', tabs.length === 1);
    // la primera pestaña disponible (CaixaBank antes que Aplazame) salvo que el cliente haya elegido
    var active = $('[data-jf-tab].is-active:not([hidden])', f);
    if (tabs.length && (!active || !state.userTab)) { showTab(tabs[0].getAttribute('data-jf-tab')); }
  }

  function setR(key, val) {
    var f = fin(); if (!f) { return; }
    $$('[data-jf-r="' + key + '"]', f).forEach(function (el) { el.textContent = val; });
  }
  function wrap(key, show) {
    var f = fin(); if (!f) { return; }
    $$('[data-jf-wrap="' + key + '"]', f).forEach(function (el) { el.hidden = !show; });
  }

  function paintRate() {
    var r = null;
    state.rates.forEach(function (x) { if (x.months === state.months) { r = x; } });
    if (!r) { return; }
    $$('[data-jf-month-btn]', fin()).forEach(function (b) { b.classList.toggle('is-active', Number(b.getAttribute('data-jf-month-btn')) === r.months); });
    setR('cuota', money(r.cuota));
    setR('enmeses', (state.rates.length < 2 ? r.months + ' ' + (txt.months || 'meses') : ''));
    setR('primera', money(r.primera));
    wrap('primera', Math.abs(r.primera - r.cuota) >= 0.01);
    setR('tintae', pct(r.tin) + ' / ' + pct(r.tae));
    setR('total', money(r.total));
    setR('plazos', String(r.months));
    setR('ultima', money(r.ultima));
    wrap('ultima', Math.abs(r.ultima - r.cuota) >= 0.01);
    setR('coste', money(r.coste));
    setR('apertura', pct(r.aperturaPor) + ' - ' + money(r.aperturaVal));
    wrap('apertura', r.aperturaVal > 0);
    setR('legal', (r.legal ? r.legal + ' ' : '') + 'Sistema de amortización francés.' + (r.validUntil ? ' Oferta válida hasta ' + r.validUntil + '.' : ''));
  }

  function paintMonths() {
    var f = fin(); if (!f) { return; }
    var box = $('[data-jf-months]', f); if (!box) { return; }
    box.innerHTML = '';
    state.rates.forEach(function (r) {
      var b = document.createElement('button');
      b.type = 'button'; b.className = 'jf-fin__month'; b.setAttribute('data-jf-month-btn', r.months);
      b.innerHTML = '<span></span><small></small>';
      b.firstChild.textContent = r.months;
      b.lastChild.textContent = txt.months || 'meses';
      b.addEventListener('click', function () { state.months = r.months; paintRate(); });
      box.appendChild(b);
    });
    box.style.setProperty('--jf-cols', String(Math.min(6, Math.max(1, state.rates.length))));
    // con un solo plazo no hace falta elegir: se dice en la cuota
    box.hidden = state.rates.length < 2;
  }

  function chooseMonths() {
    var want = Number(cfg.months) || 12;
    if (state.rates.some(function (r) { return r.months === state.months; })) { return; }
    var best = null;
    state.rates.forEach(function (r) { if (best === null || Math.abs(r.months - want) < Math.abs(best - want)) { best = r.months; } });
    state.months = best || 0;
  }

  // si no llegan nuestras tarifas, el simulador del módulo de CaixaBank (#cpc_product) se mete en su pestaña
  function useCcfOriginal(use) {
    var f = fin(); if (!f) { return false; }
    var holder = $('[data-jf-ccf-original]', f);
    var own = $('[data-jf-ccf-own]', f);
    if (!holder) { return false; }
    if (use) {
      var outside = $$('#cpc_product').filter(function (w) { return !holder.contains(w); });
      if (outside.length) {
        // tras cambiar de combinación PrestaShop vuelve a pintar el bloque: se queda el más nuevo
        holder.innerHTML = '';
        holder.appendChild(outside[outside.length - 1]);
        outside.slice(0, -1).forEach(function (w) { w.parentNode && w.parentNode.removeChild(w); });
      }
    }
    var has = use && !!holder.firstElementChild;
    holder.hidden = !has;
    if (own) { own.hidden = has; }
    return has;
  }

  function loadRates(idAttr, retry) {
    var f = fin();
    var tab = f ? $('[data-jf-tab="ccf"]', f) : null;
    if (!f || !tab || !cfg.ratesUrl) { return; }
    if (typeof idAttr !== 'undefined' && idAttr !== null) { f.setAttribute('data-attribute', idAttr); }
    var qtyEl = $('#quantity_wanted');
    var qty = qtyEl ? Math.max(1, parseInt(qtyEl.value, 10) || 1) : 1;
    var url = cfg.ratesUrl + (cfg.ratesUrl.indexOf('?') === -1 ? '?' : '&')
      + 'id_product=' + encodeURIComponent(f.getAttribute('data-product'))
      + '&id_product_attribute=' + encodeURIComponent(f.getAttribute('data-attribute') || 0)
      + '&qty=' + qty;
    var req = ++state.req;
    fetch(url, { credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
      .then(function (r) { return r.ok ? r.json() : { rates: [] }; })
      .catch(function () { return { rates: [] }; })
      .then(function (data) {
        if (req !== state.req) { return; }
        state.rates = (data && data.rates) || [];
        state.minCuota = null;
        state.rates.forEach(function (r) { if (r.cuota > 0 && (state.minCuota === null || r.cuota < state.minCuota)) { state.minCuota = r.cuota; } });
        if (!state.rates.length && !retry) {
          // fallo puntual de CaixaBank: se reintenta una vez antes de rendirse
          setTimeout(function () { if (req === state.req) { loadRates(null, true); } }, 2500);
        }
        if (state.rates.length) {
          useCcfOriginal(false);
          tab.hidden = false;
          chooseMonths(); paintMonths(); paintRate();
        } else {
          tab.hidden = !useCcfOriginal(true);
        }
        refreshTabs(); paintPrices();
      });
  }

  // Aplazame: su módulo pinta el widget en la información adicional; se trae a su pestaña
  function adoptAplazame() {
    var f = fin(); if (!f) { return false; }
    var holder = $('[data-jf-aplazame]', f);
    var tab = $('[data-jf-tab="aplazame"]', f);
    if (!holder || !tab) { return false; }
    var outside = $$('[data-aplazame-widget-instalments]').filter(function (w) { return !holder.contains(w); });
    if (outside.length) {
      holder.innerHTML = '';
      holder.appendChild(outside[0]);
      outside.slice(1).forEach(function (w) { w.parentNode && w.parentNode.removeChild(w); });
    }
    var has = !!$('[data-aplazame-widget-instalments]', holder);
    tab.hidden = !has || state.apzFail;
    refreshTabs();
    if (has) { watchAplazame(); }
    return has;
  }

  // si el servidor de Aplazame no responde, su widget se queda en "cargando..." para siempre: se oculta la pestaña
  function aplazameLoaded(holder) {
    if ($('iframe', holder)) { return true; }
    var text = (holder.textContent || '').replace(/\s+/g, ' ').trim();
    return text !== '' && !/cargando|loading/i.test(text);
  }
  function watchAplazame() {
    if (state.apzTimer) { return; }
    state.apzTimer = setTimeout(function () {
      state.apzTimer = null;
      var f = fin(); if (!f) { return; }
      var holder = $('[data-jf-aplazame]', f);
      var tab = $('[data-jf-tab="aplazame"]', f);
      if (!holder || !tab) { return; }
      state.apzFail = !aplazameLoaded(holder);
      tab.hidden = state.apzFail;
      if (state.apzFail && tab.classList.contains('is-active')) { state.userTab = false; }
      refreshTabs();
    }, 8000);
  }

  // PayPal "Paga en 3 plazos": su mensaje se trae a su pestaña y se muestran los 3 pagos en grande
  function adoptPaypal() {
    var f = fin(); if (!f) { return false; }
    var holder = $('[data-jf-paypal]', f);
    var tab = $('[data-jf-tab="paypal"]', f);
    if (!holder || !tab) { return false; }
    var outside = $$('.josrapaypal-paylater-msg, [data-pp-message]').filter(function (w) { return !holder.contains(w) && !w.closest('.jf-fin'); });
    if (outside.length) {
      holder.innerHTML = '';
      holder.appendChild(outside[0]);
      outside.slice(1).forEach(function (w) { w.parentNode && w.parentNode.removeChild(w); });
    }
    var msg = $('[data-pp-message], .josrapaypal-paylater-msg', holder);
    var amount = msg ? parseFloat(msg.getAttribute('data-pp-amount')) : 0;
    var has = !!msg && amount > 0;
    if (has) {
      var pane = $('[data-jf-pane="paypal"]', f);
      $('[data-jf-pp="label"]', pane).textContent = (txt.payIn || '%n pagos de').replace('%n', '3');
      $('[data-jf-pp="cuota"]', pane).textContent = money(Math.round(amount / 3 * 100) / 100);
      $('[data-jf-pp="note"]', pane).textContent = txt.noInterest || 'sin intereses';
      $('[data-jf-pp="total"]', pane).textContent = money(amount);
    }
    tab.hidden = !has;
    refreshTabs();
    return has;
  }

  function initFinance() {
    var f = fin(); if (!f) { return; }
    $$('[data-jf-tab]', f).forEach(function (t) {
      t.addEventListener('click', function () { state.userTab = true; showTab(t.getAttribute('data-jf-tab')); });
    });
    loadRates();
    var tries = 0;
    (function poll() { var a = adoptAplazame(), p = adoptPaypal(); if ((!a || !p) && ++tries < 20) { setTimeout(poll, 400); } })();
  }

  /* ---------------- barra fija y menú de secciones ---------------- */

  function headerOffset() {
    // Warehouse pega arriba el menú (.stuck-header-element) o la cabecera entera al bajar
    var off = 0;
    $$('.stuck-header-element, #header .sticky-header, #header.sticky-header, .header-nav-sticky, #iqit-sticky-header').forEach(function (h) {
      var r = h.getBoundingClientRect();
      if (r.top <= 1 && r.bottom > 0 && r.bottom > off) { off = r.bottom; }
    });
    return off;
  }

  /* baja hasta un bloque dejando libre la cabecera fija; la de Warehouse solo aparece al bajar,
     así que al terminar se vuelve a medir y se corrige si ha quedado tapado */
  function scrollToBox(el) {
    var go = function () {
      var y = el.getBoundingClientRect().top + window.pageYOffset - headerOffset() - 20;
      window.scrollTo({ top: y, behavior: 'smooth' });
    };
    go();
    setTimeout(function () {
      var t = el.getBoundingClientRect().top;
      var h = headerOffset();
      if (t < h + 8 || t > h + 60) { go(); }
    }, 700);
  }

  function initSticky() {
    var bar = $('.jf-sticky');
    var b = realButton();
    if (!bar) { return; }
    var update = function () {
      var btn = realButton();
      if (!btn) { bar.classList.remove('is-on'); return; }
      var r = btn.getBoundingClientRect();
      var on = r.bottom < 0;
      bar.classList.toggle('is-on', on);
      document.documentElement.classList.toggle('jf-sticky-on', on);
    };
    window.addEventListener('scroll', update, { passive: true });
    window.addEventListener('resize', update);
    update();
    if (!b) { return; }
  }

  function initNav() {
    var nav = $('.jf-nav'); if (!nav) { return; }
    var links = $$('.jf-nav__link', nav);
    links.forEach(function (a) {
      a.addEventListener('click', function (e) {
        var target = document.getElementById(a.getAttribute('href').slice(1));
        if (!target) { return; }
        e.preventDefault();
        var y = target.getBoundingClientRect().top + window.pageYOffset - nav.offsetHeight - headerOffset() - 12;
        window.scrollTo({ top: y, behavior: 'smooth' });
      });
    });
    var spy = function () {
      nav.style.top = headerOffset() + 'px';
      var current = null;
      links.forEach(function (a) {
        var t = document.getElementById(a.getAttribute('href').slice(1));
        if (t && t.getBoundingClientRect().top - nav.offsetHeight - headerOffset() - 40 <= 0) { current = a; }
      });
      links.forEach(function (a) { a.classList.toggle('is-active', a === (current || links[0])); });
      var buyBtn = realButton();
      nav.classList.toggle('is-buy', !!buyBtn && buyBtn.getBoundingClientRect().bottom < 0);
    };
    window.addEventListener('scroll', spy, { passive: true });
    spy();
  }

  /* ---------------- descripción plegada ---------------- */

  function setupCollapse(box) {
    if (!cfg.descCollapse || box.getAttribute('data-jf-collapse-done')) { return; }
    var inner = $('.jf-collapse__inner', box) || box;
    // en una pestaña cerrada no se puede medir: se hace al abrirla
    if (inner.scrollHeight === 0) { return; }
    box.setAttribute('data-jf-collapse-done', '1');
    if (inner.scrollHeight <= cfg.descHeight + 80) { return; }
    (function () {
      box.classList.add('is-collapsed');
      inner.style.maxHeight = cfg.descHeight + 'px';
      var btn = document.createElement('button');
      btn.type = 'button'; btn.className = 'jf-collapse__btn';
      btn.textContent = txt.readMore || 'Leer la descripción completa';
      btn.addEventListener('click', function () {
        var open = box.classList.toggle('is-open');
        inner.style.maxHeight = open ? 'none' : cfg.descHeight + 'px';
        btn.textContent = open ? (txt.readLess || 'Mostrar menos') : (txt.readMore || 'Leer la descripción completa');
        if (!open) { box.scrollIntoView({ behavior: 'smooth', block: 'start' }); }
      });
      box.appendChild(btn);
    })();
  }

  function initCollapse() {
    if (!cfg.descCollapse) { return; }
    $$('[data-jf-collapse]').forEach(setupCollapse);
  }

  /* ---------------- «Ver descripción completa», estrellas de opiniones... ----------------
     Van sin cambiar la dirección (#): si el cliente ya ha elegido otra combinación, un cambio de # hace que
     PrestaShop crea que ha pulsado «atrás», vuelva a la combinación inicial y cambie el precio. */

  /* si la parte de abajo es la de Warehouse (pestañas o acordeón propios) y no la del tema hijo,
     se va a su bloque equivalente */
  var THEME_TARGETS = {
    'jf-descripcion': ['description', 'product-description', 'collapseDescription'],
    'jf-ficha': ['product-details-tab', 'product-details', 'collapseDetails'],
    'jf-opiniones': ['product-reviews', 'gsr-review-list', 'reviews', 'productcomments'],
    'jf-adjuntos': ['product-attachments'],
    'jf-marca': ['product-manufacturer']
  };

  function goToTheme(id) {
    var list = THEME_TARGETS[id] || [];
    for (var i = 0; i < list.length; i++) {
      var el = document.getElementById(list[i]);
      if (!el) { continue; }
      var sel = '[href="#' + list[i] + '"], [data-target="#' + list[i] + '"], [data-bs-target="#' + list[i] + '"]';
      var toggle = $(sel);
      var shown = el.classList.contains('active') || el.classList.contains('show') || el.classList.contains('in');
      if (toggle && !shown) {
        // pestaña o acordeón de Bootstrap: se abre con su propio enlace (sin cambiar la dirección)
        if (window.jQuery && jQuery.fn && jQuery.fn.tab && toggle.getAttribute('data-toggle') === 'tab') {
          jQuery(toggle).tab('show');
        } else if (window.jQuery && jQuery.fn && jQuery.fn.collapse && /collapse/.test(toggle.getAttribute('data-toggle') || toggle.getAttribute('data-bs-toggle') || '')) {
          jQuery(el).collapse('show');
        } else {
          toggle.click();
        }
      }
      var box = el.closest('.product-tabs, .tabs, .accordion, [id$="-accordion"]') || el;
      setTimeout(function () { scrollToBox(box); }, 50);
      return true;
    }
    return false;
  }

  function goTo(id) {
    var target = id ? document.getElementById(id) : null;
    var tabBtn = id ? $('[data-jf-tabbtn="' + id + '"]') : null;
    if (!target && !tabBtn) { return goToTheme(id); }
    var box = target;
    if (tabBtn) {
      tabBtn.click();
      box = tabBtn.closest('[data-jf-tabs]') || target;
    }
    scrollToBox(box);
    var collapse = target && (target.hasAttribute('data-jf-collapse') ? target : $('[data-jf-collapse]', target));
    if (collapse) {
      // dentro de una pestaña que estaba cerrada aún no se había plegado: se pliega ahora y se abre
      setupCollapse(collapse);
      var btn = $('.jf-collapse__btn', collapse);
      if (btn && !collapse.classList.contains('is-open')) { setTimeout(function () { btn.click(); }, 450); }
    }
    return true;
  }

  document.addEventListener('click', function (e) {
    var a = e.target.closest ? e.target.closest('[data-jf-goto]') : null;
    if (!a) { return; }
    var id = (a.getAttribute('data-jf-goto') || a.getAttribute('href') || '').replace(/^#/, '');
    // siempre se para el enlace, aunque no haya destino: así nunca cambia la dirección
    e.preventDefault();
    e.stopPropagation();
    goTo(id);
  }, true);

  /* ---------------- colores: «los del tema de la tienda» ---------------- */

  function parseColor(str) {
    var m = /rgba?\(\s*(\d+)[,\s]+(\d+)[,\s]+(\d+)(?:[,\s\/]+([\d.]+))?/.exec(str || '');
    if (!m) { return null; }
    if (typeof m[4] !== 'undefined' && Number(m[4]) < 0.5) { return null; }
    return [Number(m[1]), Number(m[2]), Number(m[3])];
  }
  function hex(c) { return '#' + c.map(function (v) { return ('0' + Math.round(v).toString(16)).slice(-2); }).join(''); }
  function mixC(a, b, w) { return [0, 1, 2].map(function (i) { return a[i] * (1 - w) + b[i] * w; }); }
  function luma(c) { return (0.2126 * c[0] + 0.7152 * c[1] + 0.0722 * c[2]) / 255; }
  function colorOf(sel, prop) {
    var el = $(sel);
    if (!el) { return null; }
    var c = parseColor(window.getComputedStyle(el)[prop]);
    // blanco o casi blanco no sirve como color de acento
    return c && luma(c) < 0.95 ? c : null;
  }

  function themePalette() {
    if (cfg.palette !== 'auto') { return; }
    var accent = colorOf('.product-add-to-cart .add-to-cart', 'backgroundColor')
      || colorOf('[data-button-action="add-to-cart"]', 'backgroundColor')
      || colorOf('.btn-primary', 'backgroundColor');
    if (!accent) { return; }
    var price = colorOf('.product-prices .current-price-value', 'color') || colorOf('.product-prices .current-price', 'color') || accent;
    var ink = colorOf('#product h1', 'color') || colorOf('body', 'color') || [22, 23, 27];
    var light = luma(accent) > 0.6;
    var btnText = parseColor(window.getComputedStyle($('[data-button-action="add-to-cart"]') || document.body).color);
    var onAccent = btnText || (light ? ink : [255, 255, 255]);
    var vars = {
      'accent': hex(accent),
      'accent-dark': hex(mixC(accent, [0, 0, 0], 0.18)),
      'accent-soft': hex(mixC(accent, [255, 255, 255], 0.9)),
      'accent-text': hex(light ? mixC(accent, [0, 0, 0], 0.45) : accent),
      'on-accent': hex(onAccent),
      'price': hex(price),
      'ink': hex(ink),
      'accent-shadow': 'rgba(' + accent.map(Math.round).join(',') + ',.28)'
    };
    var root = document.documentElement;
    Object.keys(vars).forEach(function (k) { root.style.setProperty('--jf-' + k, vars[k]); });
  }

  /* ---------------- pestañas de la parte de abajo ---------------- */

  function initTabs() {
    $$('[data-jf-tabs]').forEach(function (box) {
      var btns = $$('[data-jf-tabbtn]', box);
      var show = function (id, focus) {
        btns.forEach(function (b) {
          var on = b.getAttribute('data-jf-tabbtn') === id;
          b.classList.toggle('is-active', on);
          b.setAttribute('aria-selected', on ? 'true' : 'false');
          b.tabIndex = on ? 0 : -1;
          if (on && focus) { b.focus(); }
        });
        $$('[data-jf-tabpane]', box).forEach(function (p) {
          p.hidden = p.getAttribute('data-jf-tabpane') !== id;
          if (!p.hidden) {
            if (p.hasAttribute('data-jf-collapse')) { setupCollapse(p); }
            $$('[data-jf-collapse]', p).forEach(setupCollapse);
          }
        });
      };
      btns.forEach(function (b, i) {
        b.addEventListener('click', function () { show(b.getAttribute('data-jf-tabbtn')); });
        b.addEventListener('keydown', function (e) {
          var k = e.key === 'ArrowRight' ? 1 : (e.key === 'ArrowLeft' ? -1 : 0);
          if (!k) { return; }
          e.preventDefault();
          var n = btns[(i + k + btns.length) % btns.length];
          show(n.getAttribute('data-jf-tabbtn'), true);
        });
      });
      if (btns.length) { show(btns[0].getAttribute('data-jf-tabbtn')); }
      // enlaces a una pestaña (p. ej. "Ver descripción completa")
      document.addEventListener('click', function (e) {
        var a = e.target.closest ? e.target.closest('a[href^="#"]') : null;
        if (!a || a.hasAttribute('data-jf-goto')) { return; }
        var id = a.getAttribute('href').slice(1);
        var pane = id ? box.querySelector('[data-jf-tabpane="' + id + '"]') : null;
        if (!pane) { return; }
        e.preventDefault();
        show(id);
        scrollToBox(box);
      }, true);
    });
  }

  /* ---------------- botón de añadir: que se vea lo que pasa ---------------- */

  function initAddFeedback() {
    var busy = null;
    var label = function (btn) {
      var l = btn.querySelector('.jf-btn-label');
      if (!l) {
        l = document.createElement('span'); l.className = 'jf-btn-label';
        btn.appendChild(l);
      }
      return l;
    };
    var reset = function () {
      if (!busy) { return; }
      busy.classList.remove('jf-adding', 'jf-added');
      busy = null;
    };
    document.addEventListener('click', function (e) {
      var btn = e.target.closest ? e.target.closest('[data-button-action="add-to-cart"]') : null;
      if (!btn || btn.disabled) { return; }
      busy = btn;
      label(btn).textContent = txt.adding || 'Añadiendo…';
      btn.classList.remove('jf-added');
      btn.classList.add('jf-adding');
      setTimeout(reset, 8000);
    }, true);
    if (window.prestashop && typeof prestashop.on === 'function') {
      prestashop.on('updateCart', function (ev) {
        if (!busy || !ev || !ev.reason || ev.reason.linkAction !== 'add-to-cart') { return; }
        var btn = busy;
        label(btn).textContent = txt.added || '¡Añadido al carrito!';
        btn.classList.remove('jf-adding');
        btn.classList.add('jf-added');
        setTimeout(function () { btn.classList.remove('jf-added'); if (busy === btn) { busy = null; } }, 2500);
      });
      prestashop.on('handleError', reset);
    }
  }

  /* ---------------- arranque ---------------- */

  function init() {
    document.documentElement.classList.add('jf-ficha');
    themePalette();
    initFinance();
    initSticky();
    initNav();
    initCollapse();
    initTabs();
    initAddFeedback();
    paintPrices();
    if (window.prestashop && typeof prestashop.on === 'function') {
      prestashop.on('updatedProduct', function (ev) {
        var v = $('.product-variants'); if (v) { v.classList.remove('jf-loading'); }
        loadRates(ev && typeof ev.id_product_attribute !== 'undefined' ? ev.id_product_attribute : null);
        state.apzFail = false;
        clearTimeout(state.apzTimer); state.apzTimer = null;
        setTimeout(function () { adoptAplazame(); adoptPaypal(); }, 300);
        paintPrices();
      });
    }
    document.addEventListener('change', function (e) {
      if (e.target && e.target.id === 'quantity_wanted') { loadRates(); }
    });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();
