<?php
/**
 * Shipping Methods Handler
 */

if (!defined('ABSPATH')) {
    exit;
}

class SCC_Shipping_Methods {
    
    private static $instance = null;
    
    public static function get_instance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        add_filter('woocommerce_package_rates', [$this, 'customize_shipping_rates'], 100, 2);
        add_action('woocommerce_cart_calculate_fees', [$this, 'add_shipping_fee']);
        add_action('woocommerce_review_order_before_payment', [$this, 'display_shipping_info']);
        add_action('woocommerce_checkout_update_order_review', [$this, 'update_shipping_session']);
        add_filter('woocommerce_shipping_chosen_method', [$this, 'set_default_shipping_method'], 10, 2);
        add_action('woocommerce_after_calculate_totals', [$this, 'ensure_shipping_method']);
        
        // Force correct shipping method on review order
        add_action('woocommerce_review_order_before_shipping', [$this, 'force_correct_shipping_method']);
    }
    
    /**
     * Update shipping session from POST data
     */
    public function update_shipping_session($post_data) {
        parse_str($post_data, $data);
        
        // Update shipping method
        if (isset($data['scc_shipping_method'])) {
            $method = sanitize_text_field($data['scc_shipping_method']);
            WC()->session->set('scc_shipping_method', $method);
            WC()->session->set('scc_needs_shipping', $method === 'home' ? 'yes' : 'no');
            
            // Force update chosen shipping method
            $chosen_method = $method === 'home' ? 'scc_home_delivery' : 'local_pickup';
            WC()->session->set('chosen_shipping_methods', [$chosen_method]);
        } else {
            // Default to store pickup if not set
            WC()->session->set('scc_shipping_method', 'store');
            WC()->session->set('scc_needs_shipping', 'no');
            WC()->session->set('chosen_shipping_methods', ['local_pickup']);
        }
        
        // Update comuna
        if (isset($data['scc_comuna_entrega']) && !empty($data['scc_comuna_entrega'])) {
            $comuna = sanitize_text_field($data['scc_comuna_entrega']);
            WC()->session->set('scc_comuna_entrega', $comuna);
        }
        
        // Force recalculate shipping and totals
        WC()->cart->calculate_shipping();
        WC()->cart->calculate_totals();
    }
    
    /**
     * Customize shipping rates
     */
    public function customize_shipping_rates($rates, $package) {
        // Clear all existing rates
        $rates = [];
        
        // Check current shipping method selection
        $shipping_method = WC()->session->get('scc_shipping_method');
        
        // Only add local pickup if store pickup is selected or nothing is selected yet
        if (empty($shipping_method) || $shipping_method === 'store') {
            $rates['local_pickup'] = new WC_Shipping_Rate(
                'local_pickup',
                __('Retiro Local', 'simple-checkout-chile'),
                0,
                [],
                'local_pickup'
            );
        } else {
            // If home delivery is selected, add a placeholder shipping method
            // The actual cost is handled by the fee
            $comuna = WC()->session->get('scc_comuna_entrega');
            $label = !empty($comuna) 
                ? __('Despacho a Domicilio', 'simple-checkout-chile') . ' (' . $comuna . ')'
                : __('Despacho a Domicilio', 'simple-checkout-chile');
                
            $rates['scc_home_delivery'] = new WC_Shipping_Rate(
                'scc_home_delivery',
                $label,
                0, // Cost is 0 here because it's added as a fee
                [],
                'scc_home_delivery'
            );
        }
        
        return $rates;
    }
    
    /**
     * Add shipping fee based on selection
     */
    public function add_shipping_fee($cart) {
        if (is_admin() && !defined('DOING_AJAX')) {
            return;
        }
        
        // Check if shipping is needed
        $shipping_method = WC()->session->get('scc_shipping_method');
        $needs_shipping = WC()->session->get('scc_needs_shipping');
        
        // If no method is set yet, don't add fee
        if (empty($shipping_method)) {
            return;
        }
        
        // Only add fee if method is 'home'
        if ($shipping_method === 'home' || $needs_shipping === 'yes') {
            $comuna     = WC()->session->get('scc_comuna_entrega');
            $cart_total = $cart->get_subtotal();
            
            if (!empty($comuna)) {
                $shipping_cost = SCC_Helpers::get_shipping_cost($comuna);
                
                // Check if qualifies for free shipping
                if (SCC_Helpers::qualifies_for_free_shipping($cart_total)) {
                    // Show free shipping message
                    $cart->add_fee(
                        __('Costos de envío a', 'simple-checkout-chile') . ' ' . $comuna . ' ' . __('(¡Gratis!)', 'simple-checkout-chile'), 
                        0
                    );
                } else {
                    // Show shipping cost
                    $cart->add_fee(
                        __('Costos de envío a', 'simple-checkout-chile') . ' ' . $comuna, 
                        $shipping_cost
                    );
                }
            }
        }
    }
    
    /**
     * Display shipping info
     */
    public function display_shipping_info() {
        $needs_shipping = WC()->session->get('scc_needs_shipping');
        
        if ($needs_shipping === 'yes') {
            $comuna                = WC()->session->get('scc_comuna_entrega');
            $cart_total            = WC()->cart->get_subtotal();
            $free_shipping_threshold = SCC_Helpers::get_free_shipping_threshold();
            
            echo '<div class="scc-shipping-info">';
            
            if (SCC_Helpers::qualifies_for_free_shipping($cart_total)) {
                echo '<p class="scc-free-shipping-notice">';
                echo '<span class="dashicons dashicons-yes-alt"></span> ';
                echo __('¡Felicitaciones! Tu pedido califica para envío gratis.', 'simple-checkout-chile');
                echo '</p>';
            } else {
                $remaining = $free_shipping_threshold - $cart_total;
                echo '<p class="scc-shipping-notice">';
                echo sprintf(
                    __('Agrega %s más para obtener envío gratis.', 'simple-checkout-chile'),
                    wc_price($remaining)
                );
                echo '</p>';
            }
            
            echo '</div>';
        }

    }
    
    /**
     * Set default shipping method based on user selection
     */
    public function set_default_shipping_method($default, $available_methods) {
        $shipping_method = WC()->session->get('scc_shipping_method');
        
        // If home delivery is selected
        if ($shipping_method === 'home') {
            if (isset($available_methods['scc_home_delivery'])) {
                return 'scc_home_delivery';
            }
        }
        
        // If store pickup is selected or no method set
        if ($shipping_method === 'store' || empty($shipping_method)) {
            if (isset($available_methods['local_pickup'])) {
                return 'local_pickup';
            }
        }
        
        // If the preferred method is not available, return the first available
        if (!empty($available_methods)) {
            return key($available_methods);
        }
        
        return $default;
    }
    
    /**
     * Ensure a shipping method is always selected
     */
    public function ensure_shipping_method() {
        $chosen_methods = WC()->session->get('chosen_shipping_methods');
        $packages = WC()->shipping()->get_packages();
        
        if (empty($chosen_methods) && !empty($packages)) {
            foreach ($packages as $i => $package) {
                if (!empty($package['rates'])) {
                    $chosen_methods[$i] = key($package['rates']);
                }
            }
            WC()->session->set('chosen_shipping_methods', $chosen_methods);
        }
    }
    
    /**
     * Force the correct shipping method before displaying review order
     */
    public function force_correct_shipping_method() {
        $shipping_method = WC()->session->get('scc_shipping_method');
        $packages = WC()->shipping()->get_packages();
        
        if (!empty($packages)) {
            $chosen_methods = [];
            
            foreach ($packages as $i => $package) {
                if ($shipping_method === 'home' && isset($package['rates']['scc_home_delivery'])) {
                    $chosen_methods[$i] = 'scc_home_delivery';
                } elseif (($shipping_method === 'store' || empty($shipping_method)) && isset($package['rates']['local_pickup'])) {
                    $chosen_methods[$i] = 'local_pickup';
                } elseif (!empty($package['rates'])) {
                    // Fallback to first available
                    $chosen_methods[$i] = key($package['rates']);
                }
            }
            
            if (!empty($chosen_methods)) {
                WC()->session->set('chosen_shipping_methods', $chosen_methods);
            }
        }
    }
}
