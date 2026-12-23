<?php

namespace App\Http\Controllers\Layouts\Backoffice\Sistema;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use DB;
use Auth;
use Carbon\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use App\Services\CastigoCredito;
use PDF;

class CobranzacuotaController extends Controller
{
    private function mensajeCajaPendiente($idagencia): ?string
    {
        $validacion = validacionDiaria($idagencia, true);
        if ($validacion['validar_caja_anterior'] && !$validacion['arqueocaja'] || $validacion['validar_caja_anterior'] && !$validacion['cierre_caja']) {
            $fecha = Carbon::parse($validacion['fechacorte'])->format('d-m-Y');
            return (!$validacion['arqueocaja'] ? 'Falta arquear caja ' : 'Falta cerrar caja ').$fecha.'!!';
        }

        return $validacion['apertura_hoy'] ? null : 'Falta aperturar caja.';
    }

    private function filtrarCarteraAsesor($query, bool $soloCastigados)
    {
        if (!$soloCastigados) {
            return $query->where('credito.idasesor', Auth::id());
        }

        return $query->where('credito.idusuariocobranza', Auth::id());
    }

    public function __construct()
    {
        $this->tipo_credito = DB::table('tipo_credito')->get();
    }
    public function index(Request $request,$idtienda)
    {
        $tienda = DB::table('tienda')->whereId($idtienda)->first();
      
        if($request->input('view') == 'tabla'){
          
            $creditos = DB::table('credito')
                ->join('forma_pago_credito','forma_pago_credito.id','credito.idforma_pago_credito')
                ->join('users as cliente','cliente.id','credito.idcliente')
                ->join('modalidad_credito','modalidad_credito.id','credito.idmodalidad_credito')
                ->join('tipo_operacion_credito','tipo_operacion_credito.id','credito.idtipo_operacion_credito')
                ->join('credito_prendatario','credito_prendatario.id','credito.idcredito_prendatario')
                ->where('credito.estado','DESEMBOLSADO')
                ->select(
                    'credito.*',
                    'cliente.identificacion as identificacion',
                    'cliente.nombrecompleto as nombrecliente',
                )
                ->orderBy('credito.fecha_desembolso','asc')
                ->get();
          
            return view(sistema_view().'/cobranzacuota/tabla',[
              'tienda' => $tienda,
              'creditos' => $creditos,
            ]);
        }
            
    }
  
    public function create(Request $request,$idtienda)
    {
        $tienda = DB::table('tienda')->whereId($idtienda)->first();
      
        if($request->view == 'registrar') {
            return view(sistema_view().'/cobranzacuota/create',[
                'tienda' => $tienda
            ]);
        }
    }
  
    public function store(Request $request, $idtienda)
    {
        if ($request->input('view') === 'registrar') {
            if ($mensaje = $this->mensajeCajaPendiente($idtienda)) {
                return response()->json(['resultado' => 'ERROR', 'mensaje' => $mensaje]);
            }

            $request->validate(['idcredito' => 'required|integer|min:1']);

            return DB::transaction(function () use ($request, $idtienda) {
                $credito = DB::table('credito')->where('id', $request->idcredito)->lockForUpdate()->first();
                if (!$credito || $credito->estado !== 'DESEMBOLSADO' || (int) $credito->idestadocredito !== 1) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'idcredito' => 'El crédito ya no está activo. Actualice la pantalla antes de registrar el pago.',
                    ]);
                }

                return $this->procesarRegistro($request, $idtienda);
            });
        }

        return $this->procesarRegistro($request, $idtienda);
    }

    private function procesarRegistro(Request $request, $idtienda)
    {
        
      
        if($request->input('view') == 'registrar') {
            
            $rules = [
                'cobrar_total_pagar' => 'required',
                'cobrar_total_recibido' => 'required',
                'idformapago' => 'required',
            ];
            
            if($request->idformapago==2){
                $rules = array_merge($rules,[
                    'idbanco' => 'required',
                    'numerooperacion' => 'required',
                ]);
            }
            $messages = [
                'cobrar_total_pagar.required' => 'El "Total a pagar" es Obligatorio.',
                'cobrar_total_recibido.required' => 'El "Total Recibido" es Obligatorio.',
                'idformapago.required' => 'El "Cobrar por" es Obligatorio.',
                'idbanco.required' => 'El "Banco" es Obligatorio.',
                'numerooperacion.required' => 'El "Número de Operación" es Obligatorio.',
            ];
            $this->validate($request,$rules,$messages);
                
            $credito = DB::table('credito')
                ->join('credito_prendatario','credito_prendatario.id','credito.idcredito_prendatario')
                ->where('credito.id',$request->idcredito)
                ->select(
                    'credito.*',
                    'credito_prendatario.modalidad as modalidadproductocredito',
                )
                ->first();
              
                    
            /*if($request->opcion_pago=='PAGO_CUOTA' or $request->opcion_pago=='PAGO_TOTAL'){
                
                if($request->cobrar_total_recibido<$request->cobrar_total_pagar){
                    return response()->json([
                        'resultado' => 'ERROR',
                        'mensaje'   => 'El Total recibido debe ser mayor o igual a Total a Pagar.'
                    ]);
                }
                
                // descuento cuota
                $credito_descuentocuotas = DB::table('credito_descuentocuota')
                      ->where('credito_descuentocuota.idcredito',$request->idcredito)
                      ->where('credito_descuentocuota.idestadocredito_descuentocuota',1)
                      ->first();
                $total_descuento_capital = 0; 
                $total_descuento_interes = 0; 
                $total_descuento_comision = 0; 
                $total_descuento_cargo = 0;  
                $total_descuento_penalidad = 0; 
                $total_descuento_tenencia = 0; 
                $total_descuento_compensatorio = 0; 
                $total_descuento_total = 0; 
                if($credito_descuentocuotas){
                    if($request->numerocuota>=$credito_descuentocuotas->numerocuota_fin){
                        $total_descuento_capital = $credito_descuentocuotas->capital;
                        $total_descuento_interes = $credito_descuentocuotas->interes;
                        $total_descuento_comision = $credito_descuentocuotas->comision;
                        $total_descuento_cargo = $credito_descuentocuotas->cargo;
                        $total_descuento_penalidad = $credito_descuentocuotas->penalidad;
                        $total_descuento_tenencia = $credito_descuentocuotas->tenencia;
                        $total_descuento_compensatorio = $credito_descuentocuotas->compensatorio;
                        $total_descuento_total = $credito_descuentocuotas->total;
                    }
                }
                
                $cronograma = select_cronograma(
                    $idtienda,
                    $request->idcredito,
                    $credito->idforma_credito,
                    $credito->modalidadproductocredito,
                    $request->numerocuota,
                    $total_descuento_capital,
                    $total_descuento_interes,
                    $total_descuento_comision,
                    $total_descuento_cargo,
                    $total_descuento_penalidad,
                    $total_descuento_tenencia,
                    $total_descuento_compensatorio
                );
                
                
          
                $credito_cobranzacuota = DB::table('credito_cobranzacuota')
                    ->orderBy('credito_cobranzacuota.codigo','desc')
                    ->limit(1)
                    ->first();
                $codigo = 1;
                if($credito_cobranzacuota!=''){
                    $codigo = $credito_cobranzacuota->codigo+1;
                }
                
          
                $bancoo = DB::table('banco')->where('banco.id',$request->idbanco!=null?$request->idbanco:0)->first();
                
                $banco = '';
                $cuenta = '';
                if($bancoo!=''){
                    $banco = $bancoo->nombre;
                    $cuenta = $bancoo->cuenta;
                }
                
                $pago_cuota = '';
                $pago_diasatraso = '';
                $i = 0 ;
                foreach($cronograma['cronograma'] as $value){
                  if($value['selected']=='selected'){
                      $coma = ', ';
                      if($i==0){
                        $coma = '';
                      }
                        $pago_cuota = $pago_cuota.$coma.$value['numerocuota'];
                        $pago_diasatraso = $pago_diasatraso.$coma.$value['atraso_dias'];
                        
                        $i++;
                  }
                }
                
                $idcredito_cobranzacuota = DB::table('credito_cobranzacuota')->insertGetId([
                    'fecharegistro' => Carbon::now(),
                    'codigo' => $codigo,
                    'total_pagar' => $request->cobrar_total_pagar,
                    'total_recibido' => $request->cobrar_total_recibido,
                    'vuelto' => $request->cobrar_vuelto,
                    'numerooperacion' => $request->numerooperacion!=''?$request->numerooperacion:'',
                    'banco' => $banco,
                    'cuenta' => $cuenta,
                    'proximo_vencimiento' => $cronograma['proximo_vencimiento'],
                    'pago_cuota' => $pago_cuota,
                    'pago_diasatraso' => $pago_diasatraso,
                    'opcion_pago' => $request->opcion_pago,
                    'estadocargo' => $request->estadocargo,
                    'cobrar_cargo' => $request->cobrar_cargo,
                    //'credito_cargo' => $total_cargo,
                    'total_amortizacion'         => $cronograma['select_amortizacion'],
                    'total_interes'              => $cronograma['select_interes'],
                    'total_comision'             => $cronograma['select_comision'],
                    'total_cargo'                => $cronograma['select_cargo'],
                    'total_cuota'                => $cronograma['select_cuota'],
                    'total_tenencia'             => $cronograma['select_tenencia'],
                    'total_penalidad'            => $cronograma['select_penalidad'],
                    'total_compensatorio'        => $cronograma['select_compensatorio'],
                    'total_totalcuota'           => $cronograma['select_totalcuota'],
                    //'total_pagoacuenta'          => $cronograma['total_pagoacuenta'],
                    'total_pagar_amortizacion'         => $cronograma['select_pagar_amortizacion'],
                    'total_pagar_interes'              => $cronograma['select_pagar_interes'],
                    'total_pagar_comision'             => $cronograma['select_pagar_comision'],
                    'total_pagar_cargo'                => $cronograma['select_pagar_cargo'],
                    'total_pagar_cuota'                => $cronograma['select_pagar_cuota'],
                    'total_pagar_tenencia'             => $cronograma['select_pagar_tenencia'],
                    'total_pagar_penalidad'            => $cronograma['select_pagar_penalidad'],
                    'total_pagar_compensatorio'        => $cronograma['select_pagar_compensatorio'],
                    'total_pagar_totalcuota'           => $cronograma['select_pagar_totalcuota'],
                    'total_descontar_amortizacion'     => $cronograma['select_descontar_amortizacion'],
                    'total_descontar_interes'          => $cronograma['select_descontar_interes'],
                    'total_descontar_comision'         => $cronograma['select_descontar_comision'],
                    'total_descontar_cargo'            => $cronograma['select_descontar_cargo'],
                    'total_descontar_cuota'            => $cronograma['select_descontar_cuota'],
                    'total_descontar_tenencia'         => $cronograma['select_descontar_tenencia'],
                    'total_descontar_penalidad'        => $cronograma['select_descontar_penalidad'],
                    'total_descontar_compensatorio'    => $cronograma['select_descontar_compensatorio'],
                    'total_descontar_totalcuota'       => $cronograma['select_descontar_totalcuota'],
                    //'idcredito_cargo' => $idcredito_cargo,
                    'idcajero' => Auth::user()->id,
                    'idcredito' => $request->idcredito,
                    'idformapago' => $request->idformapago,
                    'idbanco' => $request->idbanco!=null?$request->idbanco:0,
                    'idestadocredito_cobranzacuota' => 1, 
                    'idestadoextorno' => 0, // 0 = sin extornar, 2 = extornado
                    'idtienda' => $idtienda,
                    'idestado' => 1,
                ]);
                
                if($request->idcredito_descuentocuota>0){
                    DB::table('credito_descuentocuota')
                      ->whereId($request->idcredito_descuentocuota)
                      ->update([
                        'idcredito_cobranzacuota'        => $idcredito_cobranzacuota,
                        'idestadocredito_descuentocuota' => 2,
                    ]);
                }
                
                if($request->idcredito_cargo>0 && $request->estadocargo=='on'){
                    DB::table('credito_cargo')
                      ->whereId($request->idcredito_cargo)
                      ->update([
                        'idcredito_cobranzacuota'  => $idcredito_cobranzacuota,
                        'idestadocredito_cargo'    => 2,
                    ]);
                }
                
                //CAMBIAR ESTADO DE CUOTAS
                
                foreach($cronograma['cronograma'] as $value){
                  if($value['selected']=='selected'){
                      DB::table('credito_cronograma')
                          ->whereId($value['id'])
                          ->update([
                            'tenencia'             => $value['tenencia'],
                            'penalidad'            => $value['penalidad'],
                            'compensatorio'        => $value['compensatorio'],
                            'totalcuota'           => $value['totalcuota'],
                            
                            'atraso_dias'                => $value['atraso_dias'],
                            'acuenta'                    => 0,
                            'pagar_amortizacion'         => $value['pagar_amortizacion'],
                            'pagar_interes'              => $value['pagar_interes'],
                            'pagar_comision'             => $value['pagar_comision'],
                            'pagar_cargo'                => $value['pagar_cargo'],
                            'pagar_cuota'                => $value['pagar_cuota'],
                            'pagar_tenencia'             => $value['pagar_tenencia'],
                            'pagar_penalidad'            => $value['pagar_penalidad'],
                            'pagar_compensatorio'        => $value['pagar_compensatorio'],
                            'pagar_totalcuota'           => $value['pagar_totalcuota'],
                            'descontar_amortizacion'     => $value['descontar_amortizacion'],
                            'descontar_interes'          => $value['descontar_interes'],
                            'descontar_comision'         => $value['descontar_comision'],
                            'descontar_cargo'            => $value['descontar_cargo'],
                            'descontar_cuota'            => $value['descontar_cuota'],
                            'descontar_tenencia'         => $value['descontar_tenencia'],
                            'descontar_penalidad'        => $value['descontar_penalidad'],
                            'descontar_compensatorio'    => $value['descontar_compensatorio'],
                            'descontar_totalcuota'       => $value['descontar_totalcuota'],
                            'idcredito_cobranzacuota'    => $idcredito_cobranzacuota,
                            'idestadocredito_cronograma' => 2,
                            'idestadocronograma_pago'    => 2,
                      ]);
                  }
                }
                
            }
            elseif($request->opcion_pago=='PAGO_ACUENTA'){*/
                
                //----
                if($request->opcion_pago=='PAGO_CUOTA' or $request->opcion_pago=='PAGO_TOTAL'){
                    if($request->cobrar_total_pagar<=0){
                        return response()->json([
                            'resultado' => 'ERROR',
                            'mensaje'   => 'El "Total recibido" debe ser mayor a 0.00.'
                        ]);
                    }
                    if($request->cobrar_total_recibido<=0){
                        return response()->json([
                            'resultado' => 'ERROR',
                            'mensaje'   => 'El "Total a Pagar" debe ser mayor a 0.00.'
                        ]);
                    }
                    if($request->cobrar_total_recibido<$request->cobrar_total_pagar){
                        return response()->json([
                            'resultado' => 'ERROR',
                            'mensaje'   => 'El "Total recibido" debe ser mayor ó igual a "Total a Pagar".'
                        ]);
                    }
                }
                elseif($request->opcion_pago=='PAGO_ACUENTA' or $request->opcion_pago=='PAGO_ANTICIPADO'){
                    if($request->cobrar_total_pagar<=0){
                        return response()->json([
                            'resultado' => 'ERROR',
                            'mensaje'   => 'El "Dinero Recibido" debe ser mayor a 0.00.'
                        ]);
                    }
                    if($request->cobrar_total_recibido<=0){
                        return response()->json([
                            'resultado' => 'ERROR',
                            'mensaje'   => 'El "Pago a Cuenta" debe ser mayor a 0.00.'
                        ]);
                    }
                    if($request->cobrar_total_recibido>$request->cobrar_total_pagar){
                        return response()->json([
                            'resultado' => 'ERROR',
                            'mensaje'   => 'El "Pago a Cuenta" debe ser menor ó igual al "Dinero Recibido".'
                        ]);
                    }
                    if($request->opcion_pago=='PAGO_ANTICIPADO' && !in_array($request->modalidad_pagoanticipado, ['reduccion_plazo','reduccion_cuota','cancelacion_total'])){
                        return response()->json([
                            'resultado' => 'ERROR',
                            'mensaje'   => 'Debe seleccionar una modalidad de pago anticipado.'
                        ]);
                    }
                    // Con el credito vencido (la primera cuota pendiente ya paso su fecha de pago)
                    // no tiene sentido reprogramar fechas (caso 1) ni recalcular cuotas futuras
                    // (caso 2) sobre un credito atrasado: solo se permite Cancelacion Total.
                    if($request->opcion_pago=='PAGO_ANTICIPADO' && in_array($request->modalidad_pagoanticipado, ['reduccion_plazo','reduccion_cuota']) && $this->_creditoVencido($request->idcredito)){
                        return response()->json([
                            'resultado' => 'ERROR',
                            'mensaje'   => 'El Crédito esta vencido.'
                        ]);
                    }
                    if($request->opcion_pago=='PAGO_ANTICIPADO'){
                        // El total_pendientepago cacheado en credito puede estar desactualizado
                        // (p.ej. un credito recien creado que aun no registro ningun pago). Se
                        // recalcula en vivo con select_cronograma(), la misma fuente de verdad que
                        // usa el resto del sistema, en vez de confiar en el campo cacheado.
                        $cronograma_pendiente_actual = select_cronograma(
                            $idtienda,
                            $request->idcredito,
                            $credito->idforma_credito,
                            $credito->modalidadproductocredito,
                            $credito->cuotas,
                            0, 0, 0, 0, 0, 0, 0,
                            0,
                            1,
                            'detalle_cobranza'
                        );
                        if((float)$request->cobrar_total_recibido > (float)$cronograma_pendiente_actual['cuota_pendiente']){
                            return response()->json([
                                'resultado' => 'ERROR',
                                'mensaje'   => 'El monto ingresado no puede superar el saldo total pendiente del crédito (S/. '.number_format($cronograma_pendiente_actual['cuota_pendiente'], 2, '.', '').').'
                            ]);
                        }
                    }
                    // Reduccion de Plazo/Cuota son para pagos PARCIALES: si el monto ingresado ya
                    // alcanza (o supera) lo que costaria cancelar todo el credito hoy, no tiene
                    // sentido reprogramar/recalcular cuotas — corresponde usar Cancelacion Total.
                    if($request->opcion_pago=='PAGO_ANTICIPADO' && in_array($request->modalidad_pagoanticipado, ['reduccion_plazo','reduccion_cuota'])){
                        $totalesCancelacion = $this->_totalesCancelacionTotal($idtienda, $request->idcredito);
                        if((float)$request->cobrar_total_recibido >= $totalesCancelacion['saldo']){
                            return response()->json([
                                'resultado' => 'ERROR',
                                'mensaje'   => 'El monto ingresado no puede ser igual ni mayor al monto de cancelación total (S/. '.number_format($totalesCancelacion['saldo'], 2, '.', '').'). Si desea cancelar el crédito completo, seleccione el caso 3 (Cancelación Total).'
                            ]);
                        }
                    }
                    // Cancelacion Total exige el monto EXACTO (ni mas ni menos): al ser una
                    // cancelacion no tiene sentido dejar vuelto ni un saldo pendiente. Se compara
                    // contra el mismo "saldo" (ya redondeado hacia abajo) que se le muestra al
                    // cajero en el modal y en la previsualizacion, para que sean siempre el mismo numero.
                    if($request->opcion_pago=='PAGO_ANTICIPADO' && $request->modalidad_pagoanticipado=='cancelacion_total'){
                        $totalesCancelacion = $this->_totalesCancelacionTotal($idtienda, $request->idcredito);
                        $montoIngresado = number_format((float)$request->cobrar_total_recibido, 2, '.', '');
                        $montoExacto = number_format($totalesCancelacion['saldo'], 2, '.', '');
                        if($montoIngresado != $montoExacto){
                            return response()->json([
                                'resultado' => 'ERROR',
                                'mensaje'   => 'Para "Cancelación Total" debe ingresar el monto exacto: S/. '.$montoExacto.' (ingresó S/. '.$montoIngresado.').'
                            ]);
                        }
                    }
                }else{
                    if($request->cobrar_cargo<=0){
                        return response()->json([
                            'resultado' => 'ERROR',
                            'mensaje'   => 'Las "Cuentas por Cobrar" debe ser mayor a 0.00.'
                        ]);
                    }
                  
                    $request->opcion_pago = '';
                }
                
                $total_cuota = 0;
                $total_pagar = 0;
                $total_recibido = 0;
                if($request->opcion_pago=='PAGO_CUOTA' or $request->opcion_pago=='PAGO_TOTAL'){
                    // "Cuota a Pagar" del modal de cobro siempre trae sumada la Cuenta x Cobrar
                    // (este o no marcada), y la CxC no es parte del cronograma: repartirla en
                    // select_cronograma la dejaba como pago a cuenta (credito_adelanto) de la
                    // siguiente cuota.
                    $total_cuota = number_format((float) $request->cobrar_cuota_pagar - (float) $request->cobrar_cargo, 2, '.', '');
                    $total_pagar = $request->cobrar_total_pagar;
                    $total_recibido = $request->cobrar_total_recibido;
                }elseif($request->opcion_pago=='PAGO_ACUENTA' or $request->opcion_pago=='PAGO_ANTICIPADO'){
                    $total_cuota = $request->cobrar_total_recibido;
                    $total_pagar = $request->cobrar_total_recibido;
                    $total_recibido = $request->cobrar_total_pagar;
                }

                // descuento cuota
                $credito_descuentocuotas = DB::table('credito_descuentocuota')
                    ->where('credito_descuentocuota.idcredito',$request->idcredito)
                    ->where('credito_descuentocuota.idestadocredito_descuentocuota',1)
                    ->first();
                $total_descuento_capital = 0; 
                $total_descuento_interes = 0; 
                $total_descuento_comision = 0; 
                $total_descuento_cargo = 0;  
                $total_descuento_penalidad = 0; 
                $total_descuento_tenencia = 0; 
                $total_descuento_compensatorio = 0; 
                $total_descuento_total = 0; 
                if($credito_descuentocuotas){
                    if($request->numerocuota>=$credito_descuentocuotas->numerocuota_fin){
                        $total_descuento_capital = $credito_descuentocuotas->capital;
                        $total_descuento_interes = $credito_descuentocuotas->interes;
                        $total_descuento_comision = $credito_descuentocuotas->comision;
                        $total_descuento_cargo = $credito_descuentocuotas->cargo;
                        $total_descuento_penalidad = $credito_descuentocuotas->penalidad;
                        $total_descuento_tenencia = $credito_descuentocuotas->tenencia;
                        $total_descuento_compensatorio = $credito_descuentocuotas->compensatorio;
                        $total_descuento_total = $credito_descuentocuotas->total;
                    }
                }

                $cronograma = select_cronograma(
                    $idtienda,
                    $request->idcredito,
                    $credito->idforma_credito,
                    $credito->modalidadproductocredito,
                    $request->numerocuota,
                    $total_descuento_capital,
                    $total_descuento_interes,
                    $total_descuento_comision,
                    $total_descuento_cargo,
                    $total_descuento_penalidad,
                    $total_descuento_tenencia,
                    $total_descuento_compensatorio,
                    $total_cuota,
                    1,
                    'detalle_cobranza',
                    pago_anticipado: $request->opcion_pago=='PAGO_ANTICIPADO'
                );

                // Pago de Cuota / Pago Total: las cuotas se cierran por numero de cuota (hasta
                // $request->numerocuota), no por el monto. El umbral de cierre de la cascada usa los
                // importes sin redondear y el monto cobrado se arma con los componentes redondeados
                // a centavos, asi que puede sobrar 1 centimo que la cascada dejaba como pago a cuenta
                // (credito_adelanto) de la cuota siguiente sin que el cajero haya hecho un pago a cuenta.
                if($request->opcion_pago=='PAGO_CUOTA' or $request->opcion_pago=='PAGO_TOTAL'){
                    foreach ($cronograma['cronograma'] as $k => $value) {
                        $adelanto_residual = (float) ($value['adelanto'] ?? 0);
                        if ($value['selected'] != 'selected' && $adelanto_residual > 0) {
                            $cronograma['cronograma'][$k]['acuenta'] = number_format(max(0, (float) $value['acuenta'] - $adelanto_residual), 2, '.', '');
                            $cronograma['cronograma'][$k]['adelanto'] = '0.00';
                        }
                    }
                }

                // Cancelacion Total: el monto ya fue validado como el saldo oficial (redondeado
                // hacia abajo al multiplo de S/.0.10 mas cercano, ver _totalesCancelacionTotal()).
                // Ese redondeo puede dejar la cascada real a centimos de cerrar la ULTIMA cuota por
                // si sola (le faltaria pago_acuenta para llegar a su umbral). Para "Cancelacion
                // Total" esa diferencia se condona siempre: se fuerzan como cerradas TODAS las
                // cuotas pendientes, sin tocar los montos ya calculados (capital/interes/etc. de
                // cada cuota siguen siendo los reales), solo el estado de seleccion.
                if ($request->opcion_pago=='PAGO_ANTICIPADO' && $request->modalidad_pagoanticipado=='cancelacion_total') {
                    foreach ($cronograma['cronograma'] as $k => $value) {
                        if (in_array($value['idestadocredito_cronograma'], [1,3])) {
                            $cronograma['cronograma'][$k]['selected'] = 'selected';
                        }
                    }
                    // Foto historica: se guarda mas abajo, ya con el id del pago (ver
                    // "Foto historica - Cancelacion Total" tras crear credito_cobranzacuota).
                }

                // Reduccion de Cuota / Reduccion de Plazo: la cascada de arriba, si el monto
                // alcanza, cierra cuotas futuras una por una (aprovechando su descuento de
                // interes/cargo/comision). Para estos dos casos NO se quiere eso: solo deben
                // cerrarse las cuotas ya vencidas o de hoy; cualquier cuota futura que haya
                // quedado 'selected' se revierte aca (se le quita tambien el 'acuenta'/'adelanto'
                // que le habia calculado la cascada, para que el loop de mas abajo no la trate
                // como si tuviera un pago a cuenta parcial ni le registre un credito_adelanto).
                // Lo que hubiera costado cerrarla (su capital, ya que una cuota futura viaja con
                // interes/cargo/comision en 0 por el descuento) se guarda como "excedente": en
                // Reduccion de Cuota (mas abajo) ese excedente se resta del saldo para repartirlo
                // reamortizando; en Reduccion de Plazo se usa para saber cuantas cuotas futuras
                // ($reduccionCapitalExtra_cuotas) ya quedaron cubiertas por el abono y por lo tanto
                // sobran (se eliminan del cronograma en vez de reamortizar, ver mas abajo).
                $reduccionCapitalExtra = 0;
                $reduccionCapitalExtra_cuotas = 0;
                // Recibo/ticket: las cuotas futuras que este bloque desmarca (mas abajo) nunca
                // pasan por el loop que arma "pago_cuota" ni por los "select_*" de select_cronograma
                // (que ademas nunca se llenan aca: select_cronograma recibe numerocuota=0 en pago
                // anticipado). Se capturan aparte, solo para mostrar en el ticket/listado de
                // extorno, sin afectar el cronograma real (eso ya lo maneja $reduccionCapitalExtra).
                $reduccion_pago_cuota = '';
                $reduccion_pago_diasatraso = '';
                $reduccion_total_amortizacion = 0;
                $reduccion_total_interes = 0;
                $reduccion_total_comision = 0;
                $reduccion_total_cargo = 0;
                $reduccion_total_cuota = 0;
                $reduccion_total_totalcuota = 0;
                $reduccion_total_adelanto_parcial = 0;
                if ($request->opcion_pago=='PAGO_ANTICIPADO' && in_array($request->modalidad_pagoanticipado, ['reduccion_cuota','reduccion_plazo'])) {
                    $fecha_hoy_reduccioncuota = new \DateTime(Carbon::now()->format('Y-m-d'));
                    foreach ($cronograma['cronograma'] as $k => $value) {
                        if (!in_array($value['idestadocredito_cronograma'], [1,3])) {
                            continue;
                        }
                        if ($value['selected'] != 'selected') {
                            // La cascada no alcanzo a cerrar esta cuota completa, pero le dejo un
                            // adelanto parcial (el "sobrante" del monto ingresado, p.ej. si cubre
                            // 10 cuotas de 28.80 con un pago de 300, sobran 12). Como esta cuota no
                            // queda 'selected' (se va a eliminar/reamortizar mas abajo junto con el
                            // resto), ese sobrante no debe quedar guardado como credito_adelanto de
                            // una cuota que esta por desaparecer: se suma tambien al excedente, para
                            // que siga reduciendo capital en vez de perderse.
                            $adelanto_parcial = (float) ($value['adelanto'] ?? 0);
                            if ($adelanto_parcial > 0) {
                                $cronograma['cronograma'][$k]['acuenta'] = '0.00';
                                $cronograma['cronograma'][$k]['adelanto'] = '0.00';
                                $reduccionCapitalExtra += $adelanto_parcial;
                                $reduccion_total_adelanto_parcial += $adelanto_parcial;
                            }
                            continue;
                        }
                        $fechaCuota = \DateTime::createFromFormat('d-m-Y', $value['fecha'])->setTime(0, 0, 0);
                        if ($fechaCuota > $fecha_hoy_reduccioncuota) {
                            $cronograma['cronograma'][$k]['selected'] = '';
                            $cronograma['cronograma'][$k]['acuenta'] = '0.00';
                            $cronograma['cronograma'][$k]['adelanto'] = '0.00';
                            $reduccionCapitalExtra += (float) $value['pagar_totalcuota'];
                            $reduccionCapitalExtra_cuotas++;
                            $reduccion_pago_cuota .= ($reduccion_pago_cuota === '' ? '' : ', ').$value['numerocuota'];
                            $reduccion_pago_diasatraso .= ($reduccion_pago_diasatraso === '' ? '' : ', ').$value['atraso_dias'];
                            $reduccion_total_amortizacion += (float) $value['amortizacion'];
                            $reduccion_total_interes += (float) $value['interes'];
                            $reduccion_total_comision += (float) $value['comision'];
                            $reduccion_total_cargo += (float) $value['cargo'];
                            $reduccion_total_cuota += (float) $value['cuota'];
                            $reduccion_total_totalcuota += (float) $value['pagar_totalcuota'];
                        }
                        // Si no es futura (fecha <= hoy) y esta seleccionada, la cascada general la
                        // cierra de forma normal (mas abajo, "CAMBIAR ESTADO DE CUOTAS") y su capital
                        // queda reflejado en el $cronograma que se vuelve a consultar despues de esa
                        // cascada (ver mas abajo, antes del Caso 2/Caso 1): sumarlo tambien aca lo
                        // restaria DOS VECES del saldo al calcular $montonuevo.
                    }
                }

                $credito_cobranzacuota = DB::table('credito_cobranzacuota')
                    ->orderBy('credito_cobranzacuota.codigo','desc')
                    ->limit(1)
                    ->first();
                $codigo = 1;
                if($credito_cobranzacuota!=''){
                    $codigo = $credito_cobranzacuota->codigo+1;
                }

                $bancoo = DB::table('banco')->where('banco.id',$request->idbanco!=null?$request->idbanco:0)->first();

                $banco = '';
                $cuenta = '';
                if($bancoo!=''){
                    $banco = $bancoo->nombre;
                    $cuenta = $bancoo->cuenta;
                }

                $pago_cuota = '';
                $pago_diasatraso = '';
                $i = 0 ;
                foreach($cronograma['cronograma'] as $value){
                  if($value['selected']=='selected'){
                      $coma = ', ';
                      if($i==0){
                        $coma = '';
                      }
                        $pago_cuota = $pago_cuota.$coma.$value['numerocuota'];
                        $pago_diasatraso = $pago_diasatraso.$coma.$value['atraso_dias'];

                        $i++;
                  }
                }

                // Reduccion de Cuota/Plazo: agregar las cuotas futuras capturadas arriba (las que
                // el bloque de reduccion desmarco) al recibo, ya que el loop de encima no las ve
                // (dejaron de estar 'selected' a proposito, para no marcarlas como pagadas en el
                // cronograma real).
                if ($reduccion_pago_cuota !== '') {
                    $pago_cuota = $pago_cuota === '' ? $reduccion_pago_cuota : $pago_cuota.', '.$reduccion_pago_cuota;
                    $pago_diasatraso = $pago_diasatraso === '' ? $reduccion_pago_diasatraso : $pago_diasatraso.', '.$reduccion_pago_diasatraso;
                }

                $idcredito_cobranzacuota = DB::table('credito_cobranzacuota')->insertGetId([
                    'fecharegistro' => Carbon::now(),
                    'codigo' => $codigo,
                    'total_pagar' => $total_pagar,
                    'total_recibido' => $total_recibido,
                    'vuelto' => $request->cobrar_vuelto,
                    'numerooperacion' => $request->numerooperacion!=''?$request->numerooperacion:'',
                    'banco' => $banco,
                    'cuenta' => $cuenta,

                    'proximo_vencimiento' => $cronograma['proximo_vencimiento'],
                    'saldo_pendientepago' => $cronograma['saldo_capital'],
                    'total_pendientepago' => $cronograma['cuota_pendiente'],
                    'pago_cuota' => $pago_cuota,
                    'pago_diasatraso' => $pago_diasatraso,
                    'opcion_pago' => $request->opcion_pago,
                    'estadocargo' => $request->estadocargo!=null?$request->estadocargo:'',
                    'cobrar_cargo' => $request->cobrar_cargo!=null?$request->cobrar_cargo:'0.00',

                    'total_amortizacion'         => (float) $cronograma['select_amortizacion'] + $reduccion_total_amortizacion,
                    'total_interes'              => (float) $cronograma['select_interes'] + $reduccion_total_interes,
                    'total_comision'             => (float) $cronograma['select_comision'] + $reduccion_total_comision,
                    'total_cargo'                => (float) $cronograma['select_cargo'] + $reduccion_total_cargo,
                    'total_cuota'                => (float) $cronograma['select_cuota'] + $reduccion_total_cuota,
                    'total_tenencia'             => $cronograma['select_tenencia'],
                    'total_penalidad'            => $cronograma['select_penalidad'],
                    'total_compensatorio'        => $cronograma['select_compensatorio'],
                    'total_totalcuota'           => (float) $cronograma['select_totalcuota'] + $reduccion_total_totalcuota,
                    'total_pagoacuenta'          => $cronograma['total_pagoacuenta'],
                    'total_adelanto'             => (float) $cronograma['select_adelanto'] + $reduccion_total_adelanto_parcial,
                    //'numerocuota_pagoacuenta'          => $request->numerocuota,
                    'total_pagar_amortizacion'         => $cronograma['select_pagar_amortizacion'],
                    'total_pagar_interes'              => $cronograma['select_pagar_interes'],
                    'total_pagar_comision'             => $cronograma['select_pagar_comision'],
                    'total_pagar_cargo'                => $cronograma['select_pagar_cargo'],
                    'total_pagar_cuota'                => $cronograma['select_pagar_cuota'],
                    'total_pagar_tenencia'             => $cronograma['select_pagar_tenencia'],
                    'total_pagar_penalidad'            => $cronograma['select_pagar_penalidad'],
                    'total_pagar_compensatorio'        => $cronograma['select_pagar_compensatorio'],
                    'total_pagar_totalcuota'           => $cronograma['select_pagar_totalcuota'],
                    'total_descontar_amortizacion'     => $cronograma['select_descontar_amortizacion'],
                    'total_descontar_interes'          => $cronograma['select_descontar_interes'],
                    'total_descontar_comision'         => $cronograma['select_descontar_comision'],
                    'total_descontar_cargo'            => $cronograma['select_descontar_cargo'],
                    'total_descontar_cuota'            => $cronograma['select_descontar_cuota'],
                    'total_descontar_tenencia'         => $cronograma['select_descontar_tenencia'],
                    'total_descontar_penalidad'        => $cronograma['select_descontar_penalidad'],
                    'total_descontar_compensatorio'    => $cronograma['select_descontar_compensatorio'],
                    'total_descontar_totalcuota'       => $cronograma['select_descontar_totalcuota'],
                    'idcredito' => $request->idcredito,
                    'idcajero' =>  Auth::user()->id,
                    'idformapago' => $request->idformapago,
                    'idbanco' => $request->idbanco!=null?$request->idbanco:0,
                    'idestadocredito_cobranzacuota' => 1,
                    'idestadoextorno' => 0, // 0 = sin extornar, 2 = extornado
                    'idtienda' => $idtienda,
                    'idestado' => 1,
                ]);

                // Pago de credito castigado: se recupera dinero de una deuda ya dada de baja,
                // asi que se registra tambien como Ingreso Extraordinario (sustento "Credito Castigado").
                if ($credito->castigo_estado === 'CONFIRMADO' && (float) $total_pagar > 0) {
                    $ultimo_ingresoextraordinario = DB::table('ingresoextraordinario')
                        ->orderBy('ingresoextraordinario.codigo', 'desc')
                        ->limit(1)
                        ->first();
                    $codigo_ingresoextraordinario = $ultimo_ingresoextraordinario ? $ultimo_ingresoextraordinario->codigo + 1 : 1;

                    $s_idsustento_creditocastigado = DB::table('s_sustento_comprobante')
                        ->where('nombre', 'Credito Castigado')
                        ->value('id');

                    $cliente_castigado = DB::table('users')->whereId($credito->idcliente)->first();

                    DB::table('ingresoextraordinario')->insert([
                        'fecharegistro' => Carbon::now(),
                        'fechapago' => Carbon::now(),
                        'codigoprefijo' => 'OI',
                        'codigo' => $codigo_ingresoextraordinario,
                        'monto' => $total_pagar,
                        'descripcion' => 'Pago de credito castigado N° cuenta C'.str_pad($credito->cuenta, 8, '0', STR_PAD_LEFT)
                            .($cliente_castigado ? ' - '.$cliente_castigado->identificacion.' '.$cliente_castigado->nombrecompleto : ''),
                        's_idsustento_comprobante' => $s_idsustento_creditocastigado,
                        'numerooperacion' => $request->numerooperacion != '' ? $request->numerooperacion : '',
                        'banco' => $banco,
                        'cuenta' => $cuenta,
                        'idbanco' => $request->idbanco != '' ? $request->idbanco : 0,
                        'idformapago' => $request->idformapago,
                        'idresponsable' => Auth::user()->id,
                        'idtienda' => $idtienda,
                        'idestadoeliminado' => 1,
                        'idestado' => 1,
                        'idcredito_cobranzacuota' => $idcredito_cobranzacuota,
                    ]);
                }

                // Foto historica - Cancelacion Total: se guarda aca (recien existe
                // $idcredito_cobranzacuota) para que el extorno pueda encontrarla despues. No hay
                // saldo/cuotas que trasladar (el credito queda cerrado), asi que esos campos van en 0.
                if ($request->opcion_pago=='PAGO_ANTICIPADO' && $request->modalidad_pagoanticipado=='cancelacion_total') {
                    DB::table('credito_pagoanticipado_historial')->insert([
                        'fecharegistro' => Carbon::now(),
                        'monto_solicitado' => $credito->monto_solicitado,
                        'saldo_pendientepago' => $credito->saldo_pendientepago,
                        'total_pendientepago' => $credito->total_pendientepago,
                        'cuotas' => $credito->cuotas,
                        'dia_gracia' => $credito->dia_gracia,
                        'tasa_tem' => $credito->tasa_tem,
                        'tasa_tem_minima' => $credito->tasa_tem_minima,
                        'tasa_tip' => $credito->tasa_tip,
                        'tasa_tcem' => $credito->tasa_tcem,
                        'comision' => $credito->comision,
                        'cargo' => $credito->cargo,
                        'cuota_pago' => $credito->cuota_pago,
                        'cuota_comision' => $credito->cuota_comision,
                        'cuota_cargo' => $credito->cuota_cargo,
                        'cuota_comisioncargo' => $credito->cuota_comisioncargo,
                        'total_comision' => $credito->total_comision,
                        'total_cargo' => $credito->total_cargo,
                        'total_comisioncargo' => $credito->total_comisioncargo,
                        'interes_total' => $credito->interes_total,
                        'total_pagar' => $credito->total_pagar,
                        'total_propuesta' => $credito->total_propuesta,
                        'fecha_primerpago' => $credito->fecha_primerpago,
                        'fecha_ultimopago' => $credito->fecha_ultimopago,
                        'saldo_capital_trasladado' => 0,
                        'numerocuota_ultima_anterior' => 0,
                        'numerocuota_desde_nuevo' => 0,
                        'idcredito' => $request->idcredito,
                        'idcredito_cobranzacuota' => $idcredito_cobranzacuota,
                        'idresponsable' => Auth::user()->id,
                        'idtienda' => $idtienda,
                        'idestado' => 1,
                        'modalidad_pagoanticipado' => 'cancelacion_total',
                    ]);
                }

                //CAMBIAR ESTADO DE CUOTAS
                
                foreach($cronograma['cronograma'] as $value){
                  $valid_adelanto = 0;
                  if($value['selected']=='selected'){
                      DB::table('credito_cronograma')
                          ->whereId($value['id'])
                          ->update([
                            'tenencia'             => $value['tenencia'],
                            'penalidad'            => $value['penalidad'],
                            'compensatorio'        => $value['compensatorio'],
                            'totalcuota'           => $value['totalcuota'],
                            
                            'atraso_dias'                => $value['atraso_dias'],
                            'acuenta'                    => $value['acuenta'],
                            'pagar_amortizacion'         => $value['pagar_amortizacion'],
                            'pagar_interes'              => $value['pagar_interes'],
                            'pagar_comision'             => $value['pagar_comision'],
                            'pagar_cargo'                => $value['pagar_cargo'],
                            'pagar_cuota'                => $value['pagar_cuota'],
                            'pagar_tenencia'             => $value['pagar_tenencia'],
                            'pagar_penalidad'            => $value['pagar_penalidad'],
                            'pagar_compensatorio'        => $value['pagar_compensatorio'],
                            'pagar_totalcuota'           => $value['pagar_totalcuota'],
                            'descontar_amortizacion'     => $value['descontar_amortizacion'],
                            'descontar_interes'          => $value['descontar_interes'],
                            'descontar_comision'         => $value['descontar_comision'],
                            'descontar_cargo'            => $value['descontar_cargo'],
                            'descontar_cuota'            => $value['descontar_cuota'],
                            'descontar_tenencia'         => $value['descontar_tenencia'],
                            'descontar_penalidad'        => $value['descontar_penalidad'],
                            'descontar_compensatorio'    => $value['descontar_compensatorio'],
                            'descontar_totalcuota'       => $value['descontar_totalcuota'],
                            'idcredito_cobranzacuota'    => $idcredito_cobranzacuota,
                            'idestadocredito_cronograma' => 2,
                            'idestadocronograma_pago'    => 2, // =pagorealizados
                      ]);
                    
                      $valid_adelanto = 1;
                  }elseif($value['acuenta']>0){
                    // calcular el acuenta de la misma cobranza
                    /*$credito_cobranzacuota = DB::table('credito_cobranzacuota')
                        ->where('credito_cobranzacuota.idcredito',$request->idcredito)
                        ->where('credito_cobranzacuota.numerocuota_pagoacuenta',$value['numerocuota'])
                        ->where('credito_cobranzacuota.idestadoextorno',0)
                        ->first();
                    
                    $total_acuenta = 0;
                    if($credito_cobranzacuota){
                        $total_acuenta = $credito_cobranzacuota->total_pagoacuenta;
                    }*/
                    
                    /*DB::table('credito_cronograma')
                        ->where('credito_cronograma.idcredito', $request->idcredito)
                        ->update([
                          'acuenta' => 0,
                    ]);*/
                    
                    $credito_cronograma = DB::table('credito_cronograma')
                            ->whereId($value['id'])
                            ->first();

                    // Una cuota ya cancelada trae su propio 'acuenta' historico (de cuando
                    // se pago), no un adelanto de ESTE pago; select_cronograma lo devuelve
                    // tal cual para las cuotas ya pagadas. Sin este resguardo se reescribia
                    // sobre una cuota ajena a esta cobranza.
                    if($credito_cronograma && $credito_cronograma->idestadocredito_cronograma!=2){
                      DB::table('credito_cronograma')
                          ->whereId($value['id'])
                          ->update([
                            'acuenta' => $value['acuenta'],
                            'idestadocronograma_pago' => 2,
                      ]);

                      $valid_adelanto = 1;
                    }
                  }

                  // registrado adelanto
                  if($valid_adelanto==1 && $value['adelanto']>0){
                      $credito_adelanto = DB::table('credito_adelanto')
                          ->orderBy('credito_adelanto.codigo','desc')
                          ->limit(1)
                          ->first();
                      $codigo = 1;
                      if($credito_adelanto!=''){
                          $codigo = $credito_adelanto->codigo+1;
                      }
                      $idcredito_adelanto = DB::table('credito_adelanto')->insertGetId([
                         'fecharegistro'        => Carbon::now(),
                         'codigo'               => $codigo,
                         'numerocuota'          => $value['numerocuota'],
                         'atraso'               => $value['atraso_dias'],

                         'capital'              => $value['acuenta_amortizacion'],
                         'interes'              => $value['acuenta_interes'],
                         'comision'             => $value['acuenta_comision'],
                         'cargo'                => $value['acuenta_cargo'],
                         'penalidad'            => $value['acuenta_penalidad'],
                         'tenencia'             => $value['acuenta_tenencia'],
                         'compensatorio'        => $value['acuenta_compensatorio'],

                         'total_capital'        => $value['acuenta_total_amortizacion'],
                         'total_interes'        => $value['acuenta_total_interes'],
                         'total_comision'       => $value['acuenta_total_comision'],
                         'total_cargo'          => $value['acuenta_total_cargo'],
                         'total_penalidad'      => $value['acuenta_total_penalidad'],
                         'total_tenencia'       => $value['acuenta_total_tenencia'],
                         'total_compensatorio'  => $value['acuenta_total_compensatorio'],

                         'total'                => $value['adelanto'],
                         'idcredito'            => $request->idcredito,
                         'idcredito_cronograma' => $value['id'],
                         'idcredito_cobranzacuota' => $idcredito_cobranzacuota,
                         'idestadocredito_adelanto'=> 1,
                         'idresponsable'        => Auth::user()->id,
                         'idtienda'             => $idtienda,
                         'idestado'             => 1,
                      ]);

                        $calculos_en_pagoacuenta_saldos = calculos_en_pagoacuenta_saldos(
                            $idtienda,
                            $request->idcredito,
                            $value['numerocuota']
                        );

                        DB::table('credito_adelanto_saldo')->insert([
                            'fecharegistro' => now(),
                            'cuota' => $value['numerocuota'],
                            'capital' => $calculos_en_pagoacuenta_saldos['capital'],
                            'interes' => $calculos_en_pagoacuenta_saldos['interes'],
                            'cargo' => $calculos_en_pagoacuenta_saldos['cargo'],
                            'recaudo' => $calculos_en_pagoacuenta_saldos['recaudo'],
                            'custodia' => $calculos_en_pagoacuenta_saldos['custodia'],
                            'compensatorio' => $calculos_en_pagoacuenta_saldos['compensatorio'],
                            'moratorio' => $calculos_en_pagoacuenta_saldos['moratorio'],
                            'total' => $calculos_en_pagoacuenta_saldos['total'],
                            'idcredito_adelanto' => $idcredito_adelanto,
                            'idcredito' => $request->idcredito,
                            'idresponsable' => auth()->user()->id,
                            'idtienda' => $idtienda,
                            'idestado' => 1,
                        ]);
                  }
                }
                
                //----
                if($request->opcion_pago=='PAGO_CUOTA' or $request->opcion_pago=='PAGO_TOTAL'){
                    if($request->idcredito_descuentocuota>0){
                        DB::table('credito_descuentocuota')
                          ->whereId($request->idcredito_descuentocuota)
                          ->update([
                            'idcredito_cobranzacuota'        => $idcredito_cobranzacuota,
                            'idestadocredito_descuentocuota' => 2,
                        ]);
                    }

                    if($request->estadocargo=='on'){
                        if ($request->opcion_pago == 'PAGO_TOTAL') {
                            DB::table('credito_cargo')
                                ->where('idcredito', $request->idcredito)
                                ->update([
                                    'idcredito_cobranzacuota'  => $idcredito_cobranzacuota,
                                    'idestadocredito_cargo'    => 2,
                                ]);
                        } else {
                            $cargoIds = $request->input('idcredito_cargo_ids', []);
                            if (!empty(json_decode($cargoIds))) {
                                foreach (json_decode($cargoIds) as $cargoId) {
                                    DB::table('credito_cargo')
                                        ->where('id', $cargoId)
                                        ->update([
                                            'idcredito_cobranzacuota'  => $idcredito_cobranzacuota,
                                            'idestadocredito_cargo'    => 2,
                                        ]);
                                }
                            }
                        }
                    }
                }elseif($request->opcion_pago=='PAGO_ACUENTA' or $request->opcion_pago=='PAGO_ANTICIPADO'){

                }else{
                        $cargoIds = $request->input('idcredito_cargo_ids', []);
                        if (!empty(json_decode($cargoIds))) {
                            foreach (json_decode($cargoIds) as $cargoId) {
                                DB::table('credito_cargo')
                                    ->where('id', $cargoId)
                                    ->update([
                                        'idcredito_cobranzacuota'  => $idcredito_cobranzacuota,
                                        'idestadocredito_cargo'    => 2,
                                    ]);
                            }
                        } else {
                            DB::table('credito_cargo')
                                ->where('idcredito', $request->idcredito)
                                ->where('idestadocredito_cargo', 1)
                                ->where('idcredito_cobranzacuota', 0)
                                ->update([
                                    'idcredito_cobranzacuota'  => $idcredito_cobranzacuota,
                                    'idestadocredito_cargo'    => 2,
                                ]);
                        }
                }
            
            
            // actualziar ultimo saldo
            $count_credito_cronograma = DB::table('credito_cronograma')
                ->where('credito_cronograma.idcredito',$request->idcredito)
                ->whereIn('credito_cronograma.idestadocredito_cronograma',[1,3])
                ->count();
                
            $idestadocredito = 1;
                
            if($count_credito_cronograma==0){ // credito cancelado
                
                DB::table('credito')
                  ->whereId($request->idcredito)
                  ->update([
                    'fecha_cancelado' => Carbon::now(),
                    'idestadocredito' => 2,
                ]);

                \App\Services\ListaNegraCredito::registrarCancelacionRefinanciado($credito, (int) Auth::id());
                
                $idestadocredito = 2;
              
                // quitar lista de remates
                $credito_garantias = DB::table('credito_garantia')
                    ->where('credito_garantia.idcredito',$request->idcredito)
                    ->get();
              
                foreach($credito_garantias as $valuegarantia){
                    DB::table('credito_garantia')->whereId($valuegarantia->id)->update([
                        'fecharegistro_listaremate' => now(),
                        'idresponsable_listaremate' => Auth::user()->id,
                        'estado_listagarantia' => 0,
                    ]);
                }
              
                DB::table('credito')->whereId($request->idcredito)->update([
                    'idliquidaciongarantia' => 2,
                ]);

                // Si el cliente ya no tiene creditos vigentes pero tiene otro credito castigado,
                // pasa al pool global (igual que cuando se confirma un castigo).
                CastigoCredito::pasarAGlobalSiSoloQuedanCastigados((int) $credito->idcliente);
            }

            if($request->entregargarantia=='on'){
                
                DB::table('credito_garantia')
                  ->where('credito_garantia.idcredito',$request->idcredito)
                  ->update([
                    'fechaentrega' => Carbon::now(),
                    'idestadoentrega' => 2,
                ]);
                
            }
          
            // pagar saldo pendiente
            // descuento cuota
            $credito_descuentocuotas = DB::table('credito_descuentocuota')
                  ->where('credito_descuentocuota.idcredito',$request->idcredito)
                  ->where('credito_descuentocuota.idestadocredito_descuentocuota',1)
                  ->first();
            $total_descuento_capital = 0; 
            $total_descuento_interes = 0; 
            $total_descuento_comision = 0; 
            $total_descuento_cargo = 0;  
            $total_descuento_penalidad = 0; 
            $total_descuento_tenencia = 0; 
            $total_descuento_compensatorio = 0; 
            $total_descuento_total = 0; 
            if($credito_descuentocuotas){
                if($request->numerocuota>=$credito_descuentocuotas->numerocuota_fin){
                    $total_descuento_capital = $credito_descuentocuotas->capital;
                    $total_descuento_interes = $credito_descuentocuotas->interes;
                    $total_descuento_comision = $credito_descuentocuotas->comision;
                    $total_descuento_cargo = $credito_descuentocuotas->cargo;
                    $total_descuento_penalidad = $credito_descuentocuotas->penalidad;
                    $total_descuento_tenencia = $credito_descuentocuotas->tenencia;
                    $total_descuento_compensatorio = $credito_descuentocuotas->compensatorio;
                    $total_descuento_total = $credito_descuentocuotas->total;
                }
            }
            $cronograma = select_cronograma(
                $idtienda,
                $request->idcredito,
                $credito->idforma_credito,
                $credito->modalidadproductocredito,
                $credito->cuotas,
                $total_descuento_capital,
                $total_descuento_interes,
                $total_descuento_comision,
                $total_descuento_cargo,
                $total_descuento_penalidad,
                $total_descuento_tenencia,
                $total_descuento_compensatorio,
                0,
                1,
                'detalle_cobranza'
            );

            // "Saldo Pend. de Pago" (total_pendientepago) = mismo calculo que "Pendientes" de la
            // pantalla de cobranza: select_cronograma suma las cuotas pendientes completas, sin
            // restar el pago a cuenta que ya tiene la primera cuota pendiente; se netea aqui igual
            // que alla.
            // OJO con "saldo_pendientepago" (capital): ese NO se netea aqui, porque select_cronograma
            // ya devuelve 'saldo_capital' neto del capital pagado por adelantado. Si tambien se le
            // restara $total_adelantos (que incluye interes/mora, no solo capital) quedaria doble
            // descontado.
            $primera_cuota_pendiente = 0;
            foreach($cronograma['cronograma'] as $value){
                if($value['idestadocredito_cronograma']==1 && $primera_cuota_pendiente==0){
                    $primera_cuota_pendiente = $value['numerocuota'];
                }
            }
            $total_adelantos = DB::table('credito_adelanto')
                ->where('credito_adelanto.numerocuota',$primera_cuota_pendiente)
                ->where('credito_adelanto.idcredito',$request->idcredito)
                ->whereIn('credito_adelanto.idestadocredito_adelanto',[1,2])
                ->sum('credito_adelanto.total');
            $total_pendientepago = number_format(
                (float) number_format($cronograma['cuota_pendiente'], 2, '.', '') - (float) number_format($total_adelantos, 2, '.', ''),
                2, '.', ''
            );

            DB::table('credito')
              ->whereId($request->idcredito)
              ->update([
                    'saldo_pendientepago' => $cronograma['saldo_capital'],
                    'total_pendientepago' => $total_pendientepago,
            ]);

            DB::table('credito_cobranzacuota')
              ->whereId($idcredito_cobranzacuota)
              ->update([
                    'saldo_pendientepago' => $cronograma['saldo_capital'],
                    'total_pendientepago' => $total_pendientepago,
            ]);

            $count_creditopendiente = DB::table('credito_garantia')
                  ->where('credito_garantia.idcredito',$request->idcredito)
                  ->where('credito_garantia.idestadoentrega',1)
                  ->count();

            // ====== Pago Anticipado - Caso 2 (Reduccion de Cuota) ======
            // Ademas de aplicar el pago anticipado con descuento (arriba), si queda saldo de
            // capital sin cubrir se reparte ese saldo entre las MISMAS cuotas que ya estaban
            // pendientes: no se cierra nada con una cobranza REFINANCIADO ni se agregan cuotas
            // nuevas -a diferencia de como funcionaba antes-, solo se recalculan los montos
            // (capital/interes/cargo/comision) de esas cuotas, dejando intactos su numerocuota
            // y su fecha. Las condiciones anteriores (tasa, montos) se guardan en
            // credito_pagoanticipado_historial antes de sobreescribirlas, para no perder la
            // foto historica del credito original y para poder seguir mostrando el sufijo
            // "(pago anticipado)" en el cronograma. Como es el mismo credito, las garantias no
            // se tocan: siguen respaldando la misma cuenta.
            $cuota_reducida = false;
            $monto_saldo_nuevo = 0;
            $cuota_pago_nueva = 0;
            if($request->opcion_pago=='PAGO_ANTICIPADO' && $request->modalidad_pagoanticipado=='reduccion_cuota' && (float)$cronograma['saldo_capital']>0){
                DB::transaction(function() use ($request, $credito, $idtienda, $cronograma, $reduccionCapitalExtra, $idcredito_cobranzacuota, &$cuota_pago_nueva) {

                    // 1) Cuotas que se van a recalcular: las que siguen pendientes despues del
                    // pago aplicado arriba (la cascada de mas arriba ya viene limitada a solo
                    // cerrar cuotas vencidas/de hoy para el Caso 2, ver $reduccionCapitalExtra).
                    $cuotas_pendientes = DB::table('credito_cronograma')
                        ->where('idcredito', $request->idcredito)
                        ->whereIn('idestadocredito_cronograma', [1,3])
                        ->orderBy('numerocuota', 'asc')
                        ->get();

                    // 2) Calcular la nueva distribucion capital/interes/cargo para el saldo
                    // restante. "saldo_capital" (de la cascada) es el capital de TODAS las cuotas
                    // que estaban pendientes ANTES de este pago, cerradas o no; se le resta
                    // $reduccionCapitalExtra (el capital de las cuotas vencidas/de hoy que si se
                    // cerraron, mas el excedente del pago que no se uso en ninguna cuota) para
                    // quedarnos solo con el capital de las cuotas que siguen pendientes de verdad.
                    //
                    // En vez de mantener la MISMA cantidad de cuotas que ya estaban pendientes, se
                    // recalcula cuantas cuotas hacen falta para llegar hasta la fecha final YA
                    // PROGRAMADA del credito (credito.fecha_ultimopago): asi se aprovecha TODO el
                    // plazo restante original para repartir el saldo (puede terminar en MAS o
                    // MENOS cuotas que antes). El conteo arranca desde la fecha de la cuota
                    // anterior a la primera que sigue pendiente (no desde "hoy"): asi, si ninguna
                    // cuota futura se toco, el cronograma nuevo cae exactamente en las mismas
                    // fechas que ya tenian esas cuotas, sin necesidad de inventar cuotas extra al
                    // final. Se usa la misma logica de fechas que usa genera_cronograma()
                    // internamente (cronograma_fecha(), que salta domingos y feriados), para que
                    // el conteo sea exacto.
                    $montonuevo = (float) $cronograma['saldo_capital'] - $reduccionCapitalExtra;

                    $cuotaAnterior = DB::table('credito_cronograma')
                        ->where('idcredito', $request->idcredito)
                        ->where('numerocuota', $cuotas_pendientes->first()->numerocuota - 1)
                        ->first();
                    $fechaAncla = $cuotaAnterior ? $cuotaAnterior->fechapago : Carbon::now()->format('Y-m-d');
                    // genera_cronograma() le suma el dia_gracia del credito a la fecha de inicio
                    // antes de dar el primer paso; se resta aca para que, al sumarselo de nuevo
                    // internamente, el resultado siga siendo la fecha ancla original (el dia_gracia
                    // ya se aplico una vez, al crear el credito).
                    $fechaGracia = date_create($fechaAncla);
                    date_sub($fechaGracia, date_interval_create_from_date_string($credito->dia_gracia.' day'));
                    $fechaCursor = date_format($fechaGracia, 'Y-m-d');
                    $fechaInicioCronogramaNuevo = $fechaCursor;
                    $fechaObjetivo = $credito->fecha_ultimopago;

                    $feriados = DB::table('feriados')->get();
                    $cuotasnuevo = 0;
                    $fechaGenerada = $fechaCursor;
                    do {
                        $cuotasnuevo++;
                        $paso = cronograma_fecha($credito->idforma_pago_credito, $fechaCursor, $feriados);
                        $fechaCursor = $paso['fecha_inicio'];
                        $fechaGenerada = $paso['fecha_normal'];
                    } while ($fechaGenerada < $fechaObjetivo && $cuotasnuevo < 1000);

                    // El cronograma recalculado nunca puede tener MENOS cuotas que las que ya
                    // estaban pendientes (no se puede "despendiente" una cuota que no se esta
                    // pagando): si el conteo hasta la fecha objetivo da menos (p.ej. porque el
                    // credito quedo con menos cuotas cubiertas de lo esperado), se usa como piso
                    // la cantidad de cuotas pendientes actual.
                    if ($cuotasnuevo < $cuotas_pendientes->count()) {
                        $cuotasnuevo = $cuotas_pendientes->count();
                    }

                    $frecuenciaDiasMap = [1=>26, 2=>4, 3=>2, 4=>1];
                    $dias = $frecuenciaDiasMap[$credito->idforma_pago_credito];
                    $tasa_tip_nuevo = number_format(($credito->tasa_tem / $dias) * $cuotasnuevo, 2, '.', '');
                    $tipotasa = 1;
                    if($credito->modalidadproductocredito=='Interes Compuesto'){
                        $tasa_tip_nuevo = $credito->tasa_tem;
                        $tipotasa = 2;
                    }
                    // genera_cronograma() espera la comision como TASA % (la del tarifario), no
                    // como el monto absoluto de credito.comision (eran cosas distintas: la tasa no
                    // se guarda despues de la creacion, solo el monto ya calculado); se reconstruye
                    // despejando la misma formula que la genero.
                    $tasa_comision_nuevo = tasa_comision_desde_absoluto(
                        $credito->total_comision,
                        $credito->monto_solicitado,
                        $credito->cuotas,
                        $credito->idforma_pago_credito
                    );

                    $cronograma_nuevo = genera_cronograma(
                        $montonuevo,
                        $cuotasnuevo,
                        $fechaInicioCronogramaNuevo,
                        $credito->idforma_pago_credito,
                        $tasa_tip_nuevo,
                        $tipotasa,
                        $credito->dia_gracia,
                        $tasa_comision_nuevo,
                        $credito->cargo
                    );
                    $cuota_pago_nueva = $cronograma_nuevo['cuota_pago'];

                    // 3) Guardar la foto historica de las condiciones ANTERIORES del credito,
                    // antes de sobreescribirlas en el paso 5.
                    DB::table('credito_pagoanticipado_historial')->insert([
                        'fecharegistro' => Carbon::now(),
                        'monto_solicitado' => $credito->monto_solicitado,
                        'saldo_pendientepago' => $credito->saldo_pendientepago,
                        'total_pendientepago' => $credito->total_pendientepago,
                        'cuotas' => $credito->cuotas,
                        'dia_gracia' => $credito->dia_gracia,
                        'tasa_tem' => $credito->tasa_tem,
                        'tasa_tem_minima' => $credito->tasa_tem_minima,
                        'tasa_tip' => $credito->tasa_tip,
                        'tasa_tcem' => $credito->tasa_tcem,
                        'comision' => $credito->comision,
                        'cargo' => $credito->cargo,
                        'cuota_pago' => $credito->cuota_pago,
                        'cuota_comision' => $credito->cuota_comision,
                        'cuota_cargo' => $credito->cuota_cargo,
                        'cuota_comisioncargo' => $credito->cuota_comisioncargo,
                        'total_comision' => $credito->total_comision,
                        'total_cargo' => $credito->total_cargo,
                        'total_comisioncargo' => $credito->total_comisioncargo,
                        'interes_total' => $credito->interes_total,
                        'total_pagar' => $credito->total_pagar,
                        'total_propuesta' => $credito->total_propuesta,
                        'fecha_primerpago' => $credito->fecha_primerpago,
                        'fecha_ultimopago' => $credito->fecha_ultimopago,
                        'saldo_capital_trasladado' => $montonuevo,
                        'numerocuota_ultima_anterior' => $cuotas_pendientes->first()->numerocuota - 1,
                        'numerocuota_desde_nuevo' => $cuotas_pendientes->first()->numerocuota,
                        'idcredito' => $request->idcredito,
                        'idcredito_cobranzacuota' => $idcredito_cobranzacuota,
                        'idresponsable' => Auth::user()->id,
                        'idtienda' => $idtienda,
                        'idestado' => 1,
                        'modalidad_pagoanticipado' => 'reduccion_cuota',
                    ]);

                    // 4) Actualizar los montos Y FECHAS de las cuotas que ya estaban pendientes
                    // (mismo numerocuota, se les asigna la fecha que les toca en el cronograma
                    // recalculado).
                    foreach ($cuotas_pendientes as $i => $cuota) {
                        $value = $cronograma_nuevo['cronograma'][$i];
                        DB::table('credito_cronograma')
                            ->whereId($cuota->id)
                            ->update([
                                'capital'         => $value['saldo'],
                                'amortizacion'    => $value['amortizacion'],
                                'interes'         => $value['interes'],
                                'cuotapagar'      => $value['cuota'],
                                'cuota_real'      => $value['cuotafinal'],
                                'comision'        => $value['comision'],
                                'cargo'           => $value['cargo'],
                                'comision_cargo'  => $value['comisioncargo'],
                                'fechapago'       => $value['fechanormal'],
                            ]);
                    }

                    // 4b) Si el cronograma recalculado necesita MAS cuotas de las que habia
                    // pendientes (lo esperado, al repartir el saldo en todo el plazo original),
                    // se insertan las cuotas adicionales, correlativas a partir de la ultima
                    // cuota pendiente.
                    $numerocuota_siguiente = $cuotas_pendientes->last()->numerocuota + 1;
                    for ($i = $cuotas_pendientes->count(); $i < $cuotasnuevo; $i++) {
                        $value = $cronograma_nuevo['cronograma'][$i];
                        DB::table('credito_cronograma')->insert([
                            'numerocuota'     => $numerocuota_siguiente,
                            'fechapago'       => $value['fechanormal'],
                            'capital'         => $value['saldo'],
                            'amortizacion'    => $value['amortizacion'],
                            'interes'         => $value['interes'],
                            'cuotapagar'      => $value['cuota'],
                            'cuota_real'      => $value['cuotafinal'],
                            'resto_redondeo'  => 0,
                            'comision'        => $value['comision'],
                            'cargo'           => $value['cargo'],
                            'comision_cargo'  => $value['comisioncargo'],
                            'idestadocredito_cronograma' => 1,
                            'idcredito'       => $request->idcredito,
                        ]);
                        $numerocuota_siguiente++;
                    }

                    // 5) Actualizar el credito con los montos nuevos, el total de cuotas (las ya
                    // cerradas + las nuevas pendientes) y la fecha final real del cronograma
                    // recalculado (deberia coincidir con la fecha final original, o quedar muy
                    // cerca segun donde caiga el ultimo paso de la frecuencia de pago).
                    $cuotas_totales_nuevo = ($cuotas_pendientes->first()->numerocuota - 1) + $cuotasnuevo;
                    $fecha_ultimopago_nueva_reduccioncuota = $cronograma_nuevo['cronograma'][$cuotasnuevo - 1]['fechanormal'];

                    DB::table('credito')->whereId($request->idcredito)->update([
                        'monto_solicitado'    => $montonuevo,
                        'saldo_pendientepago' => $montonuevo,
                        'total_pendientepago' => $cronograma_nuevo['total_cuotafinal'],
                        'cuota_pago'          => $cronograma_nuevo['cuota_pago'],
                        'tasa_tip'            => $tasa_tip_nuevo,
                        'interes_total'       => $cronograma_nuevo['total_interes'],
                        'total_pagar'         => $cronograma_nuevo['total_cuotafinal'],
                        'total_propuesta'     => $cronograma_nuevo['total_propuesta'],
                        'cuota_comision'      => $cronograma_nuevo['cuota_comision'],
                        'cuota_cargo'         => $cronograma_nuevo['cuota_cargo'],
                        'cuota_comisioncargo' => $cronograma_nuevo['cuota_comisioncargo'],
                        'total_comision'      => $cronograma_nuevo['total_comision'],
                        'total_cargo'         => $cronograma_nuevo['total_cargo'],
                        'total_comisioncargo' => $cronograma_nuevo['total_comisioncargo'],
                        'cuotas'              => $cuotas_totales_nuevo,
                        'fecha_ultimopago'    => $fecha_ultimopago_nueva_reduccioncuota,
                    ]);
                });
                $cuota_reducida = true;
                $monto_saldo_nuevo = (float) $cronograma['saldo_capital'] - $reduccionCapitalExtra;
            }

            // ====== Pago Anticipado - Caso 1 (Reduccion de Plazo) ======
            // La cuota NO se recalcula (se mantiene igual, con su capital/interes/cargo
            // original): el abono extra se trata como si ya hubiera prepagado, de una, tantas
            // cuotas futuras como alcance ($reduccionCapitalExtra_cuotas, calculado arriba al
            // revertir el cierre que habia hecho la cascada general sobre esas mismas cuotas
            // futuras) -exactamente como pide PAGOANTICIPADO.md: misma cuota, menos cuotas-. Esas
            // cuotas ya cubiertas se ELIMINAN del cronograma (nunca tuvieron pago ni vencieron,
            // eran solo proyeccion). Las que sobreviven usan el MISMO mecanismo de fechas que ya
            // existia (sin tocar): se comprimen a las primeras fechas aun no vencidas que dejaron
            // libres las cuotas ya cerradas.
            $plazo_reducido = false;
            $fecha_ultimopago_nueva = null;
            $cuotas_eliminadas_plazo = 0;
            $fechas_eliminadas_plazo = collect();
            if($request->opcion_pago=='PAGO_ANTICIPADO' && $request->modalidad_pagoanticipado=='reduccion_plazo' && (float)$cronograma['saldo_capital']>0){
                DB::transaction(function() use ($request, $credito, $idtienda, $cronograma, $reduccionCapitalExtra, $reduccionCapitalExtra_cuotas, $idcredito_cobranzacuota, &$fecha_ultimopago_nueva, &$cuotas_eliminadas_plazo, &$fechas_eliminadas_plazo, &$monto_saldo_nuevo) {

                    $cuotas_pendientes = DB::table('credito_cronograma')
                        ->where('idcredito', $request->idcredito)
                        ->whereIn('idestadocredito_cronograma', [1,3])
                        ->orderBy('numerocuota', 'asc')
                        ->get();

                    // numerocuota desde donde arranca la renumeracion de las que sobreviven: justo
                    // despues de la ultima cuota ya cerrada, para que la numeracion quede
                    // consecutiva (sin huecos) tras eliminar las cuotas cubiertas por el abono.
                    $numerocuota_inicio_original = $cuotas_pendientes->first()->numerocuota;

                    // Calendario de fechas TODAVIA no vencidas, capturado ANTES de eliminar nada:
                    // incluye las fechas de las cuotas que se van a eliminar mas abajo. Es
                    // justamente esa "reserva" de fechas tempranas la que permite comprimir las
                    // cuotas que sobreviven hacia el inicio del calendario (reutilizar una fecha
                    // de hoy o del pasado dejaria la cuota reprogramada vencida desde el momento
                    // en que se crea).
                    $fecha_hoy = Carbon::now()->format('Y-m-d');
                    $fechas_calendario = DB::table('credito_cronograma')
                        ->where('idcredito', $request->idcredito)
                        ->where('fechapago', '>', $fecha_hoy)
                        ->orderBy('numerocuota', 'asc')
                        ->pluck('fechapago')
                        ->values();

                    // Guardar la foto historica (mismo formato que el Caso 2), para poder armar el
                    // sufijo "P. Anticip. Parc- Reduc. Plazo" en "Modalidad de C".
                    DB::table('credito_pagoanticipado_historial')->insert([
                        'fecharegistro' => Carbon::now(),
                        'monto_solicitado' => $credito->monto_solicitado,
                        'saldo_pendientepago' => $credito->saldo_pendientepago,
                        'total_pendientepago' => $credito->total_pendientepago,
                        'cuotas' => $credito->cuotas,
                        'dia_gracia' => $credito->dia_gracia,
                        'tasa_tem' => $credito->tasa_tem,
                        'tasa_tem_minima' => $credito->tasa_tem_minima,
                        'tasa_tip' => $credito->tasa_tip,
                        'tasa_tcem' => $credito->tasa_tcem,
                        'comision' => $credito->comision,
                        'cargo' => $credito->cargo,
                        'cuota_pago' => $credito->cuota_pago,
                        'cuota_comision' => $credito->cuota_comision,
                        'cuota_cargo' => $credito->cuota_cargo,
                        'cuota_comisioncargo' => $credito->cuota_comisioncargo,
                        'total_comision' => $credito->total_comision,
                        'total_cargo' => $credito->total_cargo,
                        'total_comisioncargo' => $credito->total_comisioncargo,
                        'interes_total' => $credito->interes_total,
                        'total_pagar' => $credito->total_pagar,
                        'total_propuesta' => $credito->total_propuesta,
                        'fecha_primerpago' => $credito->fecha_primerpago,
                        'fecha_ultimopago' => $credito->fecha_ultimopago,
                        'saldo_capital_trasladado' => (float) $cronograma['saldo_capital'] - $reduccionCapitalExtra,
                        'numerocuota_ultima_anterior' => $cuotas_pendientes->first()->numerocuota - 1,
                        'numerocuota_desde_nuevo' => $cuotas_pendientes->first()->numerocuota,
                        'idcredito' => $request->idcredito,
                        'idcredito_cobranzacuota' => $idcredito_cobranzacuota,
                        'idresponsable' => Auth::user()->id,
                        'idtienda' => $idtienda,
                        'idestado' => 1,
                        'modalidad_pagoanticipado' => 'reduccion_plazo',
                    ]);

                    // Eliminar, del FRENTE de las cuotas que siguen pendientes (las futuras mas
                    // proximas -las mismas que la cascada general iba a cerrar de una y se
                    // revirtieron arriba-), tantas como el abono extra ya cubrio ENTERAS. Nunca se
                    // elimina la ultima cuota que quede (piso de 1), para no dejar el credito sin
                    // cronograma. El resto del abono (lo que no alcanzo para una cuota entera mas)
                    // ya quedo sumado a $reduccionCapitalExtra (ver el loop que lo calcula, mas
                    // arriba) y se aplica abajo como reduccion de capital sobre las que sobreviven.
                    $cuotas_eliminadas_plazo = min($reduccionCapitalExtra_cuotas, max(0, $cuotas_pendientes->count() - 1));
                    if ($cuotas_eliminadas_plazo > 0) {
                        $cuotas_a_eliminar = $cuotas_pendientes->take($cuotas_eliminadas_plazo);
                        DB::table('credito_cronograma')
                            ->whereIn('id', $cuotas_a_eliminar->pluck('id'))
                            ->delete();
                        $cuotas_pendientes = $cuotas_pendientes->slice($cuotas_eliminadas_plazo)->values();
                    }

                    // Las que sobreviven mantienen su CUOTA (total a pagar) original -asi es
                    // "reduccion de PLAZO": misma cuota, menos cuotas-, pero el INTERES de cada una
                    // se recalcula sobre $montonuevo (el saldo YA REDUCIDO por este abono), no sobre
                    // el monto original del credito: por eso baja respecto al interes que traia cada
                    // cuota (calculado en su momento sobre el monto total original, repartido entre
                    // TODAS las cuotas originales). Como la cuota no cambia, el ahorro de interes
                    // pasa integro a CAPITAL (se amortiza mas rapido de lo que el cronograma
                    // original preveia). Cargo y comision (Ss. Recau.) no se tocan.
                    //
                    // Solo se les reasigna numerocuota y fecha, comprimiendolas hacia las primeras
                    // fechas aun no vencidas que dejaron libres las cuotas eliminadas
                    // (=$fechas_calendario, capturado arriba ANTES de eliminar nada: sus primeras
                    // $cuotasnuevo fechas son las que le tocan a las sobrevivientes; el resto -mismo
                    // indice que usa $fechas_eliminadas_plazo mas abajo- son las que quedan libres).
                    $montonuevo = (float) $cronograma['saldo_capital'] - $reduccionCapitalExtra;
                    $monto_saldo_nuevo = $montonuevo;
                    $cuotasnuevo = $cuotas_pendientes->count();

                    // El interes recalculado (formula "Interes Simple" de genera_cronograma, pero
                    // usando $montonuevo en vez del monto original) no depende de $cuotasnuevo -se
                    // simplifica algebraicamente-, pero se calcula igual paso a paso (tasa_tip,
                    // total, por-cuota) para que el redondeo sea IDENTICO al que usa el resto del
                    // sistema. Interes Compuesto no entra: ahi se preserva el comportamiento previo
                    // (solo la ultima cuota absorbe el sobrante del abono, sin recalcular interes).
                    $es_interes_simple = $credito->modalidadproductocredito != 'Interes Compuesto';
                    if ($es_interes_simple) {
                        $frecuenciaDiasMap = [1=>26, 2=>4, 3=>2, 4=>1];
                        $dias = $frecuenciaDiasMap[$credito->idforma_pago_credito];

                        // El interes mas bajo libera capital en cada cuota (misma cuota, menos
                        // interes = mas capital); ese capital extra puede alcanzar para terminar de
                        // pagar $montonuevo en MENOS cuotas de las que se dejaron sobrevivientes
                        // arriba (calculadas con la logica vieja, de capital-por-cuota mas chico). Si
                        // la ultima sobreviviente quedaria en capital negativo (ya esta de mas: el
                        // ahorro de interes de las demas ya cubrio $montonuevo sin ella), esa cuota
                        // tambien se elimina y se repite el calculo con una cuota menos -piso de 1,
                        // igual que la eliminacion del frente de mas arriba-.
                        while (true) {
                            $tasa_tip_nuevo = number_format(($credito->tasa_tem / $dias) * $cuotasnuevo, 2, '.', '');
                            $total_interes_nuevo_calc = (float) number_format((($montonuevo * $tasa_tip_nuevo) / 100), 2, '.', '');
                            $interes_nuevo_por_cuota = (float) number_format($total_interes_nuevo_calc / $cuotasnuevo, 2, '.', '');

                            $suma_capital_regulares = 0;
                            foreach ($cuotas_pendientes->slice(0, $cuotasnuevo - 1) as $cuota_regular) {
                                $suma_capital_regulares = round($suma_capital_regulares + ((float) $cuota_regular->cuota_real - $interes_nuevo_por_cuota - (float) $cuota_regular->cargo - (float) $cuota_regular->comision), 2);
                            }
                            $capital_ultima_tentativo = round($montonuevo - $suma_capital_regulares, 2);

                            if ($capital_ultima_tentativo >= 0 || $cuotasnuevo <= 1) {
                                break;
                            }

                            $cuota_extra_eliminada = $cuotas_pendientes->last();
                            DB::table('credito_cronograma')->whereId($cuota_extra_eliminada->id)->delete();
                            $cuotas_pendientes = $cuotas_pendientes->slice(0, $cuotas_pendientes->count() - 1)->values();
                            $cuotasnuevo--;
                            $cuotas_eliminadas_plazo++;
                        }
                    } else {
                        $total_amortizacion_supervivientes = (float) $cuotas_pendientes->sum(fn($c) => (float) $c->amortizacion);
                        $sobrante_ultima_cuota = round($total_amortizacion_supervivientes - $montonuevo, 2);
                    }

                    $fechas_supervivientes = $fechas_calendario->take($cuotasnuevo)->values();

                    $saldo_running = $montonuevo;
                    $total_interes_nuevo = 0;
                    $total_comision_nuevo = 0;
                    $total_cargo_nuevo = 0;
                    $total_comisioncargo_nuevo = 0;
                    $total_pendientepago_nuevo = 0;
                    $suma_interes_nuevo_parcial = 0;
                    $suma_capital_nuevo_parcial = 0;

                    foreach ($cuotas_pendientes as $i => $cuota) {
                        $cargo = (float) $cuota->cargo;
                        $comision = (float) $cuota->comision;
                        $es_ultima = ($i == $cuotasnuevo - 1);

                        if ($es_interes_simple) {
                            if ($es_ultima) {
                                // Remanente: para que la suma de intereses de las sobrevivientes
                                // cierre EXACTO en $total_interes_nuevo_calc (mismo mecanismo que usa
                                // genera_cronograma en su ultima cuota).
                                $interes = round($total_interes_nuevo_calc - $suma_interes_nuevo_parcial, 2);
                                // Capital: lo que falte para llegar exacto a $montonuevo (asi se
                                // absorbe, en un solo paso, tanto el sobrante del abono como el
                                // efecto del interes mas bajo).
                                $amortizacion = round($montonuevo - $suma_capital_nuevo_parcial, 2);
                                $cuota_real = round($amortizacion + $interes + $cargo + $comision, 2);
                                $cuotapagar = $cuota_real;
                            } else {
                                $interes = $interes_nuevo_por_cuota;
                                $amortizacion = round((float) $cuota->cuota_real - $interes - $cargo - $comision, 2);
                                $cuota_real = (float) $cuota->cuota_real;
                                $cuotapagar = (float) $cuota->cuotapagar;
                            }
                            $suma_interes_nuevo_parcial = round($suma_interes_nuevo_parcial + $interes, 2);
                            $suma_capital_nuevo_parcial = round($suma_capital_nuevo_parcial + $amortizacion, 2);
                        } else {
                            $interes = (float) $cuota->interes;
                            $amortizacion = (float) $cuota->amortizacion;
                            $cuota_real = (float) $cuota->cuota_real;
                            $cuotapagar = (float) $cuota->cuotapagar;
                            if ($es_ultima && $sobrante_ultima_cuota != 0) {
                                $amortizacion = round($amortizacion - $sobrante_ultima_cuota, 2);
                                $cuota_real   = round($cuota_real - $sobrante_ultima_cuota, 2);
                                $cuotapagar   = round($cuotapagar - $sobrante_ultima_cuota, 2);
                            }
                        }

                        DB::table('credito_cronograma')
                            ->whereId($cuota->id)
                            ->update([
                                'numerocuota'     => $numerocuota_inicio_original + $i,
                                'fechapago'       => $fechas_supervivientes[$i],
                                'capital'         => number_format($saldo_running, 2, '.', ''),
                                'amortizacion'    => number_format($amortizacion, 2, '.', ''),
                                'interes'         => number_format($interes, 2, '.', ''),
                                'cuotapagar'      => number_format($cuotapagar, 2, '.', ''),
                                'cuota_real'      => number_format($cuota_real, 2, '.', ''),
                            ]);

                        $saldo_running -= $amortizacion;
                        $total_interes_nuevo += $interes;
                        $total_comision_nuevo += $comision;
                        $total_cargo_nuevo += $cargo;
                        $total_comisioncargo_nuevo += (float) $cuota->comision_cargo;
                        $total_pendientepago_nuevo += $cuota_real;
                    }

                    $fecha_ultimopago_nueva = $fechas_supervivientes->last();
                    // Las fechas que le hubieran tocado a las cuotas eliminadas (calendario
                    // original, antes de comprimir) solo se guardan para mostrarlas en la
                    // previsualizacion (fila "ELIMINADA"); no se le asignan a ninguna cuota real.
                    $fechas_eliminadas_plazo = $fechas_calendario->slice($cuotasnuevo)->values();

                    $cuotas_totales_nuevo = $credito->cuotas - $cuotas_eliminadas_plazo;

                    // comision/cargo/comisioncargo NO se tocan por cuota (ver arriba), asi que
                    // cuota_pago/cuota_comision/cuota_cargo/cuota_comisioncargo/total_propuesta
                    // -valores "por cuota" que no cambiaron- siguen describiendo correctamente el
                    // credito y no se actualizan aca. tasa_tip SI se actualiza cuando hay recalculo
                    // de interes (Interes Simple), para que quede coherente con el interes nuevo.
                    $update_credito = [
                        'monto_solicitado'    => $montonuevo,
                        'saldo_pendientepago' => $montonuevo,
                        'total_pendientepago' => number_format($total_pendientepago_nuevo, 2, '.', ''),
                        'interes_total'       => number_format($total_interes_nuevo, 2, '.', ''),
                        'total_pagar'         => number_format($total_pendientepago_nuevo, 2, '.', ''),
                        'total_comision'      => number_format($total_comision_nuevo, 2, '.', ''),
                        'total_cargo'         => number_format($total_cargo_nuevo, 2, '.', ''),
                        'total_comisioncargo' => number_format($total_comisioncargo_nuevo, 2, '.', ''),
                        'cuotas'              => $cuotas_totales_nuevo,
                        'fecha_primerpago'    => $fechas_supervivientes->first(),
                        'fecha_ultimopago'    => $fecha_ultimopago_nueva,
                    ];
                    if ($es_interes_simple) {
                        $update_credito['tasa_tip'] = $tasa_tip_nuevo;
                    }
                    DB::table('credito')->whereId($request->idcredito)->update($update_credito);
                });
                $plazo_reducido = true;
            }

            return response()->json([
                'resultado' => 'CORRECTO',
                'mensaje'   => 'Se ha registrado correctamente.',
                'idcobranzacuota'   => $idcredito_cobranzacuota,
                'idestadocredito'   => $idestadocredito,
                'credito'   => $credito,
                'idcliente'   => $credito->idcliente,
                'idcredito'   => $request->idcredito,
                'entregargarantia'   => $request->entregargarantia,
                'count_creditopendiente'   => $count_creditopendiente,
                'select_numerocuota_fin' => $cronograma['select_ultimacuotacancelada'],
                'cuota_reducida' => $cuota_reducida,
                'monto_saldo_nuevo' => number_format($monto_saldo_nuevo, 2, '.', ''),
                'cuota_pago_nueva' => number_format($cuota_pago_nueva, 2, '.', ''),
                'plazo_reducido' => $plazo_reducido,
                'fecha_ultimopago_nueva' => $fecha_ultimopago_nueva ? date_format(date_create($fecha_ultimopago_nueva),'d-m-Y') : null,
                'cuotas_eliminadas' => $cuotas_eliminadas_plazo,
                'fechas_eliminadas' => $fechas_eliminadas_plazo->map(fn($f) => date_format(date_create($f),'d-m-Y'))->values()->all(),
            ]);
        }
        elseif($request->input('view') == 'congelarcredito') {
            $rules = [       
                'idresponsable' => 'required',          
                'responsableclave' => 'required',                 
            ];
          
            $messages = [
                'idresponsable.required' => 'El "Responsable" es Obligatorio.',
                'responsableclave.required' => 'La "Contraseña" es Obligatorio.',
            ];
            $this->validate($request,$rules,$messages);
          
            $usuario = DB::table('users')
                ->where('users.id',$request->idresponsable)
                ->where('users.clave',$request->responsableclave)
                ->first();
            $idresponsable = 0;
            if($usuario==''){
                return response()->json([
                    'resultado' => 'ERROR',
                    'mensaje'   => 'El usuario y/o la contraseña es incorrecta!!.'
                ]);
            }
            $idresponsable = $usuario->id;
          
                $credito = DB::table('credito')
                    ->join('credito_prendatario','credito_prendatario.id','credito.idcredito_prendatario')
                    ->where('credito.id',$request->idcredito)
                    ->select(
                        'credito.*',
                        'credito_prendatario.modalidad as modalidadproductocredito',
                    )
                    ->first();
          
                $cronograma = select_cronograma(
                    $idtienda,
                    $request->idcredito,
                    $credito->idforma_credito,
                    $credito->modalidadproductocredito,
                    100,
                    0,
                    0,
                    0,
                    0,
                    0,
                    0,
                    0
                );
          
                //CAMBIAR ESTADO DE CUOTAS
                
                foreach($cronograma['cronograma'] as $value){
                  if($value['selected']=='selected'){
                      DB::table('credito_cronograma')
                          ->whereId($value['id'])
                          ->update([
                            'tenencia'             => $value['tenencia'],
                            'penalidad'            => $value['penalidad'],
                            'compensatorio'        => $value['compensatorio'],
                            'totalcuota'           => $value['totalcuota'],
                            
                            'atraso_dias'                => $value['atraso_dias'],
                            'pagar_amortizacion'         => $value['pagar_amortizacion'],
                            'pagar_interes'              => $value['pagar_interes'],
                            'pagar_comision'             => $value['pagar_comision'],
                            'pagar_cargo'                => $value['pagar_cargo'],
                            'pagar_cuota'                => $value['pagar_cuota'],
                            'pagar_tenencia'             => $value['pagar_tenencia'],
                            'pagar_penalidad'            => $value['pagar_penalidad'],
                            'pagar_compensatorio'        => $value['pagar_compensatorio'],
                            'pagar_totalcuota'           => $value['pagar_totalcuota'],
                            'descontar_amortizacion'     => $value['descontar_amortizacion'],
                            'descontar_interes'          => $value['descontar_interes'],
                            'descontar_comision'         => $value['descontar_comision'],
                            'descontar_cargo'            => $value['descontar_cargo'],
                            'descontar_cuota'            => $value['descontar_cuota'],
                            'descontar_tenencia'         => $value['descontar_tenencia'],
                            'descontar_penalidad'        => $value['descontar_penalidad'],
                            'descontar_compensatorio'    => $value['descontar_compensatorio'],
                            'descontar_totalcuota'       => $value['descontar_totalcuota'],
                            'idestadocredito_cronograma' => 3,
                      ]);
                  }
                }
          
          
                DB::table('credito')
                  ->whereId($request->idcredito)
                  ->update([
                    'fecha_congelarcredito' => Carbon::now(),
                    'idusuario_congelarcredito' => $idresponsable,
                    'idestado_congelarcredito' => 2,
                ]);
          
            return response()->json([
                'resultado' => 'CORRECTO',
                'mensaje'   => 'Se ha registrado correctamente.'
            ]);
          
        }
    }

    public function show(Request $request, $idtienda, $id)
    {
        if ($id == 'validar_caja_pendiente') {
            return ['mensaje_caja_pendiente' => $this->mensajeCajaPendiente(user_permiso()->idtienda)];
        }
        if($id == 'show_cobranzacuota'){
          
          $credito = DB::table('credito')
              ->join('users as cliente','cliente.id','credito.idcliente')
              ->leftjoin('users as aval','aval.id','credito.idaval')
              ->join('forma_credito','forma_credito.id','credito.idforma_credito')
              ->join('forma_pago_credito','forma_pago_credito.id','credito.idforma_pago_credito')
              ->join('modalidad_credito','modalidad_credito.id','credito.idmodalidad_credito')
              ->join('tipo_destino_credito','tipo_destino_credito.id','credito.idtipo_destino_credito')
              ->join('tipo_operacion_credito','tipo_operacion_credito.id','credito.idtipo_operacion_credito')
              ->join('credito_prendatario','credito_prendatario.id','credito.idcredito_prendatario')
              ->leftjoin('tienda','tienda.id','credito.idtienda')
              ->where('credito.id',$request->idcredito)
              ->where('credito.idestadocredito',1)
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
                  'credito_prendatario.nombre as nombreproductocredito',
                  'credito_prendatario.modalidad as modalidad_calculo',
                  'credito_prendatario.conevaluacion as conevaluacion',
                  'tienda.nombreagencia as agencia_desembolso',
              )
              ->orderBy('credito.id','desc')
              ->first();

          // Si el credito tiene registros en credito_pagoanticipado_historial, es porque tuvo al
          // menos un Pago Anticipado (ver CobranzacuotaController::store); se distingue con el
          // sufijo especifico de la modalidad MAS RECIENTE (ver PAGOANTICIPADO.md), no un sufijo
          // generico: si el credito tuvo varios pagos anticipados con modalidades distintas, solo
          // se refleja la ultima.
          $modalidad_credito_label = $credito->modalidad_credito_nombre;
          $ultimoPagoAnticipado = DB::table('credito_pagoanticipado_historial')
              ->where('idcredito', $credito->id)
              ->orderBy('id', 'desc')
              ->first();
          if($ultimoPagoAnticipado){
              $sufijosPagoAnticipado = [
                  'reduccion_cuota'   => 'P. Anticip. Parc- Reduc. Cuota',
                  'reduccion_plazo'   => 'P. Anticip. Parc- Reduc. Plazo',
                  'cancelacion_total' => 'P. Anticip. Total - Cancelacion',
              ];
              $sufijoPagoAnticipado = $sufijosPagoAnticipado[$ultimoPagoAnticipado->modalidad_pagoanticipado] ?? 'pago anticipado';
              $modalidad_credito_label = $credito->modalidad_credito_nombre.' - '.$sufijoPagoAnticipado;
          }

          $numero_cuotas = '<option></option>';
          $datosprestamos = '';
          $idcredito = '';
          
          if($credito!=''){
              $idcredito = $credito->id;
            
               $tasa_tip = $credito->modalidad_calculo == 'Interes Compuesto' ? 0 : $credito->tasa_tip;

               // Si el calculo es Interes Compuesto se muestra la TEM; si es Interes Simple, la TNM.
               $tasa_tem_label = $credito->modalidad_calculo == 'Interes Compuesto' ? 'TEM (%)' : 'TNM (%)';

              $datosprestamos = '<table class="table" style="width:100%;">
                      <tr>
                        <td style="background-color: #efefef !important;width: 90px;"><b>Préstamo S/.</b></td>
                        <td style="width:2px;"><b>:</b></td>
                        <td>'.$credito->monto_solicitado.'</td>
                        <td style="background-color: #efefef !important;width: 180px;"><b>Prest., Int., Cargo y Serv. S/.</b></td>
                        <td style="width:2px;"><b>:</b></td>
                        <td>'.$credito->total_pagar.'</td>
                        <td style="background-color: #efefef !important;width: 120px;"><b>Venc. Contrato</b></td>
                        <td style="width:2px;"><b>:</b></td>
                        <td ">'.date_format(date_create($credito->fecha_ultimopago),'d-m-Y').'</td>
                      </tr>
                      <tr>
                        <td style="background-color: #efefef !important;"><b>'.$tasa_tem_label.'</b></td>
                        <td><b>:</b></td>
                        <td>'.$credito->tasa_tem.'</td>
                        <td style="background-color: #efefef !important;"><b>TIP (%)</b></td>
                        <td><b>:</b></td>
                        <td>'.number_format($tasa_tip, 2, '.', ',').'</td>
                        <td style="background-color: #efefef!important;"><b>F. PAGO</b></td>
                        <td><b>:</b></td>
                        <td>'.$credito->forma_pago_credito_nombre.' ('.$credito->cuotas.' Cuotas)</td>
                      </tr>
                      <tr>
                        <td style="background-color: #efefef !important;"><b>Producto</b></td>
                        <td><b>:</b></td>
                        <td>'.$credito->nombreproductocredito.'</td>
                        <td style="background-color: #efefef !important;"><b>Modalidad de C</b></td>
                        <td><b>:</b></td>
                        <td>'.$modalidad_credito_label.'</td>
                        <td style="background-color: #efefef !important;"><b>F. Desembolso</b></td>
                        <td><b>:</b></td>
                        <td colspan="3">'.date_format(date_create($credito->fecha_desembolso),'d-m-Y').'</td>
                      </tr>
                    </table>';
              
          }
          
          
          $credito_descuentocuotas = DB::table('credito_descuentocuota')
                ->where('credito_descuentocuota.idcredito',$request->idcredito)
                ->where('credito_descuentocuota.idestadocredito_descuentocuota',1)
                ->first();
          
          return array(
              'idcredito' => $idcredito,
              'datosprestamos' => $datosprestamos,
              'aviso_credito' => sistema_aviso_credito($credito),
              // Agencia donde se desbordo el credito (credito.idtienda -> tienda.nombreagencia)
              'agencia_desembolso' => $credito?($credito->agencia_desembolso?:''):'',
              'es_castigado' => $credito ? ($credito->castigo_estado === 'CONFIRMADO') : false,
              'descuento_capital' => $credito_descuentocuotas?$credito_descuentocuotas->capital:'0.00',
              'descuento_interes' => $credito_descuentocuotas?$credito_descuentocuotas->interes:'0.00',
              'descuento_comision' => $credito_descuentocuotas?$credito_descuentocuotas->comision:'0.00',
              'descuento_cargo' => $credito_descuentocuotas?$credito_descuentocuotas->cargo:'0.00',
              'descuento_tenencia' => $credito_descuentocuotas?$credito_descuentocuotas->tenencia:'0.00',
              'descuento_penalidad' => $credito_descuentocuotas?$credito_descuentocuotas->penalidad:'0.00',
              'descuento_moratoria' => $credito_descuentocuotas?$credito_descuentocuotas->compensatorio:'0.00',
              'descuento_total' => $credito_descuentocuotas?$credito_descuentocuotas->total:'0.00',
              'descuento_numerocuota' => $credito_descuentocuotas?($credito_descuentocuotas->numerocuota_fin>0?'('.$credito_descuentocuotas->numerocuota.')':''):'',
          );
        }
        elseif($id == 'show_cobranzacuota_cronograma'){
            $numero_cuota = $request->numerocuota;
        
          $disabled = '';
          if($request->tipo=='pagocuota'){
            
          }
          elseif($request->tipo=='pagoacuenta'){
              $disabled = 'disabled';
          }
          elseif($request->tipo=='pagototal'){
              $disabled = 'disabled';
          }
          elseif($request->tipo=='pagoanticipado'){
              $disabled = 'disabled';
          }
          
          $credito = DB::table('credito')
              ->join('credito_prendatario','credito_prendatario.id','credito.idcredito_prendatario')
                    ->join('forma_pago_credito','forma_pago_credito.id','credito.idforma_pago_credito')
                    ->join('users as asesor','asesor.id','credito.idasesor')
                    ->leftJoin('users as cobrador','cobrador.id','credito.idusuariocobranza')
              ->where('credito.id',$request->idcredito)
              ->select(
                    'credito.*',
                    'cobrador.nombrecompleto as nombre_cobranza',
                    'credito_prendatario.modalidad as modalidadproductocredito',
                    'forma_pago_credito.nombre as forma_pago_credito_nombre',
                    'asesor.nombrecompleto as asesor',
              )
              ->first();
              
          // descuento cuota
          $credito_descuentocuotas = DB::table('credito_descuentocuota')
                ->where('credito_descuentocuota.idcredito',$request->idcredito)
                ->where('credito_descuentocuota.idestadocredito_descuentocuota',1)
                ->first();
          $total_descuento_capital = 0; 
          $total_descuento_interes = 0; 
          $total_descuento_comision = 0; 
          $total_descuento_cargo = 0;  
          $total_descuento_penalidad = 0; 
          $total_descuento_tenencia = 0; 
          $total_descuento_compensatorio = 0; 
          $total_descuento_total = 0; 
          if($credito_descuentocuotas){
              if($numero_cuota>=$credito_descuentocuotas->numerocuota_fin){
                  $total_descuento_capital = $credito_descuentocuotas->capital;
                  $total_descuento_interes = $credito_descuentocuotas->interes;
                  $total_descuento_comision = $credito_descuentocuotas->comision;
                  $total_descuento_cargo = $credito_descuentocuotas->cargo;
                  $total_descuento_penalidad = $credito_descuentocuotas->penalidad;
                  $total_descuento_tenencia = $credito_descuentocuotas->tenencia;
                  $total_descuento_compensatorio = $credito_descuentocuotas->compensatorio;
                  $total_descuento_total = $credito_descuentocuotas->total;
              }
          }

          $cronograma = select_cronograma(
              $idtienda,
              $request->idcredito,
              $credito->idforma_credito,
              $credito->modalidadproductocredito,
              $numero_cuota,
              $total_descuento_capital,
              $total_descuento_interes,
              $total_descuento_comision,
              $total_descuento_cargo,
              $total_descuento_penalidad,
              $total_descuento_tenencia,
              $total_descuento_compensatorio,
              ($request->acuenta!=null?$request->acuenta:0)-$request->cobrar_cargo,
              1,
              'detalle_cobranza',
              pago_anticipado: $request->tipo=='pagoanticipado'
          );
          
          $html = '<table class="table" id="table-detalle-cronograma">
              <thead style="position: sticky;top: 0;z-index: 1;">
              <tr>
                <th style="width:5px;"></th>
                <th style="width:10px;">N° Cuo.</th>
                <th>Fecha</th>
                <th>Amort.</th>
                <th>Interes</th>
                <th>Carg. x <br>Cust. G./Ot.</th>
                <th>Ss. <br>Recau.</th>
                <th>Cuota</th>
                <th><span style="background-color: #ffb2b2 !important;font-weight: bold;">Vencido</span></th>
                <th>P. Cust.</th>
                <th style="width:10px;">Int. Comp.</th>
                <th style="width:10px;">Int. morat.</th>
                <th>Pago <br>Total</th>
                <!--th>Acuenta</th-->
              </tr>
              </thead>
              <tbody>';

          
          $fechas_cobranza = DB::table('credito_cronograma')
              ->join('credito_cobranzacuota', 'credito_cobranzacuota.id', '=', 'credito_cronograma.idcredito_cobranzacuota')
              ->where('credito_cronograma.idcredito', $request->idcredito)
              ->where('credito_cronograma.idestadocredito_cronograma', 2)
              ->pluck('credito_cobranzacuota.fecharegistro', 'credito_cronograma.id');

          $primera_cuota_pendiente = 0;
          foreach($cronograma['cronograma'] as $value){

              if($value['idestadocredito_cronograma']==1 && $primera_cuota_pendiente==0){
                  $primera_cuota_pendiente = $value['numerocuota'];
              }

              /*$credito_cobranzacuota = DB::table('credito_cobranzacuota')
                ->where('credito_cobranzacuota.id',$value['idcredito_cobranzacuota'])
                ->where('credito_cobranzacuota.idestadocredito_cobranzacuota',1)
                ->first();*/
              //  adelanto
              $credito_adelanto = DB::table('credito_adelanto')
                  ->join('credito_cobranzacuota','credito_cobranzacuota.id','credito_adelanto.idcredito_cobranzacuota')
                  ->where('credito_adelanto.idcredito_cronograma',$value['id'])
                  ->where('credito_adelanto.idestadocredito_adelanto',1)
                  ->select('credito_adelanto.total', 'credito_adelanto.fecharegistro')
                  ->orderBy('credito_adelanto.fecharegistro')
                  ->orderBy('credito_adelanto.id')
                  ->get();
            
              $totaladelanto = 0;
              $ultimafechaadelanto = null;
              foreach($credito_adelanto as $valueade){
                  $totaladelanto += $valueade->total;
                  $ultimafechaadelanto = $valueade->fecharegistro;
              }
              
              $fechacobranza_fecharegistro = '';
              $fecha_cancelacion = null;
              if($value['idestadocredito_cronograma']==2){
                  $fecha_cancelacion = $fechas_cobranza[$value['id']] ?? $ultimafechaadelanto;
              }elseif($ultimafechaadelanto && $totaladelanto>=$value['totalcuota']){
                  $fecha_cancelacion = $ultimafechaadelanto;
              }
              if($fecha_cancelacion){
                  $fechacobranza_fecharegistro = 'class="popover-hover" data-bs-content="Fecha Cancelada: '.date_format(date_create($fecha_cancelacion),'d-m-Y h:i:s A').'"';
              }
            
              
              // fin adelanto
              
              $html .= '<tr class="'.$value['selected'].' '.$value['seleccionar'].'"
                            id="posicion_cronograma'.$value['numerocuota'].'"
                            data-id="'.$value['id'].'" 
                            data-numerocuota="'.$value['numerocuota'].'">
                            <td style="'.$value['style'].'">
                                <label class="chk">
                                  <input type="checkbox" name="seleccionar_cuota" id="numerocuotaselect" onclick="pagocuota('.$value['numerocuota'].')" '.$value['checked'].' '.$value['disabled'].' '.$disabled.'>
                                  <span class="checkmark"></span>
                                </label>
                            </td>
                            <td style="'.$value['style'].'width:10px;text-align:center;" id="cont-popover-cuota" '.$fechacobranza_fecharegistro.'><span>'.$value['numerocuota'].
                            '</span></td>
                            <td style="'.$value['style'].'text-align:center;">'.$value['fecha'].'</td>
                            <td style="'.$value['style'].'text-align:right;" pagar="'.$value['pagar_amortizacion'].'" descontar="'.$value['descontar_amortizacion'].'">'.$value['amortizacion'].'</td>
                            <td style="'.$value['style'].'text-align:right;" pagar="'.$value['pagar_interes'].'" descontar="'.$value['descontar_interes'].'">'.$value['interes'].'</td>
                            <td style="'.$value['style'].'text-align:right;" pagar="'.$value['pagar_cargo'].'" descontar="'.$value['descontar_cargo'].'">'.$value['cargo'].'</td>
                            <td style="'.$value['style'].'text-align:right;" pagar="'.$value['pagar_comision'].'" descontar="'.$value['descontar_comision'].'">'.$value['comision'].'</td>
                            <td style="'.$value['style'].'text-align:right;" pagar="'.$value['pagar_cuota'].'" descontar="'.$value['descontar_cuota'].'">'.$value['cuota'].'</td>
                            <td style="'.$value['style'].'text-align:right;background-color: #CFECC5 !important;">
                            <span style="'.($value['atraso_dias']>0?'color: #ff4343 !important;':'').'font-weight: bold;">
                            '.$value['atraso_dias'].'</span></td>
                            <td style="'.$value['style'].'text-align:right;" pagar="'.$value['pagar_tenencia'].'" descontar="'.$value['descontar_tenencia'].'">'.$value['tenencia'].'</td>
                            <td style="'.$value['style'].'text-align:right;" pagar="'.$value['pagar_penalidad'].'" descontar="'.$value['descontar_penalidad'].'">'.$value['penalidad'].'</td>
                            <td style="'.$value['style'].'text-align:right;" pagar="'.$value['pagar_compensatorio'].'" descontar="'.$value['descontar_compensatorio'].'">
                            '.$value['compensatorio'].'
                            </td>
                            <td style="'.$value['style'].'text-align:right;background-color: #efefef !important;" pagar="'.$value['pagar_totalcuota'].'" descontar="'.$value['descontar_totalcuota'].'">'.$value['totalcuota'].'</td>
                            <!--td style="'.$value['style'].'text-align:right;">'.$value['acuenta'].'</td-->
                        </tr>';
            
          }
          $html .= '</tbody>
              <thead style="position: sticky;bottom: 0;">
              <tr>
                <th></th>
                <th></th>
                <th></th>
                <th style="text-align:right;">'.$cronograma['total_amortizacion'].'</th>
                <th style="text-align:right;">'.$cronograma['total_interes'].'</th>
                <th style="text-align:right;">'.$cronograma['total_cargo'].'</th>
                <th style="text-align:right;">'.$cronograma['total_comision'].'</th>
                <th style="text-align:right;">'.$cronograma['total_cuota'].'</th>
                <th></th>
                <th style="text-align:right;">'.$cronograma['total_tenencia'].'</th>
                <th style="text-align:right;">'.$cronograma['total_penalidad'].'</th>
                <th style="text-align:right;">'.$cronograma['total_compensatorio'].'</th>
                <th style="text-align:right;">'.$cronograma['total_totalcuota'].'</th>
                <!--th style="text-align:right;">'.$cronograma['total_acuenta'].'</th-->
              </tr>
              </thead>
              </table>';
          
          $total_cargo = DB::table('credito_cargo')
              ->where('credito_cargo.idestadocredito_cargo',1)
              ->where('credito_cargo.idcredito',$request->idcredito)
              ->sum('credito_cargo.importe');
          
      
          $numero_credito = DB::table('credito')
              ->where('credito.idestadocredito',1)
              ->where('credito.idcliente',$credito->idcliente)
              ->count();
              
          $descuento_total = number_format($cronograma['select_totalcuota'],2,'.','');
          $penalidad_pagar = $descuento_total-$total_descuento_total;

            // Garantias
            $credito_garantia = DB::table('credito_garantia')
                ->where('credito_garantia.idcredito',$request->idcredito)
                ->where('credito_garantia.estado_listagarantia',1)
                ->count();
            $txt_garantia_gp = $credito_garantia>0?'<span style="color: #c40000; float: right;">¡GARANTÍA EN REMATE!</span>':'';

          //opciones
          $btn_congelarcredito = '<button type="button" class="btn btn-info" onclick="congelarcredito()" style="font-weight: bold;">
    <img src="'.url('public/backoffice/nuevosistema/congelador.png').'" style="width: 17px;"> CONGELAR CRÉDITO</button> '.$txt_garantia_gp;
          if($credito->idestado_congelarcredito==2){
              $btn_congelarcredito = '<div class="btn btn-info" style="float:right">CRÉDITO CONGELADO ('.date_format(date_create($credito->fecha_congelarcredito),'d-m-Y').')</div>';
          }
              
          $opciones_datosprestamos = '<button type="button" class="btn btn-warning" onclick="vistapreliminar()" style="background-color: #bcbcbc;
    border-color: #bcbcbc;
    font-weight: bold;">CRONOGRAMA/HOJA DE RESUMEN</button> '.$btn_congelarcredito;

            // clasificacion
              $cronogramaclasi = select_cronograma(
                    $idtienda,
                    $credito->id,
                    $credito->idforma_credito,
                    $credito->modalidadproductocredito,
                    $credito->cuotas,
              );
              $clasificacion = '';
            
              if($cronogramaclasi['ultimo_atraso']<=8){
                  $clasificacion = 'NORMAL';
              }
              elseif($cronogramaclasi['ultimo_atraso']>8 && $cronogramaclasi['ultimo_atraso']<=30){
                  $clasificacion = 'CPP';
              }
              elseif($cronogramaclasi['ultimo_atraso']>30 && $cronogramaclasi['ultimo_atraso']<=60){
                  $clasificacion = 'DIFICIENTE';
              }
              elseif($cronogramaclasi['ultimo_atraso']>60 && $cronogramaclasi['ultimo_atraso']<=120){
                  $clasificacion = 'DUDOSO';
              }
              elseif($cronogramaclasi['ultimo_atraso']>120){
                  $clasificacion = 'PÉRDIDA';
              }

            // ====== Variables ======
            $total_adelantos = DB::table('credito_adelanto')
                ->where('credito_adelanto.numerocuota',$primera_cuota_pendiente)
                ->where('credito_adelanto.idcredito',$request->idcredito)
                ->whereIn('credito_adelanto.idestadocredito_adelanto',[1,2])
                ->sum('credito_adelanto.total');

            $saldo_total_adelantos = $total_adelantos;

            if ($saldo_total_adelantos >= $cronograma['select_compensatorio']) {
                $saldo_total_adelantos -= $cronograma['select_compensatorio'];
                $cronograma['select_compensatorio'] = 0;
            } else {
                $cronograma['select_compensatorio'] -= $saldo_total_adelantos;
                $saldo_total_adelantos = 0;
            }

            if ($saldo_total_adelantos >= $cronograma['select_penalidad']) {
                $saldo_total_adelantos -= $cronograma['select_penalidad'];
                $cronograma['select_penalidad'] = 0;
            } else {
                $cronograma['select_penalidad'] -= $saldo_total_adelantos;
                $saldo_total_adelantos = 0;
            }

            if ($saldo_total_adelantos >= $cronograma['select_tenencia']) {
                $saldo_total_adelantos -= $cronograma['select_tenencia'];
                $cronograma['select_tenencia'] = 0;
            } else {
                $cronograma['select_tenencia'] -= $saldo_total_adelantos;
                $saldo_total_adelantos = 0;
            }

            $calculos_en_pagoacuenta = calculos_en_pagoacuenta(
                $idtienda,
                $request->idcredito,
                $numero_cuota
            );
            $pagoacuenta_custo_comp_mora = (float) $calculos_en_pagoacuenta['pagoacuenta_custo_comp_mora'];

            $monto_apagar = (float) number_format($cronograma['select_cuota'], 2, '.', '');

            // Anti doble-conteo de la mora de la 1ra cuota pendiente:
            // cuando esa cuota ya tiene un pago a cuenta previo, su mora (P. Cust. / Int. Comp. /
            // Int. Morat.) la calcula calculos_en_pagoacuenta() y viaja en $pagoacuenta_custo_comp_mora.
            // Pero select_cronograma() TAMBIEN la mete dentro de select_tenencia/penalidad/compensatorio,
            // asi que sumar ambos contaba esa mora dos veces e inflaba el "Total a Pagar"
            // (p.ej. 346.70 en vez de 275.52). Para esa cuota se usa solo la cifra de
            // calculos_en_pagoacuenta (la misma que muestra la fila de la tabla) y de select_* se
            // conserva unicamente la mora de las OTRAS cuotas seleccionadas.
            if ((float) $total_adelantos > 0) {
                $sel_tenencia = 0; $sel_penalidad = 0; $sel_compensatorio = 0;
                foreach ($cronograma['cronograma'] as $vc) {
                    if ($vc['selected'] === 'selected' && $vc['numerocuota'] != $primera_cuota_pendiente) {
                        $sel_tenencia      += (float) $vc['tenencia'];
                        $sel_penalidad     += (float) $vc['penalidad'];
                        $sel_compensatorio += (float) $vc['compensatorio'];
                    }
                }
            } else {
                $sel_tenencia      = (float) $cronograma['select_tenencia'];
                $sel_penalidad     = (float) $cronograma['select_penalidad'];
                $sel_compensatorio = (float) $cronograma['select_compensatorio'];
            }

            $tenencia = (float) number_format($sel_tenencia, 2, '.', '');
            $penalidad = (float) number_format($sel_penalidad, 2, '.', '');
            $compensatorio = (float) number_format($sel_compensatorio, 2, '.', '');
            $total_tenencia_penalidad_mora = (float) number_format($tenencia+$penalidad+$compensatorio+$pagoacuenta_custo_comp_mora, 2, '.', '');
            $tenencia_penalidad_mora = (float) number_format($total_tenencia_penalidad_mora, 2, '.', '');

            $pagoacuenta_acuenta = (float) number_format($total_adelantos, 2, '.', '');

            $descuento_porcobrar = (float) number_format($total_cargo, 2, '.', '');

            $descuentocuotas = (float) number_format($credito_descuentocuotas?$credito_descuentocuotas->total:'0.00', 2, '.', '');
            // ====== Fin ======

            // ====== Calcular Pendientes ======
            $cuota_pendiente_desde_cronograma = (float) number_format($cronograma['cuota_pendiente'], 2, '.', '');
            $cuota_pendiente = $cuota_pendiente_desde_cronograma - $pagoacuenta_acuenta;
            // "Cumplido y Vencidos" se netea igual que "Pendientes" (mismo $pagoacuenta_acuenta),
            // para que ambos coincidan cuando todas las cuotas pendientes estan vencidas. Antes
            // select_cronograma neteaba "Vencidos" con credito_cronograma.acuenta, que arrastra
            // centimos residuales de pagos/extornos y desalineaba los dos montos por 1 centimo.
            $saldo_vencido = (float) number_format($cronograma['cuota_vencida'], 2, '.', '') - $pagoacuenta_acuenta;
            // ====== Fin ======
            
            // ====== Calcular Total a Pagar ======
            // $totalapagar = $monto_apagar != 0
            //     ? ($monto_apagar + $tenencia_penalidad_mora - $pagoacuenta_acuenta + $descuento_porcobrar - $descuentocuotas)
            //     : 0.00;

            $pagoacuenta_escalonado = (float) $total_adelantos > 0
                ? $this->_montoConPagoacuentaEscalonado($cronograma, $primera_cuota_pendiente, $calculos_en_pagoacuenta)
                : null;
            if ($pagoacuenta_escalonado !== null && $monto_apagar != 0) {
                // Misma cifra que "Ver pago a cuenta" (saldo + diferencia): la mora corre sobre el
                // capital que queda desde la fecha del pago, no sobre el capital original.
                $monto_apagar = $pagoacuenta_escalonado['monto'];
                $tenencia_penalidad_mora = (float) number_format($tenencia + $penalidad + $compensatorio + $pagoacuenta_escalonado['mora'], 2, '.', '');
            } else {
                $monto_apagar = $monto_apagar != 0
                    ? $monto_apagar - $saldo_total_adelantos
                    : $monto_apagar;
            }
            $totalapagar = $monto_apagar != 0
                ? ($monto_apagar + $tenencia_penalidad_mora /*- $pagoacuenta_acuenta*/ + $descuento_porcobrar - $descuentocuotas)
                : 0.00;
            // ====== Fin ======

            return array(
              'credito' => $credito,
              'tabla_cronorgrama' => $html,
              'opciones_datosprestamos' => $opciones_datosprestamos,
              'btn_congelarcredito' => $btn_congelarcredito,
              'select_ultimacuotacancelada' => $cronograma['select_ultimacuotacancelada'],
              'proximo_vencimiento' => $cronograma['proximo_vencimiento'],
              
              'numerodecuenta' => 'C'.str_pad($credito->cuenta, 8, "0", STR_PAD_LEFT),
              'clasificacion' => $clasificacion,
              'numero_cuota_cancelada' => $cronograma['numero_cuota_cancelada'],
              'numero_cuota_pendiente' => $cronograma['numero_cuota_pendiente'],
              'numero_cuota_vencida' => $cronograma['numero_cuota_vencida'],
              'cuota_pagada' => $cronograma['cuota_pagada'],
              'cuota_pendiente' => number_format($cuota_pendiente, 2, '.', ''),
              'saldo_vencido' => number_format($saldo_vencido, 2, '.', ''),
              'saldo_capital' => $cronograma['saldo_capital'],
              'numero_credito' => $numero_credito,
              'estadocuotas' => $credito->forma_pago_credito_nombre,
              'asesor' => $credito->asesor,
              'cobranza' => sistema_nombre_usuario_con_rol($credito->idusuariocobranza, [12]),
              'nombre_cobranza' => $credito->nombre_cobranza ?? '',
              //'numero_total' => $cronograma['numero_cuota_cancelada']+$cronograma['numero_cuota_pendiente']+$cronograma['numero_cuota_vencida'],
              //'saldo_total' => number_format($cronograma['cuota_pagada']+$cronograma['cuota_pendiente']+$cronograma['cuota_vencida'],2,'.',''),
              
              'cantidad_cuota' => $cronograma['select_numerocuota'],
              'monto_apagar' => $monto_apagar,
              'monto_totalapagar' => number_format($cronograma['select_pagar_totalcuota'],2,'.',''),
              'penalidad_pagar' => number_format($penalidad_pagar,2,'.',''),
              'tenencia_penalidad_mora' => number_format($tenencia_penalidad_mora,2,'.',''),
              'pagoacuenta_acuenta' => $total_adelantos,
              'pagoacuenta_capital' => $cronograma['select_amortizacion'],
              'pagoacuenta_interes' => $cronograma['select_interes'],
              'pagoacuenta_interescuotamora' => $cronograma['select_compensatorio'],
              
              'descuento_capital' => $cronograma['select_amortizacion'],
              'descuento_interes' => $cronograma['select_interes'],
              'descuento_comision' => $cronograma['select_comision'],
              'descuento_cargo' => $cronograma['select_cargo'],
              'descuento_tenencia' => $cronograma['select_tenencia'],
              'descuento_penalidad' => $cronograma['select_penalidad'],
              'descuento_moratoria' => $cronograma['select_compensatorio'],
              'descuento_total' => $descuento_total,
              'descuento_totaldescontado' => number_format($total_descuento_total,2,'.',''),
              'descuento_porcobrar' => number_format($total_cargo,2,'.',''),
              'totalapagar' => number_format($totalapagar,2,'.',''),
          );
        }

        elseif($id == 'show_descuento_pagoanticipado'){
            // El "saldo capital restante" de este resumen rapido (se recalcula en vivo al escribir
            // el monto, ANTES de abrir la previsualizacion completa) tiene que coincidir EXACTO con
            // el que muestra la previsualizacion real: una formula aparte (total-monto-descuento) no
            // reproduce el Caso 1 (puede terminar eliminando cuotas extra por el ahorro de interes)
            // ni el Caso 2. Se simula el mismo store() que corre la previsualizacion, revertido, y
            // se lee 'monto_saldo_nuevo' del resultado.
            $monto_saldo_nuevo = null;
            if ((float) $request->monto > 0 && in_array($request->modalidad, ['reduccion_plazo','reduccion_cuota'])) {
                $resultado = $this->_simularPagoAnticipado($idtienda, $request->idcredito, (float) $request->monto, $request->modalidad);
                if (($resultado['resultado'] ?? '') === 'CORRECTO') {
                    $monto_saldo_nuevo = $resultado['monto_saldo_nuevo'] ?? null;
                }
            }

            return [
                'descuento' => $this->_descuentoPagoAnticipado($idtienda, $request->idcredito, (float) $request->monto),
                'monto_saldo_nuevo' => $monto_saldo_nuevo,
            ];
        }

        elseif($id == 'show_credito'){
            $creditos = DB::table('credito')
                ->join('users as cliente', 'cliente.id', '=', 'credito.idcliente')
                ->where('credito.estado', 'DESEMBOLSADO')
                ->where('credito.idestadocredito', 1)
                ->where('credito.castigo_estado', '!=', 'CONFIRMADO')
                ->where(function ($q) use ($request) {
                    $q->where('cliente.identificacion', 'LIKE', '%' . $request->buscar . '%')
                    ->orWhere('cliente.nombrecompleto', 'LIKE', '%' . $request->buscar . '%');
                })
                ->select(
                    'cliente.id as idcliente',
                    'cliente.identificacion as identificacion',
                    'cliente.nombrecompleto as nombrecliente',
                    DB::raw('MIN(credito.fecha_desembolso) as fecha_desembolso')
                )
                ->groupBy(
                    'cliente.id',
                    'cliente.identificacion',
                    'cliente.nombrecompleto'
                )
                ->orderBy('fecha_desembolso', 'asc')
                ->get();

            $data = [];
            foreach ($creditos as $value) {
                $data[] = [
                    'id' => $value->idcliente,
                    'text' => $value->identificacion . ' - ' . $value->nombrecliente,
                ];
            }
            return $data;
        }
        elseif($id == 'show_credito_tienda'){
            $porAsesor = $request->boolean('por_asesor');
            $soloCastigados = $request->boolean('solo_castigados');

            $creditos = DB::table('credito')
                ->join('users as cliente', 'cliente.id', '=', 'credito.idcliente')
                ->where('credito.estado', 'DESEMBOLSADO')
                ->where('credito.idestadocredito', 1)
                // Castigados: solo el ejecutivo de cobranza asignado al credito.
                ->when($porAsesor, function ($query) use ($soloCastigados) {
                    $this->filtrarCarteraAsesor($query, $soloCastigados);
                })
                // agencia (sin por_asesor): solo la agencia actual, incluyendo castigados
                ->when(!$porAsesor, function ($query) use ($idtienda) {
                    $query->where('credito.idtienda', $idtienda);
                })
                // castigados: de la agencia actual; con por_asesor, de cualquier agencia
                ->when($soloCastigados, function ($query) {
                    $query->where('credito.castigo_estado', 'CONFIRMADO');
                }, function ($query) {
                    $query->where('credito.castigo_estado', '!=', 'CONFIRMADO');
                })
                ->where(function ($q) use ($request) {
                    $q->where('cliente.identificacion', 'LIKE', '%' . $request->buscar . '%')
                    ->orWhere('cliente.nombrecompleto', 'LIKE', '%' . $request->buscar . '%');
                })
                ->select(
                    'cliente.id as idcliente',
                    'cliente.identificacion as identificacion',
                    'cliente.nombrecompleto as nombrecliente',
                    DB::raw('MIN(credito.fecha_desembolso) as fecha_desembolso')
                )
                ->groupBy(
                    'cliente.id',
                    'cliente.identificacion',
                    'cliente.nombrecompleto'
                )
                ->orderBy('fecha_desembolso', 'asc')
                ->get();

            $data = [];
            foreach ($creditos as $value) {
                $data[] = [
                    'id' => $value->idcliente,
                    'text' => $value->identificacion . ' - ' . $value->nombrecliente,
                ];
            }
            return $data;
        }
        else if($id == 'showlistacreditos'){
          if ($mensaje = $this->mensajeCajaPendiente(user_permiso()->idtienda)) {
              return ['mensaje_caja_pendiente' => $mensaje];
          }
          $cliente = DB::table('users')->whereId($request->idcliente)->select('users.id','users.nombrecompleto','users.identificacion')->first();

          $s_listanegra = DB::table('s_listanegra')->where('idcliente',$request->idcliente)->first();
          $estado_listanegra = 1;
          $motivo_listanegra = '';
          if($s_listanegra){
              $estado_listanegra = 2;
              $motivo_listanegra = $s_listanegra->motivo;
          }

          $creditos = DB::table('credito')
                            ->join('forma_pago_credito','forma_pago_credito.id','credito.idforma_pago_credito')
                            ->join('users as cliente','cliente.id','credito.idcliente')
                            ->join('modalidad_credito','modalidad_credito.id','credito.idmodalidad_credito')
                            ->join('tipo_operacion_credito','tipo_operacion_credito.id','credito.idtipo_operacion_credito')
                            ->join('credito_prendatario','credito_prendatario.id','credito.idcredito_prendatario')
                            ->where('credito.estado','DESEMBOLSADO')
                            ->where('cliente.id',$request->idcliente)
                            ->where('credito.idestadocredito',1)
                            ->when($request->boolean('por_asesor'), function ($query) use ($request) {
                                $this->filtrarCarteraAsesor($query, $request->boolean('solo_castigados'));
                            })
                            ->when($request->boolean('solo_castigados'), function ($query) {
                                $query->where('credito.castigo_estado', 'CONFIRMADO');
                            }, function ($query) {
                                $query->where('credito.castigo_estado', '!=', 'CONFIRMADO');
                            })
                            ->select(
                                'credito.*',
                                'cliente.identificacion as identificacion',
                                'cliente.nombrecompleto as nombrecliente',
                            )
                            ->orderBy('credito.fecha_desembolso','asc')
                            ->get();
          $html = '';
          foreach($creditos as $value){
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
              $cuenta = str_pad($value->cuenta, 8, "0", STR_PAD_LEFT);
              $html .= "<tr data-valor-columna='{$value->id}' onclick='show_data(this)'>
                            <td style='text-align: right;width: 90px;'>S/ {$value->monto_solicitado}</td>
                            <td style='width: 20px;'>{$cp}</td>
                            <td>C{$cuenta}</td>
                        </tr>";
          }
          return array(
            'cliente' => $cliente,
            'html' => $html,
            'estado_listanegra' => $estado_listanegra,
            'motivo_listanegra' => $motivo_listanegra,
          );

        }
        else if($id == 'show_descuentodecuotas'){
          $total_cronograma = DB::table('credito_cronograma')
              ->where('credito_cronograma.idcredito',$request->idcredito)
              ->where('credito_cronograma.idestadocredito_cronograma',1)
              ->orderBy('credito_cronograma.numerocuota','asc')
              ->limit(1)
              ->first();
            
          $numerocuota = 0;
          if($total_cronograma!=''){
              $numerocuota = $total_cronograma->numerocuota;
          }
            
          /*$credito_cobranzacuota = DB::table('credito_cobranzacuota')
              ->join('credito_adelanto','credito_adelanto.idcredito_cobranzacuota','credito_cobranzacuota.id')
              ->where('credito_cobranzacuota.idcredito',$request->idcredito)
              ->where('credito_adelanto.idestadocredito_adelanto',1)
              ->select('credito_adelanto.*')
              ->orderBy('credito_cobranzacuota.codigo','desc')
              ->limit(1)
              ->first();
  
          $numerocuota = 0;
          if($credito_cobranzacuota!=''){
              $numerocuota = $credito_cobranzacuota->numerocuota;
          }*/
          
          $credito_adelantos = DB::table('credito_adelanto')
              ->where('credito_adelanto.numerocuota',$numerocuota)
              ->where('credito_adelanto.idcredito',$request->idcredito)
              ->whereIn('credito_adelanto.idestadocredito_adelanto',[1,2])
              ->orderBy('credito_adelanto.numerocuota','asc')
              ->get();
          
          $html = '<table class="table" id="table-detalle-descuentodecuotas">
              <thead>
              <tr>
                <th style="width:100px;">Fecha de Registro</th>
                <th style="width:5px;">N° Cuota</th>
                <th>Vencido</th>
                <th>Capital</th>
                <th>Interes</th>
                <th>Carg. x Cust. G./Ot.</th>
                <th>Ss. Recau.</th>
                <th>P. Cust.</th>
                <th>Int. Comp.</th>
                <th>Int. Morat.</th>
                <th>Total</th>
              </tr>
              </thead>
              <tbody>';
          
          $total_capital = 0;
          $total_interes = 0;
          $total_comision = 0;
          $total_cargo = 0;
          $total_tenencia = 0;
          $total_penalidad = 0;
          $total_compensatorio = 0;
          $total_total = 0;
          $i = 1;
          
          foreach($credito_adelantos as $value){
                $fecharegistro = date_format(date_create($value->fecharegistro),'d-m-Y h:i:s A');
              $html .= "<tr data-valor-columna='{$value->id}'>
                            <td style='text-align:center'>{$fecharegistro}</td>
                            <td style='text-align:center'>{$value->numerocuota}</td>
                            <td style='text-align:center'>{$value->atraso}</td>
                            <td style='text-align:right'>{$value->capital}</td>
                            <td style='text-align:right'>{$value->interes}</td>
                            <td style='text-align:right'>{$value->cargo}</td>
                            <td style='text-align:right'>{$value->comision}</td>
                            <td style='text-align:right'>{$value->tenencia}</td>
                            <td style='text-align:right'>{$value->penalidad}</td>
                            <td style='text-align:right'>{$value->compensatorio}</td>
                            <td style='text-align:right'>{$value->total}</td>
                        </tr>";
          
              $total_capital = $total_capital+$value->capital;
              $total_interes = $total_interes+$value->interes;
              $total_comision = $total_comision+$value->comision;
              $total_cargo = $total_cargo+$value->cargo;
              $total_tenencia = $total_tenencia+$value->tenencia;
              $total_penalidad = $total_penalidad+$value->penalidad;
              $total_compensatorio = $total_compensatorio+$value->compensatorio;
              $total_total = $total_total+$value->total;
              $i = $i+1;
          }
          $html .= '</tbody>
              <thead>
              <tr>
                <th style="text-align:right" colspan="3">TOTAL</th>
                <th style="text-align:right">'.number_format($total_capital, 2, '.', '').'</th>
                <th style="text-align:right">'.number_format($total_interes, 2, '.', '').'</th>
                <th style="text-align:right">'.number_format($total_cargo, 2, '.', '').'</th>
                <th style="text-align:right">'.number_format($total_comision, 2, '.', '').'</th>
                <th style="text-align:right">'.number_format($total_tenencia, 2, '.', '').'</th>
                <th style="text-align:right">'.number_format($total_penalidad, 2, '.', '').'</th>
                <th style="text-align:right">'.number_format($total_compensatorio, 2, '.', '').'</th>
                <th style="text-align:right">'.number_format($total_total, 2, '.', '').'</th>
              </tr>';

            $calculos_en_pagoacuenta = calculos_en_pagoacuenta(
                $idtienda,
                $request->idcredito,
                $request->numerocuota
            );

            // "SALDOS" = monto programado de la 1ra cuota pendiente - lo ya aplicado en pagos a
            // cuenta (credito_adelanto). Si NO hay ningun pago a cuenta ($credito_adelantos vacio),
            // ese "saldo" es toda la cuota y confunde: se muestra en 0.00, porque no hay un pago
            // parcial en curso del cual quede un remanente.
            $hay_pagoacuenta = count($credito_adelantos) > 0;

            // Capital de la fila "SALDOS".
            // El cronograma redondea cada cuota hacia ABAJO a 0.10 y acumula la diferencia en la
            // ultima cuota (ver FunctionsPrestamo::cronograma), asi que la suma de los conceptos de
            // una cuota no siempre es igual a su cuota_real: p.ej. en el credito C00000203 la cuota 1
            // vale 26.80 facturados pero sus conceptos suman 26.88 (25.00 capital + 1.68 interes +
            // 0.20 recaudo); esos 0.08 NO se cobran en esta cuota, se cobran en la ultima (28.35).
            // Ese redondeo no pertenece a ningun concepto en concreto, asi que se descuenta del
            // capital para que esta fila sea coherente con el "Monto a P." / "Total a Pagar" de la
            // pantalla de cobranza, que si parten de cuota_real ('saldo_cuota'). Antes se veia
            // 17.73 aqui y 17.65 alla.
            $saldo_capital_mostrar = 0;
            if ($hay_pagoacuenta) {
                $saldo_capital_mostrar = (float) number_format(
                    (float) $calculos_en_pagoacuenta['saldo_cuota']
                    - (float) $calculos_en_pagoacuenta['saldo_interes']
                    - (float) $calculos_en_pagoacuenta['saldo_cargo']
                    - (float) $calculos_en_pagoacuenta['saldo_recau'],
                    2, '.', ''
                );
            }

            // Fecha hasta la que se calcula el atraso (interes comp./morat./custodia): siempre "hoy",
            // igual que calculos_en_pagoacuenta*(): $fecha_hoy = Carbon::now()->format('Y-m-d').
            $fecha_calculo = Carbon::now()->format('d-m-Y');

            $credito_adelanto_saldo = DB::table('credito_adelanto_saldo')
                ->where('idcredito', $request->idcredito)
                ->orderByDesc('id')
                ->first();
            if ($credito_adelanto_saldo) {
                $calculo_diario_saldo_custodia = number_format((float) $total_tenencia - (float) $credito_adelanto_saldo?->custodia, 2, '.', '');
                $calculo_diario_saldo_compensatorio = number_format((float) $total_penalidad - (float) $credito_adelanto_saldo?->compensatorio, 2, '.', '');
                $calculo_diario_saldo_moratorio = number_format((float) $total_compensatorio - (float) $credito_adelanto_saldo?->moratorio, 2, '.', '');
            } else {
                $calculo_diario_saldo_custodia = $calculos_en_pagoacuenta['saldo_custodia'];
                $calculo_diario_saldo_compensatorio = $calculos_en_pagoacuenta['saldo_compensatorio'];
                $calculo_diario_saldo_moratorio = $calculos_en_pagoacuenta['saldo_moratorio'];
            }

            $html .= '<tr><td colspan="11"></td></tr>
                    <tr>
                        <th style="text-align:left">Fecha</th>
                        <th style="text-align:right" colspan="2">SALDOS</th>
                        <th style="text-align:right">'.($hay_pagoacuenta ? number_format($saldo_capital_mostrar, 2, '.', '') : '0.00').'</th>
                        <th style="text-align:right">'.($hay_pagoacuenta ? $calculos_en_pagoacuenta['saldo_interes'] : '0.00').'</th>
                        <th style="text-align:right">'.($hay_pagoacuenta ? $calculos_en_pagoacuenta['saldo_cargo'] : '0.00').'</th>
                        <th style="text-align:right">'.($hay_pagoacuenta ? $calculos_en_pagoacuenta['saldo_recau'] : '0.00').'</th>
                        <th style="text-align:right">'.($hay_pagoacuenta ? $calculo_diario_saldo_custodia : '0.00').'</th>
                        <th style="text-align:right">'.($hay_pagoacuenta ? $calculo_diario_saldo_compensatorio : '0.00').'</th>
                        <th style="text-align:right">'.($hay_pagoacuenta ? $calculo_diario_saldo_moratorio : '0.00').'</th>
                        <th style="text-align:right">'.($hay_pagoacuenta ? $calculos_en_pagoacuenta['saldo_cuota'] : '0.00').'</th>
                    </tr>
                    <tr>
                        <td style="text-align:left">'.$fecha_calculo.'</td>
                        <td colspan="6" style="text-align:right"></td>
                        <td style="text-align:right">'.$calculos_en_pagoacuenta['calculo_diario_saldo_custodia'].'</td>
                        <td style="text-align:right">'.$calculos_en_pagoacuenta['calculo_diario_saldo_compensatorio'].'</td>
                        <td style="text-align:right">'.$calculos_en_pagoacuenta['calculo_diario_saldo_moratorio'].'</td>
                        <td style="text-align:right"></td>
                    </tr>
                </thead>
              </table>';

          return array(
            'html' => $html
          );

        }
    }

    /**
     * Montos de la opcion "Total" (PAGO_TOTAL) de esta pantalla.
     *
     * Es show_cobranzacuota_cronograma() con numerocuota = 1000, que es EXACTAMENTE lo que corre
     * la tabla cuando el cajero elige el radio "Total" (ver pagototal() en
     * resources/views/.../cobranzacuota/tabla.blade.php). Devuelve el mismo array que consume esa
     * pantalla, del que aqui interesan:
     *
     *   - monto_apagar  -> "Monto a P."      (Capital + Interes + Cargo x Cust. G. + Ss. Recau.)
     *   - totalapagar   -> "TOTAL A PAGAR"   (lo anterior + P. Cust. + Int. Comp. + Int. Morat.
     *                                           + cargos por cobrar - descuentos)
     *
     * Se expone como metodo (y no se reimplementa la formula) porque otras pantallas necesitan el
     * mismo dato y tienen que salir de la MISMA fuente: la liquidacion de garantias por remate
     * muestra estos dos montos como "Saldo de D. Programada" y "Saldo de D. Total", y si se
     * calcularan aparte se desincronizarian de lo que el cajero ve al cobrar.
     */
    public function totales_pago_total($idtienda,$idcredito)
    {
        $request = new Request();
        $request->merge([
            'idcredito'     => $idcredito,
            'numerocuota'   => 1000,
            'tipo'          => 'pagototal',
            'acuenta'       => 0,
            'cobrar_cargo'  => 0,
        ]);

        return $this->show($request,$idtienda,'show_cobranzacuota_cronograma');
    }

    // Totales de referencia para el "Pago Anticipado - Cancelacion Total": el "total de deuda"
    // se calcula EXACTAMENTE igual que el "TOTAL A PAGAR" de la tabla principal de
    // cobranzacuota (mismo calculo que usa "Pago Total": todas las cuotas pendientes, sin el
    // descuento de pago anticipado), reutilizando show_cobranzacuota_cronograma() para que
    // nunca se desincronice de lo que el cajero ve ahi. El "saldo" (el minimo real que exige la
    // validacion del store() para Cancelacion Total) se calcula corriendo la MISMA cascada de
    // pagos real (select_cronograma con un monto grande para que alcance a cubrir todo) en vez
    // de una formula aparte: una formula aparte no tenia en cuenta, por ejemplo, que una cuota
    // ya tuviera un adelanto previo aplicado, y terminaba mostrando un saldo mas bajo del que
    // realmente hacia falta. El "descuento" es solo informativo: la diferencia entre ambos.
    private function _totalesCancelacionTotal($idtienda, $idcredito)
    {
        $total_deuda = (float) $this->totales_pago_total($idtienda,$idcredito)['totalapagar'];

        // El descuento de Pago Anticipado es, cuota por cuota, exactamente su interes+cargo+comision
        // cuando su fecha aun no vence (fecha > hoy) — asi lo aplica select_cronograma() de forma
        // autocontenida (ver bloque "Pago Anticipado" ahi mismo). Se calcula directo de credito_cronograma
        // en vez de reusar select_cronograma() con un pago_acuenta ficticio: ese pago_acuenta ficticio
        // se mezcla con los adelantos ya aplicados a la primera cuota pendiente (credito_adelanto) y
        // termina sumando ese adelanto DOS VECES (una en $total_deuda, que ya lo neteo, y otra en el
        // "saldo" resultante de la cascada), inflando el saldo mostrado por encima de lo que la
        // validacion real (store()) exige.
        $fecha_hoy = new \DateTime(Carbon::now()->format('Y-m-d'));
        $cuotasPendientes = DB::table('credito_cronograma')
            ->where('idcredito', $idcredito)
            ->whereIn('idestadocredito_cronograma', [1,3])
            ->get();

        $descuento = 0;
        foreach ($cuotasPendientes as $c) {
            $fechapago = new \DateTime($c->fechapago);
            if ($fechapago > $fecha_hoy) {
                $descuento += (float) $c->interes + (float) $c->cargo + (float) $c->comision;
            }
        }

        // El saldo se redondea al multiplo de S/.0.10 mas cercano (redondeo normal: .x5 hacia
        // arriba, p.ej. 52.55->52.60 y 52.54->52.50), para que sea un monto comodo de cobrar/pagar
        // en efectivo. La diferencia (nunca mas de 5 centimos, para cualquier lado) se condona:
        // store() fuerza el cierre de TODAS las cuotas pendientes cuando el monto ingresado
        // coincide con este saldo (ver bloque "cancelacion_total" en store()), sin importar que la
        // cascada real hubiese necesitado unos centimos mas (o menos) para cerrar la ultima cuota
        // por si sola. OJO: el "descuento" mostrado NO se recalcula a partir de este redondeo
        // (adrede) — es solo el descuento real por cuotas futuras (arriba); el redondeo de caja es
        // un concepto aparte, por eso Total ya no cuadra exacto con Descuento+Saldo en el desglose.
        $descuento = round($descuento, 2);
        $saldo_raw = round($total_deuda - $descuento, 2);
        $saldo = round($saldo_raw, 1);
        // Si casi no hay descuento (p.ej. ninguna cuota futura), redondear hacia arriba no debe
        // inventar un cobro por encima de lo que realmente se debe hoy.
        if ($saldo > $total_deuda) {
            $saldo = $total_deuda;
        }

        return [
            'total_deuda' => $total_deuda,
            'descuento' => $descuento,
            'saldo' => $saldo,
        ];
    }

    // Para los casos 1 (Reduccion de Plazo) y 2 (Reduccion de Cuota), a diferencia del caso 3
    // (Cancelacion Total, que siempre paga TODO y por lo tanto siempre alcanza el descuento
    // completo de todas las cuotas futuras), el abono puede ser parcial: el descuento real que se
    // aplicaria solo cubre las cuotas futuras hasta donde el abono realmente alcance en la cascada
    // de pagos (select_cronograma). Por eso se corre la cascada real con el monto abonado en vez
    // de sumar el descuento de TODAS las cuotas futuras como hace _totalesCancelacionTotal().
    private function _descuentoPagoAnticipado($idtienda, $idcredito, $montoAbonado)
    {
        if ($montoAbonado <= 0) {
            return 0.0;
        }

        $credito = DB::table('credito')
            ->join('credito_prendatario','credito_prendatario.id','credito.idcredito_prendatario')
            ->where('credito.id', $idcredito)
            ->select('credito.*','credito_prendatario.modalidad as modalidadproductocredito')
            ->first();

        $cronograma = select_cronograma(
            $idtienda, $idcredito, $credito->idforma_credito, $credito->modalidadproductocredito,
            0, 0,0,0,0,0,0,0,
            $montoAbonado,
            1, 'detalle_cobranza', false, true
        );

        $descuento = 0;
        foreach ($cronograma['cronograma'] as $v) {
            if (in_array($v['idestadocredito_cronograma'], [1,3])) {
                $descuento += (float) $v['descontar_interes'] + (float) $v['descontar_cargo'] + (float) $v['descontar_comision'];
            }
        }

        return round($descuento, 2);
    }

    // Corre store() para PAGO_ANTICIPADO dentro de una transaccion que SIEMPRE se revierte (nunca
    // persiste nada), para simular "que pasaria" con este monto/modalidad. La usan tanto el resumen
    // rapido (show_descuento_pagoanticipado, se recalcula en vivo al escribir el monto) como -en
    // linea, no via este helper, ver 'preview_pagoanticipado'- la previsualizacion completa: mismo
    // codigo real de store(), nunca una formula aparte que se pueda desincronizar.
    private function _simularPagoAnticipado($idtienda, $idcredito, $monto, $modalidad)
    {
        DB::beginTransaction();
        try {
            $simRequest = new Request();
            $simRequest->merge([
                'view' => 'registrar',
                'idcredito' => $idcredito,
                'numerocuota' => 0,
                'opcion_pago' => 'PAGO_ANTICIPADO',
                'cobrar_total_pagar' => $monto,
                'cobrar_total_recibido' => $monto,
                'cobrar_vuelto' => 0,
                'idformapago' => 1,
                'idbanco' => 0,
                'numerooperacion' => '',
                'idcredito_cargo_ids' => '[]',
                'idcredito_descuentocuota' => 0,
                'modalidad_pagoanticipado' => $modalidad,
                'entregargarantia' => '',
            ]);
            return json_decode($this->store($simRequest, $idtienda)->getContent(), true);
        } finally {
            DB::rollBack();
        }
    }

    // Un credito esta "vencido" cuando NINGUNA cuota pendiente tiene fecha futura (todas sus
    // cuotas pendientes ya vencieron o vencen HOY, dias vencidos >= 0). Mientras quede al menos
    // una cuota pendiente con fecha futura (dias vencidos negativo), los casos 1 (Reduccion de
    // Plazo) y 2 (Reduccion de Cuota) siguen permitidos, aunque otras cuotas anteriores ya esten
    // atrasadas: todavia hay algo futuro sobre lo cual reprogramar fechas o recalcular montos.
    // Solo cuando ya no queda ninguna cuota futura se bloquean esos dos casos y solo se permite
    // el caso 3 (Cancelacion Total).
    // Total de la 1ra cuota pendiente cuando ya tiene pago(s) a cuenta, con el mismo criterio que la
    // fila "Ver pago a cuenta" (calculos_en_pagoacuenta): saldo por cobrar (capital + interes + cargo +
    // recaudo) mas la mora que corre desde la fecha del pago sobre el capital que queda
    // (calculo_diario_*). La mora ya cobrada no vuelve a pedirse. Las demas cuotas seleccionadas
    // conservan su monto normal ('monto' = solo la parte sin mora; su mora la suma el llamador).
    // Devuelve null si la 1ra cuota pendiente no esta dentro de la seleccion.
    private function _montoConPagoacuentaEscalonado($cronograma, $primera_cuota_pendiente, $calculos)
    {
        $cuota_primera = null;
        foreach ($cronograma['cronograma'] as $vc) {
            if ($vc['numerocuota'] == $primera_cuota_pendiente) {
                if ($vc['selected'] !== 'selected') {
                    return null;
                }
                $cuota_primera = (float) $vc['cuota'];
                break;
            }
        }
        if ($cuota_primera === null) {
            return null;
        }

        $otras_cuotas = (float) $cronograma['select_cuota'] - $cuota_primera;
        // Desde cuota_real (no la suma de componentes), igual que "Pendientes" y el resto de cuotas:
        // la ultima cuota ya absorbe el redondeo del cronograma y no debe cobrarse dos veces.
        $saldo_primera = (float) $calculos['saldo_cuota'];
        $mora_primera = (float) $calculos['calculo_diario_saldo_custodia']
            + (float) $calculos['calculo_diario_saldo_compensatorio']
            + (float) $calculos['calculo_diario_saldo_moratorio'];

        return [
            'monto' => (float) number_format($otras_cuotas + $saldo_primera, 2, '.', ''),
            'mora'  => (float) number_format($mora_primera, 2, '.', ''),
        ];
    }

    private function _creditoVencido($idcredito)
    {
        $fecha_hoy = Carbon::now()->format('Y-m-d');
        $tieneCuotaFutura = DB::table('credito_cronograma')
            ->where('idcredito', $idcredito)
            ->whereIn('idestadocredito_cronograma', [1,3])
            ->whereDate('fechapago', '>', $fecha_hoy)
            ->exists();
        return !$tieneCuotaFutura;
    }

    public function edit(Request $request, $idtienda, $id)
    {
      
        $tienda = DB::table('tienda')->whereId($idtienda)->first();
        $credito = DB::table('credito')
                ->join('credito_prendatario','credito_prendatario.id','credito.idcredito_prendatario')
                ->where('credito.id',$id)
                ->select(
                    'credito.*',
                    'credito_prendatario.modalidad as modalidadproductocredito',
                    'credito_prendatario.nombre as nombreproductocredito',
                )
                ->first();
        
        if($request->input('view') == 'autorizar_pagoanticipado') {
            $usuarios = DB::table('users')
                ->join('users_permiso','users_permiso.idusers','users.id')
                ->join('permiso','permiso.id','users_permiso.idpermiso')
                ->whereIn('users_permiso.idpermiso',[1,2])
                ->where('users_permiso.idtienda',$idtienda)
                ->select('users.*','permiso.nombre as nombrepermiso')
                ->get();

            return view(sistema_view().'/cobranzacuota/autorizar_pagoanticipado',[
                'tienda' => $tienda,
                'credito' => $credito,
                'usuarios' => $usuarios,
                'numerocuota' => $request->numerocuota,
                'idcredito_cargo_ids' => $request->idcredito_cargo_ids,
            ]);
        }
        elseif($request->input('view') == 'cobrar') {

            $bancos = DB::table('banco')->where('estado','ACTIVO')->where('idtienda',$idtienda)->get();
            
            // Si llega selección desde "CTA X COBRAR", solo considerar esos cargos
            $cargoIds = $request->input('idcredito_cargo_ids', null);
            if (is_string($cargoIds)) {
                $cargoIds = array_values(array_filter(array_map('trim', explode(',', $cargoIds))));
            } elseif (is_numeric($cargoIds)) {
                $cargoIds = [(int) $cargoIds];
            } elseif (!is_array($cargoIds) && $cargoIds !== null) {
                $cargoIds = [];
            }
            if (is_array($cargoIds)) {
                $cargoIds = array_values(array_filter(array_map('intval', $cargoIds)));
            }

            $credito_cargos_q = DB::table('credito_cargo')
              ->where('credito_cargo.idestadocredito_cargo', 1)
              ->where('credito_cargo.idcredito', $id);

            if (is_array($cargoIds)) {
                // si el usuario abrió el modal con la selección (incluso vacía),
                // se respeta exactamente esa selección
                if (count($cargoIds) > 0) {
                    $credito_cargos_q->whereIn('credito_cargo.id', $cargoIds);
                } else {
                    $credito_cargos_q->whereRaw('1=0');
                }
            }

            $credito_cargos = $credito_cargos_q->get();

            // Compatibilidad: se mantiene el primer ID en `idcredito_cargo`
            $idcredito_cargo = 0;
            $idcredito_cargo_ids = [];
            $total_cargo = 0;
            if ($credito_cargos && $credito_cargos->count() > 0) {
                $idcredito_cargo = (int) $credito_cargos->first()->id;
                $idcredito_cargo_ids = $credito_cargos->pluck('id')->map(fn ($v) => (int) $v)->values()->all();
                $total_cargo = (float) $credito_cargos->sum('importe');
            } else {
                $total_cargo = DB::table('credito_cargo')
                    ->where('credito_cargo.idestadocredito_cargo', 1)
                    ->where('credito_cargo.idcredito', $id)
                    ->sum('importe');
            }

            if ($request->opcion_pago == 'PAGO_TOTAL') {
                $total_cargo = DB::table('credito_cargo')
                    ->where('credito_cargo.idestadocredito_cargo', 1)
                    ->where('credito_cargo.idcredito', $id)
                    ->sum('importe');
            }

            // descuento cuota
            $credito_descuentocuotas = DB::table('credito_descuentocuota')
                  ->where('credito_descuentocuota.idcredito',$id)
                  ->where('credito_descuentocuota.idestadocredito_descuentocuota',1)
                  ->first();
            $idcredito_descuentocuota = 0; 
            $total_descuento_capital = 0; 
            $total_descuento_interes = 0; 
            $total_descuento_comision = 0; 
            $total_descuento_cargo = 0;  
            $total_descuento_penalidad = 0; 
            $total_descuento_tenencia = 0; 
            $total_descuento_compensatorio = 0; 
            $total_descuento_total = 0; 
            if($credito_descuentocuotas){
                if($request->numerocuota>=$credito_descuentocuotas->numerocuota_fin){
                    $idcredito_descuentocuota = $credito_descuentocuotas->id;
                    $total_descuento_capital = $credito_descuentocuotas->capital;
                    $total_descuento_interes = $credito_descuentocuotas->interes;
                    $total_descuento_comision = $credito_descuentocuotas->comision;
                    $total_descuento_cargo = $credito_descuentocuotas->cargo;
                    $total_descuento_penalidad = $credito_descuentocuotas->penalidad;
                    $total_descuento_tenencia = $credito_descuentocuotas->tenencia;
                    $total_descuento_compensatorio = $credito_descuentocuotas->compensatorio;
                    $total_descuento_total = $credito_descuentocuotas->total;
                }
            }
                
            $cronograma = select_cronograma(
                $idtienda,
                $id,
                $credito->idforma_credito,
                $credito->modalidadproductocredito,
                $request->numerocuota,
                $total_descuento_capital,
                $total_descuento_interes,
                $total_descuento_comision,
                $total_descuento_cargo,
                $total_descuento_penalidad,
                $total_descuento_tenencia,
                $total_descuento_compensatorio,
                0,
                1,
                'detalle_cobranza'
            );
          
            $primera_cuota_pendiente = 0;
            foreach($cronograma['cronograma'] as $value){

                if($value['idestadocredito_cronograma']==1 && $primera_cuota_pendiente==0){
                    $primera_cuota_pendiente = $value['numerocuota'];
                }

            }

            $creditorefinanciado = DB::table('credito')
                ->where('idcredito_refinanciado',$credito->id)
                ->first();

            // ====== Variables ======
            $total_adelantos = DB::table('credito_adelanto')
                ->where('credito_adelanto.numerocuota',$primera_cuota_pendiente)
                ->where('credito_adelanto.idcredito',$credito->id)
                ->whereIn('credito_adelanto.idestadocredito_adelanto',[1,2])
                ->sum('credito_adelanto.total');

            // Igual que show_cobranzacuota_cronograma (tabla principal): el pago a cuenta primero
            // cubre la mora (compensatorio, penalidad, tenencia) y solo el resto se descuenta de la
            // cuota. Antes se restaba el total (incluida la mora ya pagada) de la cuota completa, lo
            // que dejaba el "Total a Pagar" de Cobrar por debajo del de la tabla (135.60 vs 214.66).
            $saldo_total_adelantos = (float) $total_adelantos;
            foreach (['select_compensatorio', 'select_penalidad', 'select_tenencia'] as $campo_mora) {
                if ($saldo_total_adelantos >= $cronograma[$campo_mora]) {
                    $saldo_total_adelantos -= $cronograma[$campo_mora];
                    $cronograma[$campo_mora] = 0;
                } else {
                    $cronograma[$campo_mora] -= $saldo_total_adelantos;
                    $saldo_total_adelantos = 0;
                }
            }

            $calculos_en_pagoacuenta = calculos_en_pagoacuenta(
                $idtienda,
                $credito->id,
                $request->numerocuota
            );
            $pagoacuenta_custo_comp_mora = (float) $calculos_en_pagoacuenta['pagoacuenta_custo_comp_mora'];

            $monto_apagar = (float) number_format($cronograma['select_cuota'], 2, '.', '');

            // Anti doble-conteo de la mora de la 1ra cuota pendiente (ver misma nota en
            // show_cobranzacuota_cronograma): si esa cuota ya tiene un pago a cuenta previo, su mora
            // viene en $pagoacuenta_custo_comp_mora; de select_* solo se conserva la mora de las
            // OTRAS cuotas seleccionadas para no contarla dos veces.
            if ((float) $total_adelantos > 0) {
                $sel_tenencia = 0; $sel_penalidad = 0; $sel_compensatorio = 0;
                foreach ($cronograma['cronograma'] as $vc) {
                    if ($vc['selected'] === 'selected' && $vc['numerocuota'] != $primera_cuota_pendiente) {
                        $sel_tenencia      += (float) $vc['tenencia'];
                        $sel_penalidad     += (float) $vc['penalidad'];
                        $sel_compensatorio += (float) $vc['compensatorio'];
                    }
                }
            } else {
                $sel_tenencia      = (float) $cronograma['select_tenencia'];
                $sel_penalidad     = (float) $cronograma['select_penalidad'];
                $sel_compensatorio = (float) $cronograma['select_compensatorio'];
            }

            $tenencia = (float) number_format($sel_tenencia, 2, '.', '');
            $penalidad = (float) number_format($sel_penalidad, 2, '.', '');
            $compensatorio = (float) number_format($sel_compensatorio, 2, '.', '');
            $total_tenencia_penalidad_mora = (float) number_format($tenencia+$penalidad+$compensatorio+$pagoacuenta_custo_comp_mora, 2, '.', '');
            $tenencia_penalidad_mora = (float) number_format($total_tenencia_penalidad_mora, 2, '.', '');

            $pagoacuenta_acuenta = (float) number_format($total_adelantos, 2, '.', '');

            $descuento_porcobrar = (float) number_format($total_cargo, 2, '.', '');

            $descuentocuotas = (float) number_format($credito_descuentocuotas?$credito_descuentocuotas->total:'0.00', 2, '.', '');
            // ====== Fin ======
            
            // ====== Calcular Total a Pagar ======
            $pagoacuenta_escalonado = (float) $total_adelantos > 0
                ? $this->_montoConPagoacuentaEscalonado($cronograma, $primera_cuota_pendiente, $calculos_en_pagoacuenta)
                : null;
            if ($pagoacuenta_escalonado !== null && $monto_apagar != 0) {
                // Igual que la tabla principal y "Ver pago a cuenta" (ver _montoConPagoacuentaEscalonado)
                $totalapagar = $pagoacuenta_escalonado['monto']
                    + (float) number_format($tenencia + $penalidad + $compensatorio + $pagoacuenta_escalonado['mora'], 2, '.', '')
                    + $descuento_porcobrar - $descuentocuotas;
            } else {
                $totalapagar = $monto_apagar != 0
                    ? (($monto_apagar - $saldo_total_adelantos) + $tenencia_penalidad_mora + $descuento_porcobrar - $descuentocuotas)
                    : 0.00;
            }
            // ====== Fin ======

            // anterior => number_format($cronograma['select_pagar_totalcuota']-$total_adelantos,2,'.','')
            $monto_cuotaapagar = $totalapagar;
            // anterior => number_format($cronograma['select_pagar_totalcuota']+$total_cargo,2,'.','')
            $monto_totalapagar = $totalapagar;

            // Para el select de "Pago Anticipado - Cancelacion Total": cuanto haria falta pagar
            // HOY (total de deuda, igual al "TOTAL A PAGAR" de la tabla principal, menos el
            // descuento de pago anticipado), para que el cajero sepa el monto sin tener que
            // abrir la previsualizacion primero.
            $total_cancelacion_sin_descuento = 0;
            $total_cancelacion_descuento = 0;
            $total_cancelacion_saldo = 0;
            $credito_vencido = false;
            if($request->opcion_pago=='PAGO_ANTICIPADO'){
                $totalesCancelacion = $this->_totalesCancelacionTotal($idtienda, $credito->id);
                $total_cancelacion_sin_descuento = $totalesCancelacion['total_deuda'];
                $total_cancelacion_descuento = $totalesCancelacion['descuento'];
                $total_cancelacion_saldo = $totalesCancelacion['saldo'];
                $credito_vencido = $this->_creditoVencido($credito->id);
            }

            return view(sistema_view().'/cobranzacuota/cobrar',[
                'tienda' => $tienda,
                'credito' => $credito,
                'creditorefinanciado' => $creditorefinanciado,
                'bancos' => $bancos,
                'select_numerocuota_fin' => $cronograma['select_numerocuota_fin'],
                'monto_cargo' => number_format($total_cargo,2,'.',''),
                'total_acuenta' => $total_adelantos,
                'monto_cuotaapagar' => number_format($monto_cuotaapagar, 2, '.', ''),
                'monto_totalapagar' => number_format($monto_totalapagar, 2, '.', ''),
                'total_cargo' => $total_cargo,
                'numerocuota' => $request->numerocuota,
                'idcredito_cargo' => $idcredito_cargo,
                'idcredito_cargo_ids' => $idcredito_cargo_ids,
                'idcredito_descuentocuota' => $idcredito_descuentocuota,
                'opcion_pago' => $request->opcion_pago,
                'total_cancelacion_sin_descuento' => $total_cancelacion_sin_descuento,
                'total_cancelacion_descuento' => $total_cancelacion_descuento,
                'total_cancelacion_saldo' => $total_cancelacion_saldo,
                'credito_vencido' => $credito_vencido,
                // Live (select_cronograma), no el campo cacheado credito.total_pendientepago:
                // ese cache puede quedar en 0.00 (p.ej. credito recien creado sin pagos aun).
                'saldo_total_pendiente' => $cronograma['cuota_pendiente'],
            ]);
        }
        elseif($request->input('view') == 'preview_pagoanticipado') {
            // Previsualizacion del "Pago Anticipado": ejecuta exactamente el mismo codigo que
            // store() correria para la modalidad elegida (reduccion_plazo / reduccion_cuota /
            // cancelacion_total), pero dentro de una transaccion que SIEMPRE se revierte al
            // final -no se persiste nada-. Se reutiliza store() en vez de reimplementar el
            // calculo aca, para que la previsualizacion nunca se desincronice de lo que
            // realmente pasa al cobrar.
            $monto = (float) ($request->monto ?? 0);
            $modalidad = $request->modalidad;
            if ($monto <= 0) {
                return view(sistema_view().'/cobranzacuota/preview_pagoanticipado', [
                    'error' => 'Ingrese un monto mayor a 0.00 para previsualizar.',
                    'modalidad' => $modalidad,
                ]);
            }

            DB::beginTransaction();
            try {
                // Claveado por "id" (no "numerocuota"): en Reduccion de Plazo las cuotas que
                // sobreviven se RENUMERAN para quedar consecutivas tras eliminar las que ya
                // cubrio el abono, asi que "numerocuota" deja de ser una clave estable para
                // comparar el antes/despues de la misma fila.
                $estados_antes = DB::table('credito_cronograma')
                    ->where('idcredito', $id)
                    ->pluck('idestadocredito_cronograma', 'id');

                $fechas_antes = DB::table('credito_cronograma')
                    ->where('idcredito', $id)
                    ->pluck('fechapago', 'id');

                $montos_antes = DB::table('credito_cronograma')
                    ->where('idcredito', $id)
                    ->get()
                    ->keyBy('id');

                // Se calcula ANTES de simular el pago: para Cancelacion Total, despues de
                // simular ya no quedarian cuotas pendientes que consultar.
                $total_sin_descuento = 0;
                $total_descuento = 0;
                if ($modalidad == 'cancelacion_total') {
                    $totalesCancelacion = $this->_totalesCancelacionTotal($idtienda, $id);
                    $total_sin_descuento = $totalesCancelacion['total_deuda'];
                    $total_descuento = $totalesCancelacion['descuento'];
                }

                $simRequest = new Request();
                $simRequest->merge([
                    'view' => 'registrar',
                    'idcredito' => $id,
                    'numerocuota' => 0,
                    'opcion_pago' => 'PAGO_ANTICIPADO',
                    'cobrar_total_pagar' => $monto,
                    'cobrar_total_recibido' => $monto,
                    'cobrar_vuelto' => 0,
                    'idformapago' => 1,
                    'idbanco' => 0,
                    'numerooperacion' => '',
                    'idcredito_cargo_ids' => '[]',
                    'idcredito_descuentocuota' => 0,
                    'modalidad_pagoanticipado' => $request->modalidad,
                    'entregargarantia' => '',
                ]);

                $resultado = json_decode($this->store($simRequest, $idtienda)->getContent(), true);

                if (($resultado['resultado'] ?? '') !== 'CORRECTO') {
                    return view(sistema_view().'/cobranzacuota/preview_pagoanticipado', [
                        'error' => $resultado['mensaje'] ?? 'No se pudo calcular la previsualización.',
                        'modalidad' => $modalidad,
                    ]);
                }

                $cuotas = DB::table('credito_cronograma')
                    ->where('idcredito', $id)
                    ->orderBy('numerocuota')
                    ->get();

                $credito_despues = DB::table('credito')->where('id', $id)->first();

                return view(sistema_view().'/cobranzacuota/preview_pagoanticipado', [
                    'resultado' => $resultado,
                    'cuotas' => $cuotas,
                    'estados_antes' => $estados_antes,
                    'fechas_antes' => $fechas_antes,
                    'montos_antes' => $montos_antes,
                    'credito_despues' => $credito_despues,
                    'monto' => $monto,
                    'modalidad' => $modalidad,
                    'total_sin_descuento' => $total_sin_descuento,
                    'total_descuento' => $total_descuento,
                ]);
            } finally {
                DB::rollBack();
            }
        }
        elseif($request->input('view') == 'vistapreliminar'){
                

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
        
        return view(sistema_view().'/cobranzacuota/vistapreliminar',[
          'tienda' => $tienda,
          'credito' => $credito,
          'usuario' => $usuario,
          'nivel_aprobacion' => $nivel_aprobacion,
          'credito_aprobacion' => $credito_aprobacion,
          'estado' => $request->input('tipo'),
              'garantias' => $garantias,
        ]);
      }
        elseif($request->input('view') == 'opcion') {
            // URL firmada no expira, sin IDs expuestos
            $url_firmada = URL::signedRoute(
                'voucher.publico',
                ['idcobranzacuota' => $request->idcobranzacuota]
            );
            return view(sistema_view().'/cobranzacuota/opcion',[
                'tienda' => $tienda,
                'credito' => $credito,
                'idcobranzacuota' => $request->idcobranzacuota,
                'idestadocredito' => $request->idestadocredito,
                'entregargarantia'   => $request->entregargarantia,
                'url_voucher' => $url_firmada,
            ]);
        }
        elseif($request->input('view') == 'congelarcredito') {
         
            
            $usuarios = DB::table('users')
                ->join('users_permiso','users_permiso.idusers','users.id')
                ->join('permiso','permiso.id','users_permiso.idpermiso')
                ->whereIn('users_permiso.idpermiso',[1,2])
                ->where('users_permiso.idtienda',$idtienda)
                ->select('users.*','permiso.nombre as nombrepermiso')
                ->get();
          
            return view(sistema_view().'/cobranzacuota/congelarcredito',[
              'tienda' => $tienda,
              'credito' => $credito,
                'usuarios' => $usuarios,
            ]);
        }
        elseif($request->input('view') == 'pdf_pago'){
          
            $credito_cobranzacuota = DB::table('credito_cobranzacuota')
              ->join('credito','credito.id','credito_cobranzacuota.idcredito')
              ->join('users as cliente','cliente.id','credito.idcliente')
              ->where('credito_cobranzacuota.id',$request->idcobranzacuota)
              ->select(
                  'credito_cobranzacuota.*',
                  'cliente.nombrecompleto as nombrecliente',
                  'credito.idcliente as idcliente',
                  'credito.cuenta as creditocuenta',
              )
              ->first();
              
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
            
            $cajero = DB::table('users')->where('users.id',$credito_cobranzacuota->idcajero)->first();
           
            /*$total_cronogramaultimo = DB::table('credito_cronograma')
                ->where('credito_cronograma.idcredito',$credito_cobranzacuota->idcredito)
                ->where('credito_cronograma.idestadocredito_cronograma',1)
                ->orderBy('credito_cronograma.numerocuota','asc')
                ->limit(1)
                ->first();
               
            $numerocuota_ultimo = 0;
            if($total_cronogramaultimo!=''){
                $numerocuota_ultimo = $total_cronogramaultimo->numerocuota;
            }*/
          
            
            $count_creditopendiente = DB::table('credito_garantia')
                  ->where('credito_garantia.idcredito',$credito_cobranzacuota->idcredito)
                  ->where('credito_garantia.idestadoentrega',1)
                  ->count();
          
            $count_credito_cronograma = DB::table('credito_cronograma')
                ->where('credito_cronograma.idcredito',$credito_cobranzacuota->idcredito)
                ->whereIn('credito_cronograma.idestadocredito_cronograma',[1,3])
                ->count();

            $datos = [
                'tienda' => $tienda,
                'creditocuenta' => $credito_cobranzacuota->cuenta,
                'usuario' => $usuario,
                'cajero' => $cajero,
                'credito' => $credito,
                'banco' => $credito_cobranzacuota->banco,
                'bancocuenta' => $credito_cobranzacuota->cuenta,
                'numerooperacion' => $credito_cobranzacuota->numerooperacion,
                'idformapago' => $credito_cobranzacuota->idformapago,
                'pago_cuota' => $credito_cobranzacuota->pago_cuota,
                'pago_diasatraso' => $credito_cobranzacuota->pago_diasatraso,
                'total_pendientepago' => $credito_cobranzacuota->total_pendientepago,
                'credito_cobranzacuota' => $credito_cobranzacuota,
                'count_creditopendiente'   => $count_creditopendiente,
                'count_credito_cronograma' => $count_credito_cronograma,
            ];

            $pdf = PDF::loadView(
                sistema_view().'/cobranzacuota/pdf_pago',
                $datos
            );
            $pdf->setPaper('A4');
            return $pdf->stream('VOUCHER_PAGO.pdf');
        }
        elseif($request->input('view') == 'pdf_garantia' ){
            
            $credito_cobranzacuota = DB::table('credito_cobranzacuota')
              ->join('credito','credito.id','credito_cobranzacuota.idcredito')
              ->where('credito_cobranzacuota.id', $request->idcobranzacuota)
              ->select(
                  'credito_cobranzacuota.*',
                  'credito.cuenta as creditocuenta',
              )
              ->first();
              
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
            $cajero = DB::table('users')->where('users.id',$credito_cobranzacuota->idcajero)->first();
              
          
            $garantias = DB::table('credito_garantia')
              ->leftJoin('garantias','garantias.id','credito_garantia.idgarantias')
              ->where('idcredito', $credito->id)
              ->where('credito_garantia.tipo', 'CLIENTE')
              ->select(
                'garantias.*'
              )
              ->get();

            $datos = [
                'tienda' => $tienda,
                'creditocuenta' => $credito_cobranzacuota->creditocuenta,
                'usuario' => $usuario,
                'cajero' => $cajero,
                'banco' => $credito_cobranzacuota->banco,
                'bancocuenta' => $credito_cobranzacuota->cuenta,
                'operacion' => $credito_cobranzacuota->numerooperacion,
                'idformapago' => $credito_cobranzacuota->idformapago,
                'credito_cobranzacuota' => $credito_cobranzacuota,
                'garantias' => $garantias,
                'num' => $request->num,
            ];

            $pdf = PDF::loadView(
                sistema_view().'/cobranzacuota/pdf_garantia',
                $datos
            );
            $pdf->setPaper('A4');
            return $pdf->stream('VOUCHER_PAGO.pdf');
        }
        elseif($request->input('view') == 'ver_descuentos') {
            return view(sistema_view().'/cobranzacuota/ver_descuentos',[
              'tienda' => $tienda,
              'credito' => $credito,
            ]);
        }
        elseif($request->input('view') == 'ver_cuentasporcobrar') {
            $opcion_pago = $request->input('opcion_pago');
            return view(sistema_view().'/cobranzacuota/ver_cuentasporcobrar',[
              'tienda' => $tienda,
              'credito' => $credito,
              'opcion_pago' => $opcion_pago,
            ]);
        }
        elseif($request->input('view') == 'ver_pagoacuenta') {
            return view(sistema_view().'/cobranzacuota/ver_pagoacuenta',[
              'tienda' => $tienda,
              'credito' => $credito,
              'numerocuota' => $request->numerocuota
            ]);
        }
        elseif($request->input('view') == 'compartir_opcion') {
            return view(sistema_view().'/cobranzacuota/compartir_opcion', [
                'tienda' => $tienda,
                'credito' => $credito,
                'idcobranzacuota' => $request->idcobranzacuota,
            ]);
        }
        elseif($request->input('view') == 'compartir') {
            // URL firmada no expira, sin IDs expuestos
            $url_firmada = URL::signedRoute(
                'voucher.publico',
                ['idcobranzacuota' => $request->idcobranzacuota]
            );

            $cliente = DB::table('s_users_prestamo')->where('id_s_users', $credito->idcliente)->first();
            $correo_cliente = $cliente ? $cliente->correo_electronico : null;
            $telefonos = json_decode($cliente->telefono_cliente, true);
            $whatsapp_cliente = $telefonos[0]['valor'] ?? null;

            return view(sistema_view().'/cobranzacuota/compartir',[
                'tienda' => $tienda,
                'correo_cliente' => $correo_cliente,
                'whatsapp_cliente' => $whatsapp_cliente,
                'tipo_compartir' => $request->tipo_compartir,
                'url_voucher' => $url_firmada,
            ]);
        }
    }

    public function update(Request $request, $idtienda, $id)
    {
        if($request->input('view') == 'autorizar_pagoanticipado'){
            $rules = [
                'idresponsable' => 'required',
                'responsableclave' => 'required',
            ];
            $messages = [
                'idresponsable.required' => 'El "Responsable" es Obligatorio.',
                'responsableclave.required' => 'La "Contraseña" es Obligatorio.',
            ];
            $this->validate($request,$rules,$messages);

            $usuario = DB::table('users')
                ->where('users.id',$request->idresponsable)
                ->where('users.clave',$request->responsableclave)
                ->first();

            if(!$usuario){
                return response()->json([
                    'resultado' => 'ERROR',
                    'mensaje'   => 'El usuario y/o la contraseña es incorrecta!!.'
                ]);
            }

            return response()->json([
                'resultado' => 'CORRECTO',
                'mensaje'   => 'Autorización correcta.',
            ]);
        }
    }

    public function destroy(Request $request, $idtienda, $id)
    {
    }

    // Método público para servir el PDF sin auth
    public function voucher_publico(Request $request)
    {
        if(! $request->hasValidSignature()) { abort(403); }

        $credito_cobranzacuota = DB::table('credito_cobranzacuota')
            ->join('credito','credito.id','credito_cobranzacuota.idcredito')
            ->join('users as cliente','cliente.id','credito.idcliente')
            ->where('credito_cobranzacuota.id',$request->idcobranzacuota)
            ->select(
                'credito_cobranzacuota.*',
                'cliente.nombrecompleto as nombrecliente',
                'credito.idcliente as idcliente',
                'credito.cuenta as creditocuenta',
            )
            ->first();

        if(! $credito_cobranzacuota) abort(404);

        $tienda  = DB::table('tienda')->whereId($credito_cobranzacuota->idtienda)->first();
        $credito = DB::table('credito')
            ->join('credito_prendatario','credito_prendatario.id','credito.idcredito_prendatario')
            ->where('credito.id',$credito_cobranzacuota->idcredito)
            ->select(
                'credito.*',
                'credito_prendatario.modalidad as modalidadproductocredito',
                'credito_prendatario.nombre as nombreproductocredito',
            )
            ->first();
            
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
        
        $cajero = DB::table('users')->where('users.id',$credito_cobranzacuota->idcajero)->first();
        
        $count_creditopendiente = DB::table('credito_garantia')
                ->where('credito_garantia.idcredito',$credito_cobranzacuota->idcredito)
                ->where('credito_garantia.idestadoentrega',1)
                ->count();
        
        $count_credito_cronograma = DB::table('credito_cronograma')
            ->where('credito_cronograma.idcredito',$credito_cobranzacuota->idcredito)
            ->whereIn('credito_cronograma.idestadocredito_cronograma',[1,3])
            ->count();

        $datos = [
            'tienda' => $tienda,
            'creditocuenta' => $credito_cobranzacuota->cuenta,
            'usuario' => $usuario,
            'cajero' => $cajero,
            'credito' => $credito,
            'banco' => $credito_cobranzacuota->banco,
            'bancocuenta' => $credito_cobranzacuota->cuenta,
            'numerooperacion' => $credito_cobranzacuota->numerooperacion,
            'idformapago' => $credito_cobranzacuota->idformapago,
            'pago_cuota' => $credito_cobranzacuota->pago_cuota,
            'pago_diasatraso' => $credito_cobranzacuota->pago_diasatraso,
            'total_pendientepago' => $credito_cobranzacuota->total_pendientepago,
            'credito_cobranzacuota' => $credito_cobranzacuota,
            'count_creditopendiente'   => $count_creditopendiente,
            'count_credito_cronograma' => $count_credito_cronograma,
        ];

        $pdf = PDF::loadView(sistema_view($credito_cobranzacuota->idtienda).'/cobranzacuota/pdf_pago', $datos);
        $pdf->setPaper('A4');
        return $pdf->stream('VOUCHER_PAGO.pdf');
    }
}
