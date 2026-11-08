<?php
/**
 * Josra Ficha de producto - tarifas de CaixaBank para el simulador
 *
 * Pide a CaixaBank (con las credenciales y el código de comercio del módulo caixabankconsumerfinance)
 * todas las tarifas para el importe del producto y las devuelve por número de meses.
 * Las respuestas se guardan 3 horas por importe para no llamar a la entidad en cada visita.
 * Si CaixaBank no responde (no tiene horario fijo: noches, fines de semana...):
 * - con «Ocultar CaixaBank cuando no esté operativo» se marca como no operativo (JosraCcfStatus), no se le vuelve
 *   a preguntar hasta dentro de 15 minutos y la ficha oculta la pestaña;
 * - sin esa opción se usan las últimas tarifas guardadas para ese importe (hasta 7 días y mientras sigan vigentes).
 *
 * @author    Josra
 * @copyright Josra
 * @license   Uso privado
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

class JosrafichaproductoRatesModuleFrontController extends ModuleFrontController
{
    const TTL = 10800;
    const STALE_TTL = 604800;

    public function initContent()
    {
        $idProduct = (int) Tools::getValue('id_product');
        $idAttr = (int) Tools::getValue('id_product_attribute');
        $qty = max(1, (int) Tools::getValue('qty', 1));
        $out = ['rates' => [], 'amount' => 0, 'down' => false];

        if ($idProduct && Module::isEnabled('caixabankconsumerfinance') && Configuration::get('CCF_STORE_CODE')) {
            $product = new Product($idProduct, false, (int) $this->context->language->id);
            if (Validate::isLoadedObject($product) && $product->active) {
                $amount = round(Product::getPriceStatic($idProduct, true, $idAttr ?: null) * $qty, 2);
                $out['amount'] = $amount;
                if ($amount > 0) {
                    $out['rates'] = $this->rates($amount);
                    $out['down'] = $this->autoHide() && JosraCcfStatus::isDown();
                }
            }
        }

        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode($out);
        exit;
    }

    protected function autoHide()
    {
        return (bool) Configuration::get('JF_FIN_CCF_AUTOHIDE');
    }

    protected function rates($amount)
    {
        if ($this->autoHide()) {
            return $this->ratesAutoHide($amount);
        }

        // fuera de var/cache: al vaciar la caché de PrestaShop no se pierden (se necesitan de noche)
        $file = $this->cacheFile($amount);
        $cached = is_file($file) ? json_decode((string) file_get_contents($file), true) : null;
        $cached = is_array($cached) && $cached ? $cached : null;
        if ($cached && filemtime($file) > time() - self::TTL) {
            return $cached;
        }
        $fresh = $this->fetchRates($amount);
        if ($fresh) {
            @file_put_contents($file, json_encode($fresh));

            return $fresh;
        }
        // sin respuesta de CaixaBank: las últimas guardadas, si no son viejas ni han caducado
        if ($cached && filemtime($file) > time() - self::STALE_TTL && $this->stillValid($cached)) {
            return $cached;
        }

        return [];
    }

    /** Con la opción de ocultar: si CaixaBank no está operativo no se le pregunta ni se usan tarifas viejas */
    protected function ratesAutoHide($amount)
    {
        if (JosraCcfStatus::isDown()) {
            if (!JosraCcfStatus::probeDue()) {
                return [];
            }
            JosraCcfStatus::claimProbe();
        } else {
            $file = $this->cacheFile($amount);
            if (is_file($file) && filemtime($file) > time() - self::TTL) {
                $cached = json_decode((string) file_get_contents($file), true);
                if (is_array($cached) && $cached) {
                    return $cached;
                }
            }
        }
        $res = JosraCcfStatus::rateList($amount);
        if ($res['state'] === 'ok') {
            JosraCcfStatus::markUp();
            $rates = $this->parseRates($res['list'], $amount);
            if ($rates) {
                JosraCcfStatus::learnMin($amount);
                @file_put_contents($this->cacheFile($amount), json_encode($rates));
            }

            return $rates;
        }
        if ($res['state'] === 'down' || ($res['state'] === 'error' && JosraCcfStatus::failureMeansDown($amount))) {
            JosraCcfStatus::markDown($res['why']);
        }

        return [];
    }

    protected function cacheFile($amount)
    {
        return self::cacheDir() . 'ccf_' . md5(Configuration::get('CCF_STORE_CODE') . '|' . (int) Configuration::get('CCF_URL_SWITCH') . '|' . $amount) . '.json';
    }

    public static function cacheDir()
    {
        $dir = _PS_MODULE_DIR_ . 'josrafichaproducto/cache/';
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
            @file_put_contents($dir . 'index.php', "<?php\nheader('Location: ../');\nexit;\n");
            @file_put_contents($dir . '.htaccess', "<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\nDeny from all\n</IfModule>\n");
        }

        return $dir;
    }

    /** Las tarifas traen su fecha de fin de vigencia (dd/mm/aaaa) */
    protected function stillValid(array $rates)
    {
        foreach ($rates as $r) {
            if (!empty($r['validUntil']) && preg_match('#^(\d{2})/(\d{2})/(\d{4})$#', $r['validUntil'], $m)
                && mktime(23, 59, 59, (int) $m[2], (int) $m[1], (int) $m[3]) < time()) {
                return false;
            }
        }

        return true;
    }

    protected function fetchRates($amount)
    {

        // carga las clases del módulo de CaixaBank (FinonlineServices, CPCLogger...)
        if (!class_exists('FinonlineServices', false)) {
            Module::getInstanceByName('caixabankconsumerfinance');
        }
        if (!class_exists('FinonlineServices', false)) {
            return [];
        }
        $service = new FinonlineServices();
        if (method_exists($service, 'isFinonlineServiceAvailable') && !$service->isFinonlineServiceAvailable()) {
            return [];
        }
        try {
            $list = $service->get_rate_list($amount);
        } catch (\Throwable $e) {
            $list = null;
        }
        if (!is_array($list)) {
            return [];
        }

        return $this->parseRates($list, $amount);
    }

    /** Respuesta de CaixaBank -> tarifas por número de meses */
    protected function parseRates(array $list, $amount)
    {
        $source = !empty($list['cuotaFija']) ? $list['cuotaFija'] : (!empty($list['plazoMensual']) ? $list['plazoMensual'] : []);

        $byMonths = [];
        foreach ($source as $r) {
            $n = isset($r['numPlazos']) ? (int) $r['numPlazos'] : 0;
            if ($n <= 0 || isset($byMonths[$n])) {
                continue;
            }
            $total = isset($r['impTotalAdeudado']) ? (float) $r['impTotalAdeudado'] : 0;
            $financed = isset($r['impAFinanciar']) ? (float) $r['impAFinanciar'] : $amount;
            $validUntil = '';
            if (!empty($r['fechaFinVigenciaTarifa']) && strlen($r['fechaFinVigenciaTarifa']) >= 8) {
                $d = (string) $r['fechaFinVigenciaTarifa'];
                $validUntil = substr($d, 6, 2) . '/' . substr($d, 4, 2) . '/' . substr($d, 0, 4);
            }
            $byMonths[$n] = [
                'months' => $n,
                'cuota' => isset($r['cuotasRestantes']) ? (float) $r['cuotasRestantes'] : 0,
                'primera' => isset($r['primeraCuota']) ? (float) $r['primeraCuota'] : 0,
                'ultima' => isset($r['ultimaCuota']) ? (float) $r['ultimaCuota'] : 0,
                'tin' => isset($r['porTin']) ? (float) $r['porTin'] : 0,
                'tae' => isset($r['porTae']) ? (float) $r['porTae'] : 0,
                'total' => $total,
                'coste' => round($total - $financed, 2),
                'aperturaPor' => isset($r['comisionApertura']) ? (float) $r['comisionApertura'] : 0,
                'aperturaVal' => isset($r['valorApertura']) ? (float) $r['valorApertura'] : 0,
                'legal' => trim(strip_tags((isset($r['cabeceraTextoLegal']) ? $r['cabeceraTextoLegal'] : '') . ' ' . (isset($r['cuerpoTextoLegalComun']) ? $r['cuerpoTextoLegalComun'] : ''))),
                'validUntil' => $validUntil,
            ];
        }
        ksort($byMonths);

        // una respuesta vacía suele ser un fallo puntual de la entidad: no se guarda
        return array_values($byMonths);
    }
}
