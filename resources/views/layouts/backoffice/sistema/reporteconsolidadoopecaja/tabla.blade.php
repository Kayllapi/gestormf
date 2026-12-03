<div class="modal-header">
  <h5 class="modal-title">Reporte de Arqueo y Operaciones de Caja</h5>
  
  <button type="button" class="btn-close" onclick="ir_inicio()"></button>
</div>
<div class="modal-body">
  <div class="row">
      <div class="col-sm-12">
        <div class="card">
          <div class="card-body p-2" id="form-credito-result">
             
            <div class="modal-body">
              
                <div class="row">
                    <div class="col-sm-12 col-md-12">
                        <div class="row">
                           <div class="col-sm-12 col-md-4">
                              <div class="row">
                                <label for="fecha_inicio" class="col-sm-3 col-form-label">AGENCIA</label>
                                <div class="col-sm-9">
                                    <input type="text" class="form-control" value="{{$tienda->nombreagencia}}" disabled>
                                    <input type="hidden" id="idagencia" value="{{$tienda->id}}">
                                    {{-- <select class="form-control" id="idagencia" disabled>
                                      <option></option>
                                      @foreach($agencias as $value)
                                          <option value="{{$value->id}}">{{$value->nombreagencia}}</option>
                                      @endforeach
                                    </select> --}}
                                </div>
                              </div>
                            </div>
                            <div class="col-sm-12 col-md-3">
                              <div class="row">
                                <label for="corte" class="col-sm-3 col-form-label">CORTE</label>
                                <div class="col-sm-9">
                                  <input type="date" class="form-control" id="corte" value="{{ date('Y-m-d') }}">
                                </div>
                              </div>
                            </div>  
                            <div class="col-sm-12 col-md-2">
                                <button type="button" class="btn btn-success" onclick="verpdf()"><i class="fa-solid fa-search"></i> FILTRAR</button>
                            </div>
                            <div class="col-sm-12 col-md-3" style="text-align: right;">
                                <button type="button" class="btn btn-primary" onclick="arqueocaja()">
                                  ARQUEO DE CAJA</button>
                            </div>
                        </div>
                    </div>
                            
                         
                </div>
              
            </div> 
          </div>
        </div>
      </div>
  </div>
  <div class="col-sm-12">
    <div id="cont_loading"></div>
    <div class="card" id="cont_iframe_acta_aprobacion">
      <iframe id="iframe_acta_aprobacion" frameborder="0" width="100%" style="height: calc(100vh - 200px);"></iframe>
    </div>
  </div>
</div>
<script>
    // sistema_select2({ input:'#idagencia',val:'{{$tienda->id}}' });
    var solicitudLimiteCaja;
    verpdf();
    function verpdf(){
        let corte = $('#corte').val();
        let idagencia = $('#idagencia').val();
        validarLimiteCaja(corte);

        $('#cont_iframe_acta_aprobacion').html('<iframe id="iframe_acta_aprobacion" src="" frameborder="0" width="100%" style="height: calc(100vh - 200px);"></iframe>');

        load('#cont_loading');
        $('#iframe_acta_aprobacion').addClass('d-none');

        // 1. Registrar el evento ANTES de cambiar el src
        $('#iframe_acta_aprobacion').off('load').on('load', function(){
            if($(this).attr('src') !== ''){
                $('#cont_loading').html('');
                $(this).removeClass('d-none');
            }
        });

        // 2. Reset y luego asignar nuevo src
        $('#iframe_acta_aprobacion').attr('src', '');

        setTimeout(function(){
            $('#iframe_acta_aprobacion').attr('src',
                '{{ url('/backoffice/'.$tienda->id.'/reporteconsolidadoopecaja/0/edit?view=pdf_reporte') }}'
                + '&corte=' + corte
                + '&idagencia=' + idagencia
                + '#zoom=100'
            );
        }, 100);

        // $('#cont_iframe_acta_aprobacion').html(' <iframe id="iframe_acta_aprobacion" src="{{ url('/backoffice/'.$tienda->id.'/reporteconsolidadoopecaja/0/edit?view=pdf_reporte') }}&corte='+corte+'&idagencia='+idagencia+'#zoom=100" frameborder="0" width="100%" style="height: calc(100vh - 200px);"></iframe>');
    }
    function validarLimiteCaja(corte){
        if (solicitudLimiteCaja) solicitudLimiteCaja.abort();
        solicitudLimiteCaja = $.ajax({
            url: "{{ url('backoffice/'.$tienda->id.'/reporteconsolidadoopecaja/0/edit?view=validar_limites') }}",
            type: 'GET',
            data: { corte: corte },
            success: function (res) {
                if (res.mensaje) {
                    modal({ route: "{{ url('backoffice/'.$tienda->id.'/inicio/create?view=alerta') }}&mensaje=" + encodeURIComponent(res.mensaje), size: 'modal-sm' });
                }
            }
        });
    }
    function arqueocaja(){
        let corte = $('#corte').val();
        let idagencia = $('#idagencia').val();
        let url = "{{ url('backoffice/'.$tienda->id) }}/reporteconsolidadoopecaja/0/edit?view=arqueocaja&corte="+corte+"&idagencia="+idagencia;
        modal({ route: url })
    }
</script>  

