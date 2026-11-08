{**
 * Josra Ficha de producto - simulador de financiación
 * CaixaBank: tarifas reales de la cuenta (controlador rates del módulo, que usa el propio módulo de CaixaBank).
 * Aplazame: su widget se mueve aquí desde donde lo pinta su módulo.
 *}
<div class="jf-fin" data-jf-fin data-product="{$jf_id_product|intval}" data-attribute="{$jf_id_product_attribute|intval}" hidden>
  <div class="jf-fin__head">
    <span class="jf-fin__title">{l s='Simula tu financiación' mod='josrafichaproducto'}</span>
    <span class="jf-fin__sub">{l s='Respuesta al momento' mod='josrafichaproducto'}</span>
  </div>
  <div class="jf-fin__tabs" role="tablist">
    {if $jf_ccf}<button type="button" class="jf-fin__tab" role="tab" data-jf-tab="ccf" hidden>{l s='Financiación CaixaBank' mod='josrafichaproducto'}</button>{/if}
    {if $jf_aplazame}<button type="button" class="jf-fin__tab" role="tab" data-jf-tab="aplazame" hidden>Aplazame</button>{/if}
    {if $jf_paypal}<button type="button" class="jf-fin__tab" role="tab" data-jf-tab="paypal" hidden>{l s='PayPal en 3 plazos' mod='josrafichaproducto'}</button>{/if}
  </div>
  {if $jf_ccf}
    <div class="jf-fin__pane" data-jf-pane="ccf" hidden>
      {* si nuestras tarifas no llegan, aquí se mete el simulador original del módulo de CaixaBank *}
      <div class="jf-fin__ccf-original" data-jf-ccf-original hidden></div>
      <div data-jf-ccf-own>
      <div class="jf-fin__months" data-jf-months></div>
      <div class="jf-fin__res">
        <div class="jf-fin__big">{l s='Cuota' mod='josrafichaproducto'}<b data-jf-r="cuota"></b><small data-jf-r="enmeses"></small></div>
        <div data-jf-wrap="primera">{l s='1.ª cuota' mod='josrafichaproducto'}<b data-jf-r="primera"></b></div>
        <div>{l s='TIN / TAE' mod='josrafichaproducto'}<b data-jf-r="tintae"></b></div>
        <div>{l s='Total a plazos' mod='josrafichaproducto'}<b data-jf-r="total"></b></div>
      </div>
      <details class="jf-fin__legal">
        <summary><span>{l s='Sujeto a aprobación de la entidad.' mod='josrafichaproducto'}</span> <u>{l s='Ver condiciones' mod='josrafichaproducto'}</u></summary>
        <ul>
          <li>{l s='Número de cuotas' mod='josrafichaproducto'}: <b data-jf-r="plazos"></b></li>
          <li data-jf-wrap="ultima">{l s='Última cuota' mod='josrafichaproducto'}: <b data-jf-r="ultima"></b></li>
          <li>{l s='Coste total del crédito e intereses' mod='josrafichaproducto'}: <b data-jf-r="coste"></b></li>
          <li data-jf-wrap="apertura">{l s='Precio del servicio' mod='josrafichaproducto'}: <b data-jf-r="apertura"></b></li>
        </ul>
        <p data-jf-r="legal"></p>
      </details>
      </div>
    </div>
  {/if}
  {if $jf_aplazame}
    <div class="jf-fin__pane" data-jf-pane="aplazame" hidden><div data-jf-aplazame></div></div>
  {/if}
  {if $jf_paypal}
    <div class="jf-fin__pane" data-jf-pane="paypal" hidden>
      <div class="jf-fin__res jf-fin__res--pp">
        <div class="jf-fin__big"><span data-jf-pp="label"></span><b data-jf-pp="cuota"></b><small data-jf-pp="note"></small></div>
        <div>{l s='Total con PayPal' mod='josrafichaproducto'}<b data-jf-pp="total"></b></div>
      </div>
      <div class="jf-fin__ppmsg" data-jf-paypal></div>
    </div>
  {/if}
</div>
