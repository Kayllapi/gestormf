<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class VencimientoOperacionesDiarias
{
    public static function aplicar(): void
    {
        $ahora = Carbon::now();
        $inicioHoy = $ahora->copy()->startOfDay();
        $limitePropuestas = $ahora->format('H:i:s') === '23:59:59'
            ? $ahora->copy()->endOfDay()
            : $inicioHoy->copy()->subSecond();

        DB::transaction(function () use ($inicioHoy, $limitePropuestas) {
            DB::table('credito_descuentocuota')
                ->where('idestadocredito_descuentocuota', 1)
                ->where('fecharegistro', '<', $inicioHoy)
                ->delete();

            DB::table('credito')
                ->whereIn('estado', ['PROCESO', 'APROBADO'])
                ->where('fecha_proceso', '<=', $limitePropuestas)
                ->lockForUpdate()
                ->orderBy('id')
                ->chunkById(500, function ($creditos) {
                    $ids = $creditos->pluck('id');
                    DB::table('credito')->whereIn('id', $ids)->update([
                        'aprobacion_tipo_validacion' => '',
                        'aprobacion_nivel_validacion' => 0,
                        'estado' => 'PENDIENTE',
                    ]);
                    DB::table('credito_aprobacion')->whereIn('idcredito', $ids)->delete();
                    DB::table('credito_formapago')->whereIn('idcredito', $ids)->delete();
                });
        });
    }
}