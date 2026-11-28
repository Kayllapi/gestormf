<?php

namespace App\Http\Controllers\Layouts\Backoffice\Sistema;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AsignaciondeCuentaController extends Controller
{
    private function cuentas($agencia, $asesor)
    {
        return DB::table('credito')
            ->where('credito.idtienda', $agencia)
            ->where('credito.estado', 'DESEMBOLSADO')
            ->where('credito.idestadocredito', 1)
            ->where('credito.castigo_estado', 'CONFIRMADO')
            ->when((string) $asesor !== '0', fn ($query) => $query->where('credito.idusuariocobranza', $asesor));
    }

    public function index(Request $request, $idtienda)
    {
        if ($request->input('view') === 'tabla') {
            return view(sistema_view().'/asignaciondecuenta/tabla', [
                'tienda' => DB::table('tienda')->whereId($idtienda)->first(),
                'agencias' => DB::table('tienda')->get(),
            ]);
        }
    }

    public function store(Request $request, $idtienda)
    {
        if ($request->input('view') !== 'enviar') {
            return;
        }

        $request->validate([
            'idagencia' => 'required|integer|min:1',
            'idasesororigen' => 'required|integer|min:0',
            'idasesordestino' => 'required|integer|min:1|different:idasesororigen',
            'check_origen' => 'required|json',
        ]);
        $ids = json_decode($request->check_origen, true);
        if (!is_array($ids) || !$ids || count($ids) !== count(array_unique($ids, SORT_REGULAR)) || collect($ids)->contains(fn ($id) => !is_numeric($id) || (int) $id <= 0 || (string) (int) $id !== (string) $id)) {
            throw ValidationException::withMessages(['check_origen' => 'Seleccione cuentas válidas.']);
        }

        DB::transaction(function () use ($request, $ids) {
            $destinoValido = DB::table('users_permiso')
                ->where('idtienda', $request->idagencia)
                ->where('idusers', $request->idasesordestino)
                ->where('idpermiso', 12)->exists();
            if (!$destinoValido) {
                throw ValidationException::withMessages(['idasesordestino' => 'Seleccione un ejecutivo de cobranza de la agencia.']);
            }

            $cuentas = $this->cuentas($request->idagencia, $request->idasesororigen)
                ->whereIn('credito.id', $ids)->lockForUpdate()->pluck('credito.id');
            if ($cuentas->count() !== count($ids)) {
                throw ValidationException::withMessages(['check_origen' => 'Algunas cuentas ya no pertenecen al origen seleccionado. Actualice la tabla.']);
            }
            DB::table('credito')->whereIn('id', $cuentas)->update(['idusuariocobranza' => $request->idasesordestino]);
        });

        return response()->json(['resultado' => 'CORRECTO', 'mensaje' => 'Se ha asignado correctamente.']);
    }

    public function show(Request $request, $idtienda, $id)
    {
        if (in_array($id, ['showcliente_origen', 'showcliente_destino'], true)) {
            $asesor = $id === 'showcliente_origen' ? $request->idasesororigen : $request->idasesordestino;
            if (!$request->idagencia || $asesor === null || $asesor === '') {
                return response()->json(['data' => []]);
            }
            $cuentas = $this->cuentas($request->idagencia, $asesor)
                ->join('users as cliente', 'cliente.id', '=', 'credito.idcliente')
                ->select('credito.id', 'credito.cuenta', 'cliente.nombrecompleto', 'cliente.identificacion')
                ->orderBy('cliente.nombrecompleto')->orderBy('credito.id')->get();
            return response()->json(['data' => $cuentas->values()->map(fn ($cuenta, $index) => [
                'id' => $cuenta->id,
                'orden' => $index + 1,
                'nombre' => $cuenta->nombrecompleto,
                'doc' => $cuenta->identificacion,
                'cuenta' => 'C'.str_pad($cuenta->cuenta, 8, '0', STR_PAD_LEFT),
            ])]);
        }

    }
}
