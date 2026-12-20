<?php

namespace App\Http\Controllers\Layouts\Backoffice\Sistema;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use DB;
use Auth;
use PDF;
use Carbon\Carbon;

class CvmovimientointernodineroinstiController extends Controller
{
    public function __construct()
    {
       
    }
    public function index(Request $request,$idtienda)
    {
        $tienda = DB::table('tienda')->whereId($idtienda)->first();
        $apertura_caja = cvapertura($idtienda);
        $arqueocaja = cvarqueocaja($idtienda);

        $validacionDiaria = validacionDiaria($idtienda);

        if($request->input('view') == 'tabla'){
            return view(sistema_view().'/cvmovimientointernodineroinsti/tabla', compact(
                'tienda',
                'apertura_caja',
                'arqueocaja',
                'validacionDiaria'
            ));
        }
    }
  
    public function create(Request $request,$idtienda)
    {
        $tienda = DB::table('tienda')->whereId($idtienda)->first();
        
        if($request->view == 'registrar_retiro2') {
            $bancos = DB::table('banco')->where('estado','ACTIVO')->where('idtienda',$idtienda)->get();
            $fuenteretiros= DB::table('credito_fuenteretiro')
              ->where('idtipo',2)
              ->whereIn('id',[10])
              ->get();
            return view(sistema_view().'/cvmovimientointernodineroinsti/create_retiro2',[
                'tienda' => $tienda,
                'bancos' => $bancos,
                'fuenteretiros' => $fuenteretiros,
            ]);
        }
        elseif($request->view == 'registrar_deposito2') {
            $bancos = DB::table('banco')->where('estado','ACTIVO')->where('idtienda',$idtienda)->get();
            $fuenteretiros= DB::table('credito_fuenteretiro')
              ->where('idtipo',1)
              ->whereIn('id',[5])
              ->get();
            return view(sistema_view().'/cvmovimientointernodineroinsti/create_deposito2',[
                'tienda' => $tienda,
                'bancos' => $bancos,
                'fuenteretiros' => $fuenteretiros,
            ]);
        }
    }
  
    public function store(Request $request, $idtienda)
    {
        $tienda = DB::table('tienda')->whereId($idtienda)->first();
        if($request->input('view') == 'registrar_retiro2') {
            $rules = [
                'idfuenteretiro_retiro2' => 'required',
                'idbanco_retiro2' => 'required_if:idfuenteretiro_retiro2,10',
                'numerooperacion_retiro2' => 'required_if:idfuenteretiro_retiro2,10',
                'monto_retiro2' => 'required',   
                'descripcion_retiro2' => 'required',        
            ];
          
            $messages = [
                'idbanco_retiro2.required_if' => 'El campo Bancos es obligatorio.',
                'numerooperacion_retiro2.required_if' => 'El campo Nro. de Operación es obligatorio.',
                'idfuenteretiro_retiro2.required' => 'La "Fuente de Retiro" es Obligatorio.',
                'monto_retiro2.required' => 'El "Monto" es Obligatorio.',
                'descripcion_retiro2.required' => 'La "Descricpión" es Obligatorio.',
            ];
            $this->validate($request,$rules,$messages);

            if($request->idtipodestino==2){
                $rules = [
                    'idbanco_retiro2' => 'required',                  
                    'numerooperacion_retiro2' => 'required',                       
                ];

                $messages = [
                    'idbanco_retiro2.required' => 'El Campo Banco es Obligatorio.',
                    'numerooperacion_retiro2.required' => 'El Campo Número de Operación es Obligatorio.',
                ];
                $this->validate($request,$rules,$messages);
            }
          
            return response()->json([
                'resultado' => 'CORRECTO',
                'mensaje'   => 'Se ha validado correctamente.'
            ]);
        }
        elseif($request->input('view') == 'registrar_retiro2_insert') {
            $this->validate($request, [
                'idbanco_retiro2' => 'required_if:idfuenteretiro_retiro2,10',
                'numerooperacion_retiro2' => 'required_if:idfuenteretiro_retiro2,10',
            ], [
                'idbanco_retiro2.required_if' => 'El campo Bancos es obligatorio.',
                'numerooperacion_retiro2.required_if' => 'El campo Nro. de Operación es obligatorio.',
            ]);

            // --- RETIRO
            $consolidadooperaciones = cvconsolidadooperaciones($tienda,$idtienda,now()->format('Y-m-d'));
            if($request->idfuenteretiro_retiro2==10){
                foreach($consolidadooperaciones['saldos_cuentabanco_bancos'] as $value){
                    if($value['banco_id']==$request->idbanco_retiro2 && $value['banco']<$request->monto_retiro2){
                        return response()->json([
                            'resultado' => 'ERROR',
                            'mensaje'   => 'No hay saldo suficiente en Cuenta Bancaria.<br><b>Saldo Actual: S/. '.$value['banco'].'.</b>'
                        ]);
                    }
                }  
            }

            $movimientointernodinero = DB::table('cvmovimientointernodinero')
                ->where('cvmovimientointernodinero.idtipomovimientointerno',3)
                ->orderBy('cvmovimientointernodinero.codigo','desc')
                ->limit(1)
                ->first();
            $codigo = 1;
            if($movimientointernodinero!=''){
                $codigo = $movimientointernodinero->codigo+1;
            }

            $bancoo = DB::table('banco')->where('banco.id',$request->idbanco_retiro2)->first();

            $banco = '';
            $cuenta = '';
            if($bancoo!=''){
                $banco = $bancoo->nombre;
                $cuenta = $bancoo->cuenta;
            }
          
            $idmovimientointernodinero = DB::table('cvmovimientointernodinero')->insertGetId([
                'fecharegistro' => now(),
                'codigoprefijo' => 'MRIV',
                'codigo' => $codigo,
                'monto' => $request->input('monto_retiro2'),
                'descripcion' => $request->input('descripcion_retiro2'),
                'numerooperacion' => $request->numerooperacion_retiro2!=''?$request->numerooperacion_retiro2:'',
                'banco' => $banco,
                'cuenta' => $cuenta,
                'idbanco' => $request->idbanco_retiro2!=''?$request->idbanco_retiro2:0,
                'idfuenteretiro' => $request->idfuenteretiro_retiro2,
                'idresponsable' => $request->idresponsable_retiro2,
                'idresponsable_permiso' => $request->idresponsable_permiso_retiro2,
                'idtipomovimientointerno' => 3, 
                'idtienda' => user_permiso()->idtienda,
                'idestadoeliminado' => 1,
                'idestado' => 1,
            ]);
          
            // DEPOSITO
            $movimientointernodinero = DB::table('cvmovimientointernodinero')
                ->where('cvmovimientointernodinero.idtipomovimientointerno',4)
                ->orderBy('cvmovimientointernodinero.codigo','desc')
                ->limit(1)
                ->first();
            $codigo = 1;
            if($movimientointernodinero!=''){
                $codigo = $movimientointernodinero->codigo+1;
            }
          
            DB::table('cvmovimientointernodinero')->insert([
                'fecharegistro' => now(),
                'codigoprefijo' => 'MDIV',
                'codigo' => $codigo,
                'monto' => $request->input('monto_retiro2'),
                'descripcion' => $request->input('descripcion_retiro2'),
                'numerooperacion' => $request->numerooperacion_retiro2!=''?$request->numerooperacion_retiro2:'',
                'banco' => $banco,
                'cuenta' => $cuenta,
                'idbanco' => $request->idbanco_retiro2!=''?$request->idbanco_retiro2:0,
                'idfuenteretiro' => $request->idfuenteretiro_retiro2-5,
                'idtipomovimientointerno' => 4, 
                'idcvmovimientointernodinero' => $idmovimientointernodinero, 
                'idtienda' => user_permiso()->idtienda,
                'idestadoeliminado' => 1,
                'idestado' => 1,
            ]);
          
            return response()->json([
                'resultado' => 'CORRECTO',
                'mensaje'   => 'Se ha registrado correctamente.'
            ]);
        }
        elseif($request->input('view') == 'registrar_deposito2') {
            $rules = [
                'idfuenteretiro_deposito2' => 'required', 
                'monto_deposito2' => 'required', 
                'descripcion_deposito2' => 'required',        
            ];
          
            $messages = [
                'idfuenteretiro_deposito2.required' => 'La "Fuente de Retiro" es Obligatorio.',
                'monto_deposito2.required' => 'El "Monto" es Obligatorio.',
                'descripcion_deposito2.required' => 'La "Descricpión" es Obligatorio.',
            ];
            $this->validate($request,$rules,$messages);

            if($request->idtipodestino==2){
                $rules = [
                    'idbanco_deposito2' => 'required',                  
                    'numerooperacion_deposito2' => 'required',                       
                ];

                $messages = [
                    'idbanco_deposito2.required' => 'El Campo Banco es Obligatorio.',
                    'numerooperacion_deposito2.required' => 'El Campo Número de Operación es Obligatorio.',
                ];
                $this->validate($request,$rules,$messages);
            }
            
            return response()->json([
                'resultado' => 'CORRECTO',
                'mensaje'   => 'Se ha validado correctamente.'
            ]);
        }
        /*elseif($request->input('view') == 'registrar_deposito2_insert') {
          
            $movimientointernodinero = DB::table('movimientointernodinero')
                ->where('movimientointernodinero.idtipomovimientointerno',4)
                ->orderBy('movimientointernodinero.codigo','desc')
                ->limit(1)
                ->first();
            $codigo = 1;
            if($movimientointernodinero!=''){
                $codigo = $movimientointernodinero->codigo+1;
            }
          
            $bancoo = DB::table('banco')->where('banco.id',$request->idbanco_deposito2)->first();

            $banco = '';
            $cuenta = '';
            if($bancoo!=''){
                $banco = $bancoo->nombre;
                $cuenta = $bancoo->cuenta;
            }
          
            DB::table('movimientointernodinero')->insert([
                'codigoprefijo' => 'OMID',
                'codigo' => $codigo,
                'monto' => $request->input('monto_deposito2'),
                'descripcion' => $request->input('descripcion_deposito2'),
                'numerooperacion' => $request->numerooperacion_deposito2!=''?$request->numerooperacion_deposito2:'',
                'banco' => $banco,
                'cuenta' => $cuenta,
                'idbanco' => $request->idbanco_deposito2!=''?$request->idbanco_deposito2:0,
                'idfuenteretiro' => $request->idfuenteretiro_deposito2,
                'idresponsable' => Auth::user()->id,
                'idtipomovimientointerno' => 4, 
                'idtienda' => user_permiso()->idtienda,
                'idestadoeliminado' => 1,
                'idestado' => 1,
            ]);
          
            return response()->json([
                'resultado' => 'CORRECTO',
                'mensaje'   => 'Se ha registrado correctamente.'
            ]);
        }*/
    }

    public function show(Request $request, $idtienda, $id)
    {
        if($id=='show_table_retiro2'){
            $where = [];
            if($request->input('fechainicio') != ''){
                $where[] = ['cvmovimientointernodinero.fecharegistro','>=',$request->fechainicio.' 00:00:00'];
            }
            if($request->input('fechafin') != ''){
                $where[] = ['cvmovimientointernodinero.fecharegistro','<=',$request->fechafin.' 23:59:59']; 
            }
            $movimientointernodinero = DB::table('cvmovimientointernodinero')
                ->join('credito_fuenteretiro','credito_fuenteretiro.id','cvmovimientointernodinero.idfuenteretiro')
                ->join('users as responsable','responsable.id','cvmovimientointernodinero.idresponsable')
                ->join('tienda','tienda.id','cvmovimientointernodinero.idtienda')
                ->where('cvmovimientointernodinero.idestadoeliminado',1)
                ->where('cvmovimientointernodinero.idtipomovimientointerno',3)
                ->where('cvmovimientointernodinero.idtienda',$idtienda)
                ->where($where)
                ->select(
                    'cvmovimientointernodinero.*',
                    'credito_fuenteretiro.nombre as credito_fuenteretironombre',
                    'tienda.nombreagencia as tiendanombre',
                    'responsable.codigo as codigo_responsable',
                )
                ->orderBy('cvmovimientointernodinero.id','ASC')
                ->get();
  
            $total = 0;
            $html = '';
            foreach($movimientointernodinero as $key => $value){
                $fecharegistro = date_format(date_create($value->fecharegistro),"d-m-Y h:i:s A");
                $cuenta = $value->banco!=''?$value->banco.' - ***'.substr($value->cuenta, -5):'';
                $numerooperacion = $value->banco!=''?$value->numerooperacion:'';
                $html .= "<tr data-valor-columna='{$value->id}' onclick='show_data_retiro2(this)'>
                              <td style='white-space: nowrap;'>{$value->codigoprefijo}{$value->codigo}</td>
                              <td style='white-space: nowrap;'>{$value->credito_fuenteretironombre}</td>
                              <td style='white-space: nowrap;text-align:right;'>".number_format($value->monto, 2, '.', ',')."</td>
                              <td style='white-space: nowrap;'>{$cuenta}</td>
                              <td style='white-space: nowrap;'>{$numerooperacion}</td>
                              <td style='white-space: nowrap;'>{$value->descripcion}</td>
                              <td style='white-space: nowrap;'>{$fecharegistro}</td>
                              <td style='white-space: nowrap;'>{$value->codigo_responsable}</td>
                          </tr>";
                $total = $total+$value->monto;
            }
          
            if(count($movimientointernodinero)==0){
                $html.= '<tr><td colspan="8" style="text-align: center;font-weight: bold;">No hay ningún dato!!</td></tr>';
            }
               
            $html .= '
                <tr style="position: sticky;bottom: 0;">
                  <td colspan="2" style="background-color: #c2c0c2 !important;text-align:right; font-weight: bold;">Total Retiros (S/.)</td>
                  <td style="background-color: #c2c0c2 !important;text-align:right; font-weight: bold;">'.number_format($total, 2, '.', ',').'</td>
                  <td colspan="5" style="background-color: #c2c0c2 !important;text-align:right; font-weight: bold;"></td>
                </tr>'; 
          
            return array(
                'html' => $html
            );
        }
        elseif($id=='show_table_deposito2'){
            $where = [];
            if($request->input('fechainicio') != ''){
                $where[] = ['cvmovimientointernodinero.fecharegistro','>=',$request->fechainicio.' 00:00:00'];
            }
            if($request->input('fechafin') != ''){
                $where[] = ['cvmovimientointernodinero.fecharegistro','<=',$request->fechafin.' 23:59:59']; 
            }
            $movimientointernodinero = DB::table('cvmovimientointernodinero')
                ->join('credito_fuenteretiro','credito_fuenteretiro.id','cvmovimientointernodinero.idfuenteretiro')
                ->leftJoin('users as responsable','responsable.id','cvmovimientointernodinero.idresponsable')
                ->join('tienda','tienda.id','cvmovimientointernodinero.idtienda')
                ->where('cvmovimientointernodinero.idestadoeliminado',1)
                ->where('cvmovimientointernodinero.idtipomovimientointerno',4)
                ->where('cvmovimientointernodinero.idtienda',$idtienda)
                ->where($where)
                ->select(
                    'cvmovimientointernodinero.*',
                    'credito_fuenteretiro.nombre as credito_fuenteretironombre',
                    'tienda.nombreagencia as tiendanombre',
                    'responsable.codigo as codigo_responsable',
                )
                ->orderBy('cvmovimientointernodinero.id','ASC')
                ->get();
  
            $total = 0;
            $html = '';
            foreach($movimientointernodinero as $key => $value){
                $fecharegistro = date_format(date_create($value->fecharegistro),"d-m-Y h:i:s A");
                $cuenta = $value->banco!=''?$value->banco.' - ***'.substr($value->cuenta, -5):'';
                $numerooperacion = $value->banco!=''?$value->numerooperacion:'';
                $bgcolor = '';
                if($value->idresponsable==0){
                    $bgcolor = 'style="background-color: #ffc9ca;"';
                }
                $html .= "<tr data-valor-columna='{$value->id}' onclick='show_data_deposito2(this)' ".$bgcolor.">
                              <td style='white-space: nowrap;'>{$value->codigoprefijo}{$value->codigo}</td>
                              <td style='white-space: nowrap;'>{$value->credito_fuenteretironombre}</td>
                              <td style='white-space: nowrap;text-align:right;'>".number_format($value->monto, 2, '.', ',')."</td>
                              <td style='white-space: nowrap;'>{$cuenta}</td>
                              <td style='white-space: nowrap;'>{$numerooperacion}</td>
                              <td style='white-space: nowrap;'>{$value->descripcion}</td>
                              <td style='white-space: nowrap;'>{$fecharegistro}</td>
                              <td style='white-space: nowrap;'>{$value->codigo_responsable}</td>
                          </tr>";
                $total = $total+$value->monto;
            }
          
            if(count($movimientointernodinero)==0){
                $html.= '<tr><td colspan="8" style="text-align: center;font-weight: bold;">No hay ningún dato!!</td></tr>';
            }
               
            $html .= '
                <tr style="position: sticky;bottom: 0;">
                  <td colspan="2" style="background-color: #c2c0c2 !important;text-align:right; font-weight: bold;">Total Depósitos (S/.)</td>
                  <td style="background-color: #c2c0c2 !important;text-align:right; font-weight: bold;">'.number_format($total, 2, '.', ',').'</td>
                  <td colspan="5" style="background-color: #c2c0c2 !important;text-align:right; font-weight: bold;"></td>
                </tr>'; 
          
            return array(
                'html' => $html
            );
        }
    }

    public function edit(Request $request, $idtienda, $id)
    {
        
      
        $tienda = DB::table('tienda')->whereId($idtienda)->first();
        $movimientointernodinero = DB::table('cvmovimientointernodinero')
                      ->where('cvmovimientointernodinero.id',$id)
                      ->select(
                          'cvmovimientointernodinero.*',
                      )
                      ->orderBy('cvmovimientointernodinero.id','desc')
                      ->first();
      
        if($request->input('view') == 'editar_retiro2'){
            $bancos = DB::table('banco')->where('estado','ACTIVO')->where('idtienda',$idtienda)->get();
            $fuenteretiros= DB::table('credito_fuenteretiro')
              ->where('idtipo',2)
              ->whereIn('id',[10])
              ->get();

            $apertura_caja = cvapertura($idtienda);
            $arqueocaja = cvarqueocaja($idtienda);
            $validacionDiaria = validacionDiaria($idtienda);
            return view(sistema_view().'/cvmovimientointernodineroinsti/edit_retiro2',[
                'tienda' => $tienda,
                'bancos' => $bancos,
                'fuenteretiros' => $fuenteretiros,
                'movimientointernodinero' => $movimientointernodinero,
                'apertura_caja' => $apertura_caja,
                'arqueocaja' => $arqueocaja,
                'validacionDiaria' => $validacionDiaria,
            ]);
        } 
        elseif($request->input('view') == 'eliminar_retiro2'){
            $usuarios = DB::table('users')
                ->join('users_permiso','users_permiso.idusers','users.id')
                ->join('permiso','permiso.id','users_permiso.idpermiso')
                ->whereIn('users_permiso.idpermiso',[2])
                ->where('users_permiso.idtienda',$idtienda)
                ->select('users.*','permiso.nombre as nombrepermiso')
                ->get();
            return view(sistema_view().'/cvmovimientointernodineroinsti/delete_retiro2',[
              'tienda' => $tienda,
              'movimientointernodinero' => $movimientointernodinero,
              'usuarios' => $usuarios,
            ]);
        }
        elseif($request->input('view') == 'editar_deposito2'){
            $bancos = DB::table('banco')->where('estado','ACTIVO')->where('idtienda',$idtienda)->get();
            $fuenteretiros= DB::table('credito_fuenteretiro')
              ->where('idtipo',1)
              ->whereIn('id',[5])
              ->get();
            return view(sistema_view().'/cvmovimientointernodineroinsti/edit_deposito2',[
                'tienda' => $tienda,
                'bancos' => $bancos,
                'fuenteretiros' => $fuenteretiros,
                'movimientointernodinero' => $movimientointernodinero,
            ]);
        } 
        elseif($request->input('view') == 'eliminar_deposito2'){
            $usuarios = DB::table('users')
                ->join('users_permiso','users_permiso.idusers','users.id')
                ->join('permiso','permiso.id','users_permiso.idpermiso')
                ->whereIn('users_permiso.idpermiso',[2])
                ->where('users_permiso.idtienda',$idtienda)
                ->select('users.*','permiso.nombre as nombrepermiso')
                ->get();
            return view(sistema_view().'/cvmovimientointernodineroinsti/delete_deposito2',[
              'tienda' => $tienda,
              'movimientointernodinero' => $movimientointernodinero,
              'usuarios' => $usuarios,
            ]);
        }
        elseif($request->input('view') == 'valid_registro_retiro2') {
            $where = [];
            if($request->idfuenteretiro_retiro2==10){
                $where = [2];
            }
            $usuarios = DB::table('users')
                ->join('users_permiso','users_permiso.idusers','users.id')
                ->join('permiso','permiso.id','users_permiso.idpermiso')
                ->whereIn('users_permiso.idpermiso',$where)
                ->where('users_permiso.idtienda',$idtienda)
                ->select('users.*','permiso.id as idpermiso','permiso.nombre as nombrepermiso')
                ->get();
            return view(sistema_view().'/cvmovimientointernodineroinsti/valid_registro_retiro2',[
                'tienda' => $tienda,
                'usuarios' => $usuarios,
            ]);
        }
        elseif($request->input('view') == 'valid_registro_deposito2') {
            $where = [];
            if($request->idfuenteretiro_deposito2==5){
                $where = [1,2];
            }
            $usuarios = DB::table('users')
                ->join('users_permiso','users_permiso.idusers','users.id')
                ->join('permiso','permiso.id','users_permiso.idpermiso')
                ->whereIn('users_permiso.idpermiso',$where)
                ->where('users_permiso.idtienda',$idtienda)
                ->select('users.*','permiso.id as idpermiso','permiso.nombre as nombrepermiso')
                ->get();
            return view(sistema_view().'/cvmovimientointernodineroinsti/valid_registro_deposito2',[
                'tienda' => $tienda,
                'usuarios' => $usuarios,
                'idmovimientointernodinero' => $id,
            ]);
        }
        elseif($request->input('view') == 'valid_reporte') {
            $usuarios = DB::table('users')
                ->join('users_permiso','users_permiso.idusers','users.id')
                ->join('permiso','permiso.id','users_permiso.idpermiso')
                ->whereIn('users_permiso.idpermiso',[2])
                ->where('users_permiso.idtienda',$idtienda)
                ->select('users.*','permiso.nombre as nombrepermiso')
                ->get();
            return view(sistema_view().'/cvmovimientointernodineroinsti/valid_reporte',[
                'tienda' => $tienda,
                'usuarios' => $usuarios,
            ]);
        }
        elseif($request->input('view') == 'exportar') {
            return view(sistema_view().'/cvmovimientointernodineroinsti/exportar',[
                'tienda' => $tienda,
                'fechainicio' => $request->fechainicio,
                'fechafin' => $request->fechafin,
            ]);
        }
        elseif($request->input('view') == 'exportar_pdf'){
              
            $where = [];
            if($request->input('fechainicio') != ''){
                $where[] = ['cvmovimientointernodinero.fecharegistro','>=',$request->fechainicio.' 00:00:00'];
            }
            if($request->input('fechafin') != ''){
                $where[] = ['cvmovimientointernodinero.fecharegistro','<=',$request->fechafin.' 23:59:59']; 
            }
            $movimientointernodinero_retiro2 = DB::table('cvmovimientointernodinero')
                ->join('credito_fuenteretiro','credito_fuenteretiro.id','cvmovimientointernodinero.idfuenteretiro')
                ->join('users as responsable','responsable.id','cvmovimientointernodinero.idresponsable')
                ->join('tienda','tienda.id','cvmovimientointernodinero.idtienda')
                ->where('cvmovimientointernodinero.idestadoeliminado',1)
                ->where('cvmovimientointernodinero.idtipomovimientointerno',3)
                ->where($where)
                ->select(
                    'cvmovimientointernodinero.*',
                    'credito_fuenteretiro.nombre as credito_fuenteretironombre',
                    'tienda.nombreagencia as tiendanombre',
                    'responsable.codigo as codigo_responsable',
                )
                ->orderBy('cvmovimientointernodinero.id','ASC')
                ->get();
          
            $movimientointernodinero_deposito3 = DB::table('cvmovimientointernodinero')
                ->join('credito_fuenteretiro','credito_fuenteretiro.id','cvmovimientointernodinero.idfuenteretiro')
                ->join('users as responsable','responsable.id','cvmovimientointernodinero.idresponsable')
                ->join('tienda','tienda.id','cvmovimientointernodinero.idtienda')
                ->where('cvmovimientointernodinero.idestadoeliminado',1)
                ->where('cvmovimientointernodinero.idtipomovimientointerno',4)
                ->where($where)
                ->select(
                    'cvmovimientointernodinero.*',
                    'credito_fuenteretiro.nombre as credito_fuenteretironombre',
                    'tienda.nombreagencia as tiendanombre',
                    'responsable.codigo as codigo_responsable',
                )
                ->orderBy('cvmovimientointernodinero.id','ASC')
                ->get();
          
            $agencia = DB::table('tienda')->whereId(user_permiso()->idtienda)->first();
        
            $pdf = PDF::loadView(sistema_view().'/cvmovimientointernodineroinsti/exportar_pdf',[
                'tienda' => $tienda,
                'fechainicio' => $request->fechainicio,
                'fechafin' => $request->fechafin,
                'movimientointernodinero_retiro2' => $movimientointernodinero_retiro2,
                'movimientointernodinero_deposito3' => $movimientointernodinero_deposito3,
                'agencia' => $agencia,
            ]); 
            $pdf->setPaper('A4', 'landscape');
            return $pdf->stream('OPERACIONES_DE_MOVIMIENTO_INTERNO.pdf');
        } 
    }

    public function update(Request $request, $idtienda, $id)
    {
        if($request->input('view') == 'valid_registro_retiro2'){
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
            if($usuario!=''){
                $idresponsable = $usuario->id;
            }else{
                return response()->json([
                    'resultado' => 'ERROR',
                    'mensaje'   => 'El usuario y/o la contraseña es incorrecta!!.'
                ]);
            }
          
            return response()->json([
              'resultado' => 'CORRECTO',
              'mensaje'   => 'Se ha validado correctamente.',
              'idresponsable'   => $idresponsable
            ]);
        }
        elseif($request->input('view') == 'valid_registro_deposito2'){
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
            if($usuario!=''){
                $idresponsable = $usuario->id;
            }else{
                return response()->json([
                    'resultado' => 'ERROR',
                    'mensaje'   => 'El usuario y/o la contraseña es incorrecta!!.'
                ]);
            }
          
            DB::table('cvmovimientointernodinero')->whereId($id)->update([
                'idresponsable' => $request->idresponsable,
                'idresponsable_permiso' => $request->idresponsable_permiso,
            ]);
          
            return response()->json([
              'resultado' => 'CORRECTO',
              'mensaje'   => 'Se ha validado correctamente.'
            ]);
        }
        elseif($request->input('view') == 'valid_reporte_retiro'){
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
            if($usuario!=''){
                $idresponsable = $usuario->id;
            }else{
                return response()->json([
                    'resultado' => 'ERROR',
                    'mensaje'   => 'El usuario y/o la contraseña es incorrecta!!.'
                ]);
            }
          
            return response()->json([
              'resultado' => 'CORRECTO',
              'mensaje'   => 'Se ha validado correctamente.',
              'idresponsable'   => $idresponsable
            ]);
        }
        elseif($request->input('view') == 'valid_reporte_deposito'){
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
            if($usuario!=''){
                $idresponsable = $usuario->id;
            }else{
                return response()->json([
                    'resultado' => 'ERROR',
                    'mensaje'   => 'El usuario y/o la contraseña es incorrecta!!.'
                ]);
            }
          
            return response()->json([
              'resultado' => 'CORRECTO',
              'mensaje'   => 'Se ha validado correctamente.',
              'idresponsable'   => $idresponsable
            ]);
        }
    }


    public function destroy(Request $request, $idtienda, $id)
    {
        if($request->input('view') == 'eliminar_retiro2'){
            $rules = [
                'idresponsable_retiro2' => 'required',          
                'responsableclave_retiro2' => 'required',              
            ];

            $messages = [
                'idresponsable_retiro2.required' => 'El "Responsable" es Obligatorio.',
                'responsableclave_retiro2.required' => 'La "Contraseña" es Obligatorio.',
            ];

            $this->validate($request,$rules,$messages);

            $usuario = DB::table('users')
                ->where('users.id',$request->idresponsable_retiro2)
                ->where('users.clave',$request->responsableclave_retiro2)
                ->first();
            $idresponsable = 0;
            if($usuario!=''){
                $idresponsable = $usuario->id;
            }else{
                return response()->json([
                    'resultado' => 'ERROR',
                    'mensaje'   => 'El usuario y/o la contraseña es incorrecta!!.'
                ]);
            }

            $dt_confirmado = DB::table('cvmovimientointernodinero')->where('idcvmovimientointernodinero',$id)->select('idresponsable', 'idcvarqueocaja_cierre')->first();
            if ($dt_confirmado->idcvarqueocaja_cierre != 0) {
                return response()->json([
                    'resultado' => 'ERROR',
                    'mensaje'   => 'No se puede eliminar el movimiento interno de dinero porque ya ha sido arqueado.'
                ]);
            }
            if ($dt_confirmado->idresponsable != 0) {
                return response()->json([
                    'resultado' => 'ERROR',
                    'mensaje'   => 'No se puede eliminar porque ya ha sido confirmado.'
                ]);
            }

            DB::table('cvmovimientointernodinero')->whereId($id)->update([
               'fecha_eliminado' => now(),
               'idestadoeliminado' => 2,
               'idresponsble_eliminado' => $idresponsable,
            ]);

            DB::table('cvmovimientointernodinero')->where('idcvmovimientointernodinero',$id)->update([
                'fecha_eliminado' => now(),
                'idestadoeliminado' => 2,
                'idresponsble_eliminado' => $idresponsable,
            ]);
          
            return response()->json([
              'resultado' => 'CORRECTO',
              'mensaje'   => 'Se ha elimino correctamente.'
            ]);
        }
        elseif($request->input('view') == 'eliminar_deposito2'){
            $rules = [
                'idresponsable_deposito2' => 'required',          
                'responsableclave_deposito2' => 'required',              
            ];

            $messages = [
                'idresponsable_deposito2.required' => 'El "Responsable" es Obligatorio.',
                'responsableclave_deposito2.required' => 'La "Contraseña" es Obligatorio.',
            ];

            $this->validate($request,$rules,$messages);

            $usuario = DB::table('users')
                ->where('users.id',$request->idresponsable_deposito2)
                ->where('users.clave',$request->responsableclave_deposito2)
                ->first();
            $idresponsable = 0;
            if($usuario!=''){
                $idresponsable = $usuario->id;
            }else{
                return response()->json([
                    'resultado' => 'ERROR',
                    'mensaje'   => 'El usuario y/o la contraseña es incorrecta!!.'
                ]);
            }

            DB::table('cvmovimientointernodinero')->whereId($id)->update([
               'fecha_eliminado' => now(),
               'idestadoeliminado' => 2,
               'idresponsble_eliminado' => $idresponsable,
            ]);

            // DB::table('cvmovimientointernodinero')->whereId($id)->delete();
            return response()->json([
              'resultado' => 'CORRECTO',
              'mensaje'   => 'Se ha elimino correctamente.'
            ]);
        }
    
    }
}
