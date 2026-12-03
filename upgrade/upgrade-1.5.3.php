<?php
/**
 * 1.5.3: la referencia bajo el título cambia con la combinación (tema hijo 1.3.5).
 *
 * @author    Josra
 * @copyright Josra
 * @license   Uso privado
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

function upgrade_module_1_5_3($module)
{
    // el tema hijo de la tienda (si lo tiene) se pone al día con el del módulo; nunca se activa ni se borra nada
    JfThemeSwitch::autoUpdate();

    return true;
}
