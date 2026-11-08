<?php
/**
 * Josra Ficha de producto 1.2.0: colores de la ficha elegibles (Ámbar MTR / Azul / Rojo / los del tema).
 *
 * @author    Josra
 * @copyright Josra
 * @license   Uso privado
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

function upgrade_module_1_2_0($module)
{
    if (Configuration::get('JF_PALETTE') === false) {
        Configuration::updateValue('JF_PALETTE', 'ambar');
    }

    return $module->registerHook('displayHeader');
}
