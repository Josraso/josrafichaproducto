{**
 * Tema hijo warehousechild - ficha de producto (Josra)
 * Hereda la ficha de Warehouse y solo cambia: cabecera, resumen, bloque de compra, simulador y la parte de abajo
 * (destacados, ficha técnica, descripción). Los bloques que no aparecen aquí siguen siendo los de Warehouse,
 * así que las actualizaciones del tema siguen llegando.
 * Los bloques {hook h='displayJosraFicha...'} los pinta el módulo josrafichaproducto; sin él, no salen.
 *}
{extends file='parent:catalog/product.tpl'}

{block name='page_header_container'}
    <div class="product_header_container clearfix jf-head">
        <div class="jf-eyebrow">
            <span class="jf-eyebrow__txt">
                {assign var='jfCat' value=''}
                {if !empty($product.category_name) && $product.id_category_default > 2}{assign var='jfCat' value=$product.category_name}{/if}
                {if $jfCat}{$jfCat}{/if}
                {if isset($product_manufacturer->id) && $product_manufacturer->active}
                    {if $jfCat}<span class="jf-dot">·</span>{/if}
                    <a href="{$product_brand_url}">{$product_manufacturer->name}</a>
                {/if}
            </span>
            {if isset($product_manufacturer->id) && $product_manufacturer->active && isset($manufacturer_image_url)}
                <a class="jf-eyebrow__logo" href="{$product_brand_url}">
                    <img src="{$manufacturer_image_url}" class="img-fluid manufacturer-logo" loading="lazy" alt="{$product_manufacturer->name}" />
                </a>
            {/if}
        </div>

        {block name='page_header'}
            <h1 class="h1 page-title"><span>{block name='page_title'}{$product.name}{/block}</span></h1>
        {/block}

        {* la referencia cambia con la combinación elegida (assets/js/ficha.js); el bloque está siempre, oculto si no hay *}
        {assign var='jfRef' value=''}
        {if isset($product.reference_to_display)}{assign var='jfRef' value=$product.reference_to_display}{/if}
        <div class="jf-meta" data-jf-ref{if $jfRef == ''} hidden{/if}><span>{l s='Reference' d='Shop.Theme.Catalog'} <span class="jf-meta__ref" data-jf-ref-value>{$jfRef}</span></span></div>

        {block name='hook_display_product_rating'}
            {hook h='displayProductRating' product=$product}
        {/block}
    </div>
{/block}

{block name='product_description_short'}
    {if $product.description_short}
        <div id="product-description-short-{$product.id}" class="rte-content product-description jf-short">{$product.description_short nofilter}</div>
    {/if}
    {if $product.description}
        {* botón y no enlace con #: un cambio de # en la dirección hace que PrestaShop vuelva a la combinación inicial *}
        <button type="button" class="jf-more" data-jf-goto="jf-descripcion">{l s='Ver descripción completa' d='Shop.Theme.Catalog'} &darr;</button>
    {/if}
    {hook h='displayJosraFichaChips' product=$product}
{/block}

{block name='product_buy'}
    <div class="jf-card jf-buy">
        <form action="{$urls.pages.cart}" method="post" id="add-to-cart-or-refresh">
            <input type="hidden" name="token" value="{$static_token}">
            <input type="hidden" name="id_product" value="{$product.id}" id="product_page_product_id">
            <input type="hidden" name="id_customization" value="{$product.id_customization}" id="product_customization_id" class="js-product-customization-id">

            <div class="product_p_price_container jf-price">
                {block name='product_prices'}
                    {include file='catalog/_partials/product-prices.tpl'}
                {/block}
            </div>
            {* Media de opiniones en pequeño (gsnippetsreviews en "Usar modo widget"); enlaza a la pestaña de opiniones *}
            {* solo si el módulo de opiniones está activo (lo dice josrafichaproducto): sin él, PrestaShop da un aviso *}
            {if !empty($jf_conf.spr)}{widget name='gsnippetsreviews' hook='spr_product_review_average'}{/if}
            <div class="jf-from" hidden></div>

            {block name='product_variants'}
                {hook h='displayProductVariants' product=$product}
                {include file='catalog/_partials/product-variants.tpl'}
            {/block}

            {block name='product_pack'}
                {if $packItems}
                    <section class="product-pack">
                        <p class="h4">{l s='This pack contains' d='Shop.Theme.Catalog'}</p>
                        {foreach from=$packItems item="product_pack"}
                            {block name='product_miniature'}
                                {include file='catalog/_partials/miniatures/pack-product.tpl' product=$product_pack showPackProductsPrice=$product.show_price}
                            {/block}
                        {/foreach}
                    </section>
                {/if}
            {/block}

            {block name='product_add_to_cart'}
                {include file='catalog/_partials/product-add-to-cart.tpl'}
            {/block}

            {block name='product_discounts'}
                {include file='catalog/_partials/product-discounts.tpl'}
            {/block}

            {block name='product_refresh'}{/block}
        </form>
    </div>

    {hook h='displayJosraFichaFinance' product=$product}

    {block name='product_additional_info'}
        {include file='catalog/_partials/product-additional-info.tpl'}
    {/block}
{/block}

{* Las pestañas de Warehouse no van en las columnas: todo va abajo en secciones *}
{block name='product_tabs_left_col'}{/block}
{block name='product_tabs_right_col'}{/block}

{block name='product_tabs_footer'}
    {hook h='displayAboveProductsTabs'}

    {* Contenido de cada apartado (una vez) y luego se pinta en pestañas o en línea según el módulo *}
    {capture name='jfHighlights'}{hook h='displayJosraFichaHighlights' product=$product}{/capture}
    {capture name='jfDims'}{hook h='displayJosraFichaDims' product=$product}{/capture}
    {capture name='jfElementor'}{if $iqitTheme.pp_tabs_placement == 'footer'}{hook h='displayProductElementor'}{/if}{/capture}
    {assign var='jfHasDesc' value=($product.description || $smarty.capture.jfElementor|trim != '')}
    {assign var='jfHasSpecs' value=($product.grouped_features || $smarty.capture.jfDims|trim != '')}
    {assign var='jfHasBrand' value=($iqitTheme.pp_man_desc && isset($product_manufacturer) && $product_manufacturer->description != '')}
    {assign var='jfTabs' value=(!isset($jf_conf) || $jf_conf.below != 'sections')}

    {capture name='jfSpecs'}
        {block name='product_details'}
            {include file='catalog/_partials/product-details.tpl'}
        {/block}
        {$smarty.capture.jfDims nofilter}
    {/capture}
    {capture name='jfDesc'}
        <div class="jf-collapse__inner">
            {block name='product_description'}
                <div class="product-description">
                    <div class="rte-content">{$product.description nofilter}</div>
                    {$smarty.capture.jfElementor nofilter}
                </div>
            {/block}
        </div>
    {/capture}
    {capture name='jfAttach'}
        {block name='product_attachments'}
            {foreach from=$product.attachments item=attachment}
                <div class="attachment jf-attach">
                    <a class="jf-attach__name" href="{url entity='attachment' params=['id_attachment' => $attachment.id_attachment]}">{$attachment.name}</a>
                    {if $attachment.description}<p>{$attachment.description}</p>{/if}
                    <a class="jf-attach__dl" href="{url entity='attachment' params=['id_attachment' => $attachment.id_attachment]}">
                        <i class="fa fa-download" aria-hidden="true"></i> {l s='Download' d='Shop.Theme.Actions'} ({$attachment.file_size_formatted})
                    </a>
                </div>
            {/foreach}
        {/block}
    {/capture}

    {capture name='jfT2'}{l s='Ficha técnica' d='Shop.Theme.Catalog'}{/capture}
    {capture name='jfT3'}{l s='Description' d='Shop.Theme.Catalog'}{/capture}
    {capture name='jfT4'}{l s='Descargas' d='Shop.Theme.Catalog'}{/capture}
    {capture name='jfT5'}{l s='About' d='Shop.Warehousetheme'}{if isset($product_manufacturer->name)} {$product_manufacturer->name}{/if}{/capture}

    {* sin ficha técnica el bloque #product-details sigue en la página (oculto): PrestaShop y algunos módulos lo leen *}
    {if !$jfHasSpecs}<div class="jf-hidden-details" hidden>{$smarty.capture.jfSpecs nofilter}</div>{/if}

    <div class="jf-below">
        {if $jfTabs}
            {$smarty.capture.jfHighlights nofilter}

            {if $jfHasDesc || $jfHasSpecs || $product.attachments || $jfHasBrand || $product.extraContent}
                <div class="jf-tabs" data-jf-tabs>
                    <div class="jf-tabs__nav" role="tablist">
                        {if $jfHasDesc}<button type="button" class="jf-tabs__btn" role="tab" data-jf-tabbtn="jf-descripcion">{$smarty.capture.jfT3}</button>{/if}
                        {if $jfHasSpecs}<button type="button" class="jf-tabs__btn" role="tab" data-jf-tabbtn="jf-ficha">{$smarty.capture.jfT2}</button>{/if}
                        {if $product.attachments}<button type="button" class="jf-tabs__btn" role="tab" data-jf-tabbtn="jf-adjuntos">{$smarty.capture.jfT4}</button>{/if}
                        {if $jfHasBrand}<button type="button" class="jf-tabs__btn" role="tab" data-jf-tabbtn="jf-marca">{$smarty.capture.jfT5}</button>{/if}
                        {foreach from=$product.extraContent item=extra key=extraKey}
                            {if isset($extra.moduleName) && $extra.moduleName == 'gsnippetsreviews'}
                                <button type="button" class="jf-tabs__btn" role="tab" data-jf-tabbtn="jf-opiniones">{$extra.title|strip_tags|regex_replace:'/\s*\(0\)\s*$/':''|regex_replace:'/\s*\((\d+)\)\s*$/':' <span class="jf-tabs__count">$1</span>' nofilter}</button>
                            {else}
                                <button type="button" class="jf-tabs__btn" role="tab" data-jf-tabbtn="jf-extra-{$extraKey}">{$extra.title|strip_tags}</button>
                            {/if}
                        {/foreach}
                    </div>
                    {if $jfHasDesc}
                        <div class="jf-tabs__pane jf-desc" role="tabpanel" data-jf-tabpane="jf-descripcion" id="jf-descripcion" data-jf-collapse>{$smarty.capture.jfDesc nofilter}</div>
                    {/if}
                    {if $jfHasSpecs}
                        <div class="jf-tabs__pane jf-specs" role="tabpanel" data-jf-tabpane="jf-ficha" id="jf-ficha">{$smarty.capture.jfSpecs nofilter}</div>
                    {/if}
                    {if $product.attachments}
                        <div class="jf-tabs__pane product-attachments" role="tabpanel" data-jf-tabpane="jf-adjuntos" id="jf-adjuntos">{$smarty.capture.jfAttach nofilter}</div>
                    {/if}
                    {if $jfHasBrand}
                        <div class="jf-tabs__pane product-brand-section" role="tabpanel" data-jf-tabpane="jf-marca" id="jf-marca">
                            <div class="rte-content">{$product_manufacturer->description nofilter}</div>
                        </div>
                    {/if}
                    {foreach from=$product.extraContent item=extra key=extraKey}
                        {if isset($extra.moduleName) && $extra.moduleName == 'gsnippetsreviews'}{assign var='jfXid' value='jf-opiniones'}{else}{assign var='jfXid' value="jf-extra-`$extraKey`"}{/if}
                        <div class="jf-tabs__pane product-extracontent-section" role="tabpanel" data-jf-tabpane="{$jfXid}" id="{$jfXid}"
                            {foreach $extra.attr as $key => $val}{if $key != "id" && $key != "class" && $val != ""} {$key}="{$val}"{/if}{/foreach}>
                            {$extra.content nofilter}
                        </div>
                    {/foreach}
                </div>
            {/if}
        {else}
            {capture name='jfT1'}{l s='Destacado' d='Shop.Theme.Catalog'}{/capture}
            {assign var='jfSections' value=[]}
            {if $smarty.capture.jfHighlights|trim != ''}{append var='jfSections' value=['id' => 'jf-destacado', 'title' => $smarty.capture.jfT1]}{/if}
            {if $jfHasSpecs}{append var='jfSections' value=['id' => 'jf-ficha', 'title' => $smarty.capture.jfT2]}{/if}
            {if $jfHasDesc}{append var='jfSections' value=['id' => 'jf-descripcion', 'title' => $smarty.capture.jfT3]}{/if}
            {if $product.attachments}{append var='jfSections' value=['id' => 'jf-adjuntos', 'title' => $smarty.capture.jfT4]}{/if}
            {if $jfHasBrand}{append var='jfSections' value=['id' => 'jf-marca', 'title' => $smarty.capture.jfT5]}{/if}
            {foreach from=$product.extraContent item=extra key=extraKey}
                {if isset($extra.moduleName) && $extra.moduleName == 'gsnippetsreviews'}{assign var='jfXid' value='jf-opiniones'}{else}{assign var='jfXid' value="jf-extra-`$extraKey`"}{/if}
                {append var='jfSections' value=['id' => $jfXid, 'title' => $extra.title|strip_tags]}
            {/foreach}
            {if $jfSections|count > 1}
                {hook h='displayJosraFichaNav' product=$product sections=$jfSections}
            {/if}

            {$smarty.capture.jfHighlights nofilter}

            {if $jfHasSpecs || $jfHasDesc}
                <div class="jf-two">
                    {if $jfHasSpecs}
                        <section class="jf-sec jf-specs" id="jf-ficha">
                            <div class="jf-sec__eyebrow">{l s='Product Details' d='Shop.Theme.Catalog'}</div>
                            <h2 class="jf-sec__title">{$smarty.capture.jfT2}</h2>
                            {$smarty.capture.jfSpecs nofilter}
                        </section>
                    {/if}
                    {if $jfHasDesc}
                        <section class="jf-sec jf-desc" id="jf-descripcion" data-jf-collapse>
                            <div class="jf-sec__eyebrow">{$smarty.capture.jfT3}</div>
                            <h2 class="jf-sec__title">{$product.name}</h2>
                            {$smarty.capture.jfDesc nofilter}
                        </section>
                    {/if}
                </div>
            {/if}
            {if $product.attachments}
                <section class="jf-sec product-attachments" id="jf-adjuntos">
                    <h2 class="jf-sec__title">{$smarty.capture.jfT4}</h2>
                    {$smarty.capture.jfAttach nofilter}
                </section>
            {/if}
            {if $jfHasBrand}
                <section class="jf-sec product-brand-section" id="jf-marca">
                    <div class="jf-sec__eyebrow">{l s='About' d='Shop.Warehousetheme'}</div>
                    <h2 class="jf-sec__title">{$product_manufacturer->name}</h2>
                    <div class="rte-content">{$product_manufacturer->description nofilter}</div>
                </section>
            {/if}
            {foreach from=$product.extraContent item=extra key=extraKey}
                {if isset($extra.moduleName) && $extra.moduleName == 'gsnippetsreviews'}{assign var='jfXid' value='jf-opiniones'}{else}{assign var='jfXid' value="jf-extra-`$extraKey`"}{/if}
                <section {foreach $extra.attr as $key => $val}{if $key == "class"}{$key}="jf-sec product-extracontent-section {$val}"{elseif $key != "id" && $val != ""}{$key}="{$val}"{/if}{/foreach} id="{$jfXid}">
                    <h2 class="jf-sec__title">{$extra.title nofilter}</h2>
                    <div class="section-content">{$extra.content nofilter}</div>
                </section>
            {/foreach}
        {/if}
    </div>

    {if $iqitTheme.pp_accesories == 'tab' && $accessories}
        <section class="product-accessories block block-section">
            <p class="section-title">{l s='You might also like' d='Shop.Theme.Catalog'}</p>
            <div class="section-content swiper swiper-container-wrapper">
                <div class="products products-grid swiper swiper-container swiper-default-carousel">
                    <div class="swiper-wrapper">
                        {foreach from=$accessories item="product_accessory" key="position"}
                            <div class="swiper-slide"> {include file="catalog/_partials/miniatures/product.tpl" product=$product_accessory carousel=true position=$position}</div>
                        {/foreach}
                    </div>
                    <div class="swiper-pagination swiper-pagination-product"></div>
                    <div class="swiper-button-prev"></div>
                    <div class="swiper-button-next"></div>
                </div>
            </div>
        </section>
    {/if}
{/block}

{block name='product_footer' prepend}
    {hook h='displayJosraFichaSticky' product=$product}
{/block}
