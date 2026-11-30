{**
 * Tema hijo warehousechild - variantes
 * Con el módulo josrafichaproducto activo las opciones salen en tarjetas (con precio y stock);
 * si no, se usan las de Warehouse tal cual. PrestaShop recarga este bloque al cambiar de opción.
 *}
{capture name='jfVariants'}{hook h='displayJosraFichaVariants' product=$product groups=$groups}{/capture}
{if $smarty.capture.jfVariants|trim != ''}
    <div class="product-variants js-product-variants jf-variants">
        {$smarty.capture.jfVariants nofilter}
    </div>
{else}
    {include file='parent:catalog/_partials/product-variants.tpl'}
{/if}
