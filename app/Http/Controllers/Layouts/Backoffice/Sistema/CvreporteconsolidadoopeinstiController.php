<?php

namespace App\Http\Controllers\Layouts\Backoffice\Sistema;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use DB;
use Carbon\Carbon;
use PDF;

class CvreporteconsolidadoopeinstiController extends Controller
{
    public function index(Request $request,$idtienda)
    {
        $tienda = DB::table('tienda')->whereId($idtienda)->first();
      
        if($request->input('view') == 'tabla'){
            $agencias = DB::table('tienda')->get();
            return view(sistema_view().'/cvreporteconsolidadoopeinsti/tabla',[
                'tienda' => $tienda,
                'agencias' => $agencias,
            ]);
        }
    }

    public function edit(Request $request, $idtienda, $id)
    {
        $tienda = DB::table('tienda')->whereId($idtienda)->first();
        if($request->input('view') == 'pdf_reporte'){
            $reporteModuloVentas = new \App\Services\ReporteModuloVentas();
            $co_actual = $reporteModuloVentas->generarDatosReporte($tienda, $request->idagencia, $request->corte);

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
                $co_anterior = (object) $reporteModuloVentas->generarDatosReporte($tienda, $request->idagencia, $corteAnterior);
            }

            $pdf = PDF::loadView(sistema_view().'/cvreporteconsolidadoopeinsti/pdf_reporte', compact(
                'co_actual',
                'co_anterior',
            ));
            $pdf->setPaper('A4', 'landscape');
            return $pdf->stream('REPORTE_CONSOLIDADO_OPE_INST.pdf');
        }
    }
}
