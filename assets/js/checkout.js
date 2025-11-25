/**
 * Simple Checkout Chile - Frontend JavaScript
 */

(function($) {
    'use strict';
    
    $(document).ready(function() {
        
        // Toggle empresa fields
        function toggleEmpresaFields() {
            const customerType = $('input[name="scc_customer_type"]:checked').val();
            
            if (customerType === 'empresa') {
                // Mostrar campos de empresa
                $('.scc-empresa-fields').slideDown(300);
                $('.scc-empresa-fields input, .scc-empresa-fields select').prop('required', true);
                
                // Ocultar campos de persona
                $('.scc-persona-field').closest('.form-row').slideUp(300);
                $('.scc-persona-field input').prop('required', false);
            } else {
                // Ocultar campos de empresa
                $('.scc-empresa-fields').slideUp(300);
                $('.scc-empresa-fields input, .scc-empresa-fields select').prop('required', false);
                
                // Mostrar campos de persona
                $('.scc-persona-field').closest('.form-row').slideDown(300);
                $('.scc-persona-field input').prop('required', true);
            }
        }
        
        // Toggle shipping fields
        function toggleShippingFields() {
            const method = $('input[name="scc_shipping_method"]:checked').val() || 'store';
            const isHome = method === 'home';

            console.log('Toggle shipping - Method:', method, 'isHome:', isHome);

            if (isHome) {
                $('.scc-shipping-fields').slideDown(300);
                $('.scc-shipping-fields input, .scc-shipping-fields select').prop('required', true);
            } else {
                $('.scc-shipping-fields').slideUp(300);
                $('.scc-shipping-fields input, .scc-shipping-fields select').prop('required', false);
            }

            // Recalcular totales / envío
            console.log('Triggering update_checkout');
            $('body').trigger('update_checkout');
        }
        
        // Initialize on page load
        toggleEmpresaFields();
        toggleShippingFields();
        
        // Listen for customer type changes
        $(document).on('change', 'input[name="scc_customer_type"]', function() {
            toggleEmpresaFields();
        });
        
        // Listen for shipping method changes
        $(document).on('change', 'input[name="scc_shipping_method"]', function() {
            toggleShippingFields();
        });
        
        // También escuchar clicks en los labels
        $(document).on('click', '.scc-shipping-method-field label', function() {
            setTimeout(toggleShippingFields, 100);
        });
        
        // Listen for comuna changes to update shipping cost
        $(document).on('change', '#scc_comuna_entrega', function() {
            console.log('Comuna changed to:', $(this).val());
            $('body').trigger('update_checkout');
        });
        
        // Format RUT on blur
        $('#scc_rut_empresa').on('blur', function() {
            let rut = $(this).val().replace(/[^0-9kK]/g, '');
            
            if (rut.length > 1) {
                const dv = rut.slice(-1);
                const numero = rut.slice(0, -1);
                
                // Format with dots and dash
                const formatted = numero.replace(/\B(?=(\d{3})+(?!\d))/g, '.') + '-' + dv;
                $(this).val(formatted);
            }
        });
        
        // Validate RUT
        function validateRUT(rut) {
            rut = rut.replace(/[^0-9kK]/g, '');
            
            if (rut.length < 2) {
                return false;
            }
            
            const dv = rut.slice(-1).toUpperCase();
            const numero = rut.slice(0, -1);
            
            let suma = 0;
            let multiplo = 2;
            
            for (let i = numero.length - 1; i >= 0; i--) {
                suma += parseInt(numero[i]) * multiplo;
                multiplo = multiplo < 7 ? multiplo + 1 : 2;
            }
            
            let dvEsperado = 11 - (suma % 11);
            
            if (dvEsperado === 11) {
                dvEsperado = '0';
            } else if (dvEsperado === 10) {
                dvEsperado = 'K';
            } else {
                dvEsperado = dvEsperado.toString();
            }
            
            return dv === dvEsperado;
        }
        
        // Validate RUT on form submission
        $('form.checkout').on('checkout_place_order', function() {
            const customerType = $('input[name="scc_customer_type"]:checked').val();
            
            if (customerType === 'empresa') {
                const rut = $('#scc_rut_empresa').val();
                
                if (rut && !validateRUT(rut)) {
                    alert('El RUT ingresado no es válido. Por favor, verifica el número.');
                    $('#scc_rut_empresa').focus();
                    return false;
                }
            }
            
            return true;
        });
        
        // Format phone numbers
        $('input[type="tel"]').on('blur', function() {
            let phone = $(this).val().replace(/[^0-9+]/g, '');
            
            // Add +56 if not present and starts with 9
            if (phone.length === 9 && phone[0] === '9') {
                phone = '+56' + phone;
            }
            
            $(this).val(phone);
        });
        
        // Show shipping cost info
        function updateShippingInfo() {
            if (typeof sccData === 'undefined' || !sccData.freeShippingThreshold) {
                return;
            }

            const threshold = parseFloat(sccData.freeShippingThreshold);
            let cartTotal   = 0;

            const amountEl = $('.order-total .amount').first();
            if (amountEl.length) {
                cartTotal = parseFloat(amountEl.text().replace(/[^0-9]/g, '')) || 0;
            }

            if (cartTotal >= threshold) {
                $('.scc-shipping-notice').hide();
                $('.scc-free-shipping-notice').show();
            } else {
                $('.scc-free-shipping-notice').hide();
                $('.scc-shipping-notice').show();
            }
        }
        
        // Update on checkout update
        $(document.body).on('updated_checkout', function() {
            updateShippingInfo();
        });
        
        // Initial update
        updateShippingInfo();
    });
    
})(jQuery);