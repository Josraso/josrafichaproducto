<?php
/**
 * 1.4.0: fuera «Ocultar CaixaBank cuando no esté operativo» (la pestaña aparecía y desaparecía) y colores
 * personalizados / del tema de la tienda.
 *
 * @author    Josra
 * @copyright Josra
 * @license   Uso privado
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

function upgrade_module_1_4_0($module)
{
    Configuration::deleteByName('JF_FIN_CCF_AUTOHIDE');
    // la marca de «CaixaBank no operativo» ya no la quita nadie desde la ficha: se limpia para que no se quede puesta
    if (Configuration::hasKey('JOSRA_CCF_DOWN')) {
        Configuration::updateGlobalValue('JOSRA_CCF_DOWN', 0);
    }
    foreach (Josrafichaproducto::defaults() as $k => $v) {
        if (Configuration::get($k) === false) {
            Configuration::updateValue($k, $v);
        }
    }

    return true;
}
