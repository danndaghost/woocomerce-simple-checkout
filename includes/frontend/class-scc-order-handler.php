<?php
/**
 * Order Handler
 */

if (!defined('ABSPATH')) {
    exit;
}

class SCC_Order_Handler {
    
    private static $instance = null;
    
    public static function get_instance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        // Display custom fields in order admin
        add_action('woocommerce_admin_order_data_after_billing_address', [$this, 'display_custom_fields_in_admin'], 10, 1);
        
        // Display shipping info in shipping address box
        add_action('woocommerce_admin_order_data_after_shipping_address', [$this, 'display_shipping_info_in_box'], 10, 1);
        
        // Add custom fields to order emails
        add_action('woocommerce_email_after_order_table', [$this, 'add_custom_fields_to_emails'], 10, 4);
        
        // Update session on checkout field change
        add_action('woocommerce_checkout_update_order_review', [$this, 'update_session_data']);
        
        // Hide default billing address in emails (we show custom fields instead)
        add_filter('woocommerce_order_formatted_billing_address', [$this, 'hide_billing_address_in_email'], 10, 2);
        
        // Hide default shipping address in emails (we show custom shipping info instead)
        add_filter('woocommerce_order_formatted_shipping_address', [$this, 'hide_shipping_address_in_email'], 10, 2);
    }
    
    /**
     * Display shipping info in the shipping address box
     */
    public function display_shipping_info_in_box($order) {
        $order_id = $order->get_id();
        $needs_shipping = get_post_meta($order_id, '_scc_needs_shipping', true);
        
        if ($needs_shipping === 'yes') {
            $correo_dest = get_post_meta($order_id, '_scc_destinatario_correo', true);
            $telefono_dest = get_post_meta($order_id, '_scc_destinatario_telefono', true);
            
            if (!empty($correo_dest)) {
                echo '<p><strong>' . __('Correo:', 'simple-checkout-chile') . '</strong> ' . esc_html($correo_dest) . '</p>';
            }
            if (!empty($telefono_dest)) {
                echo '<p><strong>' . __('Teléfono:', 'simple-checkout-chile') . '</strong> ' . esc_html($telefono_dest) . '</p>';
            }
        }
    }
    
    /**
     * Display custom fields in order admin
     */
    public function display_custom_fields_in_admin($order) {
        $order_id      = $order->get_id();
        $customer_type = get_post_meta($order_id, '_scc_customer_type', true);
        
        echo '<div class="scc-order-custom-fields">';
        echo '<h3>' . __('Información del Cliente', 'simple-checkout-chile') . '</h3>';
        
        echo '<p><strong>' . __('Tipo de Cliente:', 'simple-checkout-chile') . '</strong> ';
        echo $customer_type === 'empresa' ? __('Empresa', 'simple-checkout-chile') : __('Persona', 'simple-checkout-chile');
        echo '</p>';
        
        if ($customer_type === 'empresa') {
            $this->display_empresa_fields($order_id);
        }
        
        $needs_shipping = get_post_meta($order_id, '_scc_needs_shipping', true);
        
        if ($needs_shipping) {
            echo '<h3>' . __('Información de Envío', 'simple-checkout-chile') . '</h3>';
            $this->display_shipping_fields($order_id);
        } else {
            echo '<p><strong>' . __('Método de Entrega:', 'simple-checkout-chile') . '</strong> ' . __('Retiro Local', 'simple-checkout-chile') . '</p>';
        }
        
        echo '</div>';
    }
    
    /**
     * Display empresa fields
     */
    private function display_empresa_fields($order_id) {
        $fields = [
            '_scc_razon_social'       => __('Razón Social', 'simple-checkout-chile'),
            '_scc_rut_empresa'        => __('RUT Empresa', 'simple-checkout-chile'),
            '_scc_giro'               => __('Giro', 'simple-checkout-chile'),
            '_scc_direccion_comercial'=> __('Dirección Comercial', 'simple-checkout-chile'),
            '_scc_telefono_empresa'   => __('Teléfono Empresa', 'simple-checkout-chile'),
            '_scc_correo_empresa'     => __('Correo Empresa', 'simple-checkout-chile'),
        ];
        
        foreach ($fields as $key => $label) {
            $value = get_post_meta($order_id, $key, true);
            if (!empty($value)) {
                echo '<p><strong>' . $label . ':</strong> ' . esc_html($value) . '</p>';
            }
        }
    }
    
    /**
     * Display shipping fields
     */
    private function display_shipping_fields($order_id) {
        $fields = [
            '_scc_destinatario_nombre'   => __('Nombre Destinatario', 'simple-checkout-chile'),
            '_scc_destinatario_correo'   => __('Correo Destinatario', 'simple-checkout-chile'),
            '_scc_destinatario_telefono' => __('Teléfono Destinatario', 'simple-checkout-chile'),
            '_scc_direccion_entrega'     => __('Dirección de Entrega', 'simple-checkout-chile'),
            '_scc_comuna_entrega'        => __('Comuna', 'simple-checkout-chile'),
        ];
        
        foreach ($fields as $key => $label) {
            $value = get_post_meta($order_id, $key, true);
            if (!empty($value)) {
                echo '<p><strong>' . $label . ':</strong> ' . esc_html($value) . '</p>';
            }
        }
    }
    
    /**
     * Add custom fields to order emails
     */
    public function add_custom_fields_to_emails($order, $sent_to_admin, $plain_text, $email) {
        $order_id      = $order->get_id();
        $customer_type = get_post_meta($order_id, '_scc_customer_type', true);
        
        if ($plain_text) {
            echo "\n" . __('INFORMACIÓN DEL CLIENTE', 'simple-checkout-chile') . "\n";
            echo str_repeat('-', 50) . "\n";
        } else {
            echo '<h2>' . __('Información del Cliente', 'simple-checkout-chile') . '</h2>';
        }
        
        if ($customer_type === 'empresa') {
            $razon_social = get_post_meta($order_id, '_scc_razon_social', true);
            $rut          = get_post_meta($order_id, '_scc_rut_empresa', true);
            $giro         = get_post_meta($order_id, '_scc_giro', true);
            $direccion_comercial = get_post_meta($order_id, '_scc_direccion_comercial', true);
            $telefono     = get_post_meta($order_id, '_scc_telefono_empresa', true);
            $correo       = get_post_meta($order_id, '_scc_correo_empresa', true);
            
            if ($plain_text) {
                echo __('Razón Social:', 'simple-checkout-chile') . ' ' . $razon_social . "\n";
                echo __('RUT:', 'simple-checkout-chile') . ' ' . $rut . "\n";
                echo __('Giro:', 'simple-checkout-chile') . ' ' . $giro . "\n";
                if (!empty($direccion_comercial)) {
                    echo __('Dirección Comercial:', 'simple-checkout-chile') . ' ' . $direccion_comercial . "\n";
                }
                if (!empty($telefono)) {
                    echo __('Teléfono:', 'simple-checkout-chile') . ' ' . $telefono . "\n";
                }
                if (!empty($correo)) {
                    echo __('Correo Electrónico:', 'simple-checkout-chile') . ' ' . $correo . "\n";
                }
            } else {
                echo '<p><strong>' . __('Razón Social:', 'simple-checkout-chile') . '</strong> ' . esc_html($razon_social) . '</p>';
                echo '<p><strong>' . __('RUT:', 'simple-checkout-chile') . '</strong> ' . esc_html($rut) . '</p>';
                echo '<p><strong>' . __('Giro:', 'simple-checkout-chile') . '</strong> ' . esc_html($giro) . '</p>';
                if (!empty($direccion_comercial)) {
                    echo '<p><strong>' . __('Dirección Comercial:', 'simple-checkout-chile') . '</strong> ' . esc_html($direccion_comercial) . '</p>';
                }
                if (!empty($telefono)) {
                    echo '<p><strong>' . __('Teléfono:', 'simple-checkout-chile') . '</strong> ' . esc_html($telefono) . '</p>';
                }
                if (!empty($correo)) {
                    echo '<p><strong>' . __('Correo Electrónico:', 'simple-checkout-chile') . '</strong> ' . esc_html($correo) . '</p>';
                }
            }
        }
        
        $needs_shipping = get_post_meta($order_id, '_scc_needs_shipping', true);
        
        if ($needs_shipping) {
            $destinatario = get_post_meta($order_id, '_scc_destinatario_nombre', true);
            $correo_dest  = get_post_meta($order_id, '_scc_destinatario_correo', true);
            $telefono_dest= get_post_meta($order_id, '_scc_destinatario_telefono', true);
            $direccion    = get_post_meta($order_id, '_scc_direccion_entrega', true);
            $comuna       = get_post_meta($order_id, '_scc_comuna_entrega', true);
            
            if ($plain_text) {
                echo "\n" . __('INFORMACIÓN DE ENVÍO', 'simple-checkout-chile') . "\n";
                echo str_repeat('-', 50) . "\n";
                if (!empty($destinatario)) {
                    echo __('Destinatario:', 'simple-checkout-chile') . ' ' . $destinatario . "\n";
                }
                if (!empty($correo_dest)) {
                    echo __('Correo Destinatario:', 'simple-checkout-chile') . ' ' . $correo_dest . "\n";
                }
                if (!empty($telefono_dest)) {
                    echo __('Teléfono Destinatario:', 'simple-checkout-chile') . ' ' . $telefono_dest . "\n";
                }
                if (!empty($direccion)) {
                    echo __('Dirección:', 'simple-checkout-chile') . ' ' . $direccion . "\n";
                }
                if (!empty($comuna)) {
                    echo __('Comuna:', 'simple-checkout-chile') . ' ' . $comuna . "\n";
                }
            } else {
                echo '<h2>' . __('Información de Envío', 'simple-checkout-chile') . '</h2>';
                if (!empty($destinatario)) {
                    echo '<p><strong>' . __('Destinatario:', 'simple-checkout-chile') . '</strong> ' . esc_html($destinatario) . '</p>';
                }
                if (!empty($correo_dest)) {
                    echo '<p><strong>' . __('Correo Destinatario:', 'simple-checkout-chile') . '</strong> ' . esc_html($correo_dest) . '</p>';
                }
                if (!empty($telefono_dest)) {
                    echo '<p><strong>' . __('Teléfono Destinatario:', 'simple-checkout-chile') . '</strong> ' . esc_html($telefono_dest) . '</p>';
                }
                if (!empty($direccion)) {
                    echo '<p><strong>' . __('Dirección:', 'simple-checkout-chile') . '</strong> ' . esc_html($direccion) . '</p>';
                }
                if (!empty($comuna)) {
                    echo '<p><strong>' . __('Comuna:', 'simple-checkout-chile') . '</strong> ' . esc_html($comuna) . '</p>';
                }
            }
        }
    }
    
    /**
     * Update session data on checkout update
     */
    public function update_session_data($post_data) {
        parse_str($post_data, $data);
        
        if (isset($data['scc_needs_shipping'])) {
            WC()->session->set('scc_needs_shipping', 'yes');
        } else {
            WC()->session->set('scc_needs_shipping', 'no');
        }
        
        if (isset($data['scc_comuna_entrega'])) {
            WC()->session->set('scc_comuna_entrega', sanitize_text_field($data['scc_comuna_entrega']));
        }
    }
    
    /**
     * Hide default billing address in emails (return empty array)
     */
    public function hide_billing_address_in_email($address, $order) {
        // Return empty array to hide the default billing address block
        // We show our custom formatted address in add_custom_fields_to_emails()
        return [];
    }
    
    /**
     * Hide default shipping address in emails (return empty array)
     */
    public function hide_shipping_address_in_email($address, $order) {
        // Return empty array to hide the default shipping address block
        // We show our custom formatted shipping info in add_custom_fields_to_emails()
        return [];
    }
}
