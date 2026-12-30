<?php

namespace App\Http\Controllers\Layouts\Backoffice\Sistema;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use DB;
use App\Services\CastigoCredito;
use Auth;
use Carbon\Carbon;
use PDF;
use App\Exports\ReportecarteracreditoExport;
use Maatwebsite\Excel\Facades\Excel;

class CarteraCreditoController extends Controller
{
    public function __construct()
    {
        //
    }
    public function index(Request $request,$idtienda)
    {
        $tienda = DB::table('tienda')->whereId($idtienda)->first();
        if($request->input('view') == 'tabla'){
            $agencias = DB::table('tienda')->get();
            return view(sistema_view().'/carteracredito/tabla',[
              'tienda' => $tienda,
              'agencias' => $agencias,
              'puedeConfirmarCastigo' => CastigoCredito::puedeConfirmar((int) Auth::id(), (int) $idtienda),
            ]);
        }  
    }
  
    public function create(Request $request,$idtienda)
    {
        
        $tienda = DB::table('tienda')->whereId($idtienda)->first();
      
    }
  
    public function store(Request $request, $idtienda)
    {
      
        if (in_array($request->input('view'), ['solicitar_castigo', 'confirmar_castigo', 'cancelar_castigo'])) {
            $request->validate(['creditos' => 'required|array|min:1|max:500', 'creditos.*' => 'required|integer|distinct']);
            $confirmar = $request->input('view') === 'confirmar_castigo';
            $cancelar = $request->input('view') === 'cancelar_castigo';
            abort_unless(Auth::check(), 401);
            abort_unless($confirmar ? CastigoCredito::puedeConfirmar((int) Auth::id(), (int) $idtienda) : CastigoCredito::puedeSolicitar((int) Auth::id(), (int) $idtienda), 403);
            $request->validate(['idresponsable' => 'required|integer', 'responsableclave' => 'required|string']);
            abort_unless($confirmar ? CastigoCredito::puedeConfirmar((int) $request->idresponsable, (int) $idtienda) : CastigoCredito::puedeSolicitar((int) $request->idresponsable, (int) $idtienda), 403);
            $usuario = DB::table('users')->where('id', $request->idresponsable)->where('idestado', 1)->first();
            // Usar la clave de autorización que utiliza usuarioacceso.
            if (!$usuario || !hash_equals((string) $usuario->clave, (string) $request->responsableclave)) {
                throw \Illuminate\Validation\ValidationException::withMessages(['responsableclave' => 'La contraseña de autorización es incorrecta.']);
            }
            if ($cancelar) {
                app(CastigoCredito::class)->cancelar(array_map('intval', $request->creditos), (int) $request->idresponsable, (int) $idtienda);
                return response()->json(['resultado' => 'CORRECTO', 'mensaje' => 'Solicitud de castigo cancelada.']);
            }
            $idusuariocobranza = null;
            if ($confirmar) {
                $request->validate(['idusuariocobranza' => 'required|integer']);
                $esCobranza = DB::table('users_permiso')
                    ->where('idusers', $request->idusuariocobranza)
                    ->where('idtienda', $idtienda)
                    ->where('idpermiso', 12)
                    ->exists();
                if (!$esCobranza) {
                    throw \Illuminate\Validation\ValidationException::withMessages(['idusuariocobranza' => 'El ejecutivo de cobranza seleccionado no es válido para esta agencia.']);
                }
                $idusuariocobranza = (int) $request->idusuariocobranza;
            }
            app(CastigoCredito::class)->procesar(array_map('intval', $request->creditos), (int) $request->idresponsable, (int) $idtienda, $confirmar, $idusuariocobranza);
            return response()->json(['resultado' => 'CORRECTO', 'mensaje' => $confirmar ? 'Castigo confirmado.' : 'Solicitud enviada para confirmación.']);
        }
        if($request->input('view') == 'registrar') {
            return response()->json([
                'resultado' => 'CORRECTO',
                'mensaje'   => 'Se ha registrado correctamente.'
            ]);
        }
    }

    public function show(Request $request, $idtienda, $id)
    {

        if($id == 'showtable'){
          $seleccionCastigo = in_array($request->input('seleccion_castigo'), ['administrador', 'gerente']);
          if ($request->input('seleccion_castigo') === 'administrador') {
              abort_unless(CastigoCredito::puedeSolicitar((int) Auth::id(), (int) $request->idagencia), 403);
          }
          $where = [];
          if($request->idagencia!='' && $request->idagencia!=0){
              $where[] = ['credito.idtienda',$request->idagencia];
          }

          if($request->idasesor!='' && $request->idasesor!=0){
              $where[] = ['credito.idasesor',$request->idasesor];
          }

          if($request->inicio){
              $where[] = ['credito.fecha_desembolso','<=',$request->inicio.' 23:59:59'];
          }
          
          if($request->idformacredito!='' && $request->idformacredito!=0){
              if($request->idformacredito=='CP'){
                  $where[] = ['credito.idforma_credito',1];
              }
              elseif($request->idformacredito=='CNP'){
                  $where[] = ['credito.idforma_credito',2];
              }
              elseif($request->idformacredito=='CC'){
                  $where[] = ['credito.idforma_credito',3];
              }
          }
          
          $creditos = DB::table('credito')
              ->join('forma_pago_credito','forma_pago_credito.id','credito.idforma_pago_credito')
              ->join('users as cliente','cliente.id','credito.idcliente')
              ->leftJoin('users as solicitante', 'solicitante.id', 'credito.castigo_solicitante')
              ->join('ubigeo','ubigeo.id','cliente.idubigeo')
              ->leftjoin('users as cajero','cajero.id','credito.idcajero')
              ->leftjoin('users as asesor','asesor.id','credito.idasesor')
              ->leftjoin('users as administrador','administrador.id','credito.idadministrador')
              ->leftjoin('users as aval','aval.id','credito.idaval')
              ->join('modalidad_credito','modalidad_credito.id','credito.idmodalidad_credito')
              ->join('tipo_operacion_credito','tipo_operacion_credito.id','credito.idtipo_operacion_credito')
              ->join('credito_prendatario','credito_prendatario.id','credito.idcredito_prendatario')
              ->where('credito.estado','DESEMBOLSADO')
              ->where('credito.idestadocredito',1)
              ->where('credito.castigo_estado', '!=', 'CONFIRMADO')
              //->where('credito.saldo_pendientepago','>',0)
              ->where($where)
              ->select(
                  'credito.*',
                  'solicitante.nombrecompleto as castigo_nombre_solicitante',
                  'cliente.identificacion as identificacioncliente',
                  'cliente.nombrecompleto as nombrecliente',
                  'cliente.numerotelefono as telefonocliente',
                  'cliente.direccion as direccioncliente',
                  'aval.identificacion as identificacionaval',
                  'aval.nombrecompleto as nombreaval',
                  'credito_prendatario.nombre as nombreproductocredito' ,
                  'credito_prendatario.modalidad as modalidadproductocredito',
                  'modalidad_credito.nombre as nombremodalidadcredito' ,
                  'forma_pago_credito.nombre as frecuencianombre' ,
                  'cajero.usuario as codigocajero',
                  'asesor.usuario as codigoasesor',
                  'administrador.nombrecompleto as nombreadministrador',
                  'ubigeo.nombre as ubigeonombre',
              )
              ->orderBy('credito.fecha_desembolso','asc')
              ->get();
          
          $html = '';
          $total_desembolsado = 0;
          $total_saldo = 0;
          $total_deuda = 0;
          foreach($creditos as $key => $value){
              
              /*$creditorefinanciado = DB::table('credito')
                  ->where('idcredito_refinanciado',$value->id)
                  ->first();*/
            
              $cp = '';
              if($value->idforma_credito==1){
                  $cp = 'CP';
              }
              elseif($value->idforma_credito==2){
                  $cp = 'CNP';
              }
              elseif($value->idforma_credito==3){
                  $cp = 'CC';
              }

              $cronograma = select_cronograma(
                  $request->idagencia,
                  $value->id,
                  $value->idforma_credito,
                  $value->modalidadproductocredito,
                  $value->cuotas,
                  0,
                  0,
                  0,
                  0,
                  0,
                  0,
                  0,
                  0,
                  1,
                  'detalle_cobranza'
              );

              $clasificacion = '';

              if($cronograma['ultimo_atraso']<=8){
                  $clasificacion = 'NORMAL';
              }
              elseif($cronograma['ultimo_atraso']>8 && $cronograma['ultimo_atraso']<=30){
                  $clasificacion = 'CPP';
              }
              elseif($cronograma['ultimo_atraso']>30 && $cronograma['ultimo_atraso']<=60){
                  $clasificacion = 'DIFICIENTE';
              }
              elseif($cronograma['ultimo_atraso']>60 && $cronograma['ultimo_atraso']<=120){
                  $clasificacion = 'DUDOSO';
              }
              elseif($cronograma['ultimo_atraso']>120){
                  $clasificacion = 'PÉRDIDA';
              }

              $seleccion = '';
              if ($seleccionCastigo) {
                  $seleccionable = $request->seleccion_castigo === 'administrador'
                      ? $value->castigo_estado === 'NINGUNO'
                      : ($value->castigo_estado === 'PENDIENTE' && CastigoCredito::puedeConfirmar((int) Auth::id(), (int) $value->idtienda));
                  // Solo los creditos CNP se pueden mandar a castigo.
                  $seleccionable = $seleccionable && (int) $value->idforma_credito === 2
                      && ($value->saldo_pendientepago > 0 || $value->total_pendientepago > 0);
                  $pendienteHtml = '';
                  if ($value->castigo_estado === 'PENDIENTE') {
                      $pendienteHtml = e('Pendiente: '.($value->castigo_nombre_solicitante ?? '').' / '.$value->castigo_solicitado_at);
                      // Cancelar una solicitud de castigo solo lo puede hacer quien tiene permiso de solicitar,
                      // y solo en la pantalla donde se solicita (no en la de confirmar).
                      if ($request->seleccion_castigo === 'administrador' && CastigoCredito::puedeSolicitar((int) Auth::id(), (int) $value->idtienda)) {
                          $pendienteHtml .= ' <a href="javascript:;" title="Cancelar solicitud de castigo" onclick="cancelar_castigo('.(int) $value->id.')" class="btn btn-danger btn-sm" style="padding: 4px 11px;"><i class="fa fa-close"></i></a>';
                      }
                  }
                  $checkboxCastigo = $seleccionable ? '<label class="chk"><input type="checkbox" class="castigo-cuenta" aria-label="Seleccionar cuenta" value="'.(int) $value->id.'"><span class="checkmark"></span></label>' : '';
                  $seleccion = '<td>'.$checkboxCastigo.'<small>'.$pendienteHtml.'</small></td>';
              }

              $fecha_desembolso = $value->fecha_desembolso!=''?date_format(date_create($value->fecha_desembolso),"d-m-Y h:i A"):'';

              $html .= "<tr id='show_data_select' idcredito='{$value->id}'>".$seleccion."
                            <td>".($key+1)."</td>
                            <td>C{$value->cuenta}</td>
                            <td>{$value->identificacioncliente}</td>
                            <td>{$value->nombrecliente}</td>
                            <td>{$value->identificacionaval}</td>
                            <td>{$value->nombreaval}</td>
                            <td>{$fecha_desembolso}</td>
                            <td style='text-align:right;'>{$value->monto_solicitado}</td>
                            <td style='text-align:right;'>{$value->saldo_pendientepago}</td>
                            <td style='text-align:right;'>{$cronograma['cuota_pendiente']}</td>
                            <td>{$value->frecuencianombre}</td>
                            <td style='text-align:right;'>{$value->cuotas}</td>
                            <td>$cp</td>
                            <td>{$cronograma['ultimo_atraso']}</td>
                            <td>{$clasificacion}</td>
                            <td>{$value->nombreproductocredito}</td>
                            <td>{$value->nombremodalidadcredito}</td>
                            <td>{$value->telefonocliente}</td>
                            <td>{$value->direccioncliente}, {$value->ubigeonombre}</td>
                        </tr>";
              $total_desembolsado += $value->monto_solicitado;
              $total_saldo += $value->saldo_pendientepago;
              $total_deuda += (float) $cronograma['cuota_pendiente'];
          }
          $columnaCastigo = $seleccionCastigo ? '<th></th>' : '';
          $inicioTotales = $columnaCastigo.'<th colspan="7">TOTAL S/.</th>';
          $finTotales = '<th colspan="9"></th>';
          if ($request->boolean('buscar_mora')) {
              $columnaForma = $seleccionCastigo ? 13 : 12;
              $columnaDias = $columnaForma + 1;
              $finTotales = '<th colspan="2"></th>
                  <th><input type="text" class="form-control" data-columna="'.$columnaForma.'" placeholder="Buscar..." aria-label="Buscar por F.C."></th>
                  <th><input type="text" class="form-control" data-columna="'.$columnaDias.'" placeholder="Buscar..." aria-label="Buscar por días vencidos"></th>
                  <th colspan="5"></th>';
          }
          if ($request->seleccion_castigo === 'gerente' || $request->boolean('buscar_cartera')) {
              $columnaCuenta = $seleccionCastigo ? 2 : 1;
              $columnaDocumento = $columnaCuenta + 1;
              $columnaNombre = $columnaCuenta + 2;
              $inicioTotales = $columnaCastigo.'<th></th>
                  <th><input type="text" class="form-control" data-columna="'.$columnaCuenta.'" placeholder="Buscar..." aria-label="Buscar por número de cuenta"></th>
                  <th><input type="text" class="form-control" data-columna="'.$columnaDocumento.'" placeholder="Buscar..." aria-label="Buscar por RUC, DNI o CE"></th>
                  <th><input type="text" class="form-control" data-columna="'.$columnaNombre.'" placeholder="Buscar..." aria-label="Buscar por apellidos y nombres"></th>
                  <th colspan="3" style="text-align:right;">TOTAL S/.</th>';
          }
          if(count($creditos)==0){
              $html.= '<tr><td colspan="17" style="text-align: center;font-weight: bold;">No hay ningún dato!!</td></tr>';
          }
              $html .= '
                <tr class="fila-total" style="position: sticky;bottom: -1px;">
                  '.$inicioTotales.'
                  <th style="text-align:right;">'.number_format($total_desembolsado, 2, '.', '').'</th>
                  <th style="text-align:right;">'.number_format($total_saldo, 2, '.', '').'</th>
                  <th style="text-align:right;">'.number_format($total_deuda, 2, '.', '').'</th>
                  '.$finTotales.'
                </tr>';
          return array(
            'html' => $html
          );
          
        }
        elseif($id == 'show_asesor'){
            $where = [];
            if($request->idtienda!=0){
                $where[] = ['users_permiso.idtienda', $request->idtienda];
            }
            $usuarios = DB::table('users')
                ->join('users_permiso','users_permiso.idusers','users.id')
                ->join('permiso','permiso.id','users_permiso.idpermiso')
                ->whereIn('users_permiso.idpermiso',[3,4,7,11]) // senior, junior, caja
                ->where($where)
                ->select(
                    'users.*',
                    'users_permiso.id as idusers_permiso',
                    'permiso.nombre as nombrepermiso'
                )
                ->get();
            $html = '<option></option><option value="0">TODO</option>';
            foreach($usuarios as $value){
                $html .= '<option value="'.$value->id.'" idusers_permiso="'.$value->idusers_permiso.'">'.$value->nombrecompleto.' ('.$value->nombrepermiso.')</option>';
            }
            return $html;
        }
    }

    public function edit(Request $request, $idtienda, $id)
    {
      $tienda = DB::table('tienda')->whereId($idtienda)->first();
      if (in_array($request->view, ['confirmar_castigo', 'solicitar_castigo', 'cancelar_castigo'])) {
          $confirmar = $request->view === 'confirmar_castigo';
          abort_unless($confirmar ? CastigoCredito::puedeConfirmar((int) Auth::id(), (int) $idtienda) : CastigoCredito::puedeSolicitar((int) Auth::id(), (int) $idtienda), 403);
          $ids = array_values(array_filter(explode(',', (string) $request->creditos), 'ctype_digit'));
          abort_if(count($ids) === 0 || count($ids) > 500, 422);
          $usuarios = DB::table('users')
              ->join('users_permiso', 'users_permiso.idusers', 'users.id')
              ->join('permiso', 'permiso.id', 'users_permiso.idpermiso')
              ->where('users.idestado', 1)
              ->where('users_permiso.idtienda', $idtienda)
              ->where(fn ($query) => $query->where('permiso.rango', 1)->orWhere('permiso.id', 1))
              ->select('users.id', 'users.nombrecompleto', 'permiso.nombre as nombrepermiso')
              ->orderBy('users.nombrecompleto')->get()
              ->filter(fn ($usuario) => $confirmar ? CastigoCredito::puedeConfirmar((int) $usuario->id, (int) $idtienda) : CastigoCredito::puedeSolicitar((int) $usuario->id, (int) $idtienda))
              ->unique('id');
          $cobranza = $confirmar ? DB::table('users')
              ->join('users_permiso', 'users_permiso.idusers', 'users.id')
              ->join('permiso', 'permiso.id', 'users_permiso.idpermiso')
              ->where('users.idestado', 1)
              ->where('users_permiso.idtienda', $idtienda)
              ->where('users_permiso.idpermiso', 12)
              ->select('users.id', 'users.nombrecompleto', 'permiso.nombre as nombrepermiso')
              ->orderBy('users.nombrecompleto')
              ->get()->unique('id') : collect();
          return view(sistema_view().'/carteracredito/confirmar_castigo', ['tienda' => $tienda, 'creditos' => $ids, 'usuarios' => $usuarios, 'cobranza' => $cobranza, 'accionCastigo' => $request->view]);
      }
      $credito = DB::table('credito')
                    ->join('users as cliente','cliente.id','credito.idcliente')
                    ->leftjoin('users as asesor','asesor.id','credito.idasesor')
                    ->leftjoin('users as aval','aval.id','credito.idaval')
                    ->join('forma_credito','forma_credito.id','credito.idforma_credito')
                    ->join('forma_pago_credito','forma_pago_credito.id','credito.idforma_pago_credito')
                    ->join('modalidad_credito','modalidad_credito.id','credito.idmodalidad_credito')
                    ->join('tipo_destino_credito','tipo_destino_credito.id','credito.idtipo_destino_credito')
                    ->join('tipo_operacion_credito','tipo_operacion_credito.id','credito.idtipo_operacion_credito')
                    /*->join('tarifario','tarifario.id','credito.idtarifario')
                    ->join('credito_prendatario','credito_prendatario.id','tarifario.idcredito_prendatario')*/
                    ->join('credito_prendatario','credito_prendatario.id','credito.idcredito_prendatario')
                    ->where('credito.id',$id)

                    ->select(
                        'credito.*',
                        'cliente.codigo as codigo_cliente',
                        'cliente.identificacion as docuementocliente',
                        'cliente.nombrecompleto as nombreclientecredito',
                        'aval.identificacion as documentoaval',
                        'aval.nombrecompleto as nombreavalcredito',
                        'forma_credito.nombre as forma_credito_nombre',
                        'tipo_operacion_credito.nombre as tipo_operacion_credito_nombre',
                        'modalidad_credito.nombre as modalidad_credito_nombre',
                        'forma_pago_credito.nombre as forma_pago_credito_nombre',
                        'tipo_destino_credito.nombre as tipo_destino_credito_nombre',
                        /*'tarifario.monto as monto_max_credito',
                        'tarifario.cuotas as coutas_max_credito',
                        'tarifario.tem as tem_producto',
                        'tarifario.tipo_producto_credito as tipo_producto_credito',*/
                        'credito_prendatario.nombre as nombreproductocredito',
                        'credito_prendatario.modalidad as modalidad_calculo',
                        'credito_prendatario.conevaluacion as conevaluacion',
                  'asesor.usuario as codigoasesor',
                    )
                    ->orderBy('credito.id','desc')
                    ->first();

      if( $request->input('view') == 'desembolsar' ){
                
        $usuario = DB::table('users')
              ->leftJoin('ubigeo','ubigeo.id','users.idubigeo')
              ->leftJoin('ubigeo as ubigeonacimiento','ubigeonacimiento.id','users.idubigeo_nacimiento')
              ->leftJoin('role_user','role_user.user_id','users.id')
              ->leftJoin('roles','roles.id','role_user.role_id')
              ->where('users.id', $credito->idcliente)
              ->select(
                  'users.*',
                  'roles.id as idroles',
                  'roles.description as descriptionrole',
                  'ubigeo.nombre as ubigeonombre',
                  'ubigeonacimiento.nombre as ubigeonacimientonombre'
              )
              ->first();
      
        $asesor = DB::table('users')->where('users.id',$credito->idasesor)->first();
 
        $users_prestamo = DB::table('s_users_prestamo')->where('s_users_prestamo.id_s_users',$credito->idcliente)->first();
        $nivel_aprobacion = DB::table('nivelaprobacion')
                              ->where('nivelaprobacion.idtipocredito',$credito->idforma_credito)
                              ->where('nivelaprobacion.riesgocredito1','<',$credito->monto_solicitado)
                              ->where('nivelaprobacion.riesgocredito2','>=',$credito->monto_solicitado)
                              ->first();
        
        $credito_aprobacion = DB::table('credito_aprobacion')
                              ->leftJoin('permiso','permiso.id','credito_aprobacion.idpermiso')
                              ->leftJoin('users','users.id','credito_aprobacion.idusers')
                              ->where('credito_aprobacion.idcredito',$credito->id)
                              ->select(
                                'credito_aprobacion.*',
                                'permiso.nombre as nombre_permiso',
                                'users.nombrecompleto as nombre_usuario',
                                'users.nombre as nombre',
                                'users.apellidopaterno as apellidopaterno',
                                'users.clave as clave_usuario'
                              )
                              ->orderBy('permiso.rango','asc')
                              ->get();
        
        
            $garantias = DB::table('credito_garantia')
                ->leftJoin('garantias','garantias.id','credito_garantia.idgarantias')
                ->where('idcredito', $credito->id)
                ->where('credito_garantia.tipo', 'CLIENTE')
                ->select(
                  'credito_garantia.id as id'
                )
                ->get();
        
        return view(sistema_view().'/carteracredito/desembolsar',[
              'tienda' => $tienda,
              'credito' => $credito,
              'usuario' => $usuario,
              'nivel_aprobacion' => $nivel_aprobacion,
              'credito_aprobacion' => $credito_aprobacion,
              'estado' => $request->input('tipo'),
              'garantias' => $garantias,
        ]);
      }
      
        else if($request->input('view') == 'exportar') {
            return view(sistema_view().'/carteracredito/exportar',[
                'tienda' => $tienda,
                'fecha_inicio' => $request->fecha_inicio,
                'fecha_fin' => $request->fecha_fin,
                'idagencia' => $request->idagencia,
                'idformacredito' => $request->idformacredito,
                'idasesor' => $request->idasesor,
                'tipo' => $request->tipo,
            ]);
        }
        else if( $request->input('view') == 'exportar_pdf' ){
              
            
          $where = [];
          if($request->idagencia!='' && $request->idagencia!=0){
              $where[] = ['credito.idtienda',$request->idagencia];
          }

          if($request->idasesor!='' && $request->idasesor!=0){
              $where[] = ['credito.idasesor',$request->idasesor];
          }
          
          if($request->fecha_inicio){
              $where[] = ['credito.fecha_desembolso','<=',$request->fecha_inicio.' 23:59:59'];
          }
          
          if($request->idformacredito!='' && $request->idformacredito!=0){
              if($request->idformacredito=='CP'){
                  $where[] = ['credito.idforma_credito',1];
              }
              elseif($request->idformacredito=='CNP'){
                  $where[] = ['credito.idforma_credito',2];
              }
              elseif($request->idformacredito=='CC'){
                  $where[] = ['credito.idforma_credito',3];
              }
          }
          
          
          $creditos = DB::table('credito')
              ->join('forma_pago_credito','forma_pago_credito.id','credito.idforma_pago_credito')
              ->join('users as cliente','cliente.id','credito.idcliente')
              ->join('ubigeo','ubigeo.id','cliente.idubigeo')
              ->leftjoin('users as cajero','cajero.id','credito.idcajero')
              ->leftjoin('users as asesor','asesor.id','credito.idasesor')
              ->leftjoin('users as administrador','administrador.id','credito.idadministrador')
              ->leftjoin('users as aval','aval.id','credito.idaval')
              ->join('modalidad_credito','modalidad_credito.id','credito.idmodalidad_credito')
              ->join('tipo_operacion_credito','tipo_operacion_credito.id','credito.idtipo_operacion_credito')
              ->join('credito_prendatario','credito_prendatario.id','credito.idcredito_prendatario')
              ->where('credito.estado','DESEMBOLSADO')
              ->where('credito.idestadocredito',1)
              ->where('credito.castigo_estado', '!=', 'CONFIRMADO')
              ->where($where)
              ->select(
                  'credito.*',
                  'cliente.identificacion as identificacioncliente',
                  'cliente.nombrecompleto as nombrecliente',
                  'cliente.numerotelefono as telefonocliente',
                  'cliente.direccion as direccioncliente',
                  'aval.identificacion as identificacionaval',
                  'aval.nombrecompleto as nombreaval',
                  'credito_prendatario.nombre as nombreproductocredito' ,
                  'credito_prendatario.modalidad as modalidadproductocredito',
                  'modalidad_credito.nombre as nombremodalidadcredito' ,
                  'forma_pago_credito.nombre as frecuencianombre' ,
                  'cajero.usuario as codigocajero',
                  'asesor.usuario as codigoasesor',
                  'administrador.nombrecompleto as nombreadministrador',
                  'ubigeo.nombre as ubigeonombre',
              )
              ->orderBy('credito.fecha_desembolso','asc')
              ->get();
          
            $agencia = DB::table('tienda')->whereId($request->idagencia)->first();
            $asesor = DB::table('users')->whereId($request->idasesor)->first();
        
            $pdf = PDF::loadView(sistema_view().'/carteracredito/exportar_pdf',[
                'tienda' => $tienda,
                'agencia' => $agencia,
                'creditos' => $creditos,
                'fecha_inicio' => $request->fecha_inicio,
                'fecha_fin' => $request->fecha_fin,
                'idformacredito' => $request->idformacredito,
                'asesor' => $asesor,
            ]); 
            $pdf->setPaper('A4', 'landscape');
            return $pdf->stream('CARTERA_DE_CREDITO.pdf');
        }  
        else if( $request->input('view') == 'exportar_excel' ){
              
            
          $where = [];
          if($request->idagencia!='' && $request->idagencia!=0){
              $where[] = ['credito.idtienda',$request->idagencia];
          }

          if($request->idasesor!='' && $request->idasesor!=0){
              $where[] = ['credito.idasesor',$request->idasesor];
          }
          
          if($request->fecha_inicio){
              $where[] = ['credito.fecha_desembolso','<=',$request->fecha_inicio.' 23:59:59'];
          }
          
          if($request->idformacredito!='' && $request->idformacredito!=0){
              if($request->idformacredito=='CP'){
                  $where[] = ['credito.idforma_credito',1];
              }
              elseif($request->idformacredito=='CNP'){
                  $where[] = ['credito.idforma_credito',2];
              }
              elseif($request->idformacredito=='CC'){
                  $where[] = ['credito.idforma_credito',3];
              }
          }
          
          
          $creditos = DB::table('credito')
              ->join('forma_pago_credito','forma_pago_credito.id','credito.idforma_pago_credito')
              ->join('users as cliente','cliente.id','credito.idcliente')
              ->join('ubigeo','ubigeo.id','cliente.idubigeo')
              ->leftjoin('users as cajero','cajero.id','credito.idcajero')
              ->leftjoin('users as asesor','asesor.id','credito.idasesor')
              ->leftjoin('users as administrador','administrador.id','credito.idadministrador')
              ->leftjoin('users as aval','aval.id','credito.idaval')
              ->join('modalidad_credito','modalidad_credito.id','credito.idmodalidad_credito')
              ->join('tipo_operacion_credito','tipo_operacion_credito.id','credito.idtipo_operacion_credito')
              ->join('credito_prendatario','credito_prendatario.id','credito.idcredito_prendatario')
              ->where('credito.estado','DESEMBOLSADO')
              ->where('credito.idestadocredito',1)
              ->where('credito.castigo_estado', '!=', 'CONFIRMADO')
              ->where($where)
              ->select(
                  'credito.*',
                  'cliente.identificacion as identificacioncliente',
                  'cliente.nombrecompleto as nombrecliente',
                  'cliente.numerotelefono as telefonocliente',
                  'cliente.direccion as direccioncliente',
                  'aval.identificacion as identificacionaval',
                  'aval.nombrecompleto as nombreaval',
                  'credito_prendatario.nombre as nombreproductocredito' ,
                  'credito_prendatario.modalidad as modalidadproductocredito',
                  'modalidad_credito.nombre as nombremodalidadcredito' ,
                  'forma_pago_credito.nombre as frecuencianombre' ,
                  'cajero.usuario as codigocajero',
                  'asesor.usuario as codigoasesor',
                  'administrador.nombrecompleto as nombreadministrador',
                  'ubigeo.nombre as ubigeonombre',
              )
              ->orderBy('credito.fecha_desembolso','asc')
              ->get();
          
            $agencia = DB::table('tienda')->whereId($request->idagencia)->first();
            $asesor = DB::table('users')->whereId($request->idasesor)->first();
        
            return Excel::download(
                new ReportecarteracreditoExport(
                    $tienda,
                    $agencia,
                    $creditos,
                    $request->fecha_inicio,
                    $request->idformacredito,
                    $asesor,
                    'REPORTE DE CARTERA DE CRÉDITO'
                ),
                'reporte_cartera_credito.xls'
            );
        } 
    }

    public function update(Request $request, $idtienda, $id)
    {
        
        
    
    }

    public function destroy(Request $request, $idtienda, $id)
    {
    }
}
