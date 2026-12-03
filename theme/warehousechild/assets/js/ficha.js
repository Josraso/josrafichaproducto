/**
 * Tema hijo warehousechild - ficha de producto (Josra)
 * "Ver descripción completa": baja a la descripción y la abre si está plegada (si el módulo josrafichaproducto
 * está activo lo hace él; esto queda por si no lo está). Son botones con data-jf-goto="id", sin # en la dirección:
 * un cambio de # hace que PrestaShop vuelva a la combinación inicial y cambie el precio.
 * Si la página se abre con #jf-opiniones (u otra pestaña) en la dirección, abre esa pestaña y baja a ella.
 */
(function () {
  'use strict';
  /* alto de la cabecera fija de Warehouse (solo cuenta cuando está pegada arriba) */
  function headerOffset() {
    var nav = document.querySelector('.jf-nav');
    var off = 0;
    Array.prototype.forEach.call(document.querySelectorAll('.stuck-header-element, #header .sticky-header, #header.sticky-header, .header-nav-sticky, #iqit-sticky-header'), function (h) {
      var r = h.getBoundingClientRect();
      if (r.top <= 1 && r.bottom > 0 && r.bottom > off) { off = r.bottom; }
    });
    return off + (nav ? nav.offsetHeight : 0);
  }
  /* baja al bloque y, al terminar, corrige si la cabecera fija (que aparece al bajar) lo ha tapado */
  function scrollToEl(el) {
    var go = function () {
      window.scrollTo({ top: el.getBoundingClientRect().top + window.pageYOffset - headerOffset() - 20, behavior: 'smooth' });
    };
    go();
    setTimeout(function () {
      var t = el.getBoundingClientRect().top, h = headerOffset();
      if (t < h + 8 || t > h + 60) { go(); }
    }, 700);
  }
  document.addEventListener('click', function (e) {
    if (e.defaultPrevented) { return; }
    var a = e.target.closest ? e.target.closest('[data-jf-goto]') : null;
    if (!a) { return; }
    var id = (a.getAttribute('data-jf-goto') || a.getAttribute('href') || '').replace(/^#/, '');
    e.preventDefault();
    var target = id ? document.getElementById(id) : null;
    if (!target && id === 'jf-descripcion') {
      // parte de abajo de Warehouse (sus pestañas): se abre «Descripción» y se baja a ella
      var d = document.getElementById('description');
      var t = document.querySelector('[href="#description"], [data-target="#description"]');
      if (d && t && !d.classList.contains('active') && !d.classList.contains('show')) {
        if (window.jQuery && jQuery.fn.tab) { jQuery(t).tab('show'); } else { t.click(); }
      }
      if (d) { scrollToEl(d.closest('.product-tabs, .tabs') || d); }
      return;
    }
    if (!target) { return; }
    scrollToEl(target);
    var btn = target.querySelector('.jf-collapse__btn');
    if (btn && !target.classList.contains('is-open')) { setTimeout(function () { btn.click(); }, 450); }
  });

  function openFromHash() {
    var id = (window.location.hash || '').replace(/^#/, '');
    if (!id || !/^jf-[a-z0-9-]+$/.test(id)) { return; }
    var btn = document.querySelector('[data-jf-tabbtn="' + id + '"]');
    var target = btn ? btn.closest('[data-jf-tabs]') : document.getElementById(id);
    if (!target) { return; }
    if (btn) { btn.click(); }
    setTimeout(function () { scrollToEl(target); }, 250);
  }
  window.addEventListener('load', openFromHash);
  window.addEventListener('hashchange', openFromHash);

  /*
   * Referencia bajo el título: PrestaShop solo vuelve a pintar el precio, las variantes y los detalles al cambiar
   * de combinación, no la cabecera. Se lee la referencia nueva de lo que PrestaShop acaba de pintar
   * (detalles del producto o bloque del precio) y se pone bajo el título.
   */
  function refIn(root) {
    if (!root || !root.querySelector) { return null; }
    var sku = root.querySelector('.product-reference [itemprop="sku"]');
    if (sku) { return sku.textContent.trim(); }
    var box = root.querySelector('.product-reference');
    if (!box) { return null; }
    var spans = box.querySelectorAll('span');
    if (spans.length) { return spans[spans.length - 1].textContent.trim(); }
    var c = box.cloneNode(true);
    Array.prototype.forEach.call(c.querySelectorAll('label, .label'), function (l) { l.parentNode.removeChild(l); });
    return c.textContent.trim();
  }
  function refFromHtml(html) {
    if (typeof html !== 'string' || html.indexOf('product-reference') === -1) { return null; }
    var d = document.createElement('div');
    d.innerHTML = html;
    return refIn(d);
  }
  function refFromJson(html) {
    if (typeof html !== 'string' || html.indexOf('data-product') === -1) { return null; }
    var d = document.createElement('div');
    d.innerHTML = html;
    var el = d.querySelector('[data-product]');
    if (!el) { return null; }
    try {
      var p = JSON.parse(el.getAttribute('data-product'));
      if (p && typeof p.reference_to_display === 'string') { return p.reference_to_display.trim(); }
    } catch (err) { /* sin datos: se deja la que haya */ }
    return null;
  }
  function setRef(ref) {
    if (ref === null) { return; }
    Array.prototype.forEach.call(document.querySelectorAll('[data-jf-ref]'), function (box) {
      var v = box.querySelector('[data-jf-ref-value]');
      if (v) { v.textContent = ref; }
      if (ref === '') { box.setAttribute('hidden', ''); } else { box.removeAttribute('hidden'); }
    });
  }
  function onUpdated(ev) {
    var ref = null;
    if (ev) { ref = refFromHtml(ev.product_details); if (ref === null) { ref = refFromHtml(ev.product_prices); } if (ref === null) { ref = refFromJson(ev.product_details); } }
    if (ref !== null) { setRef(ref); return; }
    /* sin la referencia en la respuesta: se lee de la página ya repintada */
    setTimeout(function () {
      var r = refIn(document.querySelector('#product-details, .js-product-details'));
      if (r === null) { r = refIn(document.querySelector('.product-prices, .jf-price')); }
      if (r === null) {
        var dp = document.querySelector('#product-details[data-product], .js-product-details[data-product]');
        if (dp) { r = refFromJson(dp.outerHTML); }
      }
      setRef(r);
    }, 0);
  }
  function bind() {
    if (window.prestashop && typeof window.prestashop.on === 'function') {
      window.prestashop.on('updatedProduct', onUpdated);
      return true;
    }
    return false;
  }
  if (!bind()) { document.addEventListener('DOMContentLoaded', bind); }
})();
