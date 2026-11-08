{**
 * Josra Ficha de producto - variantes en tarjetas
 * Los radios mantienen name="group[...]" y data-product-attribute: PrestaShop recarga la ficha al cambiarlos.
 *}
{foreach from=$jf_groups item=g}
  <div class="jf-variant jf-variant-{$g.id|intval}" role="radiogroup" aria-label="{$g.name}">
    <div class="jf-variant__head">
      <span class="jf-variant__label">{$g.name}</span>
      {if $jf_show_price}<span class="jf-variant__hint">{l s='El precio se actualiza al elegir' mod='josrafichaproducto'}</span>{/if}
    </div>
    <div class="jf-variant__opts">
      {foreach from=$g.options item=o}
        <label class="jf-opt{if $o.selected} is-selected{/if}{if $o.state_type} is-{$o.state_type}{/if}">
          <input class="jf-opt__input" type="radio" data-product-attribute="{$g.id|intval}"
                 name="group[{$g.id|intval}]" value="{$o.id|intval}" title="{$o.name}"{if $o.selected} checked="checked"{/if}>
          <span class="jf-opt__dot" aria-hidden="true"></span>
          {if $o.color || $o.texture}
            <span class="jf-opt__swatch" style="{if $o.texture}background-image:url({$o.texture}){else}background-color:{$o.color}{/if}"></span>
          {/if}
          <span class="jf-opt__text">
            <span class="jf-opt__name">{$o.name}</span>
            {if $o.state}<span class="jf-opt__state">{$o.state}</span>{/if}
          </span>
          {if $o.delta}
            <span class="jf-opt__price">
              <span class="jf-opt__delta jf-opt__delta--{$o.delta_type}">{$o.delta}</span>
              {if $o.final}<span class="jf-opt__final">{$o.final}</span>{/if}
            </span>
          {/if}
        </label>
      {/foreach}
    </div>
  </div>
{/foreach}
