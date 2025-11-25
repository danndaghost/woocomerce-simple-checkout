/**
 * Simple Checkout Chile - Admin JavaScript
 */

(function($) {
    'use strict';
    
    $(document).ready(function() {
        
        var changesMade = false;
        
        // Confirm before removing comuna
        $('.scc-remove-comuna').on('click', function(e) {
            e.preventDefault();
            
            if (confirm('¿Estás seguro de eliminar esta comuna? Recuerda hacer clic en "Guardar Comunas" después de eliminar.')) {
                // Remove the input value and mark for deletion
                var $row = $(this).closest('tr');
                var comunaName = $(this).data('comuna');
                
                $row.find('input[type="number"]').remove(); // Eliminar el input completamente
                $row.fadeOut(300, function() {
                    $(this).remove(); // Eliminar la fila del DOM
                });
                
                // Mark that changes were made
                changesMade = true;
                highlightSaveButton();
                
                // Show notice
                showNotice('Comuna "' + comunaName + '" marcada para eliminación. Haz clic en "Guardar Comunas" para aplicar los cambios.', 'warning');
            }
            
            return false;
        });
        
        // Highlight save button when changes are made
        function highlightSaveButton() {
            var $submitBtn = $('input[type="submit"]');
            $submitBtn.css({
                'background': '#d63638',
                'border-color': '#d63638',
                'animation': 'pulse 1s infinite'
            });
        }
        
        // Show admin notice
        function showNotice(message, type) {
            var noticeClass = 'notice-' + (type || 'info');
            var $notice = $('<div class="notice ' + noticeClass + ' is-dismissible"><p>' + message + '</p></div>');
            $('.wrap h1').after($notice);
            
            // Auto dismiss after 5 seconds
            setTimeout(function() {
                $notice.fadeOut();
            }, 5000);
        }
        
        // Detect any input changes
        $('input[name^="comunas"]').on('change', function() {
            changesMade = true;
            highlightSaveButton();
        });
        
        // Add new comuna row dynamically (opcional, igual se guarda con submit normal)
        $('#scc-add-comuna-btn').on('click', function(e) {
            e.preventDefault();
            
            const comunaName = $('#new_comuna_name').val();
            const comunaCost = $('#new_comuna_cost').val();
            
            if (!comunaName) {
                alert('Por favor, ingresa el nombre de la comuna.');
                return;
            }
            
            // En esta versión simplemente enviamos el formulario
            $(this).closest('form').submit();
        });
        
        // Auto-save settings notification
        $('.scc-settings-form').on('submit', function() {
            $(this).find('input[type="submit"]').val('Guardando...').prop('disabled', true);
        });
        
    });
    
})(jQuery);