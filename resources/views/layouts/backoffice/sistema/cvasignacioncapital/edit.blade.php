    <div class="modal-body">
       <div class="row justify-content-center">
          <div class="col-sm-12 col-md-6">
              <div class="row">
                <label class="col-sm-4 col-form-label" style="text-align: right;">Agencia:</label>
                <div class="col-sm-8">
                    <select class="form-control" id="idagencia" disabled>
                      <option></option>
                      @foreach($agencias as $value)
                          <option value="{{$value->id}}">{{$value->nombreagencia}}</option>
                      @endforeach
                    </select>
                </div>
              </div>
              <div class="row">
                <label class="col-sm-4 col-form-label" style="text-align: right;">Tipo de operación:</label>
                <div class="col-sm-4">
                    <select class="form-control" id="idtipooperacion" disabled>
                      <option></option>
                      @foreach($tipooperacions as $value)
                          <option value="{{$value->id}}">{{$value->nombre}}</option>
                      @endforeach
                    </select>
                </div>
              </div>
              <div class="row">
                <label class="col-sm-4 col-form-label" style="text-align: right;">Monto S/.:</label>
                <div class="col-sm-2">
                  <input type="text" class="form-control" id="monto" value="{{ number_format((float) $asignacioncapital->monto, 2, '.', ',') }}" disabled>
                </div>
              </div>
              <div class="row">
                <label class="col-sm-4 col-form-label" style="text-align: right;">Descripción:</label>
                <div class="col-sm-8">
                  <input type="text" class="form-control" id="descripcion" value="{{$asignacioncapital->descripcion}}" disabled>
                </div>
              </div>
          </div>
          <div class="col-sm-12 col-md-6">
            @if($asignacioncapital->idtipooperacion==1 || $asignacioncapital->idtipooperacion==2)

              <div class="row">
                <label class="col-sm-4 col-form-label" style="text-align: right;">Destino/Fuente Depósito/Retiro:</label>
                <div class="col-sm-4">
                    <select class="form-control" id="idtipodestino" disabled>
                      <option></option>
                      @foreach($tipodestinos as $value)
                          <option value="{{$value->id}}">{{$value->nombre}}</option>
                      @endforeach
                    </select>
                </div>
              </div>
     
              @if($asignacioncapital->idtipodestino==3)
                <div class="row">
                  <label class="col-sm-4 col-form-label" style="text-align: right;">Bancos:</label>
                  <div class="col-sm-8">
                    <select id="idbanco" class="form-control" disabled>
                        <option></option>
                        @foreach($bancos as $value)
                        <option value="{{ $value->id }}">{{ $value->nombre }}: ***{{ substr($value->cuenta, -5) }}</option>
                        @endforeach
                    </select>
                  </div>
                </div>
                <div class="row">
                  <label class="col-sm-4 col-form-label" style="text-align: right;">Nro Operación:</label>
                  <div class="col-sm-8">
                      <input type="text" id="numerooperacion" class="form-control" value="{{$asignacioncapital->numerooperacion}}" disabled>
                  </div>
                </div>

              @endif
           @endif
              <div class="row">
                <label class="col-sm-4 col-form-label" style="text-align: right;"></label>
                <div class="col-sm-8">
                  @if($validacionDiaria['validar_caja_anterior'] && !$validacionDiaria['arqueocaja'] || $validacionDiaria['validar_caja_anterior'] && !$validacionDiaria['cierre_caja'] || $arqueocaja)
                  @else
                    <button type="button" onclick="eliminar_asignacioncapital()" class="btn btn-danger"><i class="fa-solid fa-trash"></i> ELIMINAR</button>
                  @endif
                </div>
              </div>
            
          </div>
       </div>
    </div>
<script>

  @include('app.nuevosistema.select2',['input'=>'#idagencia', 'val' => $asignacioncapital->idtienda ])
  @include('app.nuevosistema.select2',['input'=>'#idtipooperacion', 'val' => $asignacioncapital->idtipooperacion ])
  @include('app.nuevosistema.select2',['input'=>'#idtipodestino', 'val' => $asignacioncapital->idtipodestino ])
  @include('app.nuevosistema.select2',['input'=>'#idbanco', 'val' => $asignacioncapital->idbanco ])
  
  function eliminar_asignacioncapital(){
    modal({ route:"{{url('backoffice/'.$tienda->id.'/cvasignacioncapital/'.$asignacioncapital->id.'/edit?view=eliminar')}}",  size: 'modal-sm'  });  
  }
</script>
