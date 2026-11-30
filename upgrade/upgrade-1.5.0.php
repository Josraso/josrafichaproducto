<?php
/**
 * 1.5.0: actualizaciones desde el servidor de josra y tema hijo dentro del módulo (se pone al día solo).
 *
 * @author    Josra
 * @copyright Josra
 * @license   Uso privado
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

function upgrade_module_1_5_0($module)
{
    // el tema hijo de la tienda (si lo tiene y hay Warehouse) se pone al día con el del módulo; nunca se activa ni se borra nada
    JfThemeSwitch::autoUpdate();

    return $module->getUpdater()->registerHooks();
}
