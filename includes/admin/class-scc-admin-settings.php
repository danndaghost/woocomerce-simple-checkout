<?php
/**
 * Admin Settings Management
 */

if (!defined('ABSPATH')) {
    exit;
}

class SCC_Admin_Settings {

    private static $instance = null;

    public static function get_instance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action('admin_menu', [$this, 'add_settings_page']);
        add_action('admin_init', [$this, 'register_settings']);
    }

    /**
     * Añadir página principal de ajustes
     */
    public function add_settings_page() {
        add_menu_page(
            __('Checkout Dulcepola', 'simple-checkout-chile'),
            __('Checkout Dulcepola', 'simple-checkout-chile'),
            'manage_woocommerce',
            'simple-checkout-chile',
            [$this, 'render_settings_page'],
            'dashicons-cart',
            56
        );
    }

    /**
     * Registrar ajustes
     */
    public function register_settings() {
        register_setting('scc_settings_group', 'scc_free_shipping_threshold', [
            'type' => 'integer',
            'sanitize_callback' => 'absint',
            'default' => 15000,
        ]);

        register_setting('scc_settings_group', 'scc_default_shipping_cost', [
            'type' => 'integer',
            'sanitize_callback' => 'absint',
            'default' => 5000,
        ]);
    }

    /**
     * Render de la página de configuración
     */
    public function render_settings_page() {
        if (!current_user_can('manage_woocommerce')) {
            return;
        }

        $free_shipping_threshold = get_option('scc_free_shipping_threshold', 15000);
        $default_shipping_cost   = get_option('scc_default_shipping_cost', 5000);
        ?>
        <div class="wrap">
            <h1><?php _e('Configuración de Checkout Dulcepola', 'simple-checkout-chile'); ?></h1>

            <div class="scc-admin-tabs">
                <nav class="nav-tab-wrapper">
                    <a href="?page=simple-checkout-chile" class="nav-tab nav-tab-active">
                        <?php _e('Configuración', 'simple-checkout-chile'); ?>
                    </a>
                    <a href="?page=simple-checkout-chile-comunas" class="nav-tab">
                        <?php _e('Comunas', 'simple-checkout-chile'); ?>
                    </a>
                </nav>
            </div>

            <form method="post" action="options.php" class="scc-settings-form">
                <?php
                settings_fields('scc_settings_group');
                do_settings_sections('scc_settings_group');
                ?>

                <table class="form-table">
                    <tr>
                        <th scope="row">
                            <label for="scc_free_shipping_threshold">
                                <?php _e('Monto para Envío Gratis (CLP)', 'simple-checkout-chile'); ?>
                            </label>
                        </th>
                        <td>
                            <input type="number"
                                   id="scc_free_shipping_threshold"
                                   name="scc_free_shipping_threshold"
                                   value="<?php echo esc_attr($free_shipping_threshold); ?>"
                                   min="0"
                                   step="500"
                                   class="regular-text">
                            <p class="description">
                                <?php _e('Monto mínimo del carrito para aplicar envío gratis.', 'simple-checkout-chile'); ?>
                            </p>
                        </td>
                    </tr>

                    <tr>
                        <th scope="row">
                            <label for="scc_default_shipping_cost">
                                <?php _e('Costo de Envío por Defecto (CLP)', 'simple-checkout-chile'); ?>
                            </label>
                        </th>
                        <td>
                            <input type="number"
                                   id="scc_default_shipping_cost"
                                   name="scc_default_shipping_cost"
                                   value="<?php echo esc_attr($default_shipping_cost); ?>"
                                   min="0"
                                   step="500"
                                   class="regular-text">
                            <p class="description">
                                <?php _e('Costo aplicado cuando la comuna no tiene un valor específico.', 'simple-checkout-chile'); ?>
                            </p>
                        </td>
                    </tr>
                </table>

                <?php submit_button(__('Guardar configuración', 'simple-checkout-chile')); ?>
            </form>

            <div class="scc-info-box">
                <h2><?php _e('Cómo funciona', 'simple-checkout-chile'); ?></h2>
                <ul>
                    <li><?php _e('El cliente puede elegir entre Persona o Empresa.', 'simple-checkout-chile'); ?></li>
                    <li><?php _e('Puede optar por retiro local (gratis) o despacho a comunas específicas.', 'simple-checkout-chile'); ?></li>
                    <li><?php _e('El envío gratis se aplica automáticamente al superar el monto configurado.', 'simple-checkout-chile'); ?></li>
                    <li><?php _e('Los datos del destinatario se guardan como metadatos de la orden.', 'simple-checkout-chile'); ?></li>
                </ul>
            </div>
        </div>
        <?php
    }
}