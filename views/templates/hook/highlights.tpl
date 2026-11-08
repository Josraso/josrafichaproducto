<section class="jf-sec jf-highlights" id="jf-destacado">
  <div class="jf-sec__eyebrow">{l s='Lo más destacado' mod='josrafichaproducto'}</div>
  <h2 class="jf-sec__title">{if $jf_product_name}{l s='Por qué elegir' mod='josrafichaproducto'} {$jf_product_name}{else}{l s='Por qué elegirlo' mod='josrafichaproducto'}{/if}</h2>
  <div class="jf-hl">
    {foreach from=$jf_features item=f name=hl}
      <div class="jf-hl__item">
        <span class="jf-hl__num">{$smarty.foreach.hl.iteration|string_format:"%02d"}</span>
        <div>
          <span class="jf-hl__value">{$f.value}</span>
          <span class="jf-hl__name">{$f.name}</span>
        </div>
      </div>
    {/foreach}
  </div>
</section>
