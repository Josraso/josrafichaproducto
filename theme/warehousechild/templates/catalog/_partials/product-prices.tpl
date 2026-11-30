{**
 * Tema hijo (Josra): precio de Warehouse + «Disponible a partir del …» bajo la etiqueta de disponibilidad.
 *
 * Warehouse solo enseña la fecha de disponibilidad cuando el producto no se puede pedir, y en formato
 * 2026-11-25. Aquí sale siempre que el producto (o la combinación elegida) esté sin stock y tenga una
 * fecha futura, también si admite pedidos sin stock. PrestaShop vuelve a pintar esta plantilla al
 * cambiar de combinación, así que la fecha cambia con ella.
 *}
{extends file='parent:catalog/_partials/product-prices.tpl'}

{block name='product_availability'}
    {$smarty.block.parent}
    {if $product.show_availability && !empty($product.availability_date) && $product.availability_date != '0000-00-00'
        && $product.availability_date|date_format:"%Y%m%d" > $smarty.now|date_format:"%Y%m%d"}
        {assign var='jfIso' value=$language.iso_code|lower}
        {if $jfIso == 'es' || $jfIso == 'gl' || $jfIso == 'eu'}{assign var='jfFrom' value='Disponible a partir del'}
        {elseif $jfIso == 'ca'}{assign var='jfFrom' value='Disponible a partir del'}
        {elseif $jfIso == 'pt' || $jfIso == 'br'}{assign var='jfFrom' value='Disponível a partir de'}
        {elseif $jfIso == 'fr'}{assign var='jfFrom' value='Disponible à partir du'}
        {elseif $jfIso == 'it'}{assign var='jfFrom' value='Disponibile dal'}
        {elseif $jfIso == 'de'}{assign var='jfFrom' value='Verfügbar ab'}
        {else}{assign var='jfFrom' value='Available from'}{/if}
        <span class="jf-available-date">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
            {$jfFrom} <strong>{$product.availability_date|date_format:"%d/%m/%Y"}</strong>
        </span>
    {/if}
{/block}
