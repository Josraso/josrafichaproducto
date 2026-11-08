<?php
/**
 * Josra Ficha de producto - activar el tema hijo sin "reinstalar" el tema
 *
 * Activar un tema desde Diseño > Tema y logotipo hace que PrestaShop vuelva a aplicar lo que trae el theme.yml:
 * vuelve a colocar los módulos en sus hooks de fábrica (quitando los que hayas puesto tú), borra y crea los
 * tamaños de imagen y aplica la configuración del tema. Con un tema hijo eso se hereda del padre, así que
 * activarlo así deshace tu trabajo. Aquí solo se cambia el tema de la tienda y se copia la configuración
 * guardada del padre (disposiciones de página incluidas) al hijo.
 *
 * @author    Josra
 * @copyright Josra
 * @license   Uso privado
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

class JfThemeSwitch
{
    const CHILD = 'warehousechild';

    protected static function shopId()
    {
        return (int) Context::getContext()->shop->id;
    }

    protected static function childYml()
    {
        $file = _PS_ALL_THEMES_DIR_ . self::CHILD . '/config/theme.yml';
        if (!is_file($file) || !class_exists('Symfony\Component\Yaml\Yaml')) {
            return null;
        }
        try {
            $data = \Symfony\Component\Yaml\Yaml::parse((string) file_get_contents($file));
        } catch (\Exception $e) {
            return null;
        }

        return is_array($data) ? $data : null;
    }

    public static function status()
    {
        $yml = self::childYml();

        return [
            'active' => (string) Context::getContext()->shop->theme_name,
            'child' => self::CHILD,
            'parent' => $yml && !empty($yml['parent']) ? (string) $yml['parent'] : 'warehouse',
            'child_exists' => (bool) $yml,
        ];
    }

    protected static function confFile($theme)
    {
        return _PS_CONFIG_DIR_ . 'themes/' . $theme . '/shop' . self::shopId() . '.json';
    }

    protected static function clearCaches()
    {
        if (method_exists('Tools', 'clearSmartyCache')) {
            Tools::clearSmartyCache();
        }
        if (method_exists('Media', 'clearCache')) {
            Media::clearCache();
        }
        if (method_exists('Tools', 'clearSf2Cache')) {
            Tools::clearSf2Cache();
        }
        $classIndex = _PS_CACHE_DIR_ . 'class_index.php';
        if (is_file($classIndex)) {
            @unlink($classIndex);
        }
    }

    /**
     * @return true|string true o el mensaje de error
     */
    public static function toChild()
    {
        $st = self::status();
        $yml = self::childYml();
        if (!$yml) {
            return 'No se encuentra /themes/' . self::CHILD . '/config/theme.yml';
        }
        if ($st['active'] === self::CHILD) {
            return true;
        }
        if ($st['active'] !== $st['parent']) {
            return 'El tema activo es ' . $st['active'] . ' y el hijo es de ' . $st['parent'] . '.';
        }

        // configuración guardada del padre (la que tiene tus disposiciones de página)
        $parentConf = self::confFile($st['parent']);
        $attrs = is_file($parentConf) ? json_decode((string) file_get_contents($parentConf), true) : null;
        if (!is_array($attrs)) {
            $file = _PS_ALL_THEMES_DIR_ . $st['parent'] . '/config/theme.yml';
            $attrs = \Symfony\Component\Yaml\Yaml::parse((string) file_get_contents($file));
        }
        foreach (['name', 'display_name', 'version', 'author', 'parent'] as $k) {
            if (isset($yml[$k])) {
                $attrs[$k] = $yml[$k];
            }
        }
        $attrs['parent'] = $st['parent'];
        $attrs['assets'] = isset($yml['assets']) ? $yml['assets'] : ['use_parent_assets' => true];
        $attrs['directory'] = _PS_ALL_THEMES_DIR_ . self::CHILD . '/';
        unset($attrs['parent_directory'], $attrs['preview']);

        $dir = dirname(self::confFile(self::CHILD));
        if (!is_dir($dir) && !@mkdir($dir, 0755, true)) {
            return 'No se puede crear ' . $dir;
        }
        if (@file_put_contents(self::confFile(self::CHILD), json_encode($attrs)) === false) {
            return 'No se puede escribir ' . self::confFile(self::CHILD);
        }
        if (!Db::getInstance()->update('shop', ['theme_name' => pSQL(self::CHILD)], '`id_shop` = ' . self::shopId())) {
            return 'No se ha podido cambiar el tema de la tienda.';
        }
        Context::getContext()->shop->theme_name = self::CHILD;
        self::clearCaches();

        return true;
    }

    /**
     * @return true|string
     */
    public static function toParent()
    {
        $st = self::status();
        if ($st['active'] !== self::CHILD) {
            return true;
        }
        if (!is_dir(_PS_ALL_THEMES_DIR_ . $st['parent'])) {
            return 'No se encuentra el tema ' . $st['parent'];
        }
        if (!Db::getInstance()->update('shop', ['theme_name' => pSQL($st['parent'])], '`id_shop` = ' . self::shopId())) {
            return 'No se ha podido cambiar el tema de la tienda.';
        }
        Context::getContext()->shop->theme_name = $st['parent'];
        self::clearCaches();

        return true;
    }
}
