{**
 * Tema hijo warehousechild (Josra) - una opinión de producto en tarjeta.
 * Mantiene las clases e id que usa el JavaScript del módulo para votar y avisar de abusos.
 *}
{assign var='jfNoText' value=(empty($review.review) || (!empty($bt_no_review_text) && $review.review == $bt_no_review_text))}
<article class="jf-rv__item{if $jfNoText && empty($review.title)} is-short{/if}">
    <header class="jf-rv__head">
        <span class="jf-rv__avatar" aria-hidden="true">{$review.customer|trim|truncate:1:''|upper|escape:'htmlall':'UTF-8'}</span>
        <div class="jf-rv__who">
            <strong class="jf-rv__name">{$review.customer|escape:'htmlall':'UTF-8'}</strong>
            <span class="jf-rv__meta">
                <time datetime="{$review.review_date|date_format:'%Y-%m-%d'}">{dateFormat date=$review.review_date|escape:'htmlall':'UTF-8' full=0}</time>
                {if !empty($review.order_link) && !empty($bt_badge_shield)}
                    <span class="jf-rv__verified">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6L9 17l-5-5"/></svg>
                        {$bt_badge_text|escape:'htmlall':'UTF-8'}
                    </span>
                {/if}
            </span>
        </div>
        <span class="jf-stars" style="--jf-pct:{$review.rating*20|intval}%" title="{$review.rating|intval}/5" aria-label="{$review.rating|intval}/5">&#9733;&#9733;&#9733;&#9733;&#9733;</span>
    </header>

    {if !empty($review.title)}
        <h3 class="jf-rv__title">{$review.title|escape:'htmlall':'UTF-8'}</h3>
    {/if}
    {if !$jfNoText}
        <p class="jf-rv__text">{$review.review|escape:'htmlall':'UTF-8'}</p>
    {elseif empty($review.title)}
        <p class="jf-rv__text jf-rv__text--none">{l s='Valoración sin comentario' d='Shop.Theme.Catalog'}</p>
    {/if}

    {if !empty($review.criteria_data)}
        <div class="jf-rv__crit">
            {include file='module:gsnippetsreviews/views/templates/hook/partials/product_review_line_criteria.tpl' rating_criteria=$review.criteria_data}
        </div>
    {/if}

    {if !empty($bt_answer_of_merchant)}
        {foreach from=$bt_answer_of_merchant item=answer}
            {if $answer.id_review == $review.id_review && !empty($answer.answer)}
                <div class="jf-rv__reply">
                    <span class="jf-rv__replyhead">{l s='Respuesta de la tienda' d='Shop.Theme.Catalog'}</span>
                    <p>{$answer.answer|escape:'htmlall':'UTF-8'}</p>
                </div>
            {/if}
        {/foreach}
    {/if}

    {if !empty($bt_fb_share) || !empty($bt_tw_share)}
        <div class="jf-rv__share">
            {if !empty($bt_fb_share)}
                <div class="share_block"><div class="fb-share-button" data-href="{$review.bt_review_alone|escape:'htmlall':'UTF-8'}" data-layout="button_count" data-size="small"><a target="_blank" class="fb-xfbml-parse-ignore"></a></div></div>
            {/if}
            {if !empty($bt_tw_share)}
                <div class="share_block"><a class="twitter-share-button" href="{$review.bt_review_alone|escape:'htmlall':'UTF-8'}" data-url="{$review.bt_review_alone|escape:'htmlall':'UTF-8'}"></a></div>
            {/if}
        </div>
    {/if}

    {if !empty($bt_vote_btn) || !empty($bt_report_abuse_btn)}
        <footer class="jf-rv__foot">
            {if !empty($bt_vote_btn)}
                <span class="jf-rv__vote review-vote">
                    <span class="jf-rv__votelbl">{l s='¿Te ha resultado útil?' d='Shop.Theme.Catalog'}</span>
                    <span class="jf-rv__votebtn">
                        <i class="material-icons spr_vote_up{if !empty($review.customer_voted_up)} spr_voted_up{/if}" role="button" tabindex="0" data-review-id="{$review.id_review|escape:'htmlall':'UTF-8'}" id="vote_up_{$review.id_review|escape:'htmlall':'UTF-8'}">&#xe8dc;</i>
                        <span id="counter_up_{$review.id_review|escape:'htmlall':'UTF-8'}">{if !empty($review.vote_up)}{$review.vote_up|escape:'htmlall':'UTF-8'}{else}0{/if}</span>
                    </span>
                    <span class="jf-rv__votebtn">
                        <i class="material-icons spr_vote_down{if !empty($review.customer_voted_down)} spr_voted_down{/if}" role="button" tabindex="0" data-review-id="{$review.id_review|escape:'htmlall':'UTF-8'}" id="vote_down_{$review.id_review|escape:'htmlall':'UTF-8'}">&#xe8db;</i>
                        <span id="counter_down_{$review.id_review|escape:'htmlall':'UTF-8'}">{if !empty($review.vote_down)}{$review.vote_down|escape:'htmlall':'UTF-8'}{else}0{/if}</span>
                    </span>
                    <span class="jf-rv__already hide" id="spr_already_rated_{$review.id_review|escape:'htmlall':'UTF-8'}">{l s='You\'ve already voted' mod='gsnippetsreviews'}</span>
                </span>
            {/if}
            {if !empty($bt_report_abuse_btn)}
                <span class="jf-rv__report">
                    {if empty($review.is_reported)}
                        <span id="report_block_{$review.id_review|escape:'htmlall':'UTF-8'}" title="{l s='Report an abuse' mod='gsnippetsreviews'}">
                            <i class="material-icons spr_report_abuse" role="button" tabindex="0" data-review-id="{$review.id_review|escape:'htmlall':'UTF-8'}" aria-label="{l s='Report an abuse' mod='gsnippetsreviews'}">&#xe153;</i>
                        </span>
                        <span id="report_block_success_{$review.id_review|escape:'htmlall':'UTF-8'}" class="hide">
                            <i class="material-icons text-success">&#xe86c;</i>
                        </span>
                        <span id="report_block_already_reported_{$review.id_review|escape:'htmlall':'UTF-8'}" class="hide jf-rv__already">{l s='Already reported' mod='gsnippetsreviews'}</span>
                    {/if}
                </span>
            {/if}
        </footer>
    {/if}
</article>
