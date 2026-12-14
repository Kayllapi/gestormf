<?php

namespace App\Http\Controllers\Layouts\Backoffice\Sistema;

use App\Http\Controllers\Controller;
use App\Services\LiquidezPorDia;
use Illuminate\Http\Request;
use DB;
use Auth;
use Carbon\Carbon;
use PDF;

class CvreporteconsolidadoopeinstiController extends Controller
{
    public function index(Request $request,$idtienda)
    {
        //$request->user()->authorizeRoles($request->path(),$idtienda);
        $tienda = DB::table('tienda')->whereId($idtienda)->first();
      
        if($request->input('view') == 'tabla'){
            $agencias = DB::table('tienda')->get();
            return view(sistema_view().'/cvreporteconsolidadoopeinsti/tabla',[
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
            $co_actual = LiquidezPorDia::aplicar(cvconsolidadooperaciones($tienda,$request->idagencia,$request->corte), $request->idagencia, $request->corte);
            $co_actual['efectivo_caja_corte'] = LiquidezPorDia::saldoCajaReporte($tienda, $request->idagencia, $request->corte)
                ?? LiquidezPorDia::saldoCajaConIngresosEgresos($co_actual, $request->idagencia, $request->corte);
            $co_actual['total_efectivo_ejercicio'] = number_format(
                (float) $co_actual['saldos_cuentabanco']
                + (float) $co_actual['saldos_reserva']
                + (float) $co_actual['efectivo_caja_corte']
                + (float) $co_actual['saldos_bienescomprados'],
                2,
                '.',
                ''
            );
            $co_actual['incremental_capital_asignado'] = number_format(
                (float) $co_actual['total_efectivo_ejercicio'] - (float) $co_actual['saldos_capitalasignada'],
                2,
                '.',
                ''
            );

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
                $co_anterior = (object) LiquidezPorDia::aplicar(cvconsolidadooperaciones($tienda, $request->idagencia, $corteAnterior), $request->idagencia, $corteAnterior);
                $co_anterior->efectivo_caja_corte = LiquidezPorDia::saldoCajaReporte($tienda, $request->idagencia, $corteAnterior)
                    ?? LiquidezPorDia::saldoCajaConIngresosEgresos((array) $co_anterior, $request->idagencia, $corteAnterior);
                $co_anterior->total_efectivo_ejercicio = number_format(
                    (float) $co_anterior->saldos_cuentabanco
                    + (float) $co_anterior->saldos_reserva
                    + (float) $co_anterior->efectivo_caja_corte
                    + (float) $co_anterior->saldos_bienescomprados,
                    2,
                    '.',
                    ''
                );
                $co_anterior->incremental_capital_asignado = number_format(
                    (float) $co_anterior->total_efectivo_ejercicio - (float) $co_anterior->saldos_capitalasignada,
                    2,
                    '.',
                    ''
                );
            }

            $pdf = PDF::loadView(sistema_view().'/cvreporteconsolidadoopeinsti/pdf_reporte', compact(
                'co_actual',
                'co_anterior',
            ));
            $pdf->setPaper('A4', 'landscape');
            return $pdf->stream('REPORTE_CONSOLIDADO_OPE_INST.pdf');
        }
    }

    public function update(Request $request, $idtienda, $id)
    {
        
    }


    public function destroy(Request $request, $idtienda, $id)
    {

    }
}
