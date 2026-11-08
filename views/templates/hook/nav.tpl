<nav class="jf-nav" aria-label="{l s='Secciones del producto' mod='josrafichaproducto'}">
  <div class="jf-nav__links">
    {foreach from=$jf_sections item=s name=nav}
      <a href="#{$s.id}" class="jf-nav__link{if $smarty.foreach.nav.first} is-active{/if}">{$s.title}</a>
    {/foreach}
  </div>
  <div class="jf-nav__buy">
    <span class="jf-nav__price" data-jf-price></span>
    <button type="button" class="btn btn-primary jf-nav__btn" data-jf-buy>{l s='Añadir al carrito' d='Shop.Theme.Actions'}</button>
  </div>
</nav>
