<form action="javascript:;"
    id="form-registrar-cvventa"  
    onsubmit="normalizarMontoVenta(); callback({
        route: '{{ url('backoffice/'.$tienda->id.'/compraventa/') }}',
        method: 'POST',
        data:{
            view: 'registrar_venta',
            idcvcompra: '{{ $cvcompra->id }}',
        }
    },
    function(resultado){
        $('#modal-close-cvventa').click();
        search_venta();
        search_compra();
        vaucher_ventaCreate(resultado.idcvventa);
    },this)">
    <div class="modal-header">
        <h1 class="modal-title">{{ $cvcompra->descripcion }}</h1>
        <button type="button" class="btn-close" id="modal-close-cvventa" data-bs-dismiss="modal" aria-label="Close"></button>
    </div>
    <div class="modal-body p-1">
        <div class="row">
            <div class="col-sm-12">
                <label class="col-form-label" style="text-align: right;">Apellidos y Nombres (Comprador) *</label>
                <input type="text" class="form-control" id="comprador_nombreapellidos" style="width: 80%;">
            </div>
            <div class="col-sm-12">
                <label class="col-form-label" style="text-align: right;">RUC/DNI/CE (Comprador) *</label>
                <input type="text" class="form-control" id="comprador_dni" style="width: 50%;">
            </div>
            <div style="
                margin: auto;
                background-color: white;
                border-radius: 0.375rem;
                border: 1px solid #2727272e;
                padding: 10px;
                width: 98%;
                margin-top: 5px;">
                <div class="col-sm-12">
                    <label class="col-form-label" style="text-align: right;">Precio de Venta</label>
                    <input type="text"
                        inputmode="decimal"
                        class="form-control monto-venta"
                        style="font-size: 15px; font-weight: bold; width: 50%;"
                        id="venta_precio_venta"
                        value="{{ number_format((float) $cvcompra->valorcomercial, 2, '.', ',') }}" disabled>
                </div>
                @php
                    $descuento = configuracion($tienda->id,'valor_descuento')['valor'];
                    $precio_venta_descuento = round($cvcompra->valorcomercial - ($cvcompra->valorcomercial * $descuento / 100), 1);
                @endphp
                <div class="col-sm-12">
                    <label class="col-form-label" style="text-align: right;">Precio de Venta con Descuento</label>
                    <input type="text"
                        inputmode="decimal"
                        class="form-control monto-venta"
                        style="font-size: 15px; font-weight: bold; width: 50%;"
                        id="venta_precio_venta_descuento"
                        value="{{ number_format($precio_venta_descuento, 2, '.', ',') }}" disabled>
                </div>
                <div class="col-sm-12">
                    <label class="col-form-label" style="text-align: right;">Precio de Venta Final *</label>
                    <input type="text"
                        inputmode="decimal"
                        autocomplete="off"
                        class="form-control monto-venta"
                        style="font-size: 15px; font-weight: bold; width: 50%; 
                            background-color: #E8E585;"
                        id="venta_montoventa">
                </div>
            </div>
            <div class="col-sm-12 mt-2">
                <div class="row">
                    <div class="col-sm-12">
                        <label class="custom-radio">
                            <input type="radio" name="venta_idformapago" id="venta_idformapago" value="1" checked>
                            <span></span>
                            Caja
                        </label>
                        <label class="custom-radio">
                            <input type="radio" name="venta_idformapago" id="venta_idformapago" value="2">
                            <span></span>
                            Banco
                        </label>
                        {{-- <input type="radio" name="venta_idformapago" id="venta_idformapago" value="1" checked> Caja
                        <input type="radio" name="venta_idformapago" id="venta_idformapago" value="2"> Banco --}}
                    </div>
                    <div class="col-sm-6">
                        <label class="col-form-label" style="text-align: right;">Bancos</label>
                        <select class="form-control" id="venta_idbanco" disabled>
                            <option></option>
                            @foreach($bancos as $value)
                                <option value="{{ $value->id }}">{{ $value->nombre }} - ***{{ substr($value->cuenta, -5) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-sm-6">
                        <label class="col-form-label" style="text-align: right;">N° Operación</label>
                        <input type="text" class="form-control" id="venta_numerooperacion" disabled>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="modal-footer">
        <button type="submit" class="btn btn-success">
            <i class="fa-solid fa-floppy-disk"></i> Vender
        </button>
    </div>
</form>

<script>
    sistema_select2({ input:'#venta_idbanco' });

    function limpiarMontoVenta(input) {
        var valor = input.value.replace(/[^0-9.]/g, '');
        var punto = valor.indexOf('.');
        if (punto !== -1) {
            valor = valor.slice(0, punto + 1) + valor.slice(punto + 1).replace(/\./g, '');
        }
        input.value = valor;
    }

    function formatearMontoVenta(input) {
        var valor = input.value.replace(/,/g, '');
        if (valor === '' || valor === '.') {
            input.value = '';
            return;
        }
        var numero = Number(valor);
        input.value = Number.isFinite(numero)
            ? numero.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })
            : '';
    }

    function normalizarMontoVenta() {
        $('.monto-venta').each(function() {
            this.value = this.value.replace(/,/g, '');
        });
    }

    $('#venta_montoventa').on('input', function() {
        limpiarMontoVenta(this);
    }).on('focus', function() {
        this.value = this.value.replace(/,/g, '');
    }).on('blur', function() {
        limpiarMontoVenta(this);
        formatearMontoVenta(this);
    });

    $('input[name="venta_idformapago"]').on('change', function() {
        if($(this).val() == 1){
            $('#venta_numerooperacion')
                .prop('disabled', true)
                .val('');
            $('#venta_idbanco')
                .prop('disabled', true)
                .val(null)
                .trigger('change');
        }else{
            $('#venta_numerooperacion').prop('disabled', false);
            $('#venta_idbanco').prop('disabled', false);
        }
    });
</script>
