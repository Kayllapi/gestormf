<div class="modal-header">
    <h5 class="modal-title">
        Compra y Venta de Bienes Administración
    </h5>
    <button type="button" class="btn-close" onclick="ir_inicio()"></button>
</div>
<div class="modal-body">
    <div class="row">
        <div class="col-md-6">
            <h5 class="modal-title text-center">
                COMPRAS
            </h5>
            <div class="row">
                <div class="col-sm-12">
                    <form action="javascript:;" id="form_compra"> 
                        <div class="modal-body">
                            <div class="row ">
                                <div class="col-sm-2">
                                    <a href="javascript:;"
                                        class="btn btn-primary"
                                        style="font-size: 15px; background-color: #FFBD81 !important;"
                                        @if($validacionDiaria['validar_caja_anterior'] && !$validacionDiaria['arqueocaja'])
                                            onclick="modal({route:'{{url('backoffice/'.$tienda->id.'/inicio/create?view=alerta&mensaje=Falta arquear caja '.$validacionDiaria['fechacorte'].'!!')}}', size: 'modal-sm' })"
                                        @elseif($validacionDiaria['validar_caja_anterior'] && !$validacionDiaria['cierre_caja'])
                                            onclick="modal({route:'{{url('backoffice/'.$tienda->id.'/inicio/create?view=alerta&mensaje=Falta cerrar caja '.$validacionDiaria['fechacorte'].'!!')}}', size: 'modal-sm' })"
                                        @elseif(!$apertura_caja)
                                            onclick="modal({route:'{{url('backoffice/'.$tienda->id.'/inicio/create?view=alerta&mensaje=Falta aperturar caja.')}}', size: 'modal-sm' })"
                                        @elseif($validacionDiaria['validar_caja_anterior'] && $validacionDiaria['cierre_caja'])
                                            onclick="modal({route:'{{url('backoffice/'.$tienda->id.'/inicio/create?view=alerta&mensaje=Ya esta cerrada la caja!!')}}', size: 'modal-sm' })"
                                        @elseif($arqueocaja)
                                            onclick="modal({route:'{{url('backoffice/'.$tienda->id.'/inicio/create?view=alerta&mensaje=Ya esta arqueado la caja!!')}}', size: 'modal-sm' })"
                                        @else
                                            onclick="modal({route:'{{url('backoffice/'.$tienda->id.'/compraventa/create?view=create_compra')}}'})"
                                        @endif
                                        >
                                        Registrar <br> Compra
                                    </a>
                                </div>
                                <div class="col-sm-1 mt-3">
                                    <a href="javascript:;" 
                                        class="sistema-font" 
                                        onclick="search_compra()">
                                        <i class="fa-solid fa-arrows-rotate" style="color: #000;"></i>
                                    </a>
                                </div> 
                                <div class="col-sm-9">
                                    <div class="row">
                                        <label class="col-sm-3 col-form-label" style="text-align: right;">Agencia</label>
                                        <div class="col-sm-7">
                                            <input type="text" class="form-control" value="{{$tienda->nombreagencia}}" disabled>
                                            <input type="hidden" id="id_agencia_compra" value="{{$tienda->id}}">
                                        </div>
                                        <div class="col-sm-2">
                                            <button type="button"
                                                class="btn btn-primary"
                                                onclick="search_compraFiltro()"
                                                style="font-weight: bold;">
                                                <i class="fa-solid fa-search"></i> Filtrar
                                            </button>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <label class="col-sm-3 col-form-label" style="text-align: right;">Periodo</label>
                                        <div class="col-sm-3">
                                            <input type="date" class="form-control" id="fecha_inicio_compra" value=""> 
                                        </div>
                                        <label class="col-sm-1 col-form-label" style="text-align: center;">al</label>
                                        <div class="col-sm-3">
                                            <input type="date" class="form-control" id="fecha_fin_compra" value="{{ date('Y-m-d') }}">
                                        </div>
                                        <div class="col-sm-2">
                                            <label class="chk" style="margin-top: 6px;">
                                                <input type="checkbox" name="check_compra" id="check_compra">
                                                <span class="checkmark"></span>
                                                <span style="color: #c40000;">Todas</span>
                                            </label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
                <div class="col-sm-12">
                    <div class="card">
                        {{-- <div class="card-body"
                            style="
                                overflow-y: scroll;
                                height: calc(100vh - 266px);
                                padding: 0;
                                margin-top: 5px;
                                overflow-x: scroll;">
                            <table class="table table-striped table-hover"
                                id="table-lista-compra"
                                style="table-layout: fixed; width: 100%;">
                                <thead class="table-dark" style="position: sticky;top: 0;">
                                    <tr style="font-weight: bold;">
                                        <td width="20px;">E</td>
                                        <td width="90px;">Cod. Oper.</td>
                                        <td width="155px;">Fecha Registro</td>
                                        <td width="190px;">Descripción</td>
                                        <td width="120px;">Serie/Motor/N°.P.</td>
                                        <td width="80px;">Chasis</td>
                                        <td width="90px;">Modelo/T.</td>
                                        <td width="90px;">Otros</td>
                                        <td width="80px;">Valor Comercial</td>
                                        <td width="80px;">Estado</td>
                                        <td width="80px;">Color</td>
                                        <td width="80px;">Año de Fabricación</td>
                                        <td width="80px;">Año de Compra</td>
                                        <td width="80px;">Placa del Vehículo</td>
                                        <td width="80px;">Origen</td>
                                        <td width="150px;">N° Ficha/Comprobante</td>
                                        <td width="180px;">Vendedor</td>
                                        <td width="90px;">RUC/DNI/CE</td>
                                        <td width="80px;">Lugar de Pago</td>
                                        <td width="110px;">Validación</td>
                                        <td width="80px;">Banco</td>
                                        <td width="110px;">N° Operación</td>
                                        <td width="90px;">Responsable</td>
                                    </tr>
                                </thead>
                                <tbody>
                                </tbody>
                            </table>
                        </div> --}}
                        <div id="cont_loading_1"></div>
                        <div class="card-body" id="cont-lista-compra">
                            @include('app.nuevosistema.tabla',[
                                'tabla' => '#table-lista-compra',
                                'onclick' => 'show_data_compra',
                                'route' => url('backoffice/'.$tienda->id.'/compraventa/show_compra?check_compra=0'),
                                'scrollY' => 'calc(-368px  + 100vh)',
                                'dom' => 'rt',
                                'thead' => [
                                    ['data' => 'N°', 'width' => '45px'],
                                    ['data' => 'E'],
                                    ['data' => 'Cod. Oper.'],
                                    ['data' => 'Fecha Registro'],
                                    ['data' => 'Descripción'],
                                    ['data' => 'Serie/Motor/N°.P.'],
                                    ['data' => 'Chasis'],
                                    ['data' => 'Modelo/T.'],
                                    ['data' => 'Otros'],
                                    ['data' => 'Valor Comercial'],
                                    ['data' => 'Estado'],
                                    ['data' => 'Color'],
                                    ['data' => 'Año de Fabricación'],
                                    ['data' => 'Año de Compra'],
                                    ['data' => 'Placa del Vehículo'],
                                    ['data' => 'Origen'],
                                    ['data' => 'N° Ficha/Comprobante'],
                                    ['data' => 'Vendedor'],
                                    ['data' => 'RUC/DNI/CE'],
                                    ['data' => 'Lugar de Pago'],
                                    ['data' => 'Validación'],
                                    ['data' => 'Banco'],
                                    ['data' => 'N° Operación'],
                                    ['data' => 'Responsable'],
                                ],
                                'tbody' => [
                                    ['type' => 'secuencia'],
                                    ['data' => 'estado_compra', 'type'=>'text'],
                                    ['data' => 'codigo', 'type'=>'text'],
                                    ['data' => 'fecharegistro', 'type'=>'text'],
                                    ['data' => 'descripcion', 'type'=>'text'],
                                    ['data' => 'serie_motor_partida', 'type'=>'text'],
                                    ['data' => 'chasis', 'type'=>'text'],
                                    ['data' => 'modelo_tipo', 'type'=>'text'],
                                    ['data' => 'otros', 'type'=>'text'],
                                    ['data' => 'valorcomercial', 'type'=>'money'],
                                    ['data' => 'estado', 'type'=>'text'],
                                    ['data' => 'color', 'type'=>'text'],
                                    ['data' => 'fabricacion', 'type'=>'text'],
                                    ['data' => 'compra', 'type'=>'text'],
                                    ['data' => 'placa', 'type'=>'text'],
                                    ['data' => 'origen', 'type'=>'text'],
                                    ['data' => 'numeroficha', 'type'=>'text'],
                                    ['data' => 'vendedor', 'type'=>'text'],
                                    ['data' => 'vendedor_dni', 'type'=>'text'],
                                    ['data' => 'lugar_pago', 'type'=>'text'],
                                    ['data' => 'validacion', 'type'=>'text'],
                                    ['data' => 'compra_banco', 'type'=>'text'],
                                    ['data' => 'compra_numerooperacion', 'type'=>'text'],
                                    ['data' => 'responsablecodigo', 'type'=>'text'],
                                ],
                                'tfoot' => [
                                    ['type' => ''],
                                    ['type' => ''],
                                    ['type' => ''],
                                    ['type' => 'text'],
                                    ['type' => ''],
                                    ['type' => ''],
                                    ['type' => ''],
                                    ['type' => ''],
                                    ['type' => ''],
                                    ['type' => ''],
                                    ['type' => ''],
                                    ['type' => ''],
                                    ['type' => ''],
                                    ['type' => ''],
                                    ['type' => ''],
                                    ['type' => ''],
                                    ['type' => ''],
                                    ['type' => ''],
                                    ['type' => ''],
                                    ['type' => ''],
                                    ['type' => ''],
                                    ['type' => ''],
                                    ['type' => ''],
                                ]
                            ])
                            <div class="modal-body">
                                <div class="row">
                                    <div class="col-3">
                                        TOTAL: <span id="total_compra" style="font-weight: normal;"></span>
                                    </div>
                                    <div class="col-9 text-end">
                                        <button type="button" class="btn btn-success"
                                            @if($validacionDiaria['validar_caja_anterior'] && !$validacionDiaria['arqueocaja'])
                                                onclick="modal({route:'{{url('backoffice/'.$tienda->id.'/inicio/create?view=alerta&mensaje=Falta arquear caja '.$validacionDiaria['fechacorte'].'!!')}}', size: 'modal-sm' })"
                                            @elseif($validacionDiaria['validar_caja_anterior'] && !$validacionDiaria['cierre_caja'])
                                                onclick="modal({route:'{{url('backoffice/'.$tienda->id.'/inicio/create?view=alerta&mensaje=Falta cerrar caja '.$validacionDiaria['fechacorte'].'!!')}}', size: 'modal-sm' })"
                                            @elseif(!$apertura_caja)
                                                onclick="modal({route:'{{url('backoffice/'.$tienda->id.'/inicio/create?view=alerta&mensaje=Falta aperturar caja.')}}', size: 'modal-sm' })"
                                            @elseif($validacionDiaria['validar_caja_anterior'] && $validacionDiaria['cierre_caja'])
                                                onclick="modal({route:'{{url('backoffice/'.$tienda->id.'/inicio/create?view=alerta&mensaje=Ya esta cerrada la caja!!')}}', size: 'modal-sm' })"
                                            @elseif($arqueocaja)
                                                onclick="modal({route:'{{url('backoffice/'.$tienda->id.'/inicio/create?view=alerta&mensaje=Ya esta arqueado la caja!!')}}', size: 'modal-sm' })"
                                            @else
                                                onclick="validar_editcompra()"
                                            @endif
                                            >
                                            <i class="fa-solid fa-pencil"></i> Editar
                                        </button>
                                        <button type="button" class="btn btn-danger"
                                            @if($validacionDiaria['validar_caja_anterior'] && !$validacionDiaria['arqueocaja'])
                                                onclick="modal({route:'{{url('backoffice/'.$tienda->id.'/inicio/create?view=alerta&mensaje=Falta arquear caja '.$validacionDiaria['fechacorte'].'!!')}}', size: 'modal-sm' })"
                                            @elseif($validacionDiaria['validar_caja_anterior'] && !$validacionDiaria['cierre_caja'])
                                                onclick="modal({route:'{{url('backoffice/'.$tienda->id.'/inicio/create?view=alerta&mensaje=Falta cerrar caja '.$validacionDiaria['fechacorte'].'!!')}}', size: 'modal-sm' })"
                                            @elseif(!$apertura_caja)
                                                onclick="modal({route:'{{url('backoffice/'.$tienda->id.'/inicio/create?view=alerta&mensaje=Falta aperturar caja.')}}', size: 'modal-sm' })"
                                            @elseif($validacionDiaria['validar_caja_anterior'] && $validacionDiaria['cierre_caja'])
                                                onclick="modal({route:'{{url('backoffice/'.$tienda->id.'/inicio/create?view=alerta&mensaje=Ya esta cerrada la caja!!')}}', size: 'modal-sm' })"
                                            @elseif($arqueocaja)
                                                onclick="modal({route:'{{url('backoffice/'.$tienda->id.'/inicio/create?view=alerta&mensaje=Ya esta arqueado la caja!!')}}', size: 'modal-sm' })"
                                            @else
                                                onclick="eliminar_compra()"
                                            @endif
                                            >
                                            <i class="fa-solid fa-trash"></i> Eliminar
                                        </button>
                                        <button type="button" class="btn btn-warning" style="background-color: #F9F3B5 !important;"
                                            @if(!$validacionDiaria['arqueocaja'])
                                                onclick="modal({route:'{{url('backoffice/'.$tienda->id.'/inicio/create?view=alerta&mensaje=Falta arquear caja '.$validacionDiaria['fechacorte'].'!!')}}', size: 'modal-sm' })"
                                            @elseif(!$validacionDiaria['cierre_caja'])
                                                onclick="modal({route:'{{url('backoffice/'.$tienda->id.'/inicio/create?view=alerta&mensaje=Falta cerrar caja '.$validacionDiaria['fechacorte'].'!!')}}', size: 'modal-sm' })"
                                            @elseif(!$apertura_caja)
                                                onclick="modal({route:'{{url('backoffice/'.$tienda->id.'/inicio/create?view=alerta&mensaje=Falta aperturar caja.')}}', size: 'modal-sm' })"
                                            @elseif($validacionDiaria['cierre_caja'])
                                                onclick="modal({route:'{{url('backoffice/'.$tienda->id.'/inicio/create?view=alerta&mensaje=Ya esta cerrada la caja!!')}}', size: 'modal-sm' })"
                                            @elseif($arqueocaja)
                                                onclick="modal({route:'{{url('backoffice/'.$tienda->id.'/inicio/create?view=alerta&mensaje=Ya esta arqueado la caja!!')}}', size: 'modal-sm' })"
                                            @else
                                                onclick="vaucher_compra()"
                                            @endif
                                            >
                                            <i class="fa-solid fa-copy" style="color:#000 !important;"></i> Duplicar Voucher
                                        </button>
                                        <button type="button" class="btn btn-info" onclick="reporte_compra()" style="font-weight: bold;">
                                            <i class="fa-solid fa-file-pdf"></i> Reporte
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <h5 class="modal-title text-center">
                VENTAS
            </h5>
            <div class="row">
                <div class="col-sm-12">
                    <form action="javascript:;" id="form_venta"> 
                        <div class="modal-body">
                            <div class="row ">
                                <div class="col-sm-2">
                                    <button type="button"
                                        class="btn btn-primary"
                                        @if($validacionDiaria['validar_caja_anterior'] && !$validacionDiaria['arqueocaja'])
                                            onclick="modal({route:'{{url('backoffice/'.$tienda->id.'/inicio/create?view=alerta&mensaje=Falta arquear caja '.$validacionDiaria['fechacorte'].'!!')}}', size: 'modal-sm' })"
                                        @elseif($validacionDiaria['validar_caja_anterior'] && !$validacionDiaria['cierre_caja'])
                                            onclick="modal({route:'{{url('backoffice/'.$tienda->id.'/inicio/create?view=alerta&mensaje=Falta cerrar caja '.$validacionDiaria['fechacorte'].'!!')}}', size: 'modal-sm' })"
                                        @elseif(!$apertura_caja)
                                            onclick="modal({route:'{{url('backoffice/'.$tienda->id.'/inicio/create?view=alerta&mensaje=Falta aperturar caja.')}}', size: 'modal-sm' })"
                                        @elseif($validacionDiaria['validar_caja_anterior'] && $validacionDiaria['cierre_caja'])
                                            onclick="modal({route:'{{url('backoffice/'.$tienda->id.'/inicio/create?view=alerta&mensaje=Ya esta cerrada la caja!!')}}', size: 'modal-sm' })"
                                        @elseif($arqueocaja)
                                            onclick="modal({route:'{{url('backoffice/'.$tienda->id.'/inicio/create?view=alerta&mensaje=Ya esta arqueado la caja!!')}}', size: 'modal-sm' })"
                                        @else
                                            onclick="create_venta()"
                                        @endif
                                        style="font-size: 15px; background-color: #FFBD81 !important;">
                                        Registrar <br> Venta
                                    </button>
                                </div>
                                <div class="col-sm-1 mt-3">
                                    <a href="javascript:;" 
                                        class="sistema-font" 
                                        onclick="search_venta()">
                                        <i class="fa-solid fa-arrows-rotate" style="color: #000;"></i>
                                    </a>
                                </div> 
                                <div class="col-sm-9">
                                    <div class="row">
                                        <label class="col-sm-3 col-form-label" style="text-align: right;">Agencia</label>
                                        <div class="col-sm-7">
                                            <input type="text" class="form-control" value="{{$tienda->nombreagencia}}" disabled>
                                            <input type="hidden" id="id_agencia_venta" value="{{$tienda->id}}">
                                        </div>
                                        <div class="col-sm-2">
                                            <button type="button"
                                                class="btn btn-primary"
                                                onclick="search_ventaFiltro()"
                                                style="font-weight: bold;">
                                                <i class="fa-solid fa-search"></i> Filtrar
                                            </button>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <label class="col-sm-3 col-form-label" style="text-align: right;">Periodo</label>
                                        <div class="col-sm-3">
                                            <input type="date" class="form-control" id="fecha_inicio_venta" value="{{ date('Y-m-d') }}"> 
                                        </div>
                                        <label class="col-sm-1 col-form-label" style="text-align: center;">al</label>
                                        <div class="col-sm-3">
                                            <input type="date" class="form-control" id="fecha_fin_venta" value="{{ date('Y-m-d') }}">
                                        </div>
                                        <div class="col-sm-2">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
                <div class="col-sm-12">
                    <div class="card">
                        {{-- <div class="card-body" 
                            style="
                                overflow-y: scroll;
                                height: calc(100vh - 266px);
                                padding: 0;
                                margin-top: 5px;
                                overflow-x: scroll;">
                            <table class="table table-striped table-hover"
                                id="table-lista-venta"
                                style="table-layout: fixed; width: 100%;">
                                <thead class="table-dark" style="position: sticky;top: 0;">
                                    <tr style="font-weight: bold;">
                                        <td width="90px">Cod. Oper.</td>
                                        <td width="155px;">Fecha Registro</td>
                                        <td width="190px;">Descripción</td>
                                        <td width="120px;">Serie/Motor/N°.P.</td>
                                        <td width="80px;">Chasis</td>
                                        <td width="90px;">Modelo/T.</td>
                                        <td width="90px;">Otros</td>
                                        <td width="80px">Valor Comercial</td>
                                        <td width="120px">Precio Venta Descuento</td>
                                        <td width="80px">Precio Venta Final</td>
                                        <td width="80px;">Estado</td>
                                        <td width="80px;">Color</td>
                                        <td width="80px;">Año de Fabricación</td>
                                        <td width="80px;">Año de Compra</td>
                                        <td width="80px;">Placa del Vehículo</td>
                                        <td width="80px;">Origen</td>
                                        <td width="150px;">N° Ficha/Comprobante</td>
                                        <td width="180px">Comprador</td>
                                        <td width="90px">RUC/DNI/CE</td>
                                        <td width="80px;">Lugar de Pago</td>
                                        <td width="110px;">Validación</td>
                                        <td width="80px;">Banco</td>
                                        <td width="110px;">N° Operación</td>
                                        <td width="90px;">Responsable</td>
                                    </tr>
                                </thead>
                                <tbody>
                                </tbody>
                            </table>
                        </div> --}}
                        <div id="cont_loading_2"></div>
                        <div class="card-body" id="cont-lista-venta">
                            @include('app.nuevosistema.tabla',[
                                'tabla' => '#table-lista-venta',
                                'onclick' => 'show_data_venta',
                                'route' => url('backoffice/'.$tienda->id.'/compraventa/show_venta'),
                                'scrollY' => 'calc(-368px  + 100vh)',
                                'dom' => 'rt',
                                'thead' => [
                                    ['data' => 'N°', 'width' => '45px'],
                                    ['data' => 'Cod. Oper.'],
                                    ['data' => 'Fecha Registro'],
                                    ['data' => 'Descripción'],
                                    ['data' => 'Serie/Motor/N°.P.'],
                                    ['data' => 'Chasis'],
                                    ['data' => 'Modelo/T.'],
                                    ['data' => 'Otros'],
                                    ['data' => 'Valor Comercial'],
                                    ['data' => 'Precio Venta Descuento'],
                                    ['data' => 'Precio Venta Final'],
                                    ['data' => 'Estado'],
                                    ['data' => 'Color'],
                                    ['data' => 'Año de Fabricación'],
                                    ['data' => 'Año de Compra'],
                                    ['data' => 'Placa del Vehículo'],
                                    ['data' => 'Origen'],
                                    ['data' => 'N° Ficha/Comprobante'],
                                    ['data' => 'Comprador'],
                                    ['data' => 'RUC/DNI/CE'],
                                    ['data' => 'Lugar de Pago'],
                                    ['data' => 'Validación'],
                                    ['data' => 'Banco'],
                                    ['data' => 'N° Operación'],
                                    ['data' => 'Responsable'],
                                ],
                                'tbody' => [
                                    ['type' => 'secuencia'],
                                    ['data' => 'codigo', 'type' => 'text'],
                                    ['data' => 'fecharegistro', 'type' => 'text'],
                                    ['data' => 'descripcion', 'type' => 'text'],
                                    ['data' => 'serie_motor_partida', 'type' => 'text'],
                                    ['data' => 'chasis', 'type' => 'text'],
                                    ['data' => 'modelo_tipo', 'type' => 'text'],
                                    ['data' => 'otros', 'type' => 'text'],
                                    ['data' => 'valorcomercial', 'type' => 'money'],
                                    ['data' => 'venta_precio_venta_descuento', 'type' => 'money'],
                                    ['data' => 'venta_montoventa', 'type' => 'money'],
                                    ['data' => 'estado', 'type' => 'text'],
                                    ['data' => 'color', 'type' => 'text'],
                                    ['data' => 'fabricacion', 'type' => 'text'],
                                    ['data' => 'compra', 'type' => 'text'],
                                    ['data' => 'placa', 'type' => 'text'],
                                    ['data' => 'origen', 'type' => 'text'],
                                    ['data' => 'numeroficha', 'type' => 'text'],
                                    ['data' => 'comprador', 'type' => 'text'],
                                    ['data' => 'comprador_dni', 'type' => 'text'],
                                    ['data' => 'lugar_pago', 'type' => 'text'],
                                    ['data' => 'validacion', 'type' => 'text'],
                                    ['data' => 'venta_banco', 'type' => 'text'],
                                    ['data' => 'venta_numerooperacion', 'type' => 'text'],
                                    ['data' => 'responsablecodigo', 'type' => 'text'],
                                ],
                                'tfoot' => [
                                    ['type' => ''],
                                    ['type' => ''],
                                    ['type' => 'text'],
                                    ['type' => ''],
                                    ['type' => ''],
                                    ['type' => ''],
                                    ['type' => ''],
                                    ['type' => ''],
                                    ['type' => ''],
                                    ['type' => ''],
                                    ['type' => ''],
                                    ['type' => ''],
                                    ['type' => ''],
                                    ['type' => ''],
                                    ['type' => ''],
                                    ['type' => ''],
                                    ['type' => ''],
                                    ['type' => ''],
                                    ['type' => ''],
                                    ['type' => ''],
                                    ['type' => ''],
                                    ['type' => ''],
                                    ['type' => ''],
                                    ['type' => ''],
                                ]
                            ])
                            <div class="modal-body">
                                <div class="row">
                                    <div class="col-3">
                                        TOTAL: <span id="total_venta" style="font-weight: normal;"></span>
                                    </div>
                                    <div class="col-9 text-end">
                                        <button type="button" class="btn btn-danger"
                                            @if($validacionDiaria['validar_caja_anterior'] && !$validacionDiaria['arqueocaja'])
                                                onclick="modal({route:'{{url('backoffice/'.$tienda->id.'/inicio/create?view=alerta&mensaje=Falta arquear caja '.$validacionDiaria['fechacorte'].'!!')}}', size: 'modal-sm' })"
                                            @elseif($validacionDiaria['validar_caja_anterior'] && !$validacionDiaria['cierre_caja'])
                                                onclick="modal({route:'{{url('backoffice/'.$tienda->id.'/inicio/create?view=alerta&mensaje=Falta cerrar caja '.$validacionDiaria['fechacorte'].'!!')}}', size: 'modal-sm' })"
                                            @elseif(!$apertura_caja)
                                                onclick="modal({route:'{{url('backoffice/'.$tienda->id.'/inicio/create?view=alerta&mensaje=Falta aperturar caja.')}}', size: 'modal-sm' })"
                                            @elseif($validacionDiaria['validar_caja_anterior'] && $validacionDiaria['cierre_caja'])
                                                onclick="modal({route:'{{url('backoffice/'.$tienda->id.'/inicio/create?view=alerta&mensaje=Ya esta cerrada la caja!!')}}', size: 'modal-sm' })"
                                            @elseif($arqueocaja)
                                                onclick="modal({route:'{{url('backoffice/'.$tienda->id.'/inicio/create?view=alerta&mensaje=Ya esta arqueado la caja!!')}}', size: 'modal-sm' })"
                                            @else
                                                onclick="eliminar_venta()"
                                            @endif
                                            >
                                            <i class="fa-solid fa-trash"></i> Eliminar
                                        </button>
                                        <button type="button" class="btn btn-warning" style="background-color: #F9F3B5 !important;"
                                            @if($validacionDiaria['validar_caja_anterior'] && !$validacionDiaria['arqueocaja'])
                                                onclick="modal({route:'{{url('backoffice/'.$tienda->id.'/inicio/create?view=alerta&mensaje=Falta arquear caja '.$validacionDiaria['fechacorte'].'!!')}}', size: 'modal-sm' })"
                                            @elseif($validacionDiaria['validar_caja_anterior'] && !$validacionDiaria['cierre_caja'])
                                                onclick="modal({route:'{{url('backoffice/'.$tienda->id.'/inicio/create?view=alerta&mensaje=Falta cerrar caja '.$validacionDiaria['fechacorte'].'!!')}}', size: 'modal-sm' })"
                                            @elseif(!$apertura_caja)
                                                onclick="modal({route:'{{url('backoffice/'.$tienda->id.'/inicio/create?view=alerta&mensaje=Falta aperturar caja.')}}', size: 'modal-sm' })"
                                            @elseif($validacionDiaria['validar_caja_anterior'] && $validacionDiaria['cierre_caja'])
                                                onclick="modal({route:'{{url('backoffice/'.$tienda->id.'/inicio/create?view=alerta&mensaje=Ya esta cerrada la caja!!')}}', size: 'modal-sm' })"
                                            @elseif($arqueocaja)
                                                onclick="modal({route:'{{url('backoffice/'.$tienda->id.'/inicio/create?view=alerta&mensaje=Ya esta arqueado la caja!!')}}', size: 'modal-sm' })"
                                            @else
                                                onclick="vaucher_venta()"
                                            @endif
                                            >
                                            <i class="fa-solid fa-copy" style="color:#000 !important;"></i> Duplicar Voucher
                                        </button>
                                        <button type="button" class="btn btn-info" onclick="reporte_venta()" style="font-weight: bold;">
                                            <i class="fa-solid fa-file-pdf"></i> Reporte
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<script>
    // sistema_select2({ input:'#id_agencia_compra', val:'{{$tienda->id}}' });
    // sistema_select2({ input:'#id_agencia_venta', val:'{{$tienda->id}}' });

    updateTotal();
    function updateTotal() {
        $.ajax({
            url:"{{url('backoffice/0/compraventa/show_table_compra')}}",
            type:'GET',
            data:{
                id_agencia_compra: $('#id_agencia_compra').val(),
                fecha_inicio_compra: null,
                fecha_fin_compra: null,
                check_compra: 0,
            },
            success: function (res){
                // $('#table-lista-compra > tbody').html(res.html);
                $('#total_compra').html(res.total);
                $('#fecha_inicio_compra').val('');
            }
        })

        $.ajax({
            url:"{{url('backoffice/0/compraventa/show_table_venta')}}",
            type:'GET',
            data:{
                id_agencia_venta: $('#id_agencia_venta').val(),
                fecha_inicio_venta: '',
                fecha_fin_venta: '',
            },
            success: function (res){
                // $('#table-lista-venta > tbody').html(res.html);
                $('#total_venta').html(res.total);
                $('#fecha_inicio_venta').val('{{ date('Y-m-d') }}');
            }
        })
    }

    // Compra
    // search_compra();
    function search_compra() {
        var root = '{{url('backoffice/0/compraventa/show_compra')}}?id_agencia_compra='+$('#id_agencia_compra').val()+'&fecha_inicio_compra=&fecha_fin_compra=&check_compra=0';
        $('#table-lista-compra').DataTable().ajax.url(root).load();

        $.ajax({
            url:"{{url('backoffice/0/compraventa/show_table_compra')}}",
            type:'GET',
            data:{
                id_agencia_compra: $('#id_agencia_compra').val(),
                fecha_inicio_compra: null,
                fecha_fin_compra: null,
                check_compra: 0,
            },
            success: function (res){
                // $('#table-lista-compra > tbody').html(res.html);
                $('#total_compra').html(res.total);
                $('#fecha_inicio_compra').val('');
            }
        })
    }
    function search_compraFiltro() {
        load('#cont_loading_1');
        $('#cont-lista-compra').addClass('d-none');

        let checkcompra = $('#check_compra').is(':checked') ? 1 : 0;
        var root = '{{url('backoffice/0/compraventa/show_compra')}}?id_agencia_compra='+$('#id_agencia_compra').val()+'&fecha_inicio_compra='+$('#fecha_inicio_compra').val()+'&fecha_fin_compra='+$('#fecha_fin_compra').val()+'&check_compra='+checkcompra;
        $('#table-lista-compra').DataTable().ajax.url(root).load();

        $('#table-lista-compra').on('xhr.dt', function(e, settings, json, xhr){
            $('#cont_loading_1').html('');
            $('#cont-lista-compra').removeClass('d-none');
        });

        $.ajax({
            url:"{{url('backoffice/0/compraventa/show_table_compra')}}",
            type:'GET',
            data:{
                id_agencia_compra: $('#id_agencia_compra').val(),
                fecha_inicio_compra: $('#fecha_inicio_compra').val(),
                fecha_fin_compra: $('#fecha_fin_compra').val(),
                check_compra: $('#check_compra').is(':checked') ? 1 : 0,
            },
            success: function (res){
                // $('#table-lista-compra > tbody').html(res.html);
                $('#total_compra').html(res.total);
            }
        })
    }
    function show_data_compra(e) {
        const $row = $(e);
        $('#table-lista-compra tbody tr').removeClass('selected');
        $('#table-lista-venta tbody tr').removeClass('selected');
        $row.addClass('selected');
    }
    function validar_compra(id) {
        const url = `{{ url('backoffice/'.$tienda->id) }}/compraventa/${id}/edit?view=edit_validar_compra`;
        modal({ route: url, size: 'modal-sm' });
    }
    function validar_editcompra() {
        const $selectedRow = $('#table-lista-compra tbody tr.selected');
        const id = $selectedRow.data('valor-columna');

        if (!id) {
            mensaje = 'Debe seleccionar un dato.';
            modal({ route:"{{url('backoffice/'.$tienda->id.'/inicio/create?view=alerta')}}&mensaje="+mensaje, size: 'modal-sm' });
            return;
        }

        const url = `{{ url('backoffice/'.$tienda->id) }}/compraventa/${id}/edit?view=edit_validar_editcompra`;
        modal({ route: url, size: 'modal-sm' });
    }
    function editar_compra() {
        const $selectedRow = $('#table-lista-compra tbody tr.selected');
        const id = $selectedRow.data('valor-columna');

        if (!id) {
            mensaje = 'Debe seleccionar un dato.';
            modal({ route:"{{url('backoffice/'.$tienda->id.'/inicio/create?view=alerta')}}&mensaje="+mensaje, size: 'modal-sm' });
            return;
        }

        const url = `{{ url('backoffice/'.$tienda->id) }}/compraventa/${id}/edit?view=edit_compra`;
        modal({ route: url });
    }
    function eliminar_compra() {
        const $selectedRow = $('#table-lista-compra tbody tr.selected');
        const id = $selectedRow.data('valor-columna');

        if (!id) {
            mensaje = 'Debe seleccionar un dato.';
            modal({ route:"{{url('backoffice/'.$tienda->id.'/inicio/create?view=alerta')}}&mensaje="+mensaje, size: 'modal-sm' });
            return;
        }

        const url = `{{ url('backoffice/'.$tienda->id) }}/compraventa/${id}/edit?view=eliminar_compra`;
        modal({ route: url, size: 'modal-sm' });
    }
    function reporte_compra() {
        const url = `{{ url('backoffice/'.$tienda->id) }}/compraventa/0/edit?view=edit_reporte_compra`;
        modal({ route: url, size: 'modal-sm' });
    }
    function exportar_compra() {
        const url = `{{ url('backoffice/'.$tienda->id) }}/compraventa/0/edit?view=exportar_compra
                &id_agencia_compra=${$('#id_agencia_compra').val()}
                &fecha_inicio_compra=${$('#fecha_inicio_compra').val()}
                &fecha_fin_compra=${$('#fecha_fin_compra').val()}
                &check_compra=${$('#check_compra').is(':checked') ? 1 : 0}`;
        modal({ route: url, size: 'modal-fullscreen' });
    }
    function vaucher_compra() {
        const $selectedRow = $('#table-lista-compra tbody tr.selected');
        const id = $selectedRow.data('valor-columna');

        if (!id) {
            mensaje = 'Debe seleccionar un dato.';
            modal({ route:"{{url('backoffice/'.$tienda->id.'/inicio/create?view=alerta')}}&mensaje="+mensaje, size: 'modal-sm' });
            return;
        }

        const url = `{{ url('backoffice/'.$tienda->id) }}/compraventa/${id}/edit?view=vaucher_compra`;
        modal({ route: url, size: 'modal-sm' });
    }
    function vaucher_compraCreate(id) {
        const url = `{{ url('backoffice/'.$tienda->id) }}/compraventa/${id}/edit?view=vaucher_compra`;
        modal({ route: url, size: 'modal-sm' });
    }

    // Venta
    // search_venta();
    function create_venta() {
        const $selectedRow = $('#table-lista-compra tbody tr.selected');
        const id = $selectedRow.data('valor-columna');
        const compra_idformapago = $selectedRow.data('valor-compra_idformapago');
        const validar_estado = $selectedRow.data('valor-validar_estado');

        if (!id) {
            mensaje = 'Debe seleccionar una compra.';
            modal({ route:"{{url('backoffice/'.$tienda->id.'/inicio/create?view=alerta')}}&mensaje="+mensaje, size: 'modal-sm' });
            return;
        }
        if (compra_idformapago == 2 && validar_estado != 1) {
            mensaje = 'La compra debe ser validada.';
            modal({ route:"{{url('backoffice/'.$tienda->id.'/inicio/create?view=alerta')}}&mensaje="+mensaje, size: 'modal-sm' });
            return;
        }

        const url = `{{ url('backoffice/'.$tienda->id) }}/compraventa/create?view=create_venta&idcvcompra=${id}`;
        modal({ route: url, size: 'modal-sm' });
    }
    function search_venta() {
        var root = '{{url('backoffice/0/compraventa/show_venta')}}?id_agencia_venta='+$('#id_agencia_venta').val()+'&fecha_inicio_venta=&fecha_fin_venta=';
        $('#table-lista-venta').DataTable().ajax.url(root).load();

        $.ajax({
            url:"{{url('backoffice/0/compraventa/show_table_venta')}}",
            type:'GET',
            data:{
                id_agencia_venta: $('#id_agencia_venta').val(),
                fecha_inicio_venta: '',
                fecha_fin_venta: '',
            },
            success: function (res){
                // $('#table-lista-venta > tbody').html(res.html);
                $('#total_venta').html(res.total);
                $('#fecha_inicio_venta').val('{{ date('Y-m-d') }}');
            }
        })
    }
    function search_ventaFiltro() {
        load('#cont_loading_2');
        $('#cont-lista-venta').addClass('d-none');

        var root = '{{url('backoffice/0/compraventa/show_venta')}}?id_agencia_venta='+$('#id_agencia_venta').val()+'&fecha_inicio_venta='+$('#fecha_inicio_venta').val()+'&fecha_fin_venta='+$('#fecha_fin_venta').val();
        $('#table-lista-venta').DataTable().ajax.url(root).load();

        $('#table-lista-venta').on('xhr.dt', function(e, settings, json, xhr){
            $('#cont_loading_2').html('');
            $('#cont-lista-venta').removeClass('d-none');
        });

        $.ajax({
            url:"{{url('backoffice/0/compraventa/show_table_venta')}}",
            type:'GET',
            data:{
                id_agencia_venta: $('#id_agencia_venta').val(),
                fecha_inicio_venta: $('#fecha_inicio_venta').val(),
                fecha_fin_venta: $('#fecha_fin_venta').val(),
            },
            success: function (res){
                // $('#table-lista-venta > tbody').html(res.html);
                $('#total_venta').html(res.total);
            }
        })
    }
    function show_data_venta(e) {
        const $row = $(e);
        $('#table-lista-compra tbody tr').removeClass('selected');
        $('#table-lista-venta tbody tr').removeClass('selected');
        $row.addClass('selected');
    }
    function eliminar_venta() {
        const $selectedRow = $('#table-lista-venta tbody tr.selected');
        const id = $selectedRow.data('valor-columna');

        if (!id) {
            mensaje = 'Debe seleccionar un dato.';
            modal({ route:"{{url('backoffice/'.$tienda->id.'/inicio/create?view=alerta')}}&mensaje="+mensaje, size: 'modal-sm' });
            return;
        }

        const url = `{{ url('backoffice/'.$tienda->id) }}/compraventa/${id}/edit?view=eliminar_venta`;
        modal({ route: url, size: 'modal-sm' });
    }
    function reporte_venta() {
        const url = `{{ url('backoffice/'.$tienda->id) }}/compraventa/0/edit?view=edit_reporte_venta`;
        modal({ route: url, size: 'modal-sm' });
    }
    function exportar_venta() {
        const url = `{{ url('backoffice/'.$tienda->id) }}/compraventa/0/edit?view=exportar_venta
                &id_agencia_venta=${$('#id_agencia_venta').val()}
                &fecha_inicio_venta=${$('#fecha_inicio_venta').val()}
                &fecha_fin_venta=${$('#fecha_fin_venta').val()}`;
        modal({ route: url, size: 'modal-fullscreen' });
    }
    function vaucher_venta() {
        const $selectedRow = $('#table-lista-venta tbody tr.selected');
        const id = $selectedRow.data('valor-columna');

        if (!id) {
            mensaje = 'Debe seleccionar un dato.';
            modal({ route:"{{url('backoffice/'.$tienda->id.'/inicio/create?view=alerta')}}&mensaje="+mensaje, size: 'modal-sm' });
            return;
        }

        const url = `{{ url('backoffice/'.$tienda->id) }}/compraventa/${id}/edit?view=vaucher_venta`;
        modal({ route: url, size: 'modal-sm' });
    }
    function vaucher_ventaCreate(id) {
        const url = `{{ url('backoffice/'.$tienda->id) }}/compraventa/${id}/edit?view=vaucher_venta`;
        modal({ route: url, size: 'modal-sm' });
    }
    function validar_venta(id) {
        const url = `{{ url('backoffice/'.$tienda->id) }}/compraventa/${id}/edit?view=edit_validar_venta`;
        modal({ route: url, size: 'modal-sm' });
    }
    validar_limites();
    function validar_limites(){
        let corte = "{{ now()->toDateString() }}";
        let idagencia = $('#id_agencia_compra').val();
        let url = "{{ url('backoffice/'.$tienda->id) }}/compraventa/0/edit?view=validar_limites";
        $.ajax({
            url: url,
            type:'GET',
            data:{
                corte: corte,
                idagencia: idagencia
            },
            success: function (res){
              if (res != '') {
                modal({ route:"{{url('backoffice/'.$tienda->id.'/inicio/create?view=alerta')}}&mensaje="+res, size: 'modal-sm' });
              }
            }
        })
    }
</script>
