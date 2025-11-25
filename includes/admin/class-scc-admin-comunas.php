<?php
/**
 * Admin Comunas Management
 */

if (!defined('ABSPATH')) {
    exit;
}

class SCC_Admin_Comunas {
    
    private static $instance = null;
    
    public static function get_instance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        add_action('admin_menu', [$this, 'add_comunas_submenu']);
        add_action('admin_post_scc_save_comunas', [$this, 'save_comunas']);
    }
    
    /**
     * Add comunas submenu
     */
    public function add_comunas_submenu() {
        add_submenu_page(
            'simple-checkout-chile',
            __('Gestión de Comunas', 'simple-checkout-chile'),
            __('Comunas', 'simple-checkout-chile'),
            'manage_woocommerce',
            'simple-checkout-chile-comunas',
            [$this, 'render_comunas_page']
        );
    }
    
    /**
     * Save comunas
     */
    public function save_comunas() {
        if (!current_user_can('manage_woocommerce')) {
            wp_die(__('No tienes permisos para realizar esta acción.', 'simple-checkout-chile'));
        }
        
        check_admin_referer('scc_save_comunas_nonce');
        
        $comunas = [];
        
        if (isset($_POST['comunas']) && is_array($_POST['comunas'])) {
            foreach ($_POST['comunas'] as $comuna => $cost) {
                $comuna_sanitized = sanitize_text_field($comuna);
                $cost_sanitized   = absint($cost);
                
                if (!empty($comuna_sanitized) && $cost_sanitized >= 0) {
                    $comunas[$comuna_sanitized] = $cost_sanitized;
                }
            }
        }
        
        // Add new comuna if provided
        if (!empty($_POST['new_comuna_name']) && isset($_POST['new_comuna_cost'])) {
            $new_comuna = sanitize_text_field($_POST['new_comuna_name']);
            $new_cost   = absint($_POST['new_comuna_cost']);
            
            if (!empty($new_comuna)) {
                $comunas[$new_comuna] = $new_cost;
            }
        }
        
        update_option('scc_comunas', $comunas);
        
        wp_redirect(add_query_arg([
            'page'    => 'simple-checkout-chile-comunas',
            'updated' => 'true'
        ], admin_url('admin.php')));
        exit;
    }
    
    /**
     * Render comunas page
     */
    public function render_comunas_page() {
        if (!current_user_can('manage_woocommerce')) {
            return;
        }
        
        $comunas = SCC_Helpers::get_comunas();
        
        if (isset($_GET['updated'])) {
            echo '<div class="notice notice-success is-dismissible"><p>' . __('Comunas actualizadas correctamente.', 'simple-checkout-chile') . '</p></div>';
        }
        ?>
        <div class="wrap">
            <h1><?php _e('Gestión de Comunas', 'simple-checkout-chile'); ?></h1>
            
            <div class="scc-admin-tabs">
                <nav class="nav-tab-wrapper">
                    <a href="?page=simple-checkout-chile" class="nav-tab">
                        <?php _e('Configuración', 'simple-checkout-chile'); ?>
                    </a>
                    <a href="?page=simple-checkout-chile-comunas" class="nav-tab nav-tab-active">
                        <?php _e('Comunas', 'simple-checkout-chile'); ?>
                    </a>
                </nav>
            </div>
            
            <form method="post" action="<?php echo admin_url('admin-post.php'); ?>">
                <input type="hidden" name="action" value="scc_save_comunas">
                <?php wp_nonce_field('scc_save_comunas_nonce'); ?>
                
                <table class="wp-list-table widefat fixed striped scc-comunas-table">
                    <thead>
                        <tr>
                            <th style="width: 50%;"><?php _e('Comuna', 'simple-checkout-chile'); ?></th>
                            <th style="width: 30%;"><?php _e('Costo de Envío (CLP)', 'simple-checkout-chile'); ?></th>
                            <th style="width: 20%;"><?php _e('Acciones', 'simple-checkout-chile'); ?></th>
                        </tr>
                    </thead>
                    <tbody id="comunas-list">
                        <?php if (!empty($comunas)) : ?>
                            <?php foreach ($comunas as $comuna => $cost) : ?>
                                <tr>
                                    <td>
                                        <strong><?php echo esc_html($comuna); ?></strong>
                                    </td>
                                    <td>
                                        <input type="number"
                                               name="comunas[<?php echo esc_attr($comuna); ?>]"
                                               value="<?php echo esc_attr($cost); ?>"
                                               min="0"
                                               step="500"
                                               class="regular-text">
                                    </td>
                                    <td>
                                        <button type="button" class="button button-small scc-remove-comuna" data-comuna="<?php echo esc_attr($comuna); ?>">
                                            <?php _e('Eliminar', 'simple-checkout-chile'); ?>
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else : ?>
                            <tr>
                                <td colspan="3"><?php _e('No hay comunas configuradas.', 'simple-checkout-chile'); ?></td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
                
                <h2><?php _e('Agregar Nueva Comuna', 'simple-checkout-chile'); ?></h2>
                <table class="form-table">
                    <tr>
                        <th scope="row">
                            <label for="new_comuna_name"><?php _e('Nombre de la Comuna', 'simple-checkout-chile'); ?></label>
                        </th>
                        <td>
                            <input type="text"
                                   id="new_comuna_name"
                                   name="new_comuna_name"
                                   class="regular-text"
                                   placeholder="<?php _e('Ej: Santiago', 'simple-checkout-chile'); ?>">
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="new_comuna_cost"><?php _e('Costo de Envío (CLP)', 'simple-checkout-chile'); ?></label>
                        </th>
                        <td>
                            <input type="number"
                                   id="new_comuna_cost"
                                   name="new_comuna_cost"
                                   class="regular-text"
                                   min="0"
                                   step="500"
                                   value="5000">
                        </td>
                    </tr>
                </table>
                
                <?php submit_button(__('Guardar Comunas', 'simple-checkout-chile')); ?>
            </form>
        </div>
        <?php
    }
}