{**
 * Tema hijo Warehouse (Josra) - logo
 *
 * Igual que el de Warehouse, pero el ancho y el alto solo se ponen si PrestaShop los conoce. PrestaShop 9 los
 * saca del archivo del logo y, si no lo encuentra (o no puede medirlo), los deja vacíos: la plantilla de Warehouse
 * daba entonces avisos «Undefined array key "width" / "height"».
 *}
{function renderLogo}
  <a href="{$urls.pages.index}">
    <img class="logo img-fluid"
         src="{$shop.logo}"
         {if isset($iqitTheme.rm_logo) && $iqitTheme.rm_logo != ''} srcset="{$iqitTheme.rm_logo} 2x"{/if}
         alt="{$shop.name}"
         {if !empty($shop.logo_details.width)}width="{$shop.logo_details.width}"{/if}
         {if !empty($shop.logo_details.height)}height="{$shop.logo_details.height}"{/if}
    >
  </a>
{/function}
