<div class="modal-header">
  <h5 class="modal-title">Asiganción de Cartera Administración</h5>
  
  <button type="button" class="btn-close" onclick="ir_inicio()"></button>
</div>
<div class="modal-body">
  <form action="javascript:;" 
        onsubmit="callback({
            route: '{{ url('backoffice/'.$tienda->id.'/asignaciondecartera') }}',
            method: 'POST',
            data:{
                view: 'enviar',
            }
        },
        function(resultado){
        actualizar_tabla_origen();
        actualizar_tabla_destino();
        $('#check_origen').val('');
        $('#check_seleccionar_todocheck_origen').prop('checked',false);
        },this)"> 
                <div class="row">
                    <div class="col-sm-12 col-md-9">
                        <div class="row">
                           <div class="col-sm-12 col-md-6">
                              <div class="row">
                                <label for="fecha_inicio" class="col-sm-3 col-form-label">AGENCIA</label>
                                <div class="col-sm-9">
                                    <input type="text" class="form-control" value="{{$tienda->nombreagencia}}" disabled>
                                    <input type="hidden" id="idagencia" value="{{$tienda->id}}">
                                </div>
                              </div>
                            </div>
                        </div>
                                
                    </div>
                </div>
  <div class="row">
      <div class="col-sm-12">
        <div class="card">
          <div class="card-body p-2">
             <div id="cont-filtro"></div>
            <div class="modal-body" style="display: inline-block;width: 100%;">
                <div style="width:47%;float: left;">
                    <span class="badge d-block" style="margin-bottom: 5px;">Origen</span>
                        <div class="row">
                           <div class="col-sm-12 col-md-12">
                              <div class="row">
                                <label for="fecha_fin" class="col-sm-3 col-form-label">EJECUTIVO / DATA</label>
                                <div class="col-sm-9">
                                    <select class="form-control" id="idasesororigen">
                                      <option></option>
                                    </select>
                                </div>
                              </div>
                            </div>
                        </div>
                    @include('app.nuevosistema.tabla',[
                        'tabla' => '#tabla-origendes',
                        'route' => url('backoffice/'.$tienda->id.'/asignaciondecartera/showcliente_origen'),
                        'check_id' => 'check_origen',
                        'scrollY' => 'calc(-323px + 100vh)',
                        'thead' => [
                            ['data' => '' ],
                            ['data' => '' ],
                            ['data' => 'Nombre' ],
                            ['data' => 'DOC' ],
                            ['data' => 'Estado de Cartera' ],
                            ['data' => 'Créditos Vigente' ],
                        ],
                        'tbody' => [
                            ['data' => 'orden','type'=>'text'],
                            ['data' => 'id','type'=>'check'],
                            ['data' => 'nombre','type'=>'text'],
                            ['data' => 'doc','type'=>'text'],
                            ['data' => 'estado','type'=>'text'],
                            ['data' => 'saldo','type'=>'text'],
                        ],
                        'tfoot' => [
                            ['type' => ''],
                            ['type' => 'check'],
                            ['type' => 'text'],
                            ['type' => 'text'],
                            ['type' => 'text'],
                            ['type' => 'text'],
                        ]
                    ])
                <input type="hidden" id="check_origen">
                </div>
                <div class="text-center align-items-center" style="width:6%;float: left;height: calc(-194px + 100vh);">
                      <button type="submit" class="btn btn-success" style="width: 50px;margin-top: calc(-500px + 100vh);;">
                        <i class="fa fa-angle-right"></i></button>
                </div>
                <div style="width:47%;float: left;">
                    <span class="badge d-block" style="margin-bottom: 5px;">Destino</span>
                        <div class="row">
                           <div class="col-sm-12 col-md-12">
                              <div class="row">
                                <label for="fecha_fin" class="col-sm-3 col-form-label">EJECUTIVO / DATA</label>
                                <div class="col-sm-9">
                                    <select class="form-control" id="idasesordestino" disabled>
                                      <option></option>
                                    </select>
                                </div>
                              </div>
                            </div>
                        </div>
                    @include('app.nuevosistema.tabla',[
                        'tabla' => '#tabla-destinodes',
                        'route' => url('backoffice/'.$tienda->id.'/asignaciondecartera/showcliente_destino'),
                        'scrollY' => 'calc(-323px + 100vh)',
                        'thead' => [
                            ['data' => '' ],
                            ['data' => 'Nombre' ],
                            ['data' => 'DOC' ],
                        ],
                        'tbody' => [
                            ['data' => 'orden','type'=>'text'],
                            ['data' => 'nombre','type'=>'text'],
                            ['data' => 'doc','type'=>'text'],
                        ],
                        'tfoot' => [
                            ['type' => ''],
                            ['type' => 'text'],
                            ['type' => 'text'],
                        ]
                    ])
                </div>
            </div> 
          </div>
        </div>
      </div>
  </div>
  </form>
</div>
<style>
.form-check-input {
    width: 2em;
    height: 2em;
}
</style>
<script>
    $('#tabla-origendes').on('draw.dt', function () {
        $(this).DataTable().rows({page: 'current'}).every(function () {
            var celdas = $('td', this.node());
            if (this.data().estado === 'CASTIGADO') {
                celdas.eq(1).empty().attr('title', 'No se puede trasladar un cliente castigado');
            }
            celdas.eq(4).css({color: this.data().estado === 'CASTIGADO' ? '#c40000' : '', fontWeight: this.data().estado === 'CASTIGADO' ? 'bold' : ''});
            celdas.eq(5).css({color: this.data().saldo === 'NO' ? '#c40000' : '', fontWeight: this.data().saldo === 'NO' ? 'bold' : ''});
        });
    });

    // sistema_select2({ input:'#idagencia' });
    sistema_select2({ input:'#idasesororigen' });
    sistema_select2({ input:'#idasesordestino' });

    ['#tabla-origendes', '#tabla-destinodes'].forEach(function (selector) {
        var tabla = $(selector).DataTable();
        tabla.on('draw', function () {
            var cuerpo = $(tabla.table().body());
            cuerpo.unmark({ done: function () {
                tabla.columns().every(function (indice) {
                    var termino = this.search();
                    if (termino) {
                        cuerpo.find('tr').each(function () {
                            $(this).children('td').eq(indice).mark(termino);
                        });
                    }
                });
            }});
        });
        $(tabla.table().container()).on('input change', '.dataTables_scrollFoot tfoot input[type="text"]', function () {
            var columna = tabla.column($(this).closest('th').index());
            if (columna.search() !== this.value) {
                columna.search(this.value).draw();
            }
        });
    });

    cliente_tienda({{$tienda->id}});
    
    $("#idagencia").on("change", function(e) {
        var idtienda = $('#idagencia').val();
        cliente_tienda(idtienda)
    });
    
    function cliente_tienda(idtienda){
        $.ajax({
            url:"{{url('backoffice/'.$tienda->id.'/inicio/show_asesor_v3')}}",
            type:'GET',
            data: {
                idtienda : idtienda
            },
            success: function (respuesta){
                $('#idasesororigen').html(respuesta);  
                sistema_select2({ input:'#idasesororigen' });
            }
        })
    }

    // $(`#idagencia`).on("change", function(e) {
        actualizar_tabla_origen();
        actualizar_tabla_destino();
    // });
    $(`#idasesororigen`).on("change", function(e) {
        $('#idasesordestino').removeAttr('disabled');
        $.ajax({
          url:"{{url('backoffice/'.$tienda->id.'/asignaciondecartera/show_destino')}}",
          type:'GET',
          data: {
              idasesororigen : $('#idasesororigen').val(),
              idusers_permiso : $('#idasesororigen :selected').attr('idusers_permiso'),
              idtienda : $('#idagencia').val(),
          },
          success: function (res){
              $('#idasesordestino').html(res);
              sistema_select2({ input:'#idasesordestino' });
              actualizar_tabla_destino();
          }
        })
        actualizar_tabla_origen();
    });
    $(`#idasesordestino`).on("change", function(e) {
        actualizar_tabla_destino();
    });
  
  function enviar(){
    callback({
        route: 'backoffice/tienda/sistema/{{ $tienda->id }}/cliente',
        method: 'POST',
        data:{
            view: 'registrar',
            idtienda: '{{ $tienda->id }}'
        }
    },
    function(resultado){
        location.href = '{{ url('backoffice/tienda/sistema/'.$tienda->id.'/cliente') }}';                                                                            
    })
    
    $.ajax({
      url:"{{url('backoffice/0/asignaciondecartera/enviar')}}",
      type:'GET',
      data: {
          idagencia : $('#idagencia').val(),
          idasesororigen : $('#idasesororigen').val(),
          idasesordestino : $('#idasesordestino').val(),
          check_origen : $('#check_origen').val(),
      },
      success: function (res){
        $('#cont-filtro').html(res.html);
      }
    })
  }
  
  function actualizar_tabla_origen(){
        var root = '{{url('backoffice/'.$tienda->id.'/asignaciondecartera/showcliente_origen')}}?idagencia='+$('#idagencia').val()+'&idasesororigen='+$('#idasesororigen').val();
        $('#tabla-origendes').DataTable().ajax.url(root).load();
  }
  
  function actualizar_tabla_destino(){
        var root = '{{url('backoffice/'.$tienda->id.'/asignaciondecartera/showcliente_destino')}}?idagencia='+$('#idagencia').val()+'&idasesordestino='+$('#idasesordestino').val();
        $('#tabla-destinodes').DataTable().ajax.url(root).load();
  }
</script>  

