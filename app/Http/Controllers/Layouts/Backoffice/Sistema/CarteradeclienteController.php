<?php

namespace App\Http\Controllers\Layouts\Backoffice\Sistema;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use DB;
use Auth;
use Carbon\Carbon;
use PDF;
use App\Exports\ReportecarteraclienteExport;
use Maatwebsite\Excel\Facades\Excel;

class CarteradeclienteController extends Controller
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
          
            return view(sistema_view().'/carteradecliente/tabla',[
              'tienda' => $tienda,
              'agencias' => $agencias,
            ]);
        }
            
    }
  
    public function create(Request $request,$idtienda)
    {
      
    }
  
    public function store(Request $request, $idtienda)
    {
      
        
        if ($request->input('view') == 'enviar') {
            
            $rules['idagencia']                   =  'required';
            $rules['idasesororigen']              =  'required';
            $rules['idasesordestino']             =  'required';
            $rules['check_origen']             =  'required';
            $messages['idagencia.required']       = 'El campo "Agencia" es obligatorio.';
            $messages['idasesororigen.required']  = 'El campo "Asesor de Origen" es obligatorio.';
            $messages['idasesordestino.required']  = 'El campo "Asesor de Destino" es obligatorio.';
            $messages['check_origen.required']  = 'Debe seleccionar minimo un cliente.';

            $this->validate($request,$rules,$messages);
          
          
            if($request->idasesororigen==$request->idasesordestino){
                return response()->json([
                    'resultado'           => 'ERROR',
                    'mensaje'             => 'No puede enviar al mismo asesor.'
                ]);
            }

						foreach(json_decode($request->check_origen) as $value){
									DB::table('users')->whereId($value)->update([
											'idasesor' => $request->idasesordestino,
											'idtienda' => $request->idagencia,
									]);
						}

            return response()->json([
                'resultado'           => 'CORRECTO',
                'mensaje'             => 'Se ha asignado correctamente!!'
            ]);

        } 
    }

    /**
     * "99" es el marcador de "INACTIVOS GLOBAL AGENCIA" del selector de Ejecutivo
     * (MasterController::show_asesor): esos clientes tienen idasesor=0, no 99.
     * Mismo criterio que AsignaciondecarteraController ya usa para su propio filtro.
     */
    protected function where_idasesor($idasesor)
    {
        return ['users.idasesor', $idasesor==99 ? 0 : $idasesor];
    }

    /**
     * Asesor a mostrar en el encabezado del pdf/excel. Para "99" no hay un usuario
     * real que buscar, se muestra la misma etiqueta del selector.
     */
    protected function asesor_filtro($idasesor)
    {
        if($idasesor==99){
            return (object) ['usuario' => 'INACTIVOS GLOBAL AGENCIA'];
        }
        return DB::table('users')->whereId($idasesor)->first();
    }

    public function show(Request $request, $idtienda, $id)
    {
        // Anterior codigo
        /* if($id == 'showcliente'){
          $where = [];
          $where[] = ['users.idtienda',$request->idagencia];

          if($request->idasesor!='' && $request->idasesor!=0){
              $where[] = $this->where_idasesor($request->idasesor);
          }
          
          $where1 = [];
          if($request->idformacredito!='' && $request->idformacredito!=0){
              if($request->idformacredito=='CP'){
                  $where1[] = ['credito.idforma_credito',1];
              }
              elseif($request->idformacredito=='CNP'){
                  $where1[] = ['credito.idforma_credito',2];
              }
              elseif($request->idformacredito=='CC'){
                  $where1[] = ['credito.idforma_credito',3];
              }
          }
          
          $users = DB::table('users')
              ->where('users.idtipousuario',2)
              ->where($where)
              ->select(
                  'users.*',
              )
              ->orderBy('users.nombre','asc')
              ->get();
            $tabla = [];
            $orden = 1;
            foreach($users as $value){
                $credito = DB::table('credito')
                    ->join('credito_prendatario','credito_prendatario.id','credito.idcredito_prendatario')
                    ->join('forma_pago_credito','forma_pago_credito.id','credito.idforma_pago_credito')
                    ->leftjoin('users','users.id','credito.idasesor')
                    ->where('credito.idcliente',$value->id)
                    ->whereIn('credito.idestadocredito',[1,2])
                    ->where('credito.estado','DESEMBOLSADO')
                    ->where($where1)
                    ->select(
                        'credito.*',
                        'credito_prendatario.nombre as nombreproductocredito' ,
                        'forma_pago_credito.nombre as frecuencianombre' ,
                        'users.usuario as codigoasesor',
                    )
                    ->orderByRaw("
                        CASE
                            WHEN credito.idestadocredito = 1 THEN 0
                            WHEN credito.idestadocredito = 2 THEN 1
                            ELSE 2
                        END ASC
                    ")
                    ->orderByRaw("
                        CASE
                            WHEN credito.idestadocredito = 2
                            THEN credito.fecha_cancelado
                            ELSE NULL
                        END DESC
                    ")
                    ->orderBy('id','desc')
                    ->first();
              
              $creditocredito = '';
              $saldo_pendientepago = '';
              $frecuencianombre = '';
              $cuota = '';
              $nombreproductocredito = '';
              $idforma_credito = '';
              $fecha_cancelado = '';
              $dias_cancelado = '';

              if($credito!='' || $request->idformacredito==0){
                  if($credito){
                      $creditocredito = $credito->cuenta;
                      $saldo_pendientepago = $credito->saldo_pendientepago;
                      $frecuencianombre = $credito->frecuencianombre;
                      $cuota = $credito->cuotas;
                      $nombreproductocredito = $credito->nombreproductocredito;
                      $idforma_credito = $credito->idforma_credito;
                         if($credito->fecha_cancelado != '') {
                            $fecha_cancelado = date_format(
                                date_create($credito->fecha_cancelado),
                                "d-m-Y h:i A"
                            );

                            $fecha_cancelacion = \Carbon\Carbon::parse($credito->fecha_cancelado)->startOfDay();

                            $dias_cancelado = $fecha_cancelacion->diffInDays(
                                \Carbon\Carbon::today()
                            );
                        }
                  }
              
                  $users_prestamo = DB::table('s_users_prestamo')->where('s_users_prestamo.id_s_users',$value->id)->first();

                  $direccionnegocio = '';
                  if($users_prestamo){
                      $direccionnegocio = $users_prestamo->direccion_ac_economica;
                  }

                  $cp = '';
                  if($idforma_credito==1){
                      $cp = 'CP';
                  }
                  elseif($idforma_credito==2){
                      $cp = 'CNP';
                  }
                  elseif($idforma_credito==3){
                      $cp = 'CC';
                  }

                  $usersasesor = DB::table('users')->whereId($value->idasesor)->first();
                  $codigoasesor = '';
                  if($usersasesor){
                      $codigoasesor = $usersasesor->usuario;
                  }

                  $tabla[]=[
                      'id'      => $value->id,
                      'orden'   => $orden,
                      'codigo' => $value->codigo,
                      'doc'     => $value->identificacion,
                      'nombre'  => $value->nombrecompleto,
                      'asesororigen'  => $codigoasesor,
                      'motivo'  => $value->idasesor==0
                          ? ($value->origen_global!=''?$value->origen_global:'INACTIVIDAD')
                          : ($value->origen_global!=''?$value->origen_global:'--'),
                      'saldo'  => $saldo_pendientepago!=''?$saldo_pendientepago:'0.00',
                      'formapago'  => $frecuencianombre!=''?$frecuencianombre:'--',
                      'cuota'  => $cuota!=''?$cuota:'--',
                      'fomac'  => $cp!=''?$cp:'--',
                      'producto'  => $nombreproductocredito!=''?$nombreproductocredito:'--',
                      'fechacancelado' => $fecha_cancelado != ''
                            ? $fecha_cancelado.' <span style="color: #c40000; font-weight: bold;">('.$dias_cancelado.' días)</span>'
                            : '--',
                      'telefono'  => $value->numerotelefono!=''?$value->numerotelefono:'--',
                      'direcciondomicilio'  => $value->direccion,
                      'direccionnegocio'  => $direccionnegocio,
                  ];
                  $orden++;
              }
            }
            
            return response()->json([
                'data'            => $tabla,
            ]);
        } */
        if ($id == 'showcliente') {
            $tabla = $this->obtenerCarteraClientes($request);
            return response()->json([
                'data' => $tabla,
            ]);
        }
    }

    public function edit(Request $request, $idtienda, $id)
    {
      $tienda = DB::table('tienda')->whereId($idtienda)->first();
 
        if($request->input('view') == 'exportar') {
            return view(sistema_view().'/carteradecliente/exportar',[
                'tienda' => $tienda,
                'idagencia' => $request->idagencia,
                'idasesor' => $request->idasesor,
                'idformacredito' => $request->idformacredito,
            ]);
        }
        else if ($request->input('view') == 'exportar_pdf') {
            $tabla = $this->obtenerCarteraClientes($request);

            $agencia = DB::table('tienda')
                ->whereId($request->idagencia)
                ->first();

            $asesor = $this->asesor_filtro($request->idasesor);

            $pdf = PDF::loadView(
                sistema_view() . '/carteradecliente/exportar_pdf',
                [
                    'tienda' => $tienda,
                    'agencia' => $agencia,
                    'users' => $tabla,
                    'asesor' => $asesor,
                    'idformacredito' => $request->idformacredito,
                ]
            );

            $pdf->setPaper('A4', 'landscape');

            return $pdf->stream('CARTERA_DE_CREDITO.pdf');
        }
        else if ($request->input('view') == 'exportar_excel') {
            $tabla = $this->obtenerCarteraClientes($request);

            $agencia = DB::table('tienda')
                ->whereId($request->idagencia)
                ->first();

            $asesor = $this->asesor_filtro($request->idasesor);

            return Excel::download(
                new ReportecarteraclienteExport(
                    $tienda,
                    $agencia,
                    $tabla,
                    $request->idformacredito,
                    $asesor,
                    'REPORTE DE CARTERA DE CLIENTE'
                ),
                'reporte_cartera_cliente.xls'
            );
        }
    }

    public function update(Request $request, $idtienda, $id)
    {
    }

    public function destroy(Request $request, $idtienda, $id)
    {
    }

    private function obtenerCarteraClientes($request)
    {
        $where = [];
        $where[] = ['users.idtienda', $request->idagencia];

        if ($request->idasesor != '' && $request->idasesor != 0) {
            $where[] = $this->where_idasesor($request->idasesor);
        }

        $where1 = [];

        if ($request->idformacredito != '' && $request->idformacredito != 0) {
            if ($request->idformacredito == 'CP') {
                $where1[] = ['credito.idforma_credito', 1];
            } elseif ($request->idformacredito == 'CNP') {
                $where1[] = ['credito.idforma_credito', 2];
            } elseif ($request->idformacredito == 'CC') {
                $where1[] = ['credito.idforma_credito', 3];
            }
        }

        $users = DB::table('users')
            ->where('users.idtipousuario', 2)
            ->where($where)
            ->select('users.*')
            ->orderBy('users.nombre', 'asc')
            ->get();

        $tabla = [];
        $orden = 1;

        foreach ($users as $value) {

            $credito = DB::table('credito')
                ->join('credito_prendatario', 'credito_prendatario.id', 'credito.idcredito_prendatario')
                ->join('forma_pago_credito', 'forma_pago_credito.id', 'credito.idforma_pago_credito')
                ->leftJoin('users', 'users.id', 'credito.idasesor')
                ->where('credito.idcliente', $value->id)
                ->whereIn('credito.idestadocredito', [1, 2])
                ->where('credito.estado', 'DESEMBOLSADO')
                ->where($where1)
                ->select(
                    'credito.*',
                    'credito_prendatario.nombre as nombreproductocredito',
                    'forma_pago_credito.nombre as frecuencianombre',
                    'users.usuario as codigoasesor'
                )
                ->orderByRaw("
                    CASE
                        WHEN credito.idestadocredito = 1 THEN 0
                        WHEN credito.idestadocredito = 2 THEN 1
                        ELSE 2
                    END ASC
                ")
                ->orderByRaw("
                    CASE
                        WHEN credito.idestadocredito = 2
                        THEN credito.fecha_cancelado
                        ELSE NULL
                    END DESC
                ")
                ->orderBy('credito.id', 'desc')
                ->first();

            // Si se filtró por forma de crédito y no tiene crédito, se excluye.
            if (!$credito && $request->idformacredito != '' && $request->idformacredito != 0) {
                continue;
            }

            $users_prestamo = DB::table('s_users_prestamo')
                ->where('id_s_users', $value->id)
                ->first();

            $direccionnegocio = $users_prestamo
                ? $users_prestamo->direccion_ac_economica
                : '';

            $saldo_pendientepago = $credito ? $credito->saldo_pendientepago : '';
            $frecuencianombre = $credito ? $credito->frecuencianombre : '';
            $cuota = $credito ? $credito->cuotas : '';
            $nombreproductocredito = $credito ? $credito->nombreproductocredito : '';
            $idforma_credito = $credito ? $credito->idforma_credito : '';

            $cp = '';

            if ($idforma_credito == 1) {
                $cp = 'CP';
            } elseif ($idforma_credito == 2) {
                $cp = 'CNP';
            } elseif ($idforma_credito == 3) {
                $cp = 'CC';
            }

            $usersasesor = DB::table('users')
                ->whereId($value->idasesor)
                ->first();

            $codigoasesor = $usersasesor ? $usersasesor->usuario : '';

            $fecha_cancelado = '';
            $dias_cancelado = '';

            // Si tiene crédito, utilizamos la fecha de cancelación.
            // Si no tiene crédito, utilizamos la fecha de registro del cliente.
            $fecha_base = '';

            if ($credito && $credito->fecha_cancelado != '') {

                $fecha_base = $credito->fecha_cancelado;

            } elseif (!$credito && $value->fechamodificacion != '') {

                $fecha_base = $value->fechamodificacion;

            }

            if ($fecha_base != '') {
                $fecha_cancelado = date_format(
                    date_create($fecha_base),
                    'd-m-Y h:i A'
                );

                $fecha_calculo = \Carbon\Carbon::parse($fecha_base)->startOfDay();

                $dias_cancelado = $fecha_calculo->diffInDays(
                    \Carbon\Carbon::today()
                );
            }

            $tabla[] = [
                'id' => $value->id,
                'orden' => $orden,
                'codigo' => $value->codigo,
                'doc' => $value->identificacion,
                'nombre' => $value->nombrecompleto,
                'asesororigen' => $codigoasesor,
                'motivo' => $value->idasesor == 0
                    ? ($value->origen_global != '' ? $value->origen_global : 'INACTIVIDAD')
                    : ($value->origen_global != '' ? $value->origen_global : '--'),
                'saldo' => $saldo_pendientepago != '' ? $saldo_pendientepago : '0.00',
                'formapago' => $frecuencianombre != '' ? $frecuencianombre : '--',
                'cuota' => $cuota != '' ? $cuota : '--',
                'fomac' => $cp != '' ? $cp : '--',
                'producto' => $nombreproductocredito != '' ? $nombreproductocredito : '--',
                'fechacancelado' => $fecha_cancelado != ''
                    ? $fecha_cancelado . ' <span style="color: #c40000; font-weight: bold;">(' . $dias_cancelado . ' D.)</span>'
                    : '--',
                'telefono' => $value->numerotelefono != '' ? $value->numerotelefono : '--',
                'direcciondomicilio' => $value->direccion,
                'direccionnegocio' => $direccionnegocio,
            ];

            $orden++;
        }

        return $tabla;
    }
}
