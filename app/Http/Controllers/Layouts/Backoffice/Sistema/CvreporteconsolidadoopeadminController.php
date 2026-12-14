<?php

namespace App\Http\Controllers\Layouts\Backoffice\Sistema;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use DB;
use Auth;
use Carbon\Carbon;
use PDF;

class CvreporteconsolidadoopeadminController extends Controller
{
    public function index(Request $request,$idtienda)
    {
        //$request->user()->authorizeRoles($request->path(),$idtienda);
        $tienda = DB::table('tienda')->whereId($idtienda)->first();
      
        if($request->input('view') == 'tabla'){
            $agencias = DB::table('tienda')->get();
            return view(sistema_view().'/cvreporteconsolidadoopeadmin/tabla',[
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
        
    }

    public function show(Request $request, $idtienda, $id)
    {
    }

    public function edit(Request $request, $idtienda, $id)
    {
        $tienda = DB::table('tienda')->whereId($idtienda)->first();
        if($request->input('view') == 'pdf_reporte'){
            $co_actual = \App\Services\LiquidezPorDia::aplicar(cvconsolidadooperaciones($tienda,$request->idagencia,$request->corte), $request->idagencia, $request->corte);
            $co_actual['efectivo_caja_corte'] = \App\Services\LiquidezPorDia::saldoCajaReporte($tienda, $request->idagencia, $request->corte)
                ?? \App\Services\LiquidezPorDia::saldoCajaConIngresosEgresos($co_actual, $request->idagencia, $request->corte);
            $arqueoActual = DB::table('cvarqueocaja')->where('idagencia', $request->idagencia)->where('corte', $request->corte)->first();
            if ($arqueoActual) {
                $co_actual['resultado'] = number_format((float) $arqueoActual->total - \App\Services\LiquidezPorDia::saldoContableArqueo($arqueoActual), 2, '.', '');
            } else {
                $co_actual['resultado'] = '0.00';
            }

            $fechaCorte = Carbon::createFromFormat('Y-m-d', $request->corte);
            $fechaAnterior = $fechaCorte->copy()->subDay()->format('Y-m-d');
            $co_anterior = DB::table('cvarqueocaja')
                ->where('idagencia', $request->idagencia)
                ->where('corte', $fechaAnterior)
                ->orderByDesc('id')
                ->first();
            if (!$co_anterior) {
                $ultimo = DB::table('cvarqueocaja')
                    ->where('idagencia', $request->idagencia)
                    ->orderByDesc('id')
                    ->first();

                if ($ultimo && $ultimo->corte >= $request->corte) {
                    $co_anterior = DB::table('cvarqueocaja')
                        ->where('idagencia', $request->idagencia)
                        ->where('corte', '<', $request->corte)
                        ->orderByDesc('corte')
                        ->orderByDesc('id')
                        ->first();
                } else {
                    $co_anterior = $ultimo;
                }
            }

            if ($co_anterior) {
                $corteAnterior = $co_anterior->corte;
                $saldoAnterior = \App\Services\LiquidezPorDia::saldoContableArqueo($co_anterior);
                $diferenciaAnterior = (float) $co_anterior->total - $saldoAnterior;
                $co_anterior = (object) \App\Services\LiquidezPorDia::aplicar(cvconsolidadooperaciones($tienda, $request->idagencia, $corteAnterior), $request->idagencia, $corteAnterior);
                $co_anterior->efectivo_caja_corte = \App\Services\LiquidezPorDia::saldoCajaReporte($tienda, $request->idagencia, $corteAnterior)
                    ?? \App\Services\LiquidezPorDia::saldoCajaConIngresosEgresos((array) $co_anterior, $request->idagencia, $corteAnterior);
                $co_anterior->resultado = number_format($diferenciaAnterior, 2, '.', '');
            }

            $data_actual = DB::table('cvmovimientointernodinero as apertura')
                ->where('apertura.idtienda', $request->idagencia)
                ->where('apertura.idtipomovimientointerno', 5)
                ->where('apertura.idfuenteretiro', 6)
                ->where('apertura.idestadoeliminado', 1)
                ->whereBetween('apertura.fecharegistro', [$request->corte.' 00:00:00', $request->corte.' 23:59:59'])
                ->whereExists(function ($query) use ($request) {
                    $query->selectRaw('1')
                        ->from('cvmovimientointernodinero as deposito')
                        ->whereColumn('deposito.idcvmovimientointernodinero', 'apertura.id')
                        ->whereColumn('deposito.idtienda', 'apertura.idtienda')
                        ->where('deposito.idtipomovimientointerno', 6)
                        ->where('deposito.idfuenteretiro', 1)
                        ->where('deposito.idestadoeliminado', 1)
                        ->where('deposito.idresponsable', '<>', 0)
                        ->whereBetween('deposito.fecharegistro', [$request->corte.' 00:00:00', $request->corte.' 23:59:59']);
                })
                ->select('apertura.*')
                ->first();

            $pdf = PDF::loadView(sistema_view().'/cvreporteconsolidadoopeadmin/pdf_reporte', compact(
                'co_actual',
                'co_anterior',
                'data_actual',
            ));
            $pdf->setPaper('A4', 'landscape');
            return $pdf->stream('REPORTE_CONSOLIDADO_OPE_ADMIN.pdf');
        }
        else if($request->input('view') == 'validar_limites') {
            $co_actual = cvconsolidadooperaciones($tienda,$request->idagencia,$request->corte);
            if ($co_actual['saldos_reserva'] > $tienda->credito_limitemaximo_reserva) {
                $calculo = $co_actual['saldos_reserva'] - $tienda->credito_limitemaximo_reserva;
                $mensaje = 'El saldo de Reserva CF excede el límite máximo permitido. Depositar a Banco: '.number_format($calculo, 2, '.', ',');
                return $mensaje;
            }
        }
    }

    public function update(Request $request, $idtienda, $id)
    {
        
    }


    public function destroy(Request $request, $idtienda, $id)
    {

    }
}
