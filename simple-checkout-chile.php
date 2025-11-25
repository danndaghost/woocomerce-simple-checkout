<?php
/**
 * Plugin Name: Simple Checkout Dulcepola
 * Plugin URI:  mailto:daniel.araneda.h@gmail.com
 * Description: Checkout simplificado para Chile con retiro local, despacho por comuna y soporte para personas y empresas.
 * Version:     1.2.9
 * Author:      Daniel Araneda Hernández
 * Author URI:  mailto:daniel.araneda.h@gmail.com
 * Text Domain: simple-checkout-chile
 * Domain Path: /languages
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!defined('SCC_PLUGIN_VERSION')) {
    define('SCC_PLUGIN_VERSION', '1.2.9');
}

if (!defined('SCC_PLUGIN_DIR')) {
    define('SCC_PLUGIN_DIR', plugin_dir_path(__FILE__));
}

if (!defined('SCC_PLUGIN_URL')) {
    define('SCC_PLUGIN_URL', plugin_dir_url(__FILE__));
}

/**
 * Carga de archivos de traducción
 */
function scc_load_textdomain() {
    load_plugin_textdomain(
        'simple-checkout-chile',
        false,
        dirname(plugin_basename(__FILE__)) . '/languages/'
    );
}
add_action('plugins_loaded', 'scc_load_textdomain');

/**
 * Autocarga de clases básicas
 */
require_once SCC_PLUGIN_DIR . 'includes/class-scc-helpers.php';
require_once SCC_PLUGIN_DIR . 'includes/admin/class-scc-admin-settings.php';
require_once SCC_PLUGIN_DIR . 'includes/admin/class-scc-admin-comunas.php';
require_once SCC_PLUGIN_DIR . 'includes/frontend/class-scc-checkout-fields.php';
require_once SCC_PLUGIN_DIR . 'includes/frontend/class-scc-shipping-methods.php';
require_once SCC_PLUGIN_DIR . 'includes/frontend/class-scc-order-handler.php';

/**
 * Inicializar plugin
 */
function scc_init_plugin() {

    // Admin
    SCC_Admin_Settings::get_instance();
    SCC_Admin_Comunas::get_instance();

    // Frontend / Checkout
    if (class_exists('WooCommerce')) {
        SCC_Checkout_Fields::get_instance();
        SCC_Shipping_Methods::get_instance();
        SCC_Order_Handler::get_instance();
    }
}

/**
 * Deshabilitar la sección de envío de WooCommerce
 */
add_filter('woocommerce_ship_to_different_address_checked', '__return_false');
add_filter('woocommerce_cart_needs_shipping_address', '__return_false');

/**
 * Agregar correo de destinatario a los correos de notificación
 */
function scc_add_destinatario_to_email_recipients($recipient, $order) {
    if (!$order) {
        return $recipient;
    }
    
    $order_id = $order->get_id();
    $needs_shipping = get_post_meta($order_id, '_scc_needs_shipping', true);
    
    if ($needs_shipping === 'yes') {
        $correo_dest = get_post_meta($order_id, '_scc_destinatario_correo', true);
        if (!empty($correo_dest) && is_email($correo_dest)) {
            // Agregar correo del destinatario solo si es diferente al de facturación
            $billing_email = $order->get_billing_email();
            if ($correo_dest !== $billing_email) {
                $recipient .= ',' . $correo_dest;
            }
        }
    }
    
    return $recipient;
}
add_filter('woocommerce_email_recipient_customer_completed_order', 'scc_add_destinatario_to_email_recipients', 10, 2);
add_filter('woocommerce_email_recipient_customer_processing_order', 'scc_add_destinatario_to_email_recipients', 10, 2);

add_action('plugins_loaded', 'scc_init_plugin', 20);

/**
 * Enqueue scripts & styles frontend
 */
function scc_enqueue_frontend_assets() {
    if (!is_checkout()) {
        return;
    }

    wp_enqueue_style(
        'scc-checkout',
        SCC_PLUGIN_URL . 'assets/css/checkout.css',
        [],
        SCC_PLUGIN_VERSION
    );

    wp_enqueue_script(
        'scc-checkout',
        SCC_PLUGIN_URL . 'assets/js/checkout.js',
        ['jquery', 'wc-checkout'],
        SCC_PLUGIN_VERSION,
        true
    );

    // Datos para JS
    wp_localize_script('scc-checkout', 'sccData', [
        'freeShippingThreshold' => SCC_Helpers::get_free_shipping_threshold(),
    ]);
}
add_action('wp_enqueue_scripts', 'scc_enqueue_frontend_assets');

/**
 * Enqueue scripts & styles admin
 */
function scc_enqueue_admin_assets($hook) {
    // Solo en páginas del plugin
    if (strpos($hook, 'simple-checkout-chile') === false) {
        return;
    }

    wp_enqueue_style(
        'scc-admin',
        SCC_PLUGIN_URL . 'assets/css/admin.css',
        [],
        SCC_PLUGIN_VERSION
    );

    wp_enqueue_script(
        'scc-admin',
        SCC_PLUGIN_URL . 'assets/js/admin.js',
        ['jquery'],
        SCC_PLUGIN_VERSION,
        true
    );
}
add_action('admin_enqueue_scripts', 'scc_enqueue_admin_assets');