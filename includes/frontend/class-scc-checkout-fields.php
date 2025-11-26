<?php
/**
 * Checkout Fields Management
 */

if (!defined('ABSPATH')) {
    exit;
}

class SCC_Checkout_Fields {
    
    private static $instance = null;
    
    public static function get_instance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        // Remove default fields
        add_filter('woocommerce_checkout_fields', [$this, 'customize_checkout_fields'], 9999);
        
        // Add custom fields
        add_action('woocommerce_before_checkout_billing_form', [$this, 'add_customer_type_selector']);
        add_action('woocommerce_after_checkout_billing_form', [$this, 'add_shipping_option_fields']);
        
        // Map custom fields to billing BEFORE WooCommerce validation
        add_filter('woocommerce_checkout_posted_data', [$this, 'map_custom_to_billing_fields'], 10, 1);
        
        // Validate fields
        add_action('woocommerce_checkout_process', [$this, 'validate_custom_fields']);
        
        // Save custom fields
        add_action('woocommerce_checkout_update_order_meta', [$this, 'save_custom_fields']);
        
        // Override customer address data to prevent using saved address
        add_filter('woocommerce_checkout_get_value', [$this, 'override_checkout_values'], 10, 2);
        
        // Disable address validation since we handle it with custom fields
        add_filter('woocommerce_checkout_fields', [$this, 'make_address_fields_not_required'], 9999);
        
        // Provide default values for country
        add_filter('woocommerce_checkout_get_value', [$this, 'set_default_country'], 20, 2);
    }
    
    /**
     * Customize checkout fields
     */
    public function customize_checkout_fields($fields) {
        // Remove unnecessary fields
        unset($fields['billing']['billing_company']);
        unset($fields['billing']['billing_address_1']);
        unset($fields['billing']['billing_address_2']);
        unset($fields['billing']['billing_city']);
        unset($fields['billing']['billing_state']);
        unset($fields['billing']['billing_postcode']);
        unset($fields['billing']['billing_country']);
        
        // Remove all shipping fields (we'll add custom ones)
        unset($fields['shipping']);
        
        // Simplify billing fields for persona
        $fields['billing']['billing_first_name']['label'] = __('Nombre', 'simple-checkout-chile');
        $fields['billing']['billing_first_name']['placeholder'] = __('Ingresa tu nombre', 'simple-checkout-chile');
        $fields['billing']['billing_first_name']['priority'] = 10;
        $fields['billing']['billing_first_name']['class'] = ['form-row-wide', 'scc-persona-field'];
        
        $fields['billing']['billing_last_name']['label'] = __('Apellido', 'simple-checkout-chile');
        $fields['billing']['billing_last_name']['placeholder'] = __('Ingresa tu apellido', 'simple-checkout-chile');
        $fields['billing']['billing_last_name']['priority'] = 20;
        $fields['billing']['billing_last_name']['class'] = ['form-row-wide', 'scc-persona-field'];
        
        $fields['billing']['billing_email']['priority'] = 30;
        $fields['billing']['billing_email']['class'] = ['form-row-wide', 'scc-persona-field'];
        
        $fields['billing']['billing_phone']['priority'] = 40;
        $fields['billing']['billing_phone']['class'] = ['form-row-wide', 'scc-persona-field'];
        
        return $fields;
    }
    
    /**
     * Add customer type selector
     */
    public function add_customer_type_selector($checkout) {
        echo '<div class="scc-customer-type-wrapper">';
        
        woocommerce_form_field('scc_customer_type', [
            'type'     => 'radio',
            'class'    => ['scc-customer-type-field'],
            'label'    => __('Tipo de Cliente', 'simple-checkout-chile'),
            'required' => true,
            'options'  => [
                'persona' => __('Persona', 'simple-checkout-chile'),
                'empresa' => __('Empresa', 'simple-checkout-chile'),
            ],
            'default'  => 'persona',
        ], $checkout->get_value('scc_customer_type') ?: 'persona');
        
        echo '</div>';
        
        // Empresa fields (hidden by default)
        echo '<div class="scc-empresa-fields" style="display:none;">';

        woocommerce_form_field('scc_razon_social', [
            'type'        => 'text',
            'class'       => ['form-row-wide'],
            'label'       => __('Razón Social', 'simple-checkout-chile'),
            'placeholder' => __('Nombre de la empresa', 'simple-checkout-chile'),
            'required'    => true,
        ], $checkout->get_value('scc_razon_social'));

        woocommerce_form_field('scc_rut_empresa', [
            'type'        => 'text',
            'class'       => ['form-row-first'],
            'label'       => __('RUT Empresa', 'simple-checkout-chile'),
            'placeholder' => __('12.345.678-9', 'simple-checkout-chile'),
            'required'    => true,
        ], $checkout->get_value('scc_rut_empresa'));

        woocommerce_form_field('scc_giro', [
            'type'        => 'text',
            'class'       => ['form-row-last'],
            'label'       => __('Giro', 'simple-checkout-chile'),
            'placeholder' => __('Actividad comercial', 'simple-checkout-chile'),
            'required'    => true,
        ], $checkout->get_value('scc_giro'));

        woocommerce_form_field('scc_direccion_comercial', [
            'type'        => 'text',
            'class'       => ['form-row-wide'],
            'label'       => __('Dirección Comercial', 'simple-checkout-chile'),
            'placeholder' => __('Calle, número, oficina', 'simple-checkout-chile'),
            'required'    => true,
        ], $checkout->get_value('scc_direccion_comercial'));

        woocommerce_form_field('scc_telefono_empresa', [
            'type'        => 'tel',
            'class'       => ['form-row-first'],
            'label'       => __('Teléfono', 'simple-checkout-chile'),
            'placeholder' => __('+56912345678', 'simple-checkout-chile'),
            'required'    => true,
        ], $checkout->get_value('scc_telefono_empresa'));

        woocommerce_form_field('scc_correo_empresa', [
            'type'        => 'email',
            'class'       => ['form-row-last'],
            'label'       => __('Correo Electrónico', 'simple-checkout-chile'),
            'placeholder' => __('correo@empresa.cl', 'simple-checkout-chile'),
            'required'    => true,
        ], $checkout->get_value('scc_correo_empresa'));

        echo '</div>';
    }
    
    /**
     * Add shipping option fields
     */
    public function add_shipping_option_fields($checkout) {
        echo '<div class="scc-shipping-option-wrapper">';

        woocommerce_form_field('scc_shipping_method', [
            'type'     => 'radio',
            'class'    => ['scc-shipping-method-field'],
            'label'    => __('Método de entrega', 'simple-checkout-chile'),
            'required' => true,
            'options'  => [
                'store'   => __('Retiro en tienda', 'simple-checkout-chile'),
                'home'    => __('Despacho a domicilio', 'simple-checkout-chile'),
            ],
            'default'  => 'store',
        ], $checkout->get_value('scc_shipping_method') ?: 'store');

        echo '</div>';
        
        // Shipping fields (hidden by default)
        echo '<div class="scc-shipping-fields" style="display:none;">';
        echo '<h3>' . __('Datos Del Destinatario', 'simple-checkout-chile') . '</h3>';
        
        woocommerce_form_field('scc_destinatario_nombre', [
            'type'        => 'text',
            'class'       => ['form-row-wide'],
            'label'       => __('Nombre Destinatario', 'simple-checkout-chile'),
            'placeholder' => __('Nombre completo', 'simple-checkout-chile'),
            'required'    => true,
        ], $checkout->get_value('scc_destinatario_nombre'));

        woocommerce_form_field('scc_destinatario_correo', [
            'type'        => 'email',
            'class'       => ['form-row-first'],
            'label'       => __('Correo Destinatario', 'simple-checkout-chile'),
            'placeholder' => __('correo@ejemplo.cl', 'simple-checkout-chile'),
            'required'    => true,
        ], $checkout->get_value('scc_destinatario_correo'));

        woocommerce_form_field('scc_destinatario_telefono', [
            'type'        => 'tel',
            'class'       => ['form-row-last'],
            'label'       => __('Teléfono Destinatario', 'simple-checkout-chile'),
            'placeholder' => __('+56912345678', 'simple-checkout-chile'),
            'required'    => true,
        ], $checkout->get_value('scc_destinatario_telefono'));
        
        woocommerce_form_field('scc_direccion_entrega', [
            'type'        => 'text',
            'class'       => ['form-row-wide'],
            'label'       => __('Dirección de Entrega', 'simple-checkout-chile'),
            'placeholder' => __('Calle, número, depto/oficina', 'simple-checkout-chile'),
            'required'    => true,
        ], $checkout->get_value('scc_direccion_entrega'));
        
        $comunas        = SCC_Helpers::get_comunas();
        $comuna_options = ['' => __('Selecciona una comuna', 'simple-checkout-chile')];
        foreach ($comunas as $comuna => $cost) {
            $comuna_options[$comuna] = $comuna;
        }
        
        woocommerce_form_field('scc_comuna_entrega', [
            'type'     => 'select',
            'class'    => ['form-row-wide'],
            'label'    => __('Comuna de Entrega', 'simple-checkout-chile'),
            'required' => true,
            'options'  => $comuna_options,
        ], $checkout->get_value('scc_comuna_entrega'));
        
        echo '</div>';
    }
    
    /**
     * Validate custom fields
     */
    public function validate_custom_fields() {
        $customer_type = isset($_POST['scc_customer_type']) ? sanitize_text_field($_POST['scc_customer_type']) : 'persona';
        
        // Validate empresa fields
        if ($customer_type === 'empresa') {
            if (empty($_POST['scc_razon_social'])) {
                wc_add_notice(__('La Razón Social es obligatoria para empresas.', 'simple-checkout-chile'), 'error');
            }
            
            if (empty($_POST['scc_rut_empresa'])) {
                wc_add_notice(__('El RUT de la empresa es obligatorio.', 'simple-checkout-chile'), 'error');
            } elseif (!SCC_Helpers::validate_rut($_POST['scc_rut_empresa'])) {
                wc_add_notice(__('El RUT ingresado no es válido.', 'simple-checkout-chile'), 'error');
            }
            
            if (empty($_POST['scc_giro'])) {
                wc_add_notice(__('El Giro es obligatorio para empresas.', 'simple-checkout-chile'), 'error');
            }

            if (empty($_POST['scc_direccion_comercial'])) {
                wc_add_notice(__('La Dirección Comercial es obligatoria para empresas.', 'simple-checkout-chile'), 'error');
            }

            if (empty($_POST['scc_telefono_empresa'])) {
                wc_add_notice(__('El Teléfono es obligatorio para empresas.', 'simple-checkout-chile'), 'error');
            }

            if (empty($_POST['scc_correo_empresa'])) {
                wc_add_notice(__('El Correo Electrónico es obligatorio para empresas.', 'simple-checkout-chile'), 'error');
            } elseif (!is_email($_POST['scc_correo_empresa'])) {
                wc_add_notice(__('El Correo Electrónico no es válido.', 'simple-checkout-chile'), 'error');
            }
        }
        
        // Validate shipping fields solo si es despacho a domicilio
        $shipping_method = isset($_POST['scc_shipping_method']) ? sanitize_text_field($_POST['scc_shipping_method']) : 'store';

        if ($shipping_method === 'home') {
            if (empty($_POST['scc_destinatario_nombre'])) {
                wc_add_notice(__('El nombre del destinatario es obligatorio.', 'simple-checkout-chile'), 'error');
            }

            if (empty($_POST['scc_destinatario_correo'])) {
                wc_add_notice(__('El correo del destinatario es obligatorio.', 'simple-checkout-chile'), 'error');
            } elseif (!is_email($_POST['scc_destinatario_correo'])) {
                wc_add_notice(__('El correo del destinatario no es válido.', 'simple-checkout-chile'), 'error');
            }

            if (empty($_POST['scc_destinatario_telefono'])) {
                wc_add_notice(__('El teléfono del destinatario es obligatorio.', 'simple-checkout-chile'), 'error');
            }

            if (empty($_POST['scc_direccion_entrega'])) {
                wc_add_notice(__('La dirección de entrega es obligatoria.', 'simple-checkout-chile'), 'error');
            }

            if (empty($_POST['scc_comuna_entrega'])) {
                wc_add_notice(__('Debes seleccionar una comuna de entrega.', 'simple-checkout-chile'), 'error');
            }
        }
    }
    
    /**
     * Map custom fields to billing fields BEFORE WooCommerce validation
     */
    public function map_custom_to_billing_fields($data) {
        $customer_type = isset($data['scc_customer_type']) ? sanitize_text_field($data['scc_customer_type']) : 'persona';
        
        if ($customer_type === 'empresa') {
            // Map empresa fields to billing - FORCE values even if empty in $data
            $data['billing_first_name'] = !empty($data['scc_razon_social']) 
                ? sanitize_text_field($data['scc_razon_social']) 
                : 'Empresa';
            
            $data['billing_last_name'] = 'Empresa'; // Required by WooCommerce
            
            $data['billing_company'] = !empty($data['scc_razon_social']) 
                ? sanitize_text_field($data['scc_razon_social']) 
                : '';
            
            $data['billing_email'] = !empty($data['scc_correo_empresa']) 
                ? sanitize_email($data['scc_correo_empresa']) 
                : '';
            
            $data['billing_phone'] = !empty($data['scc_telefono_empresa']) 
                ? sanitize_text_field($data['scc_telefono_empresa']) 
                : '';
        }
        // For persona, billing fields are already in $data from WooCommerce default fields
        
        // Always set country to Chile
        $data['billing_country'] = 'CL';
        $data['billing_state'] = 'CL';
        
        // Handle address based on shipping method
        $shipping_method = isset($data['scc_shipping_method']) ? sanitize_text_field($data['scc_shipping_method']) : 'store';
        
        if ($shipping_method === 'store') {
            // Set dummy values for address fields (not used but prevents validation errors)
            $data['billing_address_1'] = 'Retiro en Tienda';
            $data['billing_city'] = 'Santiago';
            $data['billing_postcode'] = '0000000';
        } else {
            // Despacho a domicilio - use shipping address
            $data['billing_address_1'] = !empty($data['scc_direccion_entrega']) 
                ? sanitize_text_field($data['scc_direccion_entrega']) 
                : '';
            
            $data['billing_city'] = !empty($data['scc_comuna_entrega']) 
                ? sanitize_text_field($data['scc_comuna_entrega']) 
                : '';
            
            $data['billing_postcode'] = '0000000'; // Dummy postcode
        }
        
        return $data;
    }
    
    /**
     * Save custom fields
     */
    public function save_custom_fields($order_id) {
        $fields_to_save = [
            'scc_customer_type',
            'scc_razon_social',
            'scc_rut_empresa',
            'scc_giro',
            'scc_direccion_comercial',
            'scc_telefono_empresa',
            'scc_correo_empresa',
            'scc_shipping_method',
            'scc_destinatario_nombre',
            'scc_destinatario_correo',
            'scc_destinatario_telefono',
            'scc_direccion_entrega',
            'scc_comuna_entrega',
        ];

        foreach ($fields_to_save as $field) {
            if (isset($_POST[$field])) {
                $value = sanitize_text_field($_POST[$field]);
                
                // Format RUT if it's the empresa RUT field
                if ($field === 'scc_rut_empresa' && !empty($value)) {
                    $value = SCC_Helpers::format_rut($value);
                }
                
                // Sanitize email fields
                if (in_array($field, ['scc_correo_empresa', 'scc_destinatario_correo'])) {
                    $value = sanitize_email($_POST[$field]);
                }
                
                update_post_meta($order_id, '_' . $field, $value);
            }
        }

        $customer_type = isset($_POST['scc_customer_type']) ? sanitize_text_field($_POST['scc_customer_type']) : 'persona';
        $shipping_method = isset($_POST['scc_shipping_method']) ? sanitize_text_field($_POST['scc_shipping_method']) : 'store';
        
        update_post_meta($order_id, '_scc_needs_shipping', $shipping_method === 'home' ? 'yes' : 'no');
        
        // Si es empresa, sobrescribir los campos billing con los datos de la empresa
        if ($customer_type === 'empresa') {
            $razon_social = isset($_POST['scc_razon_social']) ? sanitize_text_field($_POST['scc_razon_social']) : '';
            $rut_empresa = isset($_POST['scc_rut_empresa']) ? sanitize_text_field($_POST['scc_rut_empresa']) : '';
            $telefono_empresa = isset($_POST['scc_telefono_empresa']) ? sanitize_text_field($_POST['scc_telefono_empresa']) : '';
            $correo_empresa = isset($_POST['scc_correo_empresa']) ? sanitize_email($_POST['scc_correo_empresa']) : '';
            
            // Usar razón social como nombre completo
            if (!empty($razon_social)) {
                update_post_meta($order_id, '_billing_first_name', $razon_social);
                update_post_meta($order_id, '_billing_last_name', ''); // Vacío para empresas
                update_post_meta($order_id, '_billing_company', $razon_social); // También en company
            }
            
            if (!empty($rut_empresa)) {
                // Guardar RUT en un campo personalizado visible
                update_post_meta($order_id, '_billing_rut', SCC_Helpers::format_rut($rut_empresa));
            }
            
            if (!empty($telefono_empresa)) {
                update_post_meta($order_id, '_billing_phone', $telefono_empresa);
            }
            
            if (!empty($correo_empresa)) {
                update_post_meta($order_id, '_billing_email', $correo_empresa);
            }
        }
        
        // Guardar también en campos estándar de WooCommerce para compatibilidad
        if ($shipping_method === 'home') {
            $destinatario_nombre = isset($_POST['scc_destinatario_nombre']) ? sanitize_text_field($_POST['scc_destinatario_nombre']) : '';
            $direccion = isset($_POST['scc_direccion_entrega']) ? sanitize_text_field($_POST['scc_direccion_entrega']) : '';
            $comuna    = isset($_POST['scc_comuna_entrega']) ? sanitize_text_field($_POST['scc_comuna_entrega']) : '';
            $telefono  = isset($_POST['scc_destinatario_telefono']) ? sanitize_text_field($_POST['scc_destinatario_telefono']) : '';
            
            // Separar nombre en first_name y last_name
            $nombre_parts = explode(' ', $destinatario_nombre, 2);
            $first_name = $nombre_parts[0] ?? '';
            $last_name = $nombre_parts[1] ?? '';
            
            if (!empty($first_name)) {
                update_post_meta($order_id, '_shipping_first_name', $first_name);
            }
            if (!empty($last_name)) {
                update_post_meta($order_id, '_shipping_last_name', $last_name);
            }
            
            if (!empty($direccion)) {
                update_post_meta($order_id, '_shipping_address_1', $direccion);
                update_post_meta($order_id, '_shipping_address_2', '');
            }
            
            if (!empty($comuna)) {
                update_post_meta($order_id, '_shipping_city', $comuna);
                update_post_meta($order_id, '_shipping_state', 'CL');
            }
            
            update_post_meta($order_id, '_shipping_country', 'CL');
            update_post_meta($order_id, '_shipping_postcode', '');
            
            // NO agregamos WC_Order_Item_Shipping aquí porque el fee ya se incluye automáticamente
            // Solo guardamos la información del método en meta
            if (!empty($comuna)) {
                update_post_meta($order_id, '_scc_shipping_method_title', __('Despacho a Domicilio', 'simple-checkout-chile') . ' (' . $comuna . ')');
            }
        } else {
            // Es retiro en tienda
            update_post_meta($order_id, '_scc_shipping_method_title', __('Retiro en Tienda', 'simple-checkout-chile'));
        }
    }
    
    /**
     * Override checkout field values to prevent using saved user data
     */
    public function override_checkout_values($value, $input) {
        // Do not use saved billing/shipping address fields
        $fields_to_clear = [
            'billing_state',
            'billing_city',
            'billing_address_1',
            'billing_address_2',
            'billing_postcode',
            'shipping_state',
            'shipping_city',
            'shipping_address_1',
            'shipping_address_2',
            'shipping_postcode'
        ];
        
        if (in_array($input, $fields_to_clear)) {
            return ''; // Return empty instead of saved value
        }
        
        return $value;
    }
    
    /**
     * Make address fields not required to prevent WooCommerce validation errors
     */
    public function make_address_fields_not_required($fields) {
        // Make all billing fields optional since we handle validation ourselves
        // This is necessary because fields are hidden with JavaScript based on customer type
        $optional_fields = [
            'billing_first_name',
            'billing_last_name',
            'billing_email',
            'billing_phone',
            'billing_address_1',
            'billing_address_2',
            'billing_city',
            'billing_state',
            'billing_postcode',
            'billing_country'
        ];
        
        foreach ($optional_fields as $field) {
            if (isset($fields['billing'][$field])) {
                $fields['billing'][$field]['required'] = false;
            }
        }
        
        return $fields;
    }
    
    /**
     * Set default country to Chile for all checkouts
     */
    public function set_default_country($value, $input) {
        if ($input === 'billing_country' && empty($value)) {
            return 'CL';
        }
        
        if ($input === 'billing_state' && empty($value)) {
            return 'CL';
        }
        
        return $value;
    }
}
