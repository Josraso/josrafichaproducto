<?php
/**
 * Josra Ficha de producto 1.1.0: pestañas abajo, PayPal en el simulador, precio final por opción,
 * destacados automáticos.
 *
 * @author    Josra
 * @copyright Josra
 * @license   Uso privado
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

function upgrade_module_1_1_0($module)
{
    foreach (Josrafichaproducto::defaults() as $k => $v) {
        if (Configuration::get($k) === false) {
            Configuration::updateValue($k, $v);
        }
    }

    return true;
}
