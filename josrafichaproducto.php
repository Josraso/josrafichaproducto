<?php
/**
 * Josra Ficha de producto
 * Variantes en tarjetas con diferencia de precio y stock, características destacadas, medidas,
 * simulador de financiación (CaixaBank / Aplazame), menú de secciones y barra fija de compra.
 * Pensado para el tema hijo warehousechild, pero sus bloques funcionan en cualquier tema que llame a sus hooks.
 *
 * @author    Josra
 * @copyright Josra
 * @license   Uso privado
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

require_once dirname(__FILE__) . '/classes/JosrafichaproductoUpdater.php';
require_once dirname(__FILE__) . '/classes/JfVariants.php';
require_once dirname(__FILE__) . '/classes/JfThemeSwitch.php';

class Josrafichaproducto extends Module
{
    /** Hooks propios que llama el tema hijo */
    const THEME_HOOKS = [
        'displayJosraFichaVariants' => 'Ficha: variantes en tarjetas',
        'displayJosraFichaChips' => 'Ficha: etiquetas destacadas bajo el resumen',
        'displayJosraFichaFinance' => 'Ficha: simulador de financiación',
        'displayJosraFichaHighlights' => 'Ficha: sección Lo más destacado',
        'displayJosraFichaDims' => 'Ficha: medidas en grande',
        'displayJosraFichaNav' => 'Ficha: menú de secciones',
        'displayJosraFichaSticky' => 'Ficha: barra fija de compra (móvil)',
    ];

    public function __construct()
    {
        $this->name = 'josrafichaproducto';
        $this->tab = 'front_office_features';
        $this->version = '1.5.3';
        $this->author = 'Josra';
        $this->need_instance = 0;
        $this->ps_versions_compliancy = ['min' => '1.7.1.0', 'max' => _PS_VERSION_];
        $this->bootstrap = true;

        parent::__construct();

        $this->displayName = $this->l('Josra Ficha de producto');
        $this->description = $this->l('Variantes en tarjetas con precio y stock, destacados, medidas, simulador de financiación, menú de secciones y barra fija de compra.');
    }

    /* ------------------------------------------------------------------ */
    /*  Instalación                                                        */
    /* ------------------------------------------------------------------ */

    public static function defaults()
    {
        return [
            'JF_VARIANTS' => 1,
            'JF_VARIANTS_PRICE' => 1,
            'JF_VARIANTS_STOCK' => 1,
            'JF_HL_FEATURES' => '',
            'JF_HL_AUTO' => 1,
            'JF_HL_CHIPS' => 4,
            'JF_HL_MAX' => 6,
            'JF_DIM_FEATURES' => '',
            'JF_FIN' => 1,
            'JF_FIN_CCF' => 1,
            'JF_FIN_APLAZAME' => 1,
            'JF_FIN_MONTHS' => 12,
            'JF_FIN_FROM' => 1,
            'JF_FIN_PAYPAL' => 1,
            'JF_VARIANTS_FINAL' => 1,
            'JF_BELOW' => 'tabs',
            'JF_PALETTE' => 'ambar',
            'JF_C_ACCENT' => '#d7261e',
            'JF_C_PRICE' => '#d7261e',
            'JF_C_INK' => '#16171b',
            'JF_C_LINE' => '#ecebe7',
            'JF_NAV' => 1,
            'JF_STICKY' => 1,
            'JF_DESC_COLLAPSE' => 1,
            'JF_DESC_HEIGHT' => 260,
        ];
    }

    public function install()
    {
        if (!parent::install() || !$this->registerHook('actionFrontControllerSetMedia') || !$this->registerHook('displayHeader')
            || !$this->getUpdater()->registerHooks()) {
            return false;
        }
        foreach (array_keys(self::THEME_HOOKS) as $hook) {
            $this->createHook($hook);
            if (!$this->registerHook($hook)) {
                return false;
            }
        }
        foreach (self::defaults() as $k => $v) {
            if (Configuration::get($k) === false) {
                Configuration::updateValue($k, $v);
            }
        }

        return true;
    }

    public function uninstall()
    {
        $this->getUpdater()->notifyUninstall();
        foreach (array_keys(self::defaults()) as $k) {
            Configuration::deleteByName($k);
        }
        foreach (['_UPD_TS', '_UPD_INFO', '_UPD_SU', '_UPD_LT'] as $k) {
            Configuration::deleteByName('JOSRAFICHAPRODUCTO' . $k);
        }

        return parent::uninstall();
    }

    public function getUpdater()
    {
        return new JosrafichaproductoUpdater($this);
    }

    /** Aviso al servidor de actualizaciones (solo en el back-office) */
    public function hookActionAdminControllerSetMedia($params)
    {
        $this->getUpdater()->maybePing();
    }

    /** PS 8.1+: la versión nueva aparece en Gestor de módulos > Actualizaciones */
    public function hookActionListModules($params)
    {
        return $this->getUpdater()->getNativeModuleList();
    }

    /** Crea el hook con título legible (en Diseño > Posiciones se ve bien) */
    protected function createHook($name)
    {
        if (Hook::getIdByName($name)) {
            return;
        }
        $hook = new Hook();
        $hook->name = $name;
        $hook->title = self::THEME_HOOKS[$name];
        $hook->description = 'Josra Ficha de producto';
        $hook->position = 1;
        $hook->add();
    }

    /* ------------------------------------------------------------------ */
    /*  Utilidades                                                         */
    /* ------------------------------------------------------------------ */

    public static function ids($csv)
    {
        return array_values(array_filter(array_map('intval', explode(',', (string) $csv))));
    }

    public function formatPrice($amount)
    {
        $currency = $this->context->currency;
        if (method_exists($this->context, 'getCurrentLocale') && $this->context->getCurrentLocale()) {
            return $this->context->getCurrentLocale()->formatPrice((float) $amount, $currency->iso_code);
        }

        return Tools::displayPrice((float) $amount, $currency);
    }

    protected function productIdFrom($params)
    {
        if (empty($params['product'])) {
            return (int) Tools::getValue('id_product');
        }
        $p = $params['product'];
        if (is_object($p) && !($p instanceof ArrayAccess)) {
            return (int) $p->id;
        }

        return isset($p['id_product']) ? (int) $p['id_product'] : (isset($p['id']) ? (int) $p['id'] : 0);
    }

    protected function attributeIdFrom($params)
    {
        if (!empty($params['product']) && (is_array($params['product']) || $params['product'] instanceof ArrayAccess)
            && isset($params['product']['id_product_attribute'])) {
            return (int) $params['product']['id_product_attribute'];
        }

        return (int) Tools::getValue('id_product_attribute');
    }

    /**
     * Características del producto elegidas en la configuración, en el orden de la configuración
     *
     * @return array [['id_feature', 'name', 'value'], ...]
     */
    protected function chosenFeatures($idProduct, $csv, $auto = false)
    {
        $want = self::ids($csv);
        if (!$want && $auto && $idProduct) {
            // sin elegir en la configuración: las características del producto por su orden
            $want = array_map('intval', array_column((array) Db::getInstance()->executeS('SELECT DISTINCT fp.`id_feature`
                FROM `' . _DB_PREFIX_ . 'feature_product` fp
                INNER JOIN `' . _DB_PREFIX_ . 'feature` f ON (f.`id_feature` = fp.`id_feature`)
                WHERE fp.`id_product` = ' . (int) $idProduct . ' AND fp.`id_feature` NOT IN (0' . (self::ids(Configuration::get('JF_DIM_FEATURES')) ? ',' . implode(',', self::ids(Configuration::get('JF_DIM_FEATURES'))) : '') . ')
                ORDER BY f.`position`'), 'id_feature'));
        }
        if (!$want || !$idProduct) {
            return [];
        }
        $rows = Db::getInstance()->executeS('SELECT fp.`id_feature`, fl.`name`, fvl.`value`
            FROM `' . _DB_PREFIX_ . 'feature_product` fp
            INNER JOIN `' . _DB_PREFIX_ . 'feature_lang` fl ON (fl.`id_feature` = fp.`id_feature` AND fl.`id_lang` = ' . (int) $this->context->language->id . ')
            INNER JOIN `' . _DB_PREFIX_ . 'feature_value_lang` fvl ON (fvl.`id_feature_value` = fp.`id_feature_value` AND fvl.`id_lang` = ' . (int) $this->context->language->id . ')
            WHERE fp.`id_product` = ' . (int) $idProduct . ' AND fp.`id_feature` IN (' . implode(',', $want) . ')');
        $byFeature = [];
        foreach ((array) $rows as $r) {
            $id = (int) $r['id_feature'];
            if (!isset($byFeature[$id])) {
                $byFeature[$id] = ['id_feature' => $id, 'name' => $r['name'], 'value' => $r['value']];
            } else {
                $byFeature[$id]['value'] .= ', ' . $r['value'];
            }
        }
        $out = [];
        foreach ($want as $id) {
            if (isset($byFeature[$id]) && trim($byFeature[$id]['value']) !== '') {
                $out[] = $byFeature[$id];
            }
        }

        return $out;
    }

    /* ------------------------------------------------------------------ */
    /*  Front                                                              */
    /* ------------------------------------------------------------------ */

    /**
     * PrestaShop 9 pinta los filtros (ps_facetedsearch) de las categorías antes de que Warehouse cargue sus
     * opciones en displayHeader (para los datos estructurados), y la plantilla de filtros de Warehouse daba
     * avisos «Undefined array key iqitTheme». Se cargan antes, solo en los listados y si aún no están.
     */
    protected function preloadWarehouseOptions($controller)
    {
        if (!($controller instanceof ProductListingFrontController) || $this->context->smarty->getTemplateVars('iqitTheme')
            || !Module::isEnabled('iqitthemeeditor')) {
            return;
        }
        $editor = Module::getInstanceByName('iqitthemeeditor');
        if (!$editor || !method_exists($editor, 'getOptions')) {
            return;
        }
        try {
            $options = $editor->getOptions((string) Configuration::get('iqitthemeed_options'));
            if (is_array($options)) {
                $this->context->smarty->assign('iqitTheme', $options);
            }
        } catch (\Throwable $e) {
            // sin opciones: Warehouse las carga después como siempre
        }
    }

    public function hookActionFrontControllerSetMedia()
    {
        $controller = $this->context->controller;
        $this->preloadWarehouseOptions($controller);
        if (!isset($controller->php_self) || $controller->php_self !== 'product') {
            return;
        }
        $this->context->smarty->assign('jf_conf', [
            'below' => Configuration::get('JF_BELOW') === 'sections' ? 'sections' : 'tabs',
            // el tema hijo solo pinta el widget de opiniones si el módulo está activo
            'spr' => (bool) Module::isEnabled('gsnippetsreviews'),
        ]);
        $controller->registerStylesheet('module-josrafichaproducto', 'modules/' . $this->name . '/views/css/front.css', ['media' => 'all', 'priority' => 900]);
        $controller->registerJavascript('module-josrafichaproducto', 'modules/' . $this->name . '/views/js/front.js', ['position' => 'bottom', 'priority' => 900]);
        Media::addJsDef(['josraficha' => [
            'ratesUrl' => $this->context->link->getModuleLink($this->name, 'rates', [], true),
            'months' => (int) Configuration::get('JF_FIN_MONTHS'),
            'from' => (bool) Configuration::get('JF_FIN_FROM'),
            'descCollapse' => (bool) Configuration::get('JF_DESC_COLLAPSE'),
            'descHeight' => max(120, (int) Configuration::get('JF_DESC_HEIGHT')),
            'palette' => (string) Configuration::get('JF_PALETTE'),
            'txt' => [
                'month' => $this->l('/mes'),
                'months' => $this->l('meses'),
                'from' => $this->l('o desde %s/mes'),
                'calc' => $this->l('calcular'),
                'readMore' => $this->l('Leer la descripción completa'),
                'readLess' => $this->l('Mostrar menos'),
                'adding' => $this->l('Añadiendo…'),
                'added' => $this->l('¡Añadido al carrito!'),
                'payIn' => $this->l('%n pagos de'),
                'noInterest' => $this->l('sin intereses'),
            ],
        ]]);
    }

    /** Colores de la ficha (variables CSS); 'tema' = los que ponga ficha.css del tema hijo */
    public static function palettes()
    {
        return [
            'ambar' => ['accent' => '#f6b800', 'accent-dark' => '#e3a700', 'accent-soft' => '#fff6d6', 'accent-text' => '#8a6100',
                'on-accent' => '#1b1b1f', 'price' => '#d7261e', 'ink' => '#1b1b1f', 'line' => '#ececef', 'soft' => '#f6f6f8',
                'accent-shadow' => 'rgba(246,184,0,.35)'],
            'azul' => ['accent' => '#143ab5', 'accent-dark' => '#0f2c8c', 'accent-soft' => '#eaf0ff', 'accent-text' => '#143ab5',
                'on-accent' => '#ffffff', 'price' => '#143ab5', 'ink' => '#141a2b', 'line' => '#e6eaf3', 'soft' => '#f3f6fc',
                'accent-shadow' => 'rgba(20,58,181,.28)'],
            'rojo' => ['accent' => '#d7261e', 'accent-dark' => '#a91a14', 'accent-soft' => '#fdeeea', 'accent-text' => '#d7261e',
                'on-accent' => '#ffffff', 'price' => '#d7261e', 'ink' => '#16171b', 'line' => '#ecebe7', 'soft' => '#f6f5f2',
                'accent-shadow' => 'rgba(215,38,30,.25)'],
        ];
    }

    /** Campos de color de la paleta personalizada */
    const CUSTOM_COLORS = ['JF_C_ACCENT', 'JF_C_PRICE', 'JF_C_INK', 'JF_C_LINE'];

    /** Paletas que se pueden elegir (las de serie + personalizada, la del tema hijo y la del tema activo) */
    public static function paletteKeys()
    {
        return array_merge(array_keys(self::palettes()), ['custom', 'auto', 'tema']);
    }

    public static function isHex($c)
    {
        return (bool) preg_match('/^#[0-9a-fA-F]{6}$/', (string) $c);
    }

    protected static function rgb($hex)
    {
        $hex = ltrim($hex, '#');

        return [hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2))];
    }

    /** Mezcla un color con otro: $w = cuánto del segundo (0..1) */
    protected static function mix($hex, $with, $w)
    {
        $a = self::rgb($hex);
        $b = self::rgb($with);
        $out = '#';
        for ($i = 0; $i < 3; ++$i) {
            $out .= sprintf('%02x', (int) round($a[$i] * (1 - $w) + $b[$i] * $w));
        }

        return $out;
    }

    /** Luminosidad relativa (0 negro, 1 blanco) */
    protected static function luma($hex)
    {
        $c = self::rgb($hex);

        return (0.2126 * $c[0] + 0.7152 * $c[1] + 0.0722 * $c[2]) / 255;
    }

    /** Paleta completa a partir de los 4 colores elegidos: el resto se calcula */
    public static function paletteFrom($accent, $price, $ink, $line)
    {
        $c = self::rgb($accent);
        $light = self::luma($accent) > 0.6;

        return [
            'accent' => $accent,
            'accent-dark' => self::mix($accent, '#000000', 0.18),
            'accent-soft' => self::mix($accent, '#ffffff', 0.9),
            // con un acento claro (amarillo...) el texto sobre blanco va más oscuro para que se lea
            'accent-text' => $light ? self::mix($accent, '#000000', 0.45) : $accent,
            'on-accent' => $light ? $ink : '#ffffff',
            'price' => $price,
            'ink' => $ink,
            'line' => $line,
            'soft' => self::mix($line, '#ffffff', 0.5),
            'accent-shadow' => 'rgba(' . $c[0] . ',' . $c[1] . ',' . $c[2] . ',.28)',
        ];
    }

    protected function customPalette()
    {
        $d = self::defaults();
        $v = [];
        foreach (self::CUSTOM_COLORS as $k) {
            $c = (string) Configuration::get($k);
            $v[] = self::isHex($c) ? strtolower($c) : $d[$k];
        }

        return self::paletteFrom($v[0], $v[1], $v[2], $v[3]);
    }

    public function hookDisplayHeader()
    {
        $controller = $this->context->controller;
        if (!isset($controller->php_self) || $controller->php_self !== 'product') {
            return '';
        }
        $all = self::palettes();
        $key = (string) Configuration::get('JF_PALETTE');
        if ($key === 'custom') {
            $colors = $this->customPalette();
        } elseif (isset($all[$key])) {
            $colors = $all[$key];
        } else {
            // 'tema': los de ficha.css del tema hijo; 'auto': los toma el JS del tema activo
            return '';
        }
        $css = '';
        foreach ($colors as $k => $v) {
            $css .= '--jf-' . $k . ':' . $v . ';';
        }

        return '<style id="jf-palette">html:root{' . $css . '}</style>';
    }

    public function hookDisplayJosraFichaVariants($params)
    {
        if (!Configuration::get('JF_VARIANTS') || empty($params['groups']) || !is_array($params['groups'])) {
            return '';
        }
        $idProduct = $this->productIdFrom($params);
        if (!$idProduct) {
            return '';
        }
        $groups = JfVariants::build($this, $idProduct, $params['groups'],
            (bool) Configuration::get('JF_VARIANTS_PRICE'), (bool) Configuration::get('JF_VARIANTS_STOCK'),
            (bool) Configuration::get('JF_VARIANTS_FINAL'), $this->attributeIdFrom($params));
        if (!$groups) {
            return '';
        }
        $this->context->smarty->assign(['jf_groups' => $groups, 'jf_show_price' => (bool) Configuration::get('JF_VARIANTS_PRICE')]);

        return $this->fetch('module:' . $this->name . '/views/templates/hook/variants.tpl');
    }

    public function hookDisplayJosraFichaChips($params)
    {
        $max = (int) Configuration::get('JF_HL_CHIPS');
        $features = $max > 0 ? array_slice($this->chosenFeatures($this->productIdFrom($params), Configuration::get('JF_HL_FEATURES'), (bool) Configuration::get('JF_HL_AUTO')), 0, $max) : [];
        if (!$features) {
            return '';
        }
        $this->context->smarty->assign(['jf_features' => $features]);

        return $this->fetch('module:' . $this->name . '/views/templates/hook/chips.tpl');
    }

    public function hookDisplayJosraFichaHighlights($params)
    {
        $max = max(1, (int) Configuration::get('JF_HL_MAX'));
        $features = array_slice($this->chosenFeatures($this->productIdFrom($params), Configuration::get('JF_HL_FEATURES'), (bool) Configuration::get('JF_HL_AUTO')), 0, $max);
        if (!$features) {
            return '';
        }
        $name = '';
        if (!empty($params['product']['name'])) {
            $name = $params['product']['name'];
        }
        $this->context->smarty->assign(['jf_features' => $features, 'jf_product_name' => $name]);

        return $this->fetch('module:' . $this->name . '/views/templates/hook/highlights.tpl');
    }

    public function hookDisplayJosraFichaDims($params)
    {
        $features = $this->chosenFeatures($this->productIdFrom($params), Configuration::get('JF_DIM_FEATURES'));
        if (!$features) {
            return '';
        }
        $this->context->smarty->assign(['jf_features' => $features]);

        return $this->fetch('module:' . $this->name . '/views/templates/hook/dims.tpl');
    }

    public function hookDisplayJosraFichaFinance($params)
    {
        if (!Configuration::get('JF_FIN')) {
            return '';
        }
        $ccf = Configuration::get('JF_FIN_CCF') && Module::isEnabled('caixabankconsumerfinance')
            && Configuration::get('CCF_STORE_CODE') && Configuration::get('CCF_SHOW_PRODUCT_PAGE_SWITCH');
        $aplazame = Configuration::get('JF_FIN_APLAZAME') && Module::isEnabled('aplazame');
        $paypal = Configuration::get('JF_FIN_PAYPAL') && (Module::isEnabled('josrapaypal') || Module::isEnabled('paypal') || Module::isEnabled('ps_checkout'));
        if (!$ccf && !$aplazame && !$paypal) {
            return '';
        }
        $this->context->smarty->assign([
            'jf_ccf' => (bool) $ccf,
            'jf_aplazame' => (bool) $aplazame,
            'jf_paypal' => (bool) $paypal,
            'jf_id_product' => $this->productIdFrom($params),
            'jf_id_product_attribute' => $this->attributeIdFrom($params),
        ]);

        return $this->fetch('module:' . $this->name . '/views/templates/hook/finance.tpl');
    }

    public function hookDisplayJosraFichaNav($params)
    {
        if (!Configuration::get('JF_NAV')) {
            return '';
        }
        $sections = isset($params['sections']) && is_array($params['sections']) ? $params['sections'] : [];
        if (!$sections) {
            return '';
        }
        $this->context->smarty->assign(['jf_sections' => $sections]);

        return $this->fetch('module:' . $this->name . '/views/templates/hook/nav.tpl');
    }

    public function hookDisplayJosraFichaSticky($params)
    {
        if (!Configuration::get('JF_STICKY')) {
            return '';
        }

        return $this->fetch('module:' . $this->name . '/views/templates/hook/sticky.tpl');
    }

    /* ------------------------------------------------------------------ */
    /*  Configuración                                                      */
    /* ------------------------------------------------------------------ */

    public function getContent()
    {
        $updater = $this->getUpdater();
        $out = $updater->processRequest();
        if (Tools::getValue('jf_child_zip')) {
            $res = JfThemeSwitch::sendZip();
            $out .= $this->displayError($res);
        }
        if (Tools::isSubmit('submitJfChildInstall')) {
            $res = JfThemeSwitch::installChild();
            $out .= $res === true
                ? $this->displayConfirmation(sprintf($this->l('Tema hijo %s copiado en /themes/warehousechild. Ahora puedes activarlo con el botón «Activar tema hijo».'), JfThemeSwitch::bundledVersion()))
                : $this->displayError($res);
        } else {
            // el tema hijo de la tienda se pone al día solo con el que trae el módulo (sin activar ni borrar nada)
            $res = JfThemeSwitch::autoUpdate();
            if ($res !== null) {
                $out .= preg_match('/^[0-9.]+$/', $res)
                    ? $this->displayConfirmation(sprintf($this->l('Tema hijo actualizado a la versión %s.'), $res))
                    : $this->displayError($res);
            }
        }
        if (Tools::isSubmit('submitJosraFicha')) {
            foreach (self::defaults() as $k => $v) {
                if (in_array($k, ['JF_HL_FEATURES', 'JF_DIM_FEATURES'], true)) {
                    $vals = Tools::getValue($k . '_list');
                    Configuration::updateValue($k, implode(',', array_map('intval', is_array($vals) ? $vals : [])));
                } elseif ($k === 'JF_PALETTE') {
                    $p = (string) Tools::getValue($k);
                    Configuration::updateValue($k, in_array($p, self::paletteKeys(), true) ? $p : 'ambar');
                } elseif (in_array($k, self::CUSTOM_COLORS, true)) {
                    $c = trim((string) Tools::getValue($k));
                    Configuration::updateValue($k, self::isHex($c) ? strtolower($c) : $v);
                } elseif ($k === 'JF_BELOW') {
                    Configuration::updateValue($k, Tools::getValue($k) === 'sections' ? 'sections' : 'tabs');
                } elseif (in_array($k, ['JF_HL_CHIPS', 'JF_HL_MAX', 'JF_FIN_MONTHS', 'JF_DESC_HEIGHT'], true)) {
                    Configuration::updateValue($k, max(0, (int) Tools::getValue($k)));
                } else {
                    Configuration::updateValue($k, (int) (bool) Tools::getValue($k));
                }
            }
            $out .= $this->displayConfirmation($this->l('Ajustes guardados.'));
        }
        if (Tools::isSubmit('submitJfThemeChild') || Tools::isSubmit('submitJfThemeParent')) {
            $res = Tools::isSubmit('submitJfThemeChild') ? JfThemeSwitch::toChild() : JfThemeSwitch::toParent();
            $out .= $res === true
                ? $this->displayConfirmation(Tools::isSubmit('submitJfThemeChild')
                    ? $this->l('Tema hijo activado. Se han conservado las posiciones de los módulos, los tamaños de imagen y las disposiciones de página.')
                    : $this->l('Vuelto al tema Warehouse.'))
                : $this->displayError($res);
        }

        $info = $updater->getInfo();
        $panel = $updater->renderPanel();
        $forms = $this->renderThemeForm() . $this->renderForm();

        return !empty($info['update_available']) ? $out . $panel . $forms : $out . $forms . $panel;
    }

    protected function featureOptions()
    {
        $opts = [];
        foreach (Feature::getFeatures((int) $this->context->language->id) as $f) {
            $opts[] = ['id' => (int) $f['id_feature'], 'name' => $f['name']];
        }

        return $opts;
    }

    protected function sw($name, $label, $desc = '')
    {
        $input = [
            'type' => version_compare(_PS_VERSION_, '1.6', '>=') ? 'switch' : 'radio',
            'label' => $label,
            'name' => $name,
            'is_bool' => true,
            'values' => [
                ['id' => $name . '_on', 'value' => 1, 'label' => $this->l('Sí')],
                ['id' => $name . '_off', 'value' => 0, 'label' => $this->l('No')],
            ],
        ];
        if ($desc !== '') {
            $input['desc'] = $desc;
        }

        return $input;
    }

    protected function renderForm()
    {
        $features = $this->featureOptions();
        $ccfInstalled = Module::isInstalled('caixabankconsumerfinance');
        $aplInstalled = Module::isInstalled('aplazame');

        $forms = [];
        $forms[] = ['form' => [
            'legend' => ['title' => $this->l('Variantes'), 'icon' => 'icon-th-large'],
            'input' => [
                $this->sw('JF_VARIANTS', $this->l('Variantes en tarjetas'), $this->l('Cada opción en una tarjeta en lugar del desplegable. Si lo desactivas se ven como las pinta el tema.')),
                $this->sw('JF_VARIANTS_PRICE', $this->l('Diferencia de precio'), $this->l('Muestra en cada opción cuánto sube o baja el precio respecto a lo elegido ("Incluido", "+45,00 €").')),
                $this->sw('JF_VARIANTS_STOCK', $this->l('Avisar de sin stock'), $this->l('Las opciones sin stock salen tachadas con "Sin stock" (o "Bajo pedido" si se pueden pedir sin stock).')),
                $this->sw('JF_VARIANTS_FINAL', $this->l('Precio final en cada opción'), $this->l('En las opciones que cambian el precio, además de la diferencia se ve el precio total con esa opción.')),
            ],
            'submit' => ['title' => $this->l('Guardar'), 'name' => 'submitJosraFicha'],
        ]];
        $forms[] = ['form' => [
            'legend' => ['title' => $this->l('Destacados y medidas'), 'icon' => 'icon-star'],
            'description' => $this->l('Salen de las características de cada producto (Catálogo > Atributos y características). Si un producto no tiene alguna, simplemente no se muestra.'),
            'input' => [
                ['type' => 'select', 'label' => $this->l('Características destacadas'), 'name' => 'JF_HL_FEATURES_list[]', 'id' => 'JF_HL_FEATURES_list', 'multiple' => true, 'size' => 10,
                    'options' => ['query' => $features, 'id' => 'id', 'name' => 'name'],
                    'desc' => $this->l('Las primeras salen como etiquetas bajo el resumen y todas en la sección "Lo más destacado". Salen en el orden de las características en el catálogo. Ctrl + clic para elegir varias.')],
                $this->sw('JF_HL_AUTO', $this->l('Si no eliges ninguna, usar las del producto'), $this->l('Sin características destacadas elegidas, se usan las del propio producto en su orden (sin las de medidas).')),
                ['type' => 'text', 'label' => $this->l('Etiquetas bajo el resumen'), 'name' => 'JF_HL_CHIPS', 'class' => 'fixed-width-sm', 'desc' => $this->l('Cuántas destacadas se ven como etiquetas (0 = ninguna).')],
                ['type' => 'text', 'label' => $this->l('Máximo en "Lo más destacado"'), 'name' => 'JF_HL_MAX', 'class' => 'fixed-width-sm'],
                ['type' => 'select', 'label' => $this->l('Medidas en grande'), 'name' => 'JF_DIM_FEATURES_list[]', 'id' => 'JF_DIM_FEATURES_list', 'multiple' => true, 'size' => 8,
                    'options' => ['query' => $features, 'id' => 'id', 'name' => 'name'],
                    'desc' => $this->l('Por ejemplo altura del asiento, del manillar y distancia entre ejes. Se ven en recuadros junto a la ficha técnica. Ctrl + clic para elegir varias.')],
            ],
            'submit' => ['title' => $this->l('Guardar'), 'name' => 'submitJosraFicha'],
        ]];
        $finInputs = [
            $this->sw('JF_FIN', $this->l('Simulador de financiación'), $this->l('Agrupa en una tarjeta con pestañas los simuladores de los módulos de financiación que tengas. Si la tienda no tiene ninguno (o ninguno ofrece financiación para ese producto) no sale nada.')),
            $this->sw('JF_FIN_CCF', $this->l('Pestaña Financiación CaixaBank'), $ccfInstalled
                ? $this->l('Usa las tarifas reales de tu cuenta (módulo caixabankconsumerfinance): el cliente elige los meses y ve cuota, TIN/TAE y total.')
                : $this->l('El módulo caixabankconsumerfinance no está instalado.')),
            $this->sw('JF_FIN_APLAZAME', $this->l('Pestaña Aplazame'), $aplInstalled
                ? $this->l('Muestra dentro de la pestaña el simulador del propio módulo de Aplazame.')
                : $this->l('El módulo aplazame no está instalado.')),
            ['type' => 'text', 'label' => $this->l('Meses elegidos al entrar'), 'name' => 'JF_FIN_MONTHS', 'class' => 'fixed-width-sm', 'suffix' => $this->l('meses'),
                'desc' => $this->l('Si la entidad no ofrece ese plazo se elige el más cercano.')],
            $this->sw('JF_FIN_PAYPAL', $this->l('Pestaña PayPal (paga en 3 plazos)'), $this->l('Si tu módulo de PayPal (josrapaypal o el oficial) pinta en la ficha el mensaje "Paga en 3 plazos", se mueve aquí y se ven los 3 pagos en grande. Si no lo pinta, la pestaña no sale.')),
            $this->sw('JF_FIN_FROM', $this->l('"o desde X €/mes" bajo el precio'), $this->l('La cuota más baja de CaixaBank, debajo del precio.')),
        ];
        $forms[] = ['form' => [
            'legend' => ['title' => $this->l('Financiación'), 'icon' => 'icon-credit-card'],
            'input' => $finInputs,
            'submit' => ['title' => $this->l('Guardar'), 'name' => 'submitJosraFicha'],
        ]];
        $forms[] = ['form' => [
            'legend' => ['title' => $this->l('Navegación'), 'icon' => 'icon-list'],
            'input' => [
                ['type' => 'select', 'label' => $this->l('Colores de la ficha'), 'name' => 'JF_PALETTE',
                    'options' => ['query' => [
                        ['id' => 'ambar', 'name' => $this->l('Ámbar MTR (botones ámbar, precios en rojo)')],
                        ['id' => 'azul', 'name' => $this->l('Azul (botones y precios azules)')],
                        ['id' => 'rojo', 'name' => $this->l('Rojo carrera')],
                        ['id' => 'custom', 'name' => $this->l('Personalizados (los colores de abajo)')],
                        ['id' => 'auto', 'name' => $this->l('Los del tema de la tienda (botón de comprar y precio)')],
                        ['id' => 'tema', 'name' => $this->l('Los del tema hijo (ficha.css)')],
                    ], 'id' => 'id', 'name' => 'name'],
                    'desc' => $this->l('«Los del tema de la tienda» copia en la ficha el color del botón de comprar, del precio y del texto tal como los tengas en el editor de Warehouse (o en el tema que uses), y se adapta solo si los cambias allí.')],
                ['type' => 'color', 'label' => $this->l('Personalizado: color principal'), 'name' => 'JF_C_ACCENT', 'size' => 20,
                    'desc' => $this->l('Botones, opción elegida, pestañas y etiquetas. Los tonos suaves y oscuros se calculan solos. Solo se usan con «Personalizados».')],
                ['type' => 'color', 'label' => $this->l('Personalizado: precio'), 'name' => 'JF_C_PRICE', 'size' => 20],
                ['type' => 'color', 'label' => $this->l('Personalizado: texto'), 'name' => 'JF_C_INK', 'size' => 20],
                ['type' => 'color', 'label' => $this->l('Personalizado: bordes'), 'name' => 'JF_C_LINE', 'size' => 20],
                ['type' => 'select', 'label' => $this->l('Parte de abajo'), 'name' => 'JF_BELOW',
                    'options' => ['query' => [
                        ['id' => 'tabs', 'name' => $this->l('En pestañas (Ficha técnica, Descripción, Descargas, Marca...)')],
                        ['id' => 'sections', 'name' => $this->l('En línea, una sección debajo de otra, con menú')],
                    ], 'id' => 'id', 'name' => 'name'],
                    'desc' => $this->l('"Lo más destacado" sale siempre encima, fuera de las pestañas.')],
                $this->sw('JF_NAV', $this->l('Menú de secciones'), $this->l('Solo en línea: barra con Destacado / Ficha técnica / Descripción que se queda arriba al bajar, con el precio y el botón de comprar.')),
                $this->sw('JF_STICKY', $this->l('Barra fija de compra en móvil'), $this->l('Al pasar el botón de comprar aparece abajo una barra con el precio y "Añadir al carrito".')),
                $this->sw('JF_DESC_COLLAPSE', $this->l('Descripción larga plegada'), $this->l('Se ve el principio y un botón para leerla entera.')),
                ['type' => 'text', 'label' => $this->l('Altura visible de la descripción'), 'name' => 'JF_DESC_HEIGHT', 'class' => 'fixed-width-sm', 'suffix' => 'px'],
            ],
            'submit' => ['title' => $this->l('Guardar'), 'name' => 'submitJosraFicha'],
        ]];

        $values = [];
        foreach (self::defaults() as $k => $v) {
            $values[$k] = Configuration::get($k);
        }
        $values['JF_HL_FEATURES_list[]'] = self::ids(Configuration::get('JF_HL_FEATURES'));
        $values['JF_DIM_FEATURES_list[]'] = self::ids(Configuration::get('JF_DIM_FEATURES'));

        $h = $this->helper('submitJosraFicha');
        $h->tpl_vars = ['fields_value' => $values, 'languages' => $this->context->controller->getLanguages(), 'id_language' => $this->context->language->id];

        return $h->generateForm($forms);
    }

    /** URL completa de la configuración (en PS 8/9 una relativa da 404) */
    protected function configUrl()
    {
        $adminDir = defined('_PS_ADMIN_DIR_') ? basename(_PS_ADMIN_DIR_) . '/' : '';

        return Tools::getShopDomainSsl(true) . __PS_BASE_URI__ . $adminDir . 'index.php?controller=AdminModules&configure=' . $this->name
            . '&token=' . Tools::getAdminTokenLite('AdminModules');
    }

    /** Bloque de arriba: para qué sirve, qué necesita (Warehouse + tema hijo) y en qué estado está esta tienda */
    protected function renderThemeForm()
    {
        $st = array_map(function ($v) {
            return is_string($v) ? htmlspecialchars($v, ENT_QUOTES, 'UTF-8') : $v;
        }, JfThemeSwitch::status());
        $bundled = JfThemeSwitch::bundledVersion();
        $installed = JfThemeSwitch::installedVersion();
        $hasParent = JfThemeSwitch::parentInstalled();
        $placement = JfThemeSwitch::tabsPlacement();
        $e = function ($t) {
            return htmlspecialchars($t, ENT_QUOTES, 'UTF-8');
        };

        $intro = '<p>' . $e($this->l('Este módulo cambia la ficha de producto: variantes en tarjetas con precio y stock, destacados, medidas, simulador de financiación, descripción plegada, menú de secciones y barra fija de compra.')) . '</p>'
            . '<p><strong>' . $e($this->l('Solo funciona con el tema Warehouse y su tema hijo «warehousechild»')) . '</strong> '
            . $e($this->l('(el tema hijo va dentro de este módulo). Es el tema hijo el que pinta los bloques del módulo: con otro tema o sin el hijo activo, el módulo no muestra nada en la tienda.')) . '</p>'
            . '<ol style="margin:0 0 10px 18px;padding:0">'
            . '<li>' . $e($this->l('Pulsa «Instalar tema hijo» (lo copia en /themes/warehousechild; no borra nada).')) . '</li>'
            . '<li>' . $e($this->l('Pulsa «Activar tema hijo». No lo actives desde Diseño > Tema y logotipo: allí PrestaShop recoloca los módulos y rehace los tamaños de imagen.')) . '</li>'
            . '<li>' . $e($this->l('Ajusta abajo lo que quieras ver en la ficha.')) . '</li>'
            . '</ol>'
            . '<p>' . $e($this->l('Cuando el módulo se actualiza, el tema hijo de la tienda se pone al día solo al abrir esta configuración.')) . '</p>';

        if (!$hasParent) {
            $state = '<div class="alert alert-danger">' . $e($this->l('Esta tienda no tiene el tema Warehouse (/themes/warehouse). El módulo no puede funcionar aquí: necesita Warehouse y su tema hijo.')) . '</div>';
        } else {
            $rows = [];
            $rows[] = sprintf($this->l('Tema activo: %s.'), '<strong>' . $st['active'] . '</strong>');
            $rows[] = $installed !== ''
                ? sprintf($this->l('Tema hijo en la tienda: versión %s (el módulo trae la %s).'), $e($installed), $e($bundled))
                : $e($this->l('El tema hijo no está instalado en esta tienda.'));
            $state = '<ul style="margin:0 0 10px 18px;padding:0"><li>' . implode('</li><li>', $rows) . '</li></ul>';
            if ($st['active'] === $st['child'] && $placement !== '' && $placement !== 'footer') {
                $state .= '<div class="alert alert-info">' . $e($this->l('En el editor de Warehouse las pestañas de la ficha no están en el pie de página, así que abajo se ven las pestañas de Warehouse y no las del tema hijo (con su descripción plegada y «Lo más destacado»). Todo lo demás funciona igual, también «Ver descripción completa». Para ver las del tema hijo: editor de Warehouse > Producto > posición de las pestañas en el pie.')) . '</div>';
            } elseif ($st['active'] !== $st['child'] && $st['active'] !== $st['parent']) {
                $state .= '<div class="alert alert-warning">' . sprintf($e($this->l('El tema activo (%s) no es Warehouse: el módulo no muestra nada en la tienda.')), $st['active']) . '</div>';
            }
        }

        $buttons = [];
        if ($hasParent && $bundled !== '' && ($installed === '' || version_compare($bundled, $installed, '>'))) {
            $buttons[] = ['type' => 'submit', 'name' => 'submitJfChildInstall', 'title' => $installed === '' ? $this->l('Instalar tema hijo') : $this->l('Actualizar tema hijo'), 'icon' => 'process-icon-download', 'class' => 'btn btn-default pull-right'];
        }
        if ($st['child_exists'] && $st['active'] !== $st['child'] && $st['active'] === $st['parent']) {
            $buttons[] = ['type' => 'submit', 'name' => 'submitJfThemeChild', 'title' => $this->l('Activar tema hijo'), 'icon' => 'process-icon-ok', 'class' => 'btn btn-default pull-right'];
        }
        if ($st['active'] === $st['child']) {
            $buttons[] = ['type' => 'submit', 'name' => 'submitJfThemeParent', 'title' => $this->l('Volver a Warehouse'), 'icon' => 'process-icon-back', 'class' => 'btn btn-default pull-right'];
        }
        $download = $bundled !== ''
            ? '<p><a class="btn btn-link" style="padding-left:0" href="' . $e($this->configUrl() . '&jf_child_zip=1') . '"><i class="icon-download"></i> '
                . sprintf($e($this->l('Descargar el tema hijo (warehousechild %s, .zip)')), $e($bundled)) . '</a></p>'
            : '';

        $form = ['form' => [
            'legend' => ['title' => $this->l('Antes de empezar: Warehouse y tema hijo'), 'icon' => 'icon-info-circle'],
            'input' => [['type' => 'html', 'label' => '', 'name' => 'jf_theme_status',
                'html_content' => '<div class="form-control-static">' . $intro . $state . $download . '</div>']],
            'buttons' => $buttons,
        ]];
        $h = $this->helper('submitJfTheme');
        $h->tpl_vars = ['fields_value' => ['jf_theme_status' => ''],
            'languages' => $this->context->controller->getLanguages(), 'id_language' => $this->context->language->id];

        return $h->generateForm([$form]);
    }

    protected function helper($submit)
    {
        $h = new HelperForm();
        $h->show_toolbar = false;
        $h->module = $this;
        $h->name_controller = $this->name;
        $h->identifier = 'id_module';
        $h->default_form_language = (int) $this->context->language->id;
        $h->allow_employee_form_lang = (int) Configuration::get('PS_BO_ALLOW_EMPLOYEE_FORM_LANG');
        $h->token = Tools::getAdminTokenLite('AdminModules');
        $adminDir = defined('_PS_ADMIN_DIR_') ? basename(_PS_ADMIN_DIR_) . '/' : '';
        $h->currentIndex = Tools::getShopDomainSsl(true) . __PS_BASE_URI__ . $adminDir . 'index.php?controller=AdminModules&configure=' . $this->name . '&tab_module=' . $this->tab . '&module_name=' . $this->name;
        $h->submit_action = $submit;

        return $h;
    }
}
