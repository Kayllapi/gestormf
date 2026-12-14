<div id="carga_cambiar_estado">
<form action="javascript:;" id="form_cambiar_estado">
    <style>
      .form-check-label {
          margin-top: 5px;
          margin-left: 5px;
      }
    </style>
    <div class="modal-header">
        <h5 class="modal-title">APROBACIÓN DE CRÉDITO 
          &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
          &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
          &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
          &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
          &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
          &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
          &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
          AGENCIA: <span style="font-weight: normal;">{{ $tienda->nombreagencia }}</span></h5>
        <button type="button" class="btn-close" id="modal-close-cambiar-estado" data-bs-dismiss="modal" aria-label="Close"></button>
    </div>
    <div class="modal-body" style="height: calc(100vh - 38px);">
      <div class="row" style="font-size: 14px;padding: 7px;">
          <div class="col-md-4"><b>CLIENTE:</b> <span style="font-weight: normal;"> {{ $usuario->nombrecompleto }}</span></div>
          <div class="col-md-3"><b>PRODUCTO:</b> <span style="font-weight: normal;"> {{ $credito->nombreproductocredito }}</span></div>
          <div class="col-md-5"><b>ASESOR(a) / EJECUTIVO(a):</b> <span style="font-weight: normal;"> {{ $asesor->nombre }} {{ $asesor->apellidopaterno }} ({{ $asesor->nombrepermiso }})</span></div>

          <div class="col-md-4"><b>MONTO DE PRÉSTAMO:</b> <span style="font-weight: normal;">S/. {{ formato_numero_visible($credito->monto_solicitado) }}</span></div>
          <div class="col-md-3"><b>FORMA DE PAGO:</b> <span style="font-weight: normal;"> {{ $credito->forma_pago_credito_nombre }}</span></div>
          <div class="col-md-2"><b>N° DE CUOTAS:</b> <span style="font-weight: normal;"> {{ $credito->cuotas }}</span></div>
          <div class="col-md-3"><b>N° DE SOLICITUD:</b> <span style="font-weight: normal;"> S{{ str_pad($credito->id, 8, "0", STR_PAD_LEFT) }}</span></div>
      </div>
      @if( $credito->estado == 'APROBADO' && $estado == 'APROBADO')
        
        <div class="alert alert-success">
          <i class="fa-solid fa-check"></i>
          <b>¡CRÉDITO APROBADO!</b>
        </div>
      <br>
        <table class="table table-bordered">
          <thead>
            <tr>
              <th colspan=4 class="text-center"><b>DETALLE DE APROBACIÓN</b></th>
            </tr>
            <tr>
              <th width="10px">#</th>
              <th>Cargo</th>
              <th>Personal</th>
              <th width="120px">Resultado</th>
            </tr>
          </thead>
          <tbody>
            @foreach($credito_aprobacion as $key => $value)
            <tr>
              <td>{{ ($key+1) }}</td>
              <td>{{ $value->nombre_permiso }}</td>
              <td>{{ $value->nombre_usuario }}</td>
              <td class="text-center">
                @if($value->idestado==1)
                  <span class="badge bg-success">APROBÓ</span>
                @elseif($value->idestado==2)
                  <span class="badge bg-danger">DESAPROBÓ</span>
                @endif
              </td>
            </tr>
            @endforeach

            @if(isset($credito_aprobacion_escalamiento) && count($credito_aprobacion_escalamiento) > 0)
            <tr>
              <th colspan=4 class="text-center bg-warning" style="background-color: #ffdf7d !important; color: #212529 !important;"><b>ESCALAMIENTO DE APROBACIÓN</b></th>
            </tr>
            @foreach($credito_aprobacion_escalamiento as $key => $value)
            <tr>
              <td>{{ ($key+1) }}</td>
              <td>{{ $value->nombre_permiso }}</td>
              <td>{{ $value->nombre_usuario }}</td>
              <td class="text-center">
                @if($value->idestado==1)
                  <span class="badge bg-success">APROBÓ</span>
                @elseif($value->idestado==2)
                  <span class="badge bg-danger">DESAPROBÓ</span>
                @endif
              </td>
            </tr>
            @endforeach
            @endif
          </tbody>
        </table>
      
      @else
        @if($estado == 'APROBADO' && isset($escalamiento_bloqueado) && $escalamiento_bloqueado)
                        <p class="text-center"
                           style="background-color: #ffc9ca;
                                  border: 1px solid #ff6666 !important;
                                  color: #93222c;
                                  padding: 10px;
                                  border-radius: 5px;
                                  width: 100%;
                                  margin: auto;">{{ $escalamiento_bloqueado_mensaje }}</p>
        @elseif($estado == 'APROBADO')
          <?php
            $fecha_gate_asesor = $credito->estado == 'DESAPROBADO'
                ? $credito->fecha_validacion_asesor_escalamiento
                : $credito->fecha_validacion_asesor;
          ?>
          <div id="cont_escalamiento_gate" @if($fecha_gate_asesor) style="display:none;" @endif>
            <div class="row">
                <div class="col-sm-4"> </div>
                <div class="col-sm-4 mt-2"> 
              <div class="mt-2 bg-primary subtitulo">VERIFICAR EL REGISTRO COMO ASESOR</div>
                      <div class="mb-1">
                          <label>Asesor(a) / Ejecutivo(a) Proponente - Registro de firma</label>
                          <input type="text" class="form-control" value="{{ $asesor->nombrecompleto ?? '' }}" disabled>
                      </div>
                      <div class="mb-1">
                          <label>Contraseña *</label>
                          <input type="password" class="form-control" id="escalamiento_asesor_clave">
                      </div>
                </div>
              </div>
            <div class="col-sm-12 mt-2 text-center">
              <button type="button" class="btn btn-primary" id="btn_registrar_escalamiento" onclick="validarasesorescalamiento()"><i class="fa-solid fa-check"></i> REGISTRAR</button>
            </div>
          </div>
          @if($fecha_gate_asesor)
          <div class="col-sm-12 col-md-12" id="cont_escalamiento_gate_registrado">
              <div class="alert alert-success mb-0">
                  <i class="fa-solid fa-check"></i>
                  Asesor(a)/Ejecutivo(a) Proponente ({{ $asesor->nombrecompleto ?? '' }}): Registró firma el {{ \Carbon\Carbon::parse($fecha_gate_asesor)->format('d/m/Y H:i') }}.
              </div>
          </div>
          @endif
          <div id="cont_aprobacion_formulario" @if(!$fecha_gate_asesor) style="display:none;" @endif>
          <div class="row">
              <div class="col-md-4">
                <div class="mb-1">
                    <div class="mt-2 bg-primary subtitulo">Seleccionar Modalidad de Aprobación</div>
                    <select class="form-control" id="tipo_validacion" onchange="mostrar_permisos(this.value)" {{ $credito->aprobacion_tipo_validacion!='' && count($credito_aprobacion)>0?'disabled':'' }}>
                      <option disabled selected></option>
                      <option value="nivelaprobacion" {{ $credito->aprobacion_tipo_validacion=='nivelaprobacion' && count($credito_aprobacion)>0?'selected':'' }}>1. COMITÉ DE APROBACIÓN</option>
                      <option value="autonomiaadministracion" {{ $credito->aprobacion_tipo_validacion=='autonomiaadministracion' && count($credito_aprobacion)>0?'selected':'' }}>2. AUTONOMÍA DE ADMINITRACIÓN</option>
                      <option value="autonomiagerencia" {{ $credito->aprobacion_tipo_validacion=='autonomiagerencia' && count($credito_aprobacion)>0?'selected':'' }}>3. AUTONOMÍA DE GERENCIA GENERAL</option>
                    </select>
                </div>
                <div class="mb-1">
                    <div class="mt-2 bg-primary subtitulo">Opciones</div>
                        <div class="form-check">
                          <label class="radio-custom form-check-label">
                            <input type="radio" name="exampleRadios" id="check_uno_table" value="table_uno"
                              {{ $credito->aprobacion_nivel_validacion==1 && count($credito_aprobacion)>0?'checked':'' }} {{ $credito->aprobacion_nivel_validacion!=0 && count($credito_aprobacion)>0?'disabled':'' }}
                              >
                            <span class="radio"></span> OPCIÓN 1
                          </label>
                        </div>
                  
                        <div class="form-check">
                          <label class="radio-custom form-check-label">
                            <input type="radio" name="exampleRadios" id="check_dos_table" value="table_dos"
                              {{ $credito->aprobacion_nivel_validacion==2 && count($credito_aprobacion)>0?'checked':'' }} {{ $credito->aprobacion_nivel_validacion!=0 && count($credito_aprobacion)>0?'disabled':'' }}
                              >
                            <span class="radio"></span> OPCIÓN 2
                          </label>
                        </div>

                        <div class="form-check">
                          <label class="radio-custom form-check-label">
                            <input type="radio" name="exampleRadios" id="check_tres_table" value="table_tres"
                              {{ $credito->aprobacion_nivel_validacion==3 && count($credito_aprobacion)>0?'checked':'' }} {{ $credito->aprobacion_nivel_validacion!=0 && count($credito_aprobacion)>0?'disabled':'' }}
                              >
                            <span class="radio"></span> OPCIÓN 3
                          </label>
                        </div>
                </div>
              
              </div>
              <div class="col-md-8">
                    <div class="mt-2 bg-primary subtitulo text-center">ANOTACIONES</div>
                <div class="row">
                  <div class="col-sm-4">
                    <div class="mb-1">
                        <label>EXEPCIONES Y AUTORIZACIONES</label>
                        <textarea class="form-control" disabled cols="30" rows="5">{{ $credito->excepcionesautorizaciones }}</textarea>
                    </div>
                  </div>
                  <div class="col-sm-3">
                    <div class="mb-1">
                        <label>OPINIÓN DE AREA DE RIESGOS</label>
                        <textarea class="form-control" disabled cols="30" rows="5">{{ $credito->areariesgos }}</textarea>
                    </div>
                  </div>
                  <div class="col-sm-5">
                    <div class="mb-1">
                        <label>COMENTARIO DE VISITAS Y/O VERIFICACIÓN</label>
                        <textarea class="form-control" disabled cols="30" rows="5">{{ $credito->comentariovisita }}</textarea>
                    </div>
                  </div>
                </div>
              </div>
                <div class="col-sm-12 col-md-12 mt-3" id="cont_escalamiento_tabla" style="display:none;">
                    <div class="mt-2 bg-primary subtitulo text-center">ESCALAMIENTO DE APROBACIÓN</div>
                    <table class="table" id="table-permisos-escalamiento">
                      <thead>
                        <tr>
                          <th width="220px">Cargos con Permiso</th>
                          <th width="300px">Usuario</th>
                          <th width="150px">Contraseña</th>
                          <th width="220px"></th>
                          <th></th>
                        </tr>
                      </thead>
                      <tbody>
                        @if(count($credito_escalamiento) > 0)
                        @php
                            $num_esc = 0;
                        @endphp
                        @foreach($credito_escalamiento as $value)
                          <?php
                          $num_esc++;
                          $disabled = '';
                          $color_cajatexto = 'color_cajatexto';
                          if($value->idusers!=0){
                            $disabled = 'disabled';
                            $color_cajatexto = '';
                          }

                          $usuario_permiso_esc = DB::table('users_permiso')
                                        ->join('users','users.id','users_permiso.idusers')
                                        ->join('permiso','permiso.id','users_permiso.idpermiso')
                                        ->where('users_permiso.idpermiso',$value->idpermiso)
                                        ->where('users_permiso.idtienda',$tienda->id)
                                        ->select(
                                          'users_permiso.*',
                                          DB::raw('CONCAT(users.nombrecompleto," (",permiso.nombre,")") as nombre_personal')
                                        )
                                        ->get();
                          ?>
                            <tr id="{{ $num_esc }}" idpermiso="{{ $value->idpermiso }}" idestado="{{ $value->idestado }}" idregistro="{{ $value->id }}">
                              <td><span class="badge bg-warning" style="border: 1px solid #8e8875;">{{ $value->nombre_permiso }}</span></td>
                              <td>
                              @if($value->idusers!=0)
                                <select class="form-control" id="esc_usuario{{ $num_esc }}" usuario {{$disabled}}>
                                    <option value="{{ $value->idusers }}" idpermiso="{{ $value->idpermiso }}" idestado="{{ $value->idestado }}">{{ $value->nombre_usuario }}</option>
                                </select>
                              @else
                                <select class="form-control" id="esc_usuario{{ $num_esc }}" usuario {{$disabled}}>
                                    <option disabled selected></option>
                                    @foreach($usuario_permiso_esc as $valueusers)
                                      <option value="{{ $valueusers->idusers }}" idpermiso="{{ $valueusers->idpermiso }}">{{ $valueusers->nombre_personal }}</option>
                                    @endforeach
                                </select>
                              @endif
                              <script>
                                sistema_select2({ input:'#esc_usuario{{ $num_esc }}' });
                              </script>
                              </td>
                              <td><input type="password" value="{{ $value->clave_usuario }}" password_users id="esc_clave{{ $num_esc }}" class="form-control text-center" {{$disabled}}></td>
                              @if($value->idusers!=0)
                                  @if($value->idestado==1)
                                  <td id="resultado_cambiar_permiso_esc{{ $num_esc }}">
                                    <div style="background-color: #9AD872;padding: 7px;border-radius: 5px;color: #000;text-align: center;font-weight: bold;">APROBADO</div></td>
                                  @elseif($value->idestado==2)
                                  <td id="resultado_cambiar_permiso_esc{{ $num_esc }}">
                                    <div class="btn btn-danger" style="width: 100%; text-align: center;">DESAPROBADO</div></td>
                                  @endif
                              @else
                              <td id="resultado_cambiar_permiso_esc{{ $num_esc }}" style="width:242px">
                                <button type="button" class="btn btn-warning" onclick="validarclave({{ $num_esc }},1,'#table-permisos-escalamiento','esc','escalamiento')"><i class="fa-solid fa-check"></i> APROBAR</button>
                                <button type="button" class="btn btn-danger" onclick="validarclave({{ $num_esc }},2,'#table-permisos-escalamiento','esc','escalamiento')"><i class="fa-solid fa-close"></i> DESAPROBAR</button>
                              </td>
                              @endif
                              <td><input type="text" comentario_users id="esc_comentario{{ $num_esc }}" value="{{ $value->comentario }}" class="form-control {{$color_cajatexto}}" {{$disabled}}></td>
                            </tr>
                        @endforeach
                        @endif
                      </tbody>
                    </table>
                </div>
              @if($credito->comentariovisita!='' or $credito->idforma_credito==1)
                  @if($credito->aprobacion_tipo_validacion!='' && $credito->aprobacion_nivel_validacion!=0 && count($credito_aprobacion)>0 )
                  <div class="col-sm-12 col-md-12">
                    <table class="table" id="table-permisos-nivel-uno">
                      <thead>
                        <tr>
                          <th width="220px">Cargos con Permiso</th>
                          <th width="300px">Usuario</th>
                          <th width="150px">Contraseña</th>
                          <th width="220px"></th>
                          <th></th>
                        </tr>
                      </thead>
                      <tbody>
                        @php
                            $num = 0;
                        @endphp
                        @foreach($credito_aprobacion as $value)
                          <?php
                          $num++;
                          $disabled = '';
                          $color_cajatexto = 'color_cajatexto';
                          if($value->idusers!=0){
                            $disabled = 'disabled';
                            $color_cajatexto = '';
                          }

                          $usuario_permiso = DB::table('users_permiso')
                                        ->join('users','users.id','users_permiso.idusers')
                                        ->join('permiso','permiso.id','users_permiso.idpermiso')
                                        ->where('users_permiso.idpermiso',$value->idpermiso)
                                        ->where('users_permiso.idtienda',$tienda->id)
                                        ->select(
                                          'users_permiso.*',
                                          DB::raw('CONCAT(users.nombrecompleto," (",permiso.nombre,")") as nombre_personal')
                                        )
                                        ->get();
                          ?>
                            <tr id="{{ $num }}" idpermiso="{{ $value->idpermiso }}" idestado="{{ $value->idestado }}" idregistro="{{ $value->id }}">
                              <td><span class="badge bg-warning" style="border: 1px solid #8e8875;">{{ $value->nombre_permiso }}</span></td>
                              <td>
                              @if($value->idusers!=0)
                                <select class="form-control" id="per_usuario{{ $num }}" usuario {{$disabled}}>
                                    <option value="{{ $value->idusers }}" idpermiso="{{ $value->idpermiso }}" idestado="{{ $value->idestado }}">{{ $value->nombre_usuario }}</option>
                                </select>
                              @else
                                <select class="form-control" id="per_usuario{{ $num }}" usuario {{$disabled}}>
                                    <option disabled selected></option>
                                    @foreach($usuario_permiso as $valueusers)
                                      <option value="{{ $valueusers->idusers }}" idpermiso="{{ $valueusers->idpermiso }}">{{ $valueusers->nombre_personal }}</option>
                                    @endforeach
                                </select>
                              @endif
                              <script>
                                sistema_select2({ input:'#per_usuario{{ $num }}' });
                              </script>
                              </td>
                              <td><input type="password" value="{{ $value->clave_usuario }}" password_users id="per_clave{{ $num }}" class="form-control text-center" {{$disabled}}></td>
                              @if($value->idusers!=0)
                                  @if($value->idestado==1)
                                  <td id="resultado_cambiar_permiso{{ $num }}">
                                    <div style="background-color: #9AD872;padding: 7px;border-radius: 5px;color: #000;text-align: center;font-weight: bold;">APROBADO</div></td>
                                  @elseif($value->idestado==2)
                                  <td id="resultado_cambiar_permiso{{ $num }}">
                                    <div class="btn btn-danger" style="width: 100%; text-align: center;">DESAPROBADO</div></td>
                                  @endif
                              @else
                              <td id="resultado_cambiar_permiso{{ $num }}" style="width:242px">
                                <button type="button" class="btn btn-warning" onclick="validarclave({{ $num }},1,'#table-permisos-nivel-uno')"><i class="fa-solid fa-check"></i> APROBAR</button>
                                <button type="button" class="btn btn-danger" onclick="validarclave({{ $num }},2,'#table-permisos-nivel-uno')"><i class="fa-solid fa-close"></i> DESAPROBAR</button>
                              </td>
                              @endif
                              <td><input type="text" comentario_users id="per_comentario{{ $num }}" value="{{ $value->comentario }}" class="form-control {{$color_cajatexto}}" {{$disabled}}></td>
                            </tr>
                        @endforeach
                      </tbody>
                    </table>
                  </div>
                  @else
                  <div class="col-sm-12 col-md-12">
                    <div id="cont_permiso_nivel_uno" style="display:none;">
                    <table class="table" id="table-permisos-nivel-uno">
                      <thead>
                        <tr>
                          <th width="220px">Cargos con Permiso</th>
                          <th width="300px">Usuario</th>
                          <th width="150px">Contraseña</th>
                          <th width="220px"></th>
                          <th></th>
                        </tr>
                      </thead>
                      <tbody>

                      </tbody>
                    </table>
                    </div>
                    <div id="cont_permiso_nivel_dos" style="display:none;">
                    <table class="table" id="table-permisos-nivel-dos">
                      <thead>
                        <tr>
                          <th>Cargos con Permiso</th>
                          <th>Usuario</th>
                          <th width="150px">Contraseña</th>
                          <th width="220px"></th>
                          <th></th>
                        </tr>
                      </thead>
                      <tbody>
                      </tbody>
                    </table>
                    </div>
                    <div id="cont_permiso_nivel_tres" style="display:none;">
                    <table class="table" id="table-permisos-nivel-tres">
                      <thead>
                        <tr>
                          <th>Cargos con Permiso</th>
                          <th>Usuario</th>
                          <th width="150px">Contraseña</th>
                          <th width="220px"></th>
                          <th></th>
                        </tr>
                      </thead>
                      <tbody>
                      </tbody>
                    </table>
                    </div>
                  </div>
                  @endif
              @else
                        <p class="text-center" 
                           style="background-color: #ffc9ca;
                                  border: 1px solid #ff6666 !important;
                                  color: #93222c;
                                  padding: 10px;
                                  border-radius: 5px;
                                  width: 80%;
                                  margin: auto;">El Comentario de Visitas y/o Verificación es Obligatorio.</p>

              @endif
          </div>
          </div>

        @elseif($estado == 'APROBADO')
          <p class="text-center">¿Seguro que desea pasar el crédito a <b>{{ $estado }}</b>?</p>
          <div class="col-sm-12 mt-2 text-center">
            <button type="submit" class="btn btn-success"><i class="fa-solid fa-check"></i> APROBAR CRÉDITO</button>
          </div>
        @elseif($estado == 'ELIMINAR' )
          <?php
            $credito_cobranzacuota = DB::table('credito_cobranzacuota')
              ->where('credito_cobranzacuota.idcredito',$credito->id)
              ->where('credito_cobranzacuota.idestadocredito_cobranzacuota',1)
              ->where('credito_cobranzacuota.idestadoextorno','<>',2)
              ->count();
            $fecha = Carbon\Carbon::now()->format('Y-m-d');
            $ultimafecha = date_format(date_create($credito->fecha_desembolso),"Y-m-d");
          ?>
          @if(isset($desaprobado_definitivo) && $desaprobado_definitivo)
                        <p class="text-center"
                           style="background-color: #ffc9ca;
                                  border: 1px solid #ff6666 !important;
                                  color: #93222c;
                                  padding: 10px;
                                  border-radius: 5px;
                                  width: 100%;
                                  margin: auto;">Crédito desaprobado completamente, no puede realizar ninguna acción.</p>
          @elseif($fecha!=$ultimafecha)
                        <p class="text-center"
                           style="background-color: #ffc9ca;
                                  border: 1px solid #ff6666 !important;
                                  color: #93222c;
                                  padding: 10px;
                                  border-radius: 5px;
                                  width: 100%;
                                  margin: auto;">El Crédito esta fuera de fecha, no es posible ELIMINAR.</p>
          @elseif($credito_cobranzacuota>0)
                        <p class="text-center" 
                           style="background-color: #ffc9ca;
                                  border: 1px solid #ff6666 !important;
                                  color: #93222c;
                                  padding: 10px;
                                  border-radius: 5px;
                                  width: 100%;
                                  margin: auto;">El Crédito tiene una cobranza, no es posible ELIMINAR.</p>

          @else
      
              @if($permiso=='institucional' || $permiso=='administrador')
              <div class="row">
                  <div class="col-sm-4"> </div>
                  <div class="col-sm-4 mt-2">
                <div class="mt-2 bg-primary subtitulo">Aprobación</div>
                        <div class="mb-1">
                            <label>Responsable ({{ $permiso=='administrador' ? 'Administrador' : 'Gerencia General' }}) *</label>
                            <select class="form-select" id="idresponsable">
                                <option value=""></option>
                                @foreach($usuarios as $value)
                                <option value="{{$value->id}}">{{$value->nombretienda}} - {{$value->nombrecompleto}} ({{$value->nombrepermiso}})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-1">
                            <label>Contraseña *</label>
                            <input type="password" class="form-control" id="responsableclave">
                        </div>
                  </div>
               </div>
              <p class="text-center">¿Seguro que desea eliminar el crédito?</p>
              <div class="col-sm-12 mt-2 text-center">
                <button type="submit" class="btn btn-danger"  onclick="cambiarestado()"><i class="fa-solid fa-check"></i> ELIMINAR CRÉDITO</button>
              </div>
              @endif
          @endif
             
        @else

          @if(isset($desaprobado_definitivo) && $desaprobado_definitivo)
                        <p class="text-center"
                           style="background-color: #ffc9ca;
                                  border: 1px solid #ff6666 !important;
                                  color: #93222c;
                                  padding: 10px;
                                  border-radius: 5px;
                                  width: 100%;
                                  margin: auto;">Crédito desaprobado completamente, no puede realizar ninguna acción.</p>
          @elseif($credito->estado=='DESEMBOLSADO')
                        <p class="text-center"
                           style="background-color: #ffc9ca;
                                  border: 1px solid #ff6666 !important;
                                  color: #93222c;
                                  padding: 10px;
                                  border-radius: 5px;
                                  width: 100%;
                                  margin: auto;">Un Crédito desembolsado no es posible pasar a GENERAR CRÉDITO.</p>
          @else
          <p class="text-center" style="color: #c40000;">¿Seguro que desea pasar a <b>"GENERAR CRÉDITO"</b>?</p>
          <div class="col-sm-12 mt-2 text-center">
            <button type="button" class="btn btn-success" onclick="cambiarestado()"><i class="fa-solid fa-check"></i> PASAR A GENERAR CRÉDITO</button>
          </div>
          @endif
        @endif
      @endif
      
      
    </div>
</form>   
</div>
<style>
  #success-message{
    background: #00a759;
    color: white;
    font-weight: bold;
  }
  .doble-subrayado {
    text-decoration: underline double;
  }
  .single-subrayado {
    text-decoration: underline;
  }
  .form-check .form-check-input {
    float: left;
    margin-left: -0.7em;
    font-size: 1rem;
  }

</style>
<script>
    // #tipo_validacion vive dentro de #cont_aprobacion_formulario. Cuando el gate ya
    // esta validado, ese contenedor es visible desde el primer render — pero el modal
    // en si (el wrapper que lo inserta) puede seguir en su transicion de apertura justo
    // cuando este <script> corre, asi que el select sigue "invisible" para el calculo de
    // ancho de select2 en ese instante y la inicializacion queda a medias (sin clase
    // select2-hidden-accessible, solo el <select> nativo). Un setTimeout(0) alcanza para
    // correrlo despues de que el modal termine de mostrarse.
    @if(isset($fecha_gate_asesor) && $fecha_gate_asesor)
    setTimeout(function(){ sistema_select2({ input:'#tipo_validacion' }); }, 0);
    @endif
    sistema_select2({ input:'#idresponsable' });
  @if($credito->aprobacion_tipo_validacion!='' && $credito->aprobacion_nivel_validacion!=0)
  //setTimeout(function() {
      /*mostrar_permisos('{{$credito->aprobacion_tipo_validacion}}');
  
        let nivel_uno = $('#check_uno_table:checked').val();
        let nivel_dos = $('#check_dos_table:checked').val();
    
        let valCheck = '';
        if(nivel_uno=='table_uno'){
            valCheck = 'table_uno';
        }
        if(nivel_dos=='table_dos'){
            valCheck = 'table_dos';
        }*/
  
    //let valCheck = $(this).val();
    /*let tableDosInputs = $('#table-permisos-nivel-dos > tbody input');
    let tableDosSelects = $('#table-permisos-nivel-dos > tbody select');
    let tableUnoInputs = $('#table-permisos-nivel-uno > tbody input');
    let tableUnoSelects = $('#table-permisos-nivel-uno > tbody select');

    tableDosInputs.add(tableDosSelects).add(tableUnoInputs).add(tableUnoSelects).attr('disabled', false);

    $('#cont_permiso_nivel_uno').css('display','none');
    $('#cont_permiso_nivel_dos').css('display','none');
    if (valCheck === 'table_uno') {
        tableDosInputs.add(tableDosSelects).attr('disabled', true);
        $('#cont_permiso_nivel_uno').css('display','block');
        $('#cont_permiso_nivel_dos').css('display','none');
    } else {
        tableUnoInputs.add(tableUnoSelects).attr('disabled', true);
        $('#cont_permiso_nivel_uno').css('display','none');
        $('#cont_permiso_nivel_dos').css('display','block');
    }
    }, 500);*/
  
      
  @endif
  
  // Si el Asesor(a)/Ejecutivo(a) ya quedó registrado en una visita anterior a este
  // modal (queda guardado en credito.fecha_validacion_asesor / _escalamiento), no se
  // vuelve a pedir la contraseña: en cuanto se elige la Opción aparece la tabla directo.
  // 'var' (no 'let'/'const') a proposito: este modal puede reabrirse varias veces sin
  // recargar la pagina completa, reinyectando este mismo <script> en el scope global;
  // 'let' revienta con "already been declared" la segunda vez que se abre.
  var gateYaValidado = {{ (isset($fecha_gate_asesor) && $fecha_gate_asesor) ? 'true' : 'false' }};

  function mostrarTablaSegunOpcion(){
    @if($credito->estado == 'DESAPROBADO')
    $('#cont_escalamiento_tabla').show();
    @else
    if($('#check_uno_table').is(':checked')){
      $('#cont_permiso_nivel_uno').show();
    } else if($('#check_dos_table').is(':checked')){
      $('#cont_permiso_nivel_dos').show();
    } else if($('#check_tres_table').is(':checked')){
      $('#cont_permiso_nivel_tres').show();
    }
    @endif
  }

  $('#check_uno_table').change(function() {
    mostrar_permisos($('#tipo_validacion').val(), 1);
  });
  $('#check_dos_table').change(function() {
    mostrar_permisos($('#tipo_validacion').val(), 2);
  });
  $('#check_tres_table').change(function() {
    mostrar_permisos($('#tipo_validacion').val(), 3);
  });
  // Si ya estaba validado y la Opción ya venia elegida de antes (caso DESAPROBADO, o
  // una aprobación inicial donde ya se habia elegido Opción en una visita anterior),
  // se muestra la tabla de una vez, sin esperar un cambio de radio.
  if(gateYaValidado && ($('#check_uno_table').is(':checked') || $('#check_dos_table').is(':checked') || $('#check_tres_table').is(':checked'))){
    mostrarTablaSegunOpcion();
  }
  function mostrar_permisos(valor,numData){
    $.ajax({
      url:"{{url('backoffice/'.$tienda->id.'/propuestacredito/showpermisos')}}",
      type:'GET',
      data: {
          idnivelaprobacion : '{{ $nivel_aprobacion!='' ? $nivel_aprobacion->id:0 }}',
          idcredito : '{{ $credito->id }}',
          campo : valor
      },
      success: function (res){
        let tr_data_uno = ``;
        let tr_data_dos = ``;
        let tr_data_tres = ``;
        let data_uno = [];
        let data_dos = [];
        let data_tres = [];
        if( valor == 'nivelaprobacion'){
          data_uno = res.option_nivelaprobacion_user_uno;
          data_dos = res.option_nivelaprobacion_user_dos;
          data_tres = res.option_nivelaprobacion_user_tres;
        }
        else if( valor == 'autonomiaadministracion'){
          data_uno = res.option_autonomiaadministracion_user_uno;
          data_dos = res.option_autonomiaadministracion_user_dos;
          data_tres = res.option_autonomiaadministracion_user_tres;
        }
        else if( valor == 'autonomiagerencia'){
          data_uno = res.option_autonomiagerencia_user_uno;
          data_dos = res.option_autonomiagerencia_user_dos;
          data_tres = res.option_autonomiagerencia_user_tres;
        }

        
        $('#table-permisos-nivel-uno > tbody').html('');
        $('#table-permisos-nivel-dos > tbody').html('');
        $('#table-permisos-nivel-tres > tbody').html('');
        if (numData==undefined) {
          let nivel_uno = $('#check_uno_table:checked').val();
          let nivel_dos = $('#check_dos_table:checked').val();
          let nivel_tres = $('#check_tres_table:checked').val();
      
          if(nivel_uno=='table_uno'){
            creaTablaPermisos(data_uno,'#table-permisos-nivel-uno',res);
          }
          if(nivel_dos=='table_dos'){
            creaTablaPermisos(data_dos,'#table-permisos-nivel-dos',res);
          }
          if(nivel_tres=='table_tres'){
            creaTablaPermisos(data_tres,'#table-permisos-nivel-tres',res);
          }
        }
        if (numData==1) {
            creaTablaPermisos(data_uno,'#table-permisos-nivel-uno',res);
        }
        if (numData==2) {
          creaTablaPermisos(data_dos,'#table-permisos-nivel-dos',res);
        }
        if (numData==3) {
          creaTablaPermisos(data_tres,'#table-permisos-nivel-tres',res);
        }
      }
    });
    
  }
  function creaTablaPermisos(data, target,res){
    //console.log(res.usuario)
    //$(target).removeClass('d-none');
    //$('#check_uno_table').prop('checked', true);
    /*let tr_body = `<tr id="0" idpermiso="${res.usuario.idpermiso}" idestado="0">
                          <td><span class="badge bg-warning">${res.usuario.permiso}</span></td>
                          <td><select class="form-control" id="per_usuario0" usuario disabled>
                            <option value="${res.usuario.id}" idpermiso="${res.usuario.idpermiso}" idestado="0" selected>${res.usuario.nombrecompleto}</option>
                          </select></td>
                          <td><input type="password" password_users id="per_clave0" class="form-control text-center"></td>
                          <td id="resultado_cambiar_permiso0">
                            <button type="button" class="btn btn-warning" onclick="validarclave(0,1,'${target}')">
                            <i class="fa-solid fa-check"></i> APROBAR</button>
                            <button type="button" class="btn btn-danger" onclick="validarclave(0,2,'${target}')">
                            <i class="fa-solid fa-close"></i> DESAPROBAR</button></td>
                          <td><input type="text" comentario_users id="per_comentario0" class="form-control color_cajatexto"></td>
                        </tr>`;*/
    let tr_body = '';
    let num = 1;
    data.forEach((valor, index) => {
        let array_usuarios = valor.usuarios;
        let option_usuario = `<option disabled selected></option>`;
        let valid_estado = '';
        let aprobacion_idestado = 0;
        array_usuarios.forEach((va_user) => {
          option_usuario += `<option value="${va_user.idusers}" idpermiso="${va_user.idpermiso}" idestado="${va_user.idestado}" ${(va_user.estado_validar=='OK'?'selected':'')}>${va_user.nombre_personal}</option>`;
          if(va_user.estado_validar=='OK'){
              valid_estado = va_user.estado_validar
              aprobacion_idestado = va_user.idestado
          }
        });
      
        /*let disabled = '';
        let btn_valid = `<td id="resultado_cambiar_permiso${num}">
                            <button type="button" class="btn btn-warning" onclick="validarclave(${num},1)">
                            <i class="fa-solid fa-check"></i> APROBAR</button>
                            <button type="button" class="btn btn-danger" onclick="validarclave(${num},2)">
                            <i class="fa-solid fa-close"></i> ANULAR</button></td>`;*/
        /*if(valid_estado=='OK'){
            disabled = 'disabled';
            
            if(aprobacion_idestado==1){
                btn_valid = `<td id="resultado_cambiar_permiso${num}"><div style="background-color: #198754;padding: 7px;border-radius: 5px;color: #fff;text-align: center;font-weight: bold;">Ok</div></td>`;
                btn_anular = '';
            }else if(aprobacion_idestado==2){
                btn_valid = '';
                btn_anular = `<td id="resultado_cambiar_permiso$${num}"><div style="background-color: #dc3545;padding: 7px;border-radius: 5px;color: #fff;text-align: center;font-weight: bold;">ANULADO</div></td>`;
            }
            
        }*/

        tr_body += `<tr id="${num}" idpermiso="${valor.idpermiso}" idestado="0" idregistro="0">
                          <td><span class="badge bg-warning" style="border: 1px solid #8e8875; color: #000">${valor.permiso}</span></td>
                          <td><select class="form-control" id="per_usuario${num}" usuario>${option_usuario}</select></td>
                          <td><input type="password" password_users id="per_clave${num}" class="form-control text-center"></td>
                          <td id="resultado_cambiar_permiso${num}" style="width:242px">
                            <button type="button" class="btn btn-warning" onclick="validarclave(${num},1,'${target}')">
                            <i class="fa-solid fa-check"></i> APROBAR</button>
                            <button type="button" class="btn btn-danger" onclick="validarclave(${num},2,'${target}')">
                            <i class="fa-solid fa-close"></i> DESAPROBAR</button></td>
                          <td><input type="text" comentario_users id="per_comentario${num}" class="form-control color_cajatexto"></td>
                        </tr>`;
        num++;
    });
    $(target+' > tbody').html(tr_body);

    let i = 1;
    data.forEach((valor, index) => {
        sistema_select2({ input:'#per_usuario'+i});
        i++;
    });
    /*$('#table-permisos-nivel-dos > tbody input').attr('disabled',false);
    $('#table-permisos-nivel-dos > tbody select').attr('disabled',false);
    $('#table-permisos-nivel-uno > tbody input').attr('disabled',false);
    $('#table-permisos-nivel-uno > tbody select').attr('disabled',false);*/
    
    /*if(data.length == 0){
      $(target).addClass('d-none');
    }*/
  }
   
   function cambiarestado(){

        callback({
              route: '{{ url('backoffice/'.$tienda->id.'/propuestacredito/'.$credito->id) }}',
              method: 'PUT',
              id: '#form_cambiar_estado',
              carga: '#carga_cambiar_estado',
              data:{
                  view: 'cambiar_estado',
                  estado: '{{ $estado }}',
                  permiso: '{{ $permiso }}',
                  idresponsable: $('#idresponsable').val(),
                  responsableclave: $('#responsableclave').val(),
              }
          },
          function(res){
            lista_credito();
            $('#modal-close-cambiar-estado').click(); 
          })
  }
  
  function validarasesorescalamiento(){
    let password = $('#escalamiento_asesor_clave').val();
    if(password == undefined || password == ''){
      var mensaje = "Debe escribir la contraseña del Asesor(a)/Ejecutivo(a).";
      modal({ route:"{{url('backoffice/'.$tienda->id.'/inicio/create?view=alerta')}}&mensaje="+mensaje, size: 'modal-sm' });
      return false;
    }
    $.ajax({
      url: "{{ url('backoffice/'.$tienda->id.'/propuestacredito/show_validaridentificacion') }}",
      type: 'GET',
      data: {
        idresponsable: {{ $credito->idasesor }},
        responsableclave: password,
        idcredito: {{ $credito->id }},
        ronda: '{{ $credito->estado == "DESAPROBADO" ? "escalamiento" : "normal" }}'
      },
      success: function(res){
        if(res.resultado == 'CORRECTO'){
          gateYaValidado = true;
          $('#cont_escalamiento_gate').hide();
          $('#cont_aprobacion_formulario').show();
          sistema_select2({ input:'#tipo_validacion' });
          mostrarTablaSegunOpcion();
        }else{
          var mensaje = "La contraseña del Asesor(a)/Ejecutivo(a) es incorrecta.";
          modal({ route:"{{url('backoffice/'.$tienda->id.'/inicio/create?view=alerta')}}&mensaje="+mensaje, size: 'modal-sm' });
        }
      }
    });
  }
  function validarclave(num,estado,target,prefix,ronda){
        prefix = prefix || 'per';
        ronda = ronda || 'normal';
        let resultId = (prefix=='per' ? 'resultado_cambiar_permiso' : 'resultado_cambiar_permiso_'+prefix) + num;

        let idregistro = $(target + ' > tbody > tr#' + num).attr('idregistro') ?? 0;

        $(target+' > tbody > tr#'+num).attr('idestado',estado);

        let idpermiso = $('#'+prefix+'_usuario'+num+' option:selected').attr('idpermiso');

        let idusers = $(target+' > tbody > tr #'+prefix+'_usuario'+num).val();
        let password = $(target+' > tbody > tr #'+prefix+'_clave'+num).val();
        let comentario = $(target+' > tbody > tr #'+prefix+'_comentario'+num).val();
        let nivel_uno = $('#check_uno_table:checked').val();
        let nivel_dos = $('#check_dos_table:checked').val();
        let nivel_tres = $('#check_tres_table:checked').val();

        let nivel_a = '';
        if(nivel_uno=='table_uno'){
            nivel_a = '1';
        }
        if(nivel_dos=='table_dos'){
            nivel_a = '2';
        }
        if(nivel_tres=='table_tres'){
            nivel_a = '3';
        }

        callback({
              route: '{{ url('backoffice/'.$tienda->id.'/propuestacredito/'.$credito->id) }}',
              method: 'PUT',
              id: '#form_cambiar_estado',
              carga: '#carga_cambiar_estado',
              data:{
                  view: 'cambiar_estado',
                  estado: '{{ $estado }}',
                  ronda: ronda,
                  tipo_validacion : $('#tipo_validacion option:selected').val(),
                  nivel_validacion : nivel_a,
                  idpermiso : idpermiso,
                  idusers : idusers,
                  password : password,
                  comentario : comentario,
                  idestado : estado,
                  credito_aprobacion : ronda=='escalamiento' ? jsonAprobacionEscalamiento() : jsonAprobacion(),
                  idregistro: idregistro,
              }
          },
          function(res){
            if(estado==1){
                $(target+' > tbody > tr #'+resultId).html('<div style="background-color: #9AD872;padding: 7px;border-radius: 5px;color: #000;text-align: center;font-weight: bold;">APROBADO</div>');
            }
            else if(estado==2){
                $(target+' > tbody > tr #'+resultId).html('<div class="btn btn-danger" style="width: 100%; text-align: center;">DESAPROBADO</div>');
            }

            $(target+' > tbody > tr #'+prefix+'_usuario'+num).attr('disabled', true);
            $(target+' > tbody > tr #'+prefix+'_clave'+num).attr('disabled', true);
            $(target+' > tbody > tr #'+prefix+'_comentario'+num).attr('disabled', true);
            $(target+' > tbody > tr #'+prefix+'_comentario'+num).removeClass('color_cajatexto');

            $('#check_uno_table').off('change').attr('disabled', true);
            $('#check_dos_table').off('change').attr('disabled', true);
            $('#check_tres_table').off('change').attr('disabled', true);
            $('#tipo_validacion').attr('disabled', true)

            if(res['credito_aprobado'] != 'CORRECTO'){
                $('#check_uno_table').on('change', function() {
                    mostrar_permisos($('#tipo_validacion').val(), 1);
                });
                $('#check_dos_table').on('change', function() {
                    mostrar_permisos($('#tipo_validacion').val(), 2);
                });
                $('#check_tres_table').on('change', function() {
                    mostrar_permisos($('#tipo_validacion').val(), 3);
                });
            }

            removecarga({input:'#carga_cambiar_estado'});

            if(res['credito_aprobado']=='CORRECTO'){
              lista_credito();
              $('#modal-close-cambiar-estado').click();
            }

          })
  }
  
  
  $('input[name="exampleRadios"]').change(function() {
    let valCheck = $(this).val();
    let tableDosInputs = $('#table-permisos-nivel-dos > tbody input');
    let tableDosSelects = $('#table-permisos-nivel-dos > tbody select');
    let tableUnoInputs = $('#table-permisos-nivel-uno > tbody input');
    let tableUnoSelects = $('#table-permisos-nivel-uno > tbody select');

    tableDosInputs.add(tableDosSelects).add(tableUnoInputs).add(tableUnoSelects).attr('disabled', false);

    // Los contenedores (#cont_permiso_nivel_uno/dos) NO se muestran aqui: recien se
    // muestran cuando se valida la clave del asesor en el gate de ESCALAMIENTO (ver
    // validarasesorescalamiento()). Aca solo se deja preparada la tabla que corresponda.
    $('#cont_permiso_nivel_uno').css('display','none');
    $('#cont_permiso_nivel_dos').css('display','none');
    $('#cont_permiso_nivel_tres').css('display','none');
    if (valCheck === 'table_uno') {
        tableDosInputs.add(tableDosSelects).attr('disabled', true);
    } else {
        tableUnoInputs.add(tableUnoSelects).attr('disabled', true);
    }
    if(gateYaValidado){ mostrarTablaSegunOpcion(); }
  });
  
  function jsonAprobacion(){
    let checkTable = $('input[name="exampleRadios"]:checked').val();
    let table = '#table-permisos-nivel-uno > tbody > tr';
    if(checkTable == 'table_dos'){
       table = '#table-permisos-nivel-dos > tbody > tr';
    }
    if(checkTable == 'table_tres'){
       table = '#table-permisos-nivel-tres > tbody > tr';
    }
    
    let data = [];
    $(table).each(function() {
        let idpermiso = $(this).attr('idpermiso'); 
        //let idpermiso = $(this).find('select[usuario] option:selected').attr('idpermiso'); 
        let idestado = $(this).attr('idestado');    
        let idusers = $(this).find('select[usuario]').val();
        let password = $(this).find('input[password_users]').val();
        let comentario = $(this).find('input[comentario_users]').val();
        data.push({ 
          idpermiso : idpermiso,
          idusers : idusers!=undefined?idusers:0,
          password : password!=undefined?password:'',
          comentario : comentario!=undefined?comentario:'',
          idestado : idestado!=undefined?idestado:0
        });
    });
    return JSON.stringify(data);
  }

  function jsonAprobacionEscalamiento(){
    let data = [];
    $('#table-permisos-escalamiento > tbody > tr').each(function() {
        let idpermiso = $(this).attr('idpermiso');
        let idestado = $(this).attr('idestado');
        let idusers = $(this).find('select[usuario]').val();
        let password = $(this).find('input[password_users]').val();
        let comentario = $(this).find('input[comentario_users]').val();
        data.push({
          idpermiso : idpermiso,
          idusers : idusers!=undefined?idusers:0,
          password : password!=undefined?password:'',
          comentario : comentario!=undefined?comentario:'',
          idestado : idestado!=undefined?idestado:0
        });
    });
    return JSON.stringify(data);
  }



</script>