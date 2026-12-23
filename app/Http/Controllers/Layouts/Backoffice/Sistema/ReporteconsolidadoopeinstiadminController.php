<?php

namespace App\Http\Controllers\Layouts\Backoffice\Sistema;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use DB;
use Auth;
use Carbon\Carbon;
use PDF;

class ReporteconsolidadoopeinstiadminController extends Controller
{
    private function aplicarSaldoAperturaCierre(array $consolidado, $idagencia, string $corte): array
    {
        $saldo = \App\Services\LiquidezPorDia::saldoAperturaCierre($idagencia, $corte, false);
        if ($saldo !== null) {
            $consolidado['efectivo_caja_corte'] = number_format($saldo, 2, '.', '');
        }

        return $consolidado;
    }

    public function index(Request $request,$idtienda)
    {
        //$request->user()->authorizeRoles($request->path(),$idtienda);
        $tienda = DB::table('tienda')->whereId($idtienda)->first();
      
        if($request->input('view') == 'tabla'){
            
            $agencias = DB::table('tienda')->get();
            return view(sistema_view().'/reporteconsolidadoopeinstiadmin/tabla',[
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
        if ($request->input('view') == 'validar_limites') {
            $request->validate(['corte' => 'required|date_format:Y-m-d']);
            abort_if(!$tienda, 404);
            // $consolidado = consolidadooperaciones($tienda, $idtienda, $request->corte);
            $consolidado = $this->aplicarSaldoAperturaCierre(
                \App\Services\LiquidezPorDia::aplicar(
                    (new \App\Services\ReporteModuloCreditos())->generarDatosReporte($tienda, $idtienda, $request->corte),
                    $idtienda,
                    $request->corte,
                    false
                ),
                $idtienda,
                $request->corte
            );
            $saldo = (float) $consolidado['saldos_reserva'];
            $limite = (float) $tienda->compra_limitemaximo_reserva;
            $mensaje = null;
            if ($saldo > $limite) {
                $excedente = number_format(round($saldo - $limite, 1), 2, '.', '');
                $mensaje = 'El saldo de Reserva CF excede el límite máximo permitido. Depositar a Banco: '.$excedente;
            }

            return response()->json(['mensaje' => $mensaje]);
        }
        else if($request->input('view') == 'pdf_reporte'){
          $co_actual = \App\Services\LiquidezPorDia::separarAperturas(
              (new \App\Services\ReporteModuloCreditos())->generarDatosReporte($tienda, $request->idagencia, $request->corte),
              $request->idagencia,
              $request->corte
          );
          $saldoCierre = \App\Services\LiquidezPorDia::saldoAperturaCierre($request->idagencia, $request->corte, false);
          if ($saldoCierre !== null) $co_actual['efectivo_caja_corte'] = number_format($saldoCierre, 2, '.', '');
          $arqueoActual = DB::table('arqueocaja')->where('idagencia', $request->idagencia)->where('corte', $request->corte)->first();
          if ($arqueoActual) {
              $co_actual['resultado'] = number_format((float) $arqueoActual->total - \App\Services\LiquidezPorDia::saldoContableArqueo($arqueoActual), 2, '.', '');
          } else {
              $co_actual['resultado'] = '0.00';
          }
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
                $saldoAnterior = \App\Services\LiquidezPorDia::saldoContableArqueo($co_anterior);
                $diferenciaAnterior = (float) $co_anterior->total - $saldoAnterior;
                $co_anterior = (object) \App\Services\LiquidezPorDia::separarAperturas(
                    (new \App\Services\ReporteModuloCreditos())->generarDatosReporte($tienda, $request->idagencia, $corteAnterior),
                    $request->idagencia,
                    $corteAnterior
                );
                $saldoCierreAnterior = \App\Services\LiquidezPorDia::saldoAperturaCierre($request->idagencia, $corteAnterior, false);
                if ($saldoCierreAnterior !== null) $co_anterior->efectivo_caja_corte = number_format($saldoCierreAnterior, 2, '.', '');
                $co_anterior->resultado = number_format($diferenciaAnterior, 2, '.', '');
            }

          $data_actual = DB::table('movimientointernodinero')
              ->where('idtienda', $request->idagencia)
              ->where('idtipomovimientointerno', 5)
              ->where('idfuenteretiro', 6)
              ->where('idestadoeliminado', 1)
              ->whereBetween('fecharegistro', [$request->corte.' 00:00:00', $request->corte.' 23:59:59'])
              ->first();
          $html = view(sistema_view().'/reporteconsolidadoopeinstiadmin/pdf_reporte',[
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
