{**
 * Tema hijo warehousechild (Josra) - media de opiniones de gsnippetsreviews, en pequeño.
 * Sustituye a la plantilla del módulo (estrellas grandes en dos columnas). El enlace abre la pestaña
 * de opiniones y baja hasta ella (#jf-opiniones, ver catalog/product.tpl).
 * En la ficha se pinta bajo el precio con el widget del módulo (modo "Usar modo widget").
 *}
{if !empty($is_product_review_activated) && empty($is_pack_valid)}
    {if !empty($bt_has_average)}
        {assign var='jfAvg' value=$bt_average_float|replace:',':'.'}
        {math equation="x * 20" x=$jfAvg format="%.0f" assign='jfPct'}
        {capture name='jfRatingInner'}
            <span class="jf-stars" style="--jf-pct:{$jfPct|intval}%" aria-hidden="true">&#9733;&#9733;&#9733;&#9733;&#9733;</span>
            <span class="jf-rating__avg">{$bt_average_float|escape:'htmlall':'UTF-8'}</span>
            <span class="jf-rating__count">
                {$bt_total_rating|intval}
                {if $bt_total_rating == 1}{l s='opinión' d='Shop.Theme.Catalog'}{else}{l s='opiniones' d='Shop.Theme.Catalog'}{/if}
            </span>
        {/capture}
        <div class="jf-rating">
            {if $bt_quick_view == 'quickview'}
                <span class="jf-rating__link" title="{$bt_average_float|escape:'htmlall':'UTF-8'} / 5">{$smarty.capture.jfRatingInner nofilter}</span>
            {else}
                <button type="button" class="jf-rating__link" data-jf-goto="jf-opiniones" title="{l s='Leer las opiniones' d='Shop.Theme.Catalog'}">{$smarty.capture.jfRatingInner nofilter}</button>
            {/if}
        </div>
    {elseif !empty($bt_display_empty_stars)}
        <div class="jf-rating jf-rating--empty">
            <span class="jf-stars" style="--jf-pct:0%" aria-hidden="true">&#9733;&#9733;&#9733;&#9733;&#9733;</span>
            <span class="jf-rating__count">{if !empty($bt_display_empty_text)}{$bt_display_empty_text|escape:'htmlall':'UTF-8'}{else}{l s='Aún no hay opiniones' d='Shop.Theme.Catalog'}{/if}</span>
        </div>
    {/if}
{/if}
