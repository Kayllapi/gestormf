<script>
    (function($) {
        if (window.formatoMontoDelegadoInstalado) return;
        window.formatoMontoDelegadoInstalado = true;

        function limpiarFormatoMonto(valor) {
            valor = valor.replace(/,/g, '').replace(/[^0-9.]/g, '');
            var punto = valor.indexOf('.');
            if (punto !== -1) {
                valor = valor.slice(0, punto + 1) + valor.slice(punto + 1).replace(/\./g, '');
            }
            return valor;
        }

        $(document).on('input.formatoMonto', '.formato-monto', function() {
            this.value = limpiarFormatoMonto(this.value);
        }).on('focus.formatoMonto', '.formato-monto', function() {
            this.value = this.value.replace(/,/g, '');
        }).on('blur.formatoMonto', '.formato-monto', function() {
            var valor = limpiarFormatoMonto(this.value);
            if (valor === '' || valor === '.') {
                this.value = '';
                return;
            }
            var numero = Number(valor);
            this.value = Number.isFinite(numero)
                ? numero.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })
                : '';
        });

        window.normalizarMontosFormulario = function(selector) {
            $(selector).each(function() {
                this.value = limpiarFormatoMonto(this.value);
            });
        };
    })(jQuery);
</script>
