<div class="modal-header">
    <h5 class="modal-title">
      Clientes/Garantes Inactivos Global Total
      <a href="javascript:;" 
         class="btn btn-primary" 
         onclick="modal({route:'{{url('backoffice/'.$tienda->id.'/usuario/create?view=registrar&modulo=usuarioglobal')}}'})">
        <i class="fa-solid fa-plus"></i> Registrar
      </a>
    </h5>
    <button type="button" class="btn-close" onclick="ir_inicio()"></button>
</div>
<div class="modal-body">
    <div class="row">
        <div class="col-6">
            <div class="row">
                <label for="fecha_inicio" class="col-sm-3 col-form-label">AGENCIA</label>
                <div class="col-sm-9">
                    <select class="form-control" id="idagencia">
                        <option></option>
                        <option value="0" selected>TODA LAS AGENCIAS</option>
                        @foreach($agencias as $value)
                            <option value="{{$value->id}}">{{$value->nombreagencia}}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>
        <div class="col-6">
            <div class="row">
                <label for="fecha_inicio" class="col-sm-2 col-form-label"></label>
                <div class="col-sm-10">
                    <span style="background-color: #E8E585; font-weight: normal;">Clientes con créditos (CNP, CP) cancelados sin renovación mayores a 180 dias</span>
                </div>
            </div>
        </div>
    </div>
</div>
<div class="modal-body">
    <div id="cont_loading"></div>
    <div id="cont-usuario">
        @include('app.nuevosistema.tabla',[
            'tabla' => '#tabla-usuario',
            // 'route' => url('backoffice/'.$tienda->id.'/usuarioglobal/show_table'),
            'route' => url('backoffice/'.$tienda->id.'/usuarioglobal/show_table'),
            'type' => 'GET',
            'scrollY' => 'calc(-196px + 100vh)',
            'thead' => [
                ['data' => 'Nro'],
                ['data' => 'Código'],
                ['data' => 'RUC/DNI/CE'],
                ['data' => 'Cliente'],
                ['data' => 'Distrito - Provincia - Departamento	'],
                ['data' => 'Tipo de Persona'],
                ['data' => 'T. Doc.'],
                ['data' => 'Último Crédito'],
                ['data' => 'Días sin crédito'],
                ['data' => 'Motivo'],
                ['data' => ''],
            ],
            'tbody' => [
                ['type' => 'secuencia'],
                ['data' => 'codigo','type'=>'code'],
                ['data' => 'identificacion','type'=>'code'],
                ['data' => 'cliente','type'=>'text'],
                ['data' => 'ubigeo','type'=>'text'],
                ['data' => 'persona','type'=>'text'],
                ['data' => 'tipodocumento','type'=>'text'],
                ['data' => 'ultimacredito','type'=>'text'],
                ['data' => 'dias','type'=>'num'],
                ['data' => 'origen','type'=>'text'],
                ['data' => 'opcion','type'=>'btn'],
            ],
            'tfoot' => [
                ['type' => ''],
                ['type' => 'text'],
                ['type' => 'text'],
                ['type' => 'text'],
                ['type' => 'text'],
                [
                    'data' => [
                        [
                            'id' => 1,
                            'text' => 'NATURAL'
                        ],
                        [
                            'id' => 2,
                            'text' => 'JURÍDICA'
                        ]
                    ],
                    'type' => 'select',
                ],
                [
                    'data' => [
                        [
                            'id' => 1,
                            'text' => 'DNI'
                        ],
                        [
                            'id' => 2,
                            'text' => 'RUC'
                        ],
                        [
                            'id' => 3,
                            'text' => 'CE'
                        ]
                    ],
                    'type' => 'select',
                ],
                ['type' => ''],
                ['type' => ''],
                [
                    'data' => [
                        ['id' => 'INACTIVIDAD', 'text' => 'INACTIVIDAD'],
                        ['id' => 'CASTIGADO', 'text' => 'CASTIGADO'],
                    ],
                    'type' => 'select',
                ],
                ['type' => ''],
            ]
        ])
    </div>
</div>
<script>
    $('#tabla-usuario').on('draw.dt', function () {
        $(this).DataTable().rows({page: 'current'}).every(function () {
            $('td', this.node()).eq(9).css('color', this.data().origen === 'CASTIGADO' ? '#c40000' : '');
        });
    });
    sistema_select2({ input:'#idagencia',val:'{{$tienda->id}}' });

    $("#idagencia").on("change", function(e) {
        filtro();
    });

    filtro();
    function filtro(){
        load('#cont_loading');
        $('#cont-usuario').addClass('d-none');

        var root = '{{url('backoffice/'.$tienda->id.'/usuarioglobal/show_table')}}?idagencia='+$('#idagencia').val();
        $('#tabla-usuario').DataTable().ajax.url(root).load();

        $('#tabla-usuario').on('xhr.dt', function(e, settings, json, xhr){
            $('#cont_loading').html('');
            $('#cont-usuario').removeClass('d-none');
        });
    }
</script>
