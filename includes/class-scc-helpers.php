<?php
/**
 * Helper functions
 */

if (!defined('ABSPATH')) {
    exit;
}

class SCC_Helpers {

    /**
     * Obtener comunas
     */
    public static function get_comunas() {
        $default_comunas = [
            'Huechuraba'   => 5000,
            'Las Condes'   => 5000,
            'Providencia'  => 5000,
            'Ñuñoa'        => 5000,
            'La Reina'     => 5000,
        ];

        $comunas = get_option('scc_comunas', []);

        if (empty($comunas)) {
            return $default_comunas;
        }

        return $comunas;
    }

    /**
     * Umbral de envío gratis
     */
    public static function get_free_shipping_threshold() {
        $threshold = (int) get_option('scc_free_shipping_threshold', 15000);

        return apply_filters('scc_free_shipping_threshold', $threshold);
    }

    /**
     * Costo por defecto de envío
     */
    public static function get_default_shipping_cost() {
        return (int) get_option('scc_default_shipping_cost', 5000);
    }

    /**
     * Obtener costo de envío por comuna
     */
    public static function get_shipping_cost($comuna) {
        $comunas = self::get_comunas();

        if (isset($comunas[$comuna])) {
            return (int) $comunas[$comuna];
        }

        return self::get_default_shipping_cost();
    }

    /**
     * Verificar si califica para envío gratis
     */
    public static function qualifies_for_free_shipping($cart_total) {
        $threshold = self::get_free_shipping_threshold();
        return $cart_total >= $threshold;
    }

    /**
     * Validar RUT chileno
     */
    public static function validate_rut($rut) {
        $rut = preg_replace('/[^0-9kK]/', '', $rut);

        if (strlen($rut) < 2) {
            return false;
        }

        $dv = strtoupper(substr($rut, -1));
        $numero = substr($rut, 0, -1);

        $suma = 0;
        $multiplo = 2;

        for ($i = strlen($numero) - 1; $i >= 0; $i--) {
            $suma += (int) $numero[$i] * $multiplo;
            $multiplo = ($multiplo < 7) ? $multiplo + 1 : 2;
        }

        $dvEsperado = 11 - ($suma % 11);

        if ($dvEsperado == 11) {
            $dvEsperado = '0';
        } elseif ($dvEsperado == 10) {
            $dvEsperado = 'K';
        } else {
            $dvEsperado = (string) $dvEsperado;
        }

        return $dv === $dvEsperado;
    }

    /**
     * Formatear RUT (12.345.678-9)
     */
    public static function format_rut($rut) {
        $rut = preg_replace('/[^0-9kK]/', '', $rut);

        if (strlen($rut) < 2) {
            return $rut;
        }

        $dv = substr($rut, -1);
        $numero = substr($rut, 0, -1);

        $numero_formateado = number_format((int) $numero, 0, '', '.');

        return $numero_formateado . '-' . strtoupper($dv);
    }
}