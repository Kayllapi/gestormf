<form action="javascript:;"
    id="form-registrar-compraventa"  
    onsubmit="normalizarMontosCompra(); callback({
        route: '{{ url('backoffice/'.$tienda->id.'/compraventa/') }}',
        method: 'POST',
        data:{
            view: 'registrar_compra',
        }
    },
    function(resultado){
        $('#modal-close-compraventa').click();
        search_compra();
        vaucher_compraCreate(resultado.idcvcompra);
    },this)">
    <div class="modal-header">
        <h1 class="modal-title">Registro de Compra de Bienes</h1>
        <button type="button" class="btn-close" id="modal-close-compraventa" data-bs-dismiss="modal" aria-label="Close"></button>
    </div>
    <div class="modal-body p-1">
        <div class="row">
            <label class="col-sm-4 col-form-label" style="text-align: right;">Agencia *</label>
            <div class="col-sm-4">
                <select class="form-control" id="idtienda" @if($disabled_agencia=='true') disabled @endif>
                    <option></option>
                    @foreach($agencias as $value)
                        <option value="{{$value->id}}">{{$value->nombreagencia}}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="row">
            <label class="col-sm-4 col-form-label" style="text-align: right;">Tipo de Bien *</label>
            <div class="col-sm-4">
                <select class="form-control" id="idtipogarantia">
                    <option></option>
                    @foreach($tipo_garantia as $value)
                        <option value="{{ $value->id }}" antiguedad="{{ $value->antiguedad}}" valor="{{ $value->valor}}" cobertura="{{ $value->cobertura}}">{{ $value->nombre }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="row">
            <div class="col-sm-12">
                <label class="col-form-label" style="text-align: right;">Descripción *</label>
                <input type="text" class="form-control" id="descripcion">
            </div>
            <div class="col-sm-6">
                <label class="col-form-label" style="text-align: right;">Serie/Motor/N° Partida *</label>
                <input type="text" class="form-control" id="serie_motor_partida">
            </div>
            <div class="col-sm-6">
                <label class="col-form-label" style="text-align: right;">Chasis</label>
                <input type="text" class="form-control" id="chasis">
            </div>
            <div class="col-sm-6">
                <label class="col-form-label" style="text-align: right;">Modelo/Tipo *</label>
                <input type="text" class="form-control" id="modelo_tipo">
            </div>
            <div class="col-sm-6">
                <label class="col-form-label" style="text-align: right;">Otros/Contraseña</label>
                <input type="text" class="form-control" id="otros">
            </div>
            <div class="col-sm-6">
                <label class="col-form-label" style="text-align: right;">Estado *</label>
                <select class="form-control" id="idestado_garantia">
                    <option></option>
                    @foreach($estado_garantia as $value)
                        <option value="{{$value->id}}">{{$value->nombre}}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-sm-6">
                <label class="col-form-label" style="text-align: right;">Color *</label>
                <input type="text" class="form-control" id="color">
            </div>
            <div class="col-sm-3">
                <label class="col-form-label" style="text-align: right;">Año Fabricación</label>
                <input type="text" class="form-control" id="fabricacion">
            </div>
            <div class="col-sm-3">
                <label class="col-form-label" style="text-align: right;">Año Compra</label>
                <input type="text" class="form-control" id="compra">
            </div>
            <div class="col-sm-6">
                <label class="col-form-label" style="text-align: right;">Placa (Vehículos)</label>
                <input type="text" class="form-control" id="placa">
            </div>
            <div class="col-sm-4 mt-2">
                <div class="row">
                    <label class="col-sm-6 col-form-label" style="text-align: left;">Valor Compra (S/.) *</label>
                    <div class="col-sm-6">
                        <input type="text" inputmode="decimal" autocomplete="off" class="form-control monto-compra" id="valorcompra" onchange="var valor = parseFloat(this.value.replace(/,/g, '')) || 0; this.value = (Math.round(valor * 10) / 10).toFixed(2); formatearMontoCompra(this)">
                    </div>
                </div>
            </div>
            <div class="col-sm-8 mt-2">
                <div class="row">
                    <label class="col-sm-8 col-form-label" style="text-align: right;">
                        Valor Comercial (S/.) <span style="color: #c40000;">(Mínimo {{ configuracion($tienda->id,'margen_previsto')['valor'] }}% más del V.Compra)</span> *
                    </label>
                    <div class="col-sm-4">
                        <input type="text" inputmode="decimal" autocomplete="off" class="form-control monto-compra" id="valorcomercial">
                    </div>
                    <input type="hidden" id="porcentaje" value="{{ configuracion($tienda->id,'margen_previsto')['valor'] }}">
                </div>
            </div>
            <div class="col-sm-6">
                <label class="col-form-label" style="text-align: right;">Apellidos y Nombres (Vendedor) *</label>
                <input type="text" class="form-control" id="vendedor_nombreapellidos">
            </div>
            <div class="col-sm-6">
                <label class="col-form-label" style="text-align: right;">RUC/DNI/CE (Vendedor) *</label>
                <input type="text" class="form-control" id="vendedor_dni">
            </div>
            <div class="col-sm-3">
                <label class="col-form-label" style="text-align: right;">Origen *</label>
                <select class="form-control" id="idorigen">
                    <option></option>
                    <option value="{{ $tienda->id }}">{{ $tienda->nombre }}</option>
                    <option value="0">OTROS</option>
                </select>
            </div>
            <div class="col-sm-5">
                <label class="col-form-label" style="text-align: right;">N° de Ficha (Cuenta) o Comprobante *</label>
                <input type="text" class="form-control" id="numeroficha">
            </div>
            <div class="col-sm-4 mt-2">
                <div class="row">
                    <div class="col-sm-12">
                        <label class="custom-radio">
                            <input type="radio" name="compra_idformapago" id="compra_idformapago" value="1" checked>
                            <span></span>
                            Caja
                        </label>
                        <label class="custom-radio">
                            <input type="radio" name="compra_idformapago" id="compra_idformapago" value="2">
                            <span></span>
                            Banco
                        </label>
                        {{-- <input type="radio" name="compra_idformapago" id="compra_idformapago" value="1" checked> Caja
                        <input type="radio" name="compra_idformapago" id="compra_idformapago" value="2"> Banco --}}
                    </div>
                    <div class="col-sm-12">
                        <label class="col-form-label" style="text-align: right;">Bancos</label>
                        <select class="form-control" id="compra_idbanco" disabled>
                            <option></option>
                            @foreach($bancos as $value)
                                <option value="{{ $value->id }}">{{ $value->nombre }} - ***{{ substr($value->cuenta, -5) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-sm-12">
                        <label class="col-form-label" style="text-align: right;">N° Operación</label>
                        <input type="text" class="form-control" id="compra_numerooperacion" disabled>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="modal-footer">
        <button type="submit" class="btn btn-success">
            <i class="fa-solid fa-floppy-disk"></i> Guardar Compra
        </button>
    </div>
</form>

<script>
    sistema_select2({ input:'#idtienda', val:'{{$tienda->id}}' });
    sistema_select2({ input:'#idtipogarantia' });
    sistema_select2({ input:'#idestado_garantia' });
    sistema_select2({ input:'#idorigen' });
    sistema_select2({ input:'#compra_idbanco' });

    function limpiarMontoCompra(input) {
        var valor = input.value.replace(/[^0-9.]/g, '');
        var punto = valor.indexOf('.');
        if (punto !== -1) {
            valor = valor.slice(0, punto + 1) + valor.slice(punto + 1).replace(/\./g, '');
        }
        input.value = valor;
    }

    function formatearMontoCompra(input) {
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

    function normalizarMontosCompra() {
        $('.monto-compra').each(function() {
            this.value = this.value.replace(/,/g, '');
        });
    }

    $('.monto-compra').on('input', function() {
        limpiarMontoCompra(this);
    }).on('focus', function() {
        this.value = this.value.replace(/,/g, '');
    }).on('blur', function() {
        limpiarMontoCompra(this);
        formatearMontoCompra(this);
    });

    $('input[name="compra_idformapago"]').on('change', function() {
        if($(this).val() == 1){
            $('#compra_numerooperacion')
                .prop('disabled', true)
                .val('');
            $('#compra_idbanco')
                .prop('disabled', true)
                .val(null)
                .trigger('change');
        }else{
            $('#compra_numerooperacion').prop('disabled', false);
            $('#compra_idbanco').prop('disabled', false);
        }
    });

    $('#valorcompra').on('input', function() {
        var valorCompra = parseFloat($(this).val().replace(/,/g, '')) || 0;
        var margenPrevisto = parseFloat({{ configuracion($tienda->id,'margen_previsto')['valor'] }}) || 0;
        var valorComercial = valorCompra * ((margenPrevisto / 100) + 1);
        var campoValorComercial = $('#valorcomercial')[0];
        campoValorComercial.value = valorComercial.toFixed(2);
        formatearMontoCompra(campoValorComercial);
    });
</script>
