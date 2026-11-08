<?php
/**
 * Josra Ficha de producto - variantes en tarjetas
 *
 * Para cada opción de cada grupo calcula la combinación que resultaría al elegirla (manteniendo lo demás
 * elegido), su precio frente al actual y si hay stock.
 *
 * @author    Josra
 * @copyright Josra
 * @license   Uso privado
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

class JfVariants
{
    /**
     * @param Josrafichaproducto $module
     * @param int $idProduct
     * @param array $groups los $groups que PrestaShop pasa a product-variants.tpl
     *
     * @return array grupos listos para pintar
     */
    public static function build($module, $idProduct, array $groups, $withPrice, $withStock, $withFinal = true, $idProductAttribute = 0)
    {
        $context = Context::getContext();
        $db = Db::getInstance();

        // combinaciones del producto: id_product_attribute => [id_attribute_group => id_attribute]
        $rows = $db->executeS('SELECT pac.`id_product_attribute`, pac.`id_attribute`, a.`id_attribute_group`
            FROM `' . _DB_PREFIX_ . 'product_attribute_combination` pac
            INNER JOIN `' . _DB_PREFIX_ . 'product_attribute` pa ON (pa.`id_product_attribute` = pac.`id_product_attribute`)
            ' . Shop::addSqlAssociation('product_attribute', 'pa') . '
            INNER JOIN `' . _DB_PREFIX_ . 'attribute` a ON (a.`id_attribute` = pac.`id_attribute`)
            WHERE pa.`id_product` = ' . (int) $idProduct);
        $combos = [];
        foreach ((array) $rows as $r) {
            $combos[(int) $r['id_product_attribute']][(int) $r['id_attribute_group']] = (int) $r['id_attribute'];
        }
        if (!$combos) {
            return [];
        }

        // solo cuentan los grupos que se ven (en tiendas migradas hay combinaciones con atributos de grupos
        // que ya no salen en la ficha, p. ej. sin traducción, y entonces nunca cuadraban)
        $shown = [];
        foreach ($groups as $idGroup => $group) {
            if (!empty($group['attributes'])) {
                $shown[(int) $idGroup] = true;
            }
        }
        foreach ($combos as $ipa => $attrs) {
            $combos[$ipa] = array_intersect_key($attrs, $shown);
        }

        // lo elegido ahora: lo que marca PrestaShop y, si no marca nada (pasa en datos migrados),
        // la combinación que está mostrando la ficha
        $idProductAttribute = (int) $idProductAttribute;
        $selected = [];
        foreach ($groups as $idGroup => $group) {
            if (empty($group['attributes'])) {
                continue;
            }
            foreach ($group['attributes'] as $idAttr => $attr) {
                if (!empty($attr['selected'])) {
                    $selected[(int) $idGroup] = (int) $idAttr;
                }
            }
            if (!isset($selected[(int) $idGroup]) && $idProductAttribute && isset($combos[$idProductAttribute][(int) $idGroup])) {
                $selected[(int) $idGroup] = $combos[$idProductAttribute][(int) $idGroup];
            }
            if (!isset($selected[(int) $idGroup])) {
                $selected[(int) $idGroup] = (int) key($group['attributes']);
            }
        }

        $useTax = !Product::getTaxCalculationMethod((int) $context->cookie->id_customer);
        $stockManagement = (bool) Configuration::get('PS_STOCK_MANAGEMENT');
        $allowOosp = Product::isAvailableWhenOutOfStock(StockAvailable::outOfStock((int) $idProduct));
        $find = function (array $sel) use ($combos, $idProductAttribute, $idProduct) {
            $found = [];
            foreach ($combos as $ipa => $attrs) {
                if (count($attrs) === count($sel) && !array_diff_assoc($attrs, $sel) && !array_diff_assoc($sel, $attrs)) {
                    $found[] = $ipa;
                }
            }
            if (!$found) {
                return 0;
            }
            if (in_array($idProductAttribute, $found, true)) {
                return $idProductAttribute;
            }
            // varias iguales en lo que se ve: mejor una con stock
            foreach ($found as $ipa) {
                if ((int) StockAvailable::getQuantityAvailableByProduct((int) $idProduct, (int) $ipa) > 0) {
                    return $ipa;
                }
            }

            return $found[0];
        };
        $priceCache = [];
        $price = function ($ipa) use (&$priceCache, $idProduct, $useTax) {
            if (!isset($priceCache[$ipa])) {
                $priceCache[$ipa] = (float) Product::getPriceStatic((int) $idProduct, $useTax, (int) $ipa);
            }

            return $priceCache[$ipa];
        };

        $currentIpa = $find($selected);
        $currentPrice = $currentIpa ? $price($currentIpa) : null;

        $out = [];
        foreach ($groups as $idGroup => $group) {
            if (empty($group['attributes'])) {
                continue;
            }
            $idGroup = (int) $idGroup;
            $isColor = isset($group['group_type']) && $group['group_type'] === 'color';
            $options = [];
            foreach ($group['attributes'] as $idAttr => $attr) {
                $idAttr = (int) $idAttr;
                $sel = $selected;
                $sel[$idGroup] = $idAttr;
                $ipa = $find($sel);
                $isSelected = isset($selected[$idGroup]) && $selected[$idGroup] === $idAttr;
                $opt = [
                    'id' => $idAttr,
                    'name' => $attr['name'],
                    'selected' => $isSelected,
                    'color' => $isColor && !empty($attr['html_color_code']) ? $attr['html_color_code'] : '',
                    'texture' => $isColor && !empty($attr['texture']) ? $attr['texture'] : '',
                    'delta' => '',
                    'delta_type' => '',
                    'final' => '',
                    'state' => '',
                    'state_type' => '',
                ];
                if (!$ipa) {
                    // no existe esa combinación con lo demás elegido: PrestaShop cogerá la más parecida
                    $opt['state_type'] = 'other';
                } else {
                    if ($withPrice && $currentPrice !== null) {
                        $diff = round($price($ipa) - $currentPrice, 2);
                        if ($isSelected) {
                            $opt['delta'] = $module->l('Incluido', 'JfVariants');
                            $opt['delta_type'] = 'inc';
                        } elseif (abs($diff) >= 0.01) {
                            $opt['delta'] = ($diff > 0 ? '+' : '−') . $module->formatPrice(abs($diff));
                            $opt['delta_type'] = $diff > 0 ? 'up' : 'down';
                            if ($withFinal) {
                                $opt['final'] = $module->formatPrice($price($ipa));
                            }
                        }
                    }
                    if ($withStock && $stockManagement) {
                        $qty = (int) StockAvailable::getQuantityAvailableByProduct((int) $idProduct, (int) $ipa);
                        if ($qty <= 0) {
                            $opt['state'] = $allowOosp ? $module->l('Bajo pedido', 'JfVariants') : $module->l('Sin stock', 'JfVariants');
                            $opt['state_type'] = $allowOosp ? 'order' : 'out';
                        }
                    }
                }
                $options[] = $opt;
            }
            $out[] = [
                'id' => $idGroup,
                'name' => $group['name'],
                'type' => isset($group['group_type']) ? $group['group_type'] : 'select',
                'options' => $options,
            ];
        }

        return $out;
    }
}
