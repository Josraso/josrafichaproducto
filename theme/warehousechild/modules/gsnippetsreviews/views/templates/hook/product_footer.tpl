{**
 * Tema hijo warehousechild (Josra) - bloque de opiniones de gsnippetsreviews (pestaña "Opiniones").
 * Resumen arriba (nota media, reparto por estrellas y botón para opinar) y debajo las opiniones en
 * tarjetas. Se mantienen los id que usa el JavaScript del módulo (filtros, ver más, votos, avisos).
 *}
{if !empty($is_product_review_activated)}
    <div id="spr" class="jf-rv">
        <div id="spr_reviews_list_footer">
            {if !empty($bt_has_average)}
                {assign var='jfAvg' value=$bt_average_float|replace:',':'.'}
                {math equation="x * 20" x=$jfAvg format="%.0f" assign='jfPct'}
                <div class="jf-rv__summary">
                    <div class="jf-rv__score">
                        <div class="jf-rv__avg">{$bt_average_float|escape:'htmlall':'UTF-8'}<small>/5</small></div>
                        <span class="jf-stars jf-stars--lg" style="--jf-pct:{$jfPct|intval}%" aria-hidden="true">&#9733;&#9733;&#9733;&#9733;&#9733;</span>
                        <div class="jf-rv__total">
                            {if $bt_total_rating == 1}{l s='1 opinión de cliente' d='Shop.Theme.Catalog'}{else}{$bt_total_rating|intval} {l s='opiniones de clientes' d='Shop.Theme.Catalog'}{/if}
                        </div>
                        {if !empty($bt_is_moderate)}
                            <div class="jf-rv__trust">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="M9 12l2 2 4-4"/></svg>
                                {l s='Opiniones revisadas antes de publicarse' d='Shop.Theme.Catalog'}
                            </div>
                        {/if}
                    </div>

                    {if !empty($bt_distribution)}
                        <div class="jf-rv__bars">
                            {foreach from=$bt_distribution item=jfDist}
                                <div class="jf-rv__bar{if empty($jfDist.count)} is-zero{/if}">
                                    <span class="jf-rv__barlbl">{$jfDist.note|intval} <span aria-hidden="true">&#9733;</span></span>
                                    <span class="jf-rv__track"><span class="jf-rv__fill" style="width:{$jfDist.percent|intval}%"></span></span>
                                    <span class="jf-rv__barnum">{$jfDist.count|intval}</span>
                                </div>
                            {/foreach}
                        </div>
                    {/if}

                    {if (!empty($bt_can_review) && empty($bt_is_excluded)) || (!empty($is_shop_review_activated) && !empty($is_shop_review_product_activated))}
                        <div class="jf-rv__cta">
                            {if !empty($bt_can_review) && empty($bt_is_excluded)}
                                <p class="jf-rv__ctatxt">{l s='¿Lo has comprado? Cuéntale a otros clientes qué tal.' d='Shop.Theme.Catalog'}</p>
                                <a rel="nofollow" class="btn jf-rv__btn" href="{$bt_review_url_product_page|escape:'htmlall':'UTF-8'}">{l s='Escribir una opinión' d='Shop.Theme.Catalog'}</a>
                                {if !empty($bt_can_modify) && !empty($bt_review_cms_link)}
                                    <a href="{$bt_review_cms_link|escape:'htmlall':'UTF-8'}" target="_blank" rel="noopener" class="jf-rv__policy">{l s='Cómo tratamos las opiniones' d='Shop.Theme.Catalog'}</a>
                                {/if}
                            {/if}
                            {if !empty($is_shop_review_activated) && !empty($is_shop_review_product_activated)}
                                <a rel="nofollow" class="jf-rv__shop" href="{$bt_shop_review_form|escape:'htmlall':'UTF-8'}">{l s='Opinar sobre la tienda' d='Shop.Theme.Catalog'} &rarr;</a>
                            {/if}
                        </div>
                    {/if}
                </div>

                {if !empty($bt_criteria_average_data) && !empty($bt_can_average_criteria)}
                    <div class="jf-rv__criteria criteria-details-average">
                        {include file='module:gsnippetsreviews/views/templates/hook/partials/product_reviews_criteria_average.tpl' data_criteria=$bt_criteria_average_data}
                    </div>
                {/if}

                <div id="spr_review_details">
                    {if !empty($bt_can_filter)}
                        <div class="jf-rv__filters">
                            {include file='module:gsnippetsreviews/views/templates/hook/partials/product_reviews_filters.tpl'}
                        </div>
                    {/if}
                    <div id="result_product_page" class="jf-rv__list">
                        {include file='module:gsnippetsreviews/views/templates/hook/partials/product_reviews.tpl'}
                    </div>
                </div>
                <div class="hide" id="spr_expand_less"><button type="button" class="btn btn-sm btn-light spr_expand"><i class="material-icons">&#xe5cf;</i></button></div>
            {else}
                <div class="jf-rv__empty">
                    <span class="jf-stars jf-stars--lg" style="--jf-pct:0%" aria-hidden="true">&#9733;&#9733;&#9733;&#9733;&#9733;</span>
                    <p class="jf-rv__emptytitle">{l s='Todavía no hay opiniones de este producto' d='Shop.Theme.Catalog'}</p>
                    {if !empty($bt_can_review) && empty($bt_is_excluded)}
                        <p class="jf-rv__ctatxt">{l s='¿Lo has comprado? Sé el primero en contar qué tal.' d='Shop.Theme.Catalog'}</p>
                        <a rel="nofollow" class="btn jf-rv__btn" href="{$bt_review_url_product_page|escape:'htmlall':'UTF-8'}">{l s='Escribir una opinión' d='Shop.Theme.Catalog'}</a>
                    {/if}
                </div>
            {/if}
        </div>
    </div>
{/if}
