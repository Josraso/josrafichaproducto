<?php
/**
 * 1.3.0: «Ocultar CaixaBank cuando no esté operativo» (activada por defecto).
 *
 * @author    Josra
 * @copyright Josra
 * @license   Uso privado
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

function upgrade_module_1_3_0($module)
{
    if (Configuration::get('JF_FIN_CCF_AUTOHIDE') === false) {
        Configuration::updateValue('JF_FIN_CCF_AUTOHIDE', 1);
    }

    return true;
}
