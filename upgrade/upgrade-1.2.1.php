<?php
/**
 * Josra Ficha de producto 1.2.1: se borran las tarifas de CaixaBank guardadas, por si alguna era una
 * respuesta vacía (antes se guardaban 3 horas y el simulador salía fuera de su pestaña).
 *
 * @author    Josra
 * @copyright Josra
 * @license   Uso privado
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

function upgrade_module_1_2_1($module)
{
    $dir = _PS_CACHE_DIR_ . 'josrafichaproducto/';
    if (is_dir($dir)) {
        foreach ((array) glob($dir . 'ccf_*.json') as $file) {
            if (is_file($file)) {
                @unlink($file);
            }
        }
    }

    return true;
}
