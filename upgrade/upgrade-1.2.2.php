<?php
/**
 * 1.2.1 -> 1.2.2: las tarifas de CaixaBank se guardan en la carpeta del módulo (no en var/cache), para poder
 * usarlas de noche, cuando el servicio de CaixaBank está parado (00:00 a 03:00).
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

function upgrade_module_1_2_2($module)
{
    $old = _PS_CACHE_DIR_ . 'josrafichaproducto/';
    $new = _PS_MODULE_DIR_ . 'josrafichaproducto/cache/';
    if (!is_dir($new)) {
        @mkdir($new, 0755, true);
    }
    if (is_dir($old)) {
        foreach ((array) glob($old . 'ccf_*.json') as $file) {
            if ($file && is_file($file)) {
                @rename($file, $new . basename($file));
            }
        }
    }

    return true;
}
