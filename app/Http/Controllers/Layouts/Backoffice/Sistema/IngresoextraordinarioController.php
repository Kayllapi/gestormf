<?php

namespace App\Http\Controllers\Layouts\Backoffice\Sistema;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use DB;
use Auth;
use PDF;
use Carbon\Carbon;

class IngresoextraordinarioController extends Controller
{
    public function __construct()
    {
       
    }
    public function index(Request $request,$idtienda)
    {
        //$request->user()->authorizeRoles($request->path(),$idtienda);
        $tienda = DB::table('tienda')->whereId($idtienda)->first();
      
        if($request->input('view') == 'tabla'){
            return view(sistema_view().'/ingresoextraordinario/tabla',[
              'validacionDiaria' => validacionDiaria($idtienda, true),
                'tienda' => $tienda
            ]);
        }
            
    }
  
    public function create(Request $request,$idtienda)
    {
        
        $tienda = DB::table('tienda')->whereId($idtienda)->first();
        
        if($request->view == 'registrar') {
            
            $bancos = DB::table('banco')->where('estado','ACTIVO')->where('idtienda',$idtienda)->get();
            $s_sustento_comprobante = DB::table('s_sustento_comprobante')->where('idtipo',1)->get();
            $credito_tipoformapago = DB::table('credito_tipoformapago')->get();
          
            return view(sistema_view().'/ingresoextraordinario/create',[
                'tienda' => $tienda,
                'bancos' => $bancos,
                's_sustento_comprobante' => $s_sustento_comprobante,
                'credito_tipoformapago' => $credito_tipoformapago,
            ]);
        }
    }
  
    public function store(Request $request, $idtienda)
    {
        //$request->user()->authorizeRoles($request->path(),$idtienda);
      
        if($request->input('view') == 'registrar') {
            $validacionDiaria = validacionDiaria(user_permiso()->idtienda, true);
            if (!$validacionDiaria['arqueocaja'] || !$validacionDiaria['cierre_caja']) {
                $fecha = Carbon::parse($validacionDiaria['fechacorte'])->format('d-m-Y');
                $mensaje = !$validacionDiaria['arqueocaja'] ? 'Falta arquear caja ' : 'Falta cerrar caja ';
                return response()->json(['resultado' => 'ERROR', 'mensaje' => $mensaje.$fecha.'!!']);
            }
            if (!$validacionDiaria['apertura_hoy']) {
                return response()->json(['resultado' => 'ERROR', 'mensaje' => 'Falta aperturar caja.']);
            }

            $rules = [
                'sustento_comprobante' => 'required',
                'monto' => 'required', 
                'descripcion' => 'required',        
            ];
          
            $messages = [
                'sustento_comprobante.required' => 'El Campo Sustento Comprobante es Obligatorio.',
                'monto.required' => 'El "Monto" es Obligatorio.',
                'descripcion.required' => 'La "Descricpión" es Obligatorio.',
            ];
            $this->validate($request,$rules,$messages);
          
            if($request->idformapago==2){
                $rules = [
                    'idbanco' => 'required',                  
                    'numerooperacion' => 'required',                       
                ];

                $messages = [
                    'idbanco.required' => 'El Campo Banco es Obligatorio.',
                    'numerooperacion.required' => 'El Campo Número de Operación es Obligatorio.',
                ];
                $this->validate($request,$rules,$messages);
            }
          
            $ingresoextraordinario = DB::table('ingresoextraordinario')
                ->orderBy('ingresoextraordinario.codigo','desc')
                ->limit(1)
                ->first();
            $codigo = 1;
            if($ingresoextraordinario!=''){
                $codigo = $ingresoextraordinario->codigo+1;
            }

            $bancoo = DB::table('banco')->where('banco.id',$request->idbanco)->first();

            $banco = '';
            $cuenta = '';
            if($bancoo!=''){
                $banco = $bancoo->nombre;
                $cuenta = $bancoo->cuenta;
            }
          
            DB::table('ingresoextraordinario')->insert([
                'fecharegistro' => now(),
                'fechapago' => now(),
                'codigoprefijo' => 'OI',
                'codigo' => $codigo,
                'monto' => $request->input('monto'),
                'descripcion' => $request->input('descripcion'),
                's_idsustento_comprobante' => $request->input('sustento_comprobante'),
              
                'numerooperacion' => $request->numerooperacion!=''?$request->numerooperacion:'',
                'banco' => $banco,
                'cuenta' => $cuenta,
                'idbanco' => $request->idbanco!=''?$request->idbanco:0,
                'idformapago' => $request->idformapago,
                'idresponsable' => Auth::user()->id,
                'idtienda' => user_permiso()->idtienda,
                'idestadoeliminado' => 1,
                'idestado' => 1,
            ]);

          
            return response()->json([
                'resultado' => 'CORRECTO',
                'mensaje'   => 'Se ha registrado correctamente.'
            ]);
        }
    }

    public function show(Request $request, $idtienda, $id)
    {
        if($id=='show_table'){

            $where = [];
            if($request->input('fechainicio') != ''){
                $where[] = ['ingresoextraordinario.fechapago','>=',$request->fechainicio.' 00:00:00'];
            }
            if($request->input('fechafin') != ''){
                $where[] = ['ingresoextraordinario.fechapago','<=',$request->fechafin.' 23:59:59']; 
            }
          
            $ingresoextraordinario = DB::table('ingresoextraordinario')
                ->join('s_sustento_comprobante','s_sustento_comprobante.id','ingresoextraordinario.s_idsustento_comprobante')
                ->join('credito_tipoformapago','credito_tipoformapago.id','ingresoextraordinario.idformapago')
                ->join('users as responsable','responsable.id','ingresoextraordinario.idresponsable')
                ->where('ingresoextraordinario.idestadoeliminado',1)
                ->where('ingresoextraordinario.idtienda',$idtienda)
                ->where($where)
                ->select(
                    'ingresoextraordinario.*',
                    's_sustento_comprobante.nombre as s_sustento_comprobantenombre',
                    'credito_tipoformapago.nombre as credito_tipoformapagonombre',
                    'responsable.codigo as codigo_responsable',
                )
                ->orderBy('ingresoextraordinario.id','ASC')
                ->get();

            // Precarga del responsable de la validacion: evita 1 consulta por fila dentro del foreach.
            $usuarios_validar = DB::table('users')
                ->whereIn('id',$ingresoextraordinario->where('idformapago',2)->where('validar_estado',1)->pluck('validar_responsable')->unique())
                ->pluck('codigo','id');

            $total = 0;
            $total_caja = 0;
            $total_banco = 0;
            $html = '';
            foreach($ingresoextraordinario as $key => $value){
                $fechapago = date_format(date_create($value->fechapago),"d-m-Y H:i:s A");
                $cuenta = $value->banco!=''?$value->banco.' - ***'.substr($value->cuenta, -5).' ('.$value->numerooperacion.')':'';

                $btn_validar = '';
                if($value->idformapago==2){
                    $btn_validar = "<button type='button' class='btn btn-success' onclick='validar({$value->id})'><i class='fa-solid fa-check'></i> Validar</button>";
                    if($value->validar_estado==1){
                        $btn_validar = "<i class='fa-solid fa-check'></i> (".$usuarios_validar->get($value->validar_responsable).")";
                    }
                }
              
                $html .= "<tr data-valor-columna='{$value->id}' onclick='show_data(this)'>
                              <td>".($key+1)."</td>
                              <td>{$value->codigoprefijo}{$value->codigo}</td>
                              <td style='text-align: right;'>".number_format($value->monto, 2, '.', ',')."</td>
                              <td>{$fechapago}</td>
                              <td>{$value->descripcion}</td>
                              <td>{$value->s_sustento_comprobantenombre}</td>
                              <td>{$value->credito_tipoformapagonombre}</td>
                              <td>{$cuenta}</td>
                              <td style='width: 100px;'>{$btn_validar}</td>
                              <td>{$value->codigo_responsable}</td>
                          </tr>";
                $total = $total+$value->monto;
                if($value->idformapago==1){
                    $total_caja = $total_caja+$value->monto;
                }elseif($value->idformapago==2){
                    $total_banco = $total_banco+$value->monto;
                }
            }
          
          if(count($ingresoextraordinario)==0){
              $html.= '<tr><td colspan="11" style="text-align: center;font-weight: bold;">No hay ningún dato!!</td></tr>';
          }
              $html .= '
                <tr style="position: sticky;bottom: -1px;z-index:1;">
                  <th style="text-align:center;" colspan="10">RESUMEN: &nbsp;&nbsp;&nbsp Total (S/.): '.number_format($total, 2, '.', ',').' &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
                  Caja (S/.): '.number_format($total_caja, 2, '.', ',').' &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
                  Banco (S/.): '.number_format($total_banco, 2, '.', ',').'</th>
                </tr>';
          
            return array(
              'html' => $html
            );
        }
        
    }

    public function edit(Request $request, $idtienda, $id)
    {
        
      
      $tienda = DB::table('tienda')->whereId($idtienda)->first();
  
      
      $ingresoextraordinario = DB::table('ingresoextraordinario')
                      ->where('ingresoextraordinario.id',$id)
                      ->select(
                          'ingresoextraordinario.*',
                      )
                      ->orderBy('ingresoextraordinario.id','desc')
                      ->first();
      
      if($request->input('view') == 'editar'){
            
            $bancos = DB::table('banco')->where('estado','ACTIVO')->where('idtienda',$idtienda)->get();
            $s_sustento_comprobante = DB::table('s_sustento_comprobante')->where('idtipo',1)->get();
            $credito_tipoformapago = DB::table('credito_tipoformapago')->get();
        
        return view(sistema_view().'/ingresoextraordinario/edit',[
          'tienda' => $tienda,
          'ingresoextraordinario' => $ingresoextraordinario,
          'idtienda' => $idtienda,
                'bancos' => $bancos,
                's_sustento_comprobante' => $s_sustento_comprobante,
                'credito_tipoformapago' => $credito_tipoformapago,
                'esCreditoCastigado' => DB::table('s_sustento_comprobante')
                    ->where('id', $ingresoextraordinario->s_idsustento_comprobante)
                    ->where('nombre', 'Credito Castigado')->exists(),
        ]);
      } 
      elseif($request->input('view') == 'eliminar'){
            abort_if(DB::table('s_sustento_comprobante')
                ->where('id', $ingresoextraordinario->s_idsustento_comprobante)
                ->where('nombre', 'Credito Castigado')->exists(), 403);
            
            $usuarios = DB::table('users')
                ->join('users_permiso','users_permiso.idusers','users.id')
                ->join('permiso','permiso.id','users_permiso.idpermiso')
                ->whereIn('users_permiso.idpermiso',[2])
                ->where('users_permiso.idtienda',$idtienda)
                ->select('users.*','permiso.nombre as nombrepermiso')
                ->get();
        
        return view(sistema_view().'/ingresoextraordinario/delete',[
          'tienda' => $tienda,
          'ingresoextraordinario' => $ingresoextraordinario,
          'usuarios' => $usuarios,
        ]);
      }
        else if($request->input('view') == 'exportar') {
            return view(sistema_view().'/ingresoextraordinario/exportar',[
                'tienda' => $tienda,
                'fechainicio' => $request->fechainicio,
                'fechafin' => $request->fechafin,
            ]);
        }
        else if( $request->input('view') == 'exportar_pdf' ){

            $where = [];
            if($request->input('fechainicio') != ''){
                $where[] = ['ingresoextraordinario.fechapago','>=',$request->fechainicio.' 00:00:00'];
            }
            if($request->input('fechafin') != ''){
                $where[] = ['ingresoextraordinario.fechapago','<=',$request->fechafin.' 23:59:59']; 
            }
          
            $ingresoextraordinario = DB::table('ingresoextraordinario')
                ->join('s_sustento_comprobante','s_sustento_comprobante.id','ingresoextraordinario.s_idsustento_comprobante')
                ->join('credito_tipoformapago','credito_tipoformapago.id','ingresoextraordinario.idformapago')
                ->join('users as responsable','responsable.id','ingresoextraordinario.idresponsable')
                ->where('ingresoextraordinario.idestadoeliminado',1)
                ->where($where)
                ->where('ingresoextraordinario.idtienda', $idtienda)
                ->select(
                    'ingresoextraordinario.*',
                    's_sustento_comprobante.nombre as s_sustento_comprobantenombre',
                    'credito_tipoformapago.nombre as credito_tipoformapagonombre',
                    'responsable.codigo as codigo_responsable',
                )
                ->orderBy('ingresoextraordinario.id','ASC')
                ->get();
        
            $pdf = PDF::loadView(sistema_view().'/ingresoextraordinario/exportar_pdf',[
                'tienda' => $tienda,
                'ingresoextraordinario' => $ingresoextraordinario,
                'fechainicio' => $request->fechainicio,
                'fechafin' => $request->fechafin,
            ]); 
            $pdf->setPaper('A4', 'landscape');
            return $pdf->stream('GESTION_COBRANZA.pdf');
        } 

        elseif($request->input('view') == 'validar') {
            $usuarios = DB::table('users')
                ->join('users_permiso','users_permiso.idusers','users.id')
                ->join('permiso','permiso.id','users_permiso.idpermiso')
                ->whereIn('users_permiso.idpermiso',[1,2])
                ->where('users_permiso.idtienda',$idtienda)
                ->select('users.*','permiso.id as idpermiso','permiso.nombre as nombrepermiso')
                ->get();
            return view(sistema_view().'/ingresoextraordinario/validar',[
                'tienda' => $tienda,
                'usuarios' => $usuarios,
                'idingresoextraordinario' => $id,
            ]);
        }
       
    }

    public function update(Request $request, $idtienda, $id)
    {
        
        // $request->user()->authorizeRoles($request->path(),$idtienda);
        if($request->input('view') == 'editar') {

            $rules = [
                'nombre' => 'required',               
            ];
          
            $messages = [
                'nombre.required' => 'El "Nombre" es Obligatorio.',
            ];
            $this->validate($request,$rules,$messages);
          
            DB::table('ingresoextraordinario')->whereId($id)->update([
               'nombre' => $request->input('nombre'),
               'estado' => $request->input('estado'),
            ]);
          
          
            return response()->json([
                'resultado' => 'CORRECTO',
                'mensaje'   => 'Se ha actualizado correctamente.'
            ]);
        }
    
        elseif($request->input('view') == 'validar'){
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
          
            DB::table('ingresoextraordinario')->whereId($id)->update([
                'validar_estado' => 1,
                'validar_responsable' => $request->idresponsable,
                'validar_responsable_permiso' => $request->idresponsable_permiso,
                'validar_fecha' => now(),
            ]);
          
            return response()->json([
              'resultado' => 'CORRECTO',
              'mensaje'   => 'Se ha validado correctamente.',
              'idresponsable'   => $idresponsable
            ]);
        }
    }


    public function destroy(Request $request, $idtienda, $id)
    {
//         $request->user()->authorizeRoles($request->path(),$idtienda);
      if( $request->input('view') == 'eliminar' ){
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
        
            $actualizados = DB::table('ingresoextraordinario')->where('id', $id)->where('idtienda', $idtienda)
                ->whereNotExists(function ($query) {
                    $query->selectRaw('1')->from('s_sustento_comprobante')
                        ->whereColumn('s_sustento_comprobante.id', 'ingresoextraordinario.s_idsustento_comprobante')
                        ->where('s_sustento_comprobante.nombre', 'Credito Castigado');
                })->update([
               'fecha_eliminado' => now(),
               'idestadoeliminado' => 2,
               'idresponsble_eliminado' => $idresponsable,
            ]);
            if (!$actualizados) {
                return response()->json([
                    'resultado' => 'ERROR',
                    'mensaje' => 'No se puede eliminar este ingreso.',
                ]);
            }
        
            //DB::table('ingresoextraordinario')->whereId($id)->delete();
            return response()->json([
              'resultado' => 'CORRECTO',
              'mensaje'   => 'Se ha elimino correctamente.'
            ]);
      }
      
    
    }
}
