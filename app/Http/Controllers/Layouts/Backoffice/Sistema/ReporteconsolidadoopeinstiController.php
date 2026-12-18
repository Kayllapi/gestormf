<?php

namespace App\Http\Controllers\Layouts\Backoffice\Sistema;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use DB;
use Auth;
use Carbon\Carbon;
use PDF;

class ReporteconsolidadoopeinstiController extends Controller
{
    public function index(Request $request,$idtienda)
    {
        //$request->user()->authorizeRoles($request->path(),$idtienda);
        $tienda = DB::table('tienda')->whereId($idtienda)->first();
      
        if($request->input('view') == 'tabla'){
            
            $agencias = DB::table('tienda')->get();
            return view(sistema_view().'/reporteconsolidadoopeinsti/tabla',[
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
          $co_actual = \App\Services\LiquidezPorDia::separarAperturas(
              (new \App\Services\ReporteModuloCreditos())->generarDatosReporte($tienda, $request->idagencia, $request->corte),
              $request->idagencia,
              $request->corte,
              true
          );
            $fechaCorte = Carbon::createFromFormat('Y-m-d', $request->corte);
            $fechaAnterior = $fechaCorte->copy()->subDay()->format('Y-m-d');
            $co_anterior = DB::table('arqueocaja')
                ->where('idagencia', $request->idagencia)
                ->where('corte', $fechaAnterior)
                ->orderByDesc('id')
                ->first();
            if (!$co_anterior) {
                $ultimo = DB::table('arqueocaja')
                    ->where('idagencia', $request->idagencia)
                    ->orderByDesc('id')
                    ->first();

                if ($ultimo && $ultimo->corte >= $request->corte) {
                    $co_anterior = DB::table('arqueocaja')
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
                $co_anterior = (object) \App\Services\LiquidezPorDia::separarAperturas(
                    (new \App\Services\ReporteModuloCreditos())->generarDatosReporte($tienda, $request->idagencia, $corteAnterior),
                    $request->idagencia,
                    $corteAnterior,
                    true
                );
            }

          $data_actual = DB::table('arqueocaja')
              ->where('idagencia',$request->idagencia)
              ->where('corte',$request->corte)
              ->first();
          $html = view(sistema_view().'/reporteconsolidadoopeinsti/pdf_reporte',[
              'co_actual' => $co_actual,
              'co_anterior' => $co_anterior,
              'data_actual' => $data_actual,
          ])->render();
          $pdf = PDF::loadHTML(\App\Services\RedondeoImportesPdf::aplicar($html));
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

