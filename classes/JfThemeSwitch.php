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

    /* ------------------------------------------------------------------ */
    /*  Tema hijo que viaja dentro del módulo (carpeta theme/warehousechild) */
    /* ------------------------------------------------------------------ */

    public static function bundleDir()
    {
        return _PS_MODULE_DIR_ . 'josrafichaproducto/theme/' . self::CHILD . '/';
    }

    protected static function childDir()
    {
        return _PS_ALL_THEMES_DIR_ . self::CHILD . '/';
    }

    /** Versión que pone el theme.yml (sin depender de Symfony Yaml) */
    protected static function ymlVersion($dir)
    {
        $file = $dir . 'config/theme.yml';
        if (!is_file($file) || !preg_match('/^version:\s*["\']?([0-9][0-9.]*)/m', (string) file_get_contents($file), $m)) {
            return '';
        }

        return $m[1];
    }

    public static function bundledVersion()
    {
        return self::ymlVersion(self::bundleDir());
    }

    public static function installedVersion()
    {
        return self::ymlVersion(self::childDir());
    }

    /** El tema Warehouse (padre del hijo) está subido en /themes */
    public static function parentInstalled()
    {
        return is_file(_PS_ALL_THEMES_DIR_ . 'warehouse/config/theme.yml');
    }

    /** Warehouse es el tema activo o el padre del activo */
    public static function warehouseInUse()
    {
        $active = (string) Context::getContext()->shop->theme_name;

        return $active === 'warehouse' || $active === self::CHILD;
    }

    protected static function bundleFiles()
    {
        $dir = self::bundleDir();
        $files = [];
        if (!is_dir($dir)) {
            return $files;
        }
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS));
        foreach ($it as $item) {
            if ($item->isFile()) {
                $files[] = str_replace('\\', '/', substr($item->getPathname(), strlen($dir)));
            }
        }
        sort($files);

        return $files;
    }

    /**
     * Copia el tema hijo del módulo a /themes/warehousechild. Solo añade y sustituye archivos: no borra nada
     * de lo que ya haya (correos propios de la tienda, etc.) y no lo activa.
     *
     * @return true|string true o el motivo del fallo
     */
    public static function installChild()
    {
        if (!self::parentInstalled()) {
            return 'No se instala el tema hijo porque esta tienda no tiene el tema Warehouse (/themes/warehouse). Este tema hijo solo funciona con Warehouse.';
        }
        $files = self::bundleFiles();
        if (!$files || self::bundledVersion() === '') {
            return 'Falta el tema hijo dentro del módulo (' . self::bundleDir() . '): vuelve a subir el módulo completo.';
        }
        $src = self::bundleDir();
        $dst = self::childDir();
        foreach ($files as $rel) {
            $dir = dirname($dst . $rel);
            if (!is_dir($dir) && !@mkdir($dir, 0755, true)) {
                return 'No se puede crear la carpeta ' . $dir . ' (permisos de /themes).';
            }
            if (!@copy($src . $rel, $dst . $rel)) {
                return 'No se puede copiar ' . $rel . ' en ' . $dst . ' (permisos de /themes). El tema hijo puede haber quedado a medias: vuelve a pulsar el botón cuando lo arregles.';
            }
        }
        self::clearCaches();

        return true;
    }

    /**
     * Si el tema hijo ya está en la tienda y el del módulo es más nuevo, se actualiza solo.
     * En tiendas sin Warehouse o sin el hijo no se hace nada.
     *
     * @return string|null versión a la que se ha actualizado, mensaje de error, o null si no tocaba
     */
    public static function autoUpdate()
    {
        $installed = self::installedVersion();
        $bundled = self::bundledVersion();
        if ($installed === '' || $bundled === '' || !self::parentInstalled() || !version_compare($bundled, $installed, '>')) {
            return null;
        }
        $res = self::installChild();

        return $res === true ? $bundled : $res;
    }

    /** Envía el tema hijo del módulo en un .zip para descargarlo */
    public static function sendZip()
    {
        if (!class_exists('ZipArchive')) {
            return 'No se puede preparar el .zip: falta la extensión zip de PHP en este servidor.';
        }
        $files = self::bundleFiles();
        if (!$files) {
            return 'Falta el tema hijo dentro del módulo: vuelve a subir el módulo completo.';
        }
        $tmp = tempnam(_PS_CACHE_DIR_, 'jfchild');
        $zip = new ZipArchive();
        if ($tmp === false || $zip->open($tmp, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            return 'No se puede crear el .zip en ' . _PS_CACHE_DIR_ . ' (permisos).';
        }
        foreach ($files as $rel) {
            $zip->addFile(self::bundleDir() . $rel, self::CHILD . '/' . $rel);
        }
        $zip->close();
        while (ob_get_level()) {
            ob_end_clean();
        }
        header('Content-Type: application/zip');
        header('Content-Disposition: attachment; filename="' . self::CHILD . '_' . self::bundledVersion() . '.zip"');
        header('Content-Length: ' . filesize($tmp));
        readfile($tmp);
        @unlink($tmp);
        exit;
    }

    /**
     * Dónde pone Warehouse sus pestañas de la ficha (opción del editor de Warehouse); '' si no se puede saber.
     * La parte de abajo del tema hijo (pestañas propias, descripción plegada, destacados) sale con «footer».
     */
    public static function tabsPlacement()
    {
        if (!Module::isEnabled('iqitthemeeditor')) {
            return '';
        }
        $editor = Module::getInstanceByName('iqitthemeeditor');
        if (!$editor || !method_exists($editor, 'getOptions')) {
            return '';
        }
        try {
            $o = $editor->getOptions((string) Configuration::get('iqitthemeed_options'));
        } catch (\Throwable $e) {
            return '';
        }

        return is_array($o) && isset($o['pp_tabs_placement']) ? (string) $o['pp_tabs_placement'] : '';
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
