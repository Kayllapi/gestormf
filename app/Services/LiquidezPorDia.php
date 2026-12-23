<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class LiquidezPorDia
{
    public static function corteUltimoMovimientoCaja($agencia, string $corte): ?string
    {
        $tabla = 'cvmovimientointernodinero';
        $padre = 'idcvmovimientointernodinero';
        $movimiento = DB::table($tabla.' as movimiento')
            ->where('movimiento.idtienda', $agencia)
            ->where('movimiento.idestadoeliminado', 1)
            ->where('movimiento.idtipomovimientointerno', 5)
            ->whereIn('movimiento.idfuenteretiro', [6, 8])
            ->where('movimiento.fecharegistro', '<=', $corte.' 23:59:59')
            ->whereExists(function ($query) use ($tabla, $padre) {
                $query->selectRaw('1')->from($tabla.' as deposito')
                    ->whereColumn('deposito.'.$padre, 'movimiento.id')
                    ->where('deposito.idtipomovimientointerno', 6)
                    ->whereRaw('((movimiento.idfuenteretiro = 6 AND deposito.idfuenteretiro = 1) OR (movimiento.idfuenteretiro = 8 AND deposito.idfuenteretiro = 3))')
                    ->where('deposito.idestadoeliminado', 1)
                    ->where('deposito.idresponsable', '<>', 0);
            })
            ->orderByDesc('movimiento.fecharegistro')
            ->orderByDesc('movimiento.id')
            ->first(['movimiento.idfuenteretiro', 'movimiento.fecharegistro']);

        return $movimiento
            ? Carbon::parse($movimiento->fecharegistro)->toDateString()
            : null;
    }

    public static function saldoCajaReporte($tienda, $agencia, string $corte): ?string
    {
        $corteCaja = self::corteUltimoMovimientoCaja($agencia, $corte);
        if (!$corteCaja) {
            return null;
        }

        $consolidado = self::aplicar(
            cvconsolidadooperaciones($tienda, $agencia, $corteCaja),
            $agencia,
            $corteCaja
        );

        return self::saldoCajaConIngresosEgresos($consolidado, $agencia, $corteCaja);
    }

    public static function saldoAperturaCierre($agencia, string $corte, bool $compraVenta = true): ?float
    {
        $tabla = $compraVenta ? 'cvmovimientointernodinero' : 'movimientointernodinero';
        $padre = $compraVenta ? 'idcvmovimientointernodinero' : 'idmovimientointernodinero';
        $movimiento = DB::table($tabla.' as retiro')
            ->where('retiro.idtienda', $agencia)
            ->where('retiro.idestadoeliminado', 1)
            ->where('retiro.idtipomovimientointerno', 5)
            ->whereIn('retiro.idfuenteretiro', [6, 8])
            ->where('retiro.fecharegistro', '<=', $corte.' 23:59:59')
            ->whereExists(function ($query) use ($tabla, $padre) {
                $query->selectRaw('1')->from($tabla.' as deposito')
                    ->whereColumn('deposito.'.$padre, 'retiro.id')
                    ->where('deposito.idestadoeliminado', 1)
                    ->where('deposito.idresponsable', '<>', 0);
            })
            ->orderByRaw('DATE(retiro.fecharegistro) DESC')
            ->orderByDesc('retiro.idfuenteretiro')
            ->orderByDesc('retiro.fecharegistro')
            ->orderByDesc('retiro.id')
            ->first(['retiro.idfuenteretiro', 'retiro.monto', 'retiro.fecharegistro']);

        if (!$movimiento) {
            return null;
        }

        if ((int) $movimiento->idfuenteretiro === 8) {
            $fechaMovimiento = Carbon::parse($movimiento->fecharegistro);
            $apertura = DB::table($tabla.' as apertura')
                ->where('apertura.idtienda', $agencia)
                ->where('apertura.idestadoeliminado', 1)
                ->where('apertura.idtipomovimientointerno', 5)
                ->where('apertura.idfuenteretiro', 6)
                ->whereBetween('apertura.fecharegistro', [
                    $fechaMovimiento->copy()->startOfDay(),
                    $fechaMovimiento->copy()->endOfDay(),
                ])
                ->whereExists(function ($query) use ($tabla, $padre) {
                    $query->selectRaw('1')->from($tabla.' as deposito')
                        ->whereColumn('deposito.'.$padre, 'apertura.id')
                        ->where('deposito.idestadoeliminado', 1)
                        ->where('deposito.idresponsable', '<>', 0);
                })
                ->orderByDesc('apertura.fecharegistro')
                ->orderByDesc('apertura.id')
                ->first(['apertura.monto']);

            return $apertura
                ? round((float) $apertura->monto - (float) $movimiento->monto, 2)
                : 0.0;
        }

        return (float) $movimiento->monto;
    }

    public static function saldoCierreCaja(array $consolidado, $agencia, string $corte, bool $compraVenta = true): float
    {
        return self::saldoAperturaCierre($agencia, $corte, $compraVenta)
            ?? (float) $consolidado['saldos_caja'];
    }

    public static function saldoCajaConIngresosEgresos(array $consolidado, $agencia, string $corte): string
    {
        $saldo = self::saldoCierreCaja($consolidado, $agencia, $corte)
            + (float) $consolidado['ingresoyegresocaja_ingreso_cvventa']
            + (float) $consolidado['ingresoyegresocaja_ingreso_incrementocapital']
            + (float) $consolidado['ingresoyegresocaja_ingreso_ingresosextraordinarios']
            - (float) $consolidado['ingresoyegresocaja_egreso_cvcompra']
            - (float) $consolidado['ingresoyegresocaja_egreso_reduccioncapital']
            - (float) $consolidado['ingresoyegresocaja_egreso_gastosadministrativosyoperativos'];

        return number_format($saldo, 2, '.', '');
    }

    public static function montoCierreCoincide($monto, float $saldo): bool
    {
        return is_numeric($monto) && round((float) $monto, 2) === round($saldo, 2);
    }

    public static function saldoContableArqueo(object $arqueo): float
    {
        $total = (float) $arqueo->total;
        if ($arqueo->efectivo_caja_arqueo !== null && $arqueo->resultado !== null
            && round((float) $arqueo->efectivo_caja_arqueo, 2) === round($total, 2)) {
            return round($total - (float) $arqueo->resultado, 2);
        }

        return (float) $arqueo->efectivo_caja_corte;
    }

    public static function separarAperturas(array $consolidado, $agencia, string $corte, bool $soloDia = false): array
    {
        $liquidez = self::aplicar($consolidado, $agencia, $corte, false, $soloDia);
        $total = (float) $consolidado['habilitacion_gestion_liquidez1'];
        foreach (['ret_reservacf_caja' => 1, 'ret_caja_reservacf' => 1, 'dep_caja_reservacf' => -1, 'dep_reservacf_caja' => -1] as $clave => $signo) {
            $total += $signo * ((float) $liquidez[$clave] - (float) $consolidado[$clave]);
            $consolidado[$clave] = $liquidez[$clave];
        }
        $consolidado['habilitacion_gestion_liquidez1'] = number_format($total, 2, '.', '');
        if ($soloDia) {
            $consolidado['habilitacion_gestion_liquidez2'] = $liquidez['habilitacion_gestion_liquidez2'];
        }
        foreach (['ret_reservacf_caja_total', 'ret_caja_reservacf_total', 'dep_caja_reservacf_total', 'dep_reservacf_caja_total', 'cierre_caja_apertura'] as $clave) {
            $consolidado[$clave] = $liquidez[$clave];
        }
        return $consolidado;
    }

    public static function aplicar(array $consolidado, $agencia, string $corte, bool $compraVenta = true, bool $soloDia = true): array
    {
        $fecha = Carbon::createFromFormat('Y-m-d', $corte);
        $tabla = $compraVenta ? 'cvmovimientointernodinero' : 'movimientointernodinero';
        $columnaPadre = $compraVenta ? 'idcvmovimientointernodinero' : 'idmovimientointernodinero';
        $movimientos = DB::table($tabla.' as movimiento')
            ->where('movimiento.idestadoeliminado', 1)
            ->when($agencia !== null && $agencia !== '', fn ($query) => $query->where('movimiento.idtienda', $agencia))
            ->when($soloDia, fn ($query) => $query->where('movimiento.fecharegistro', '>=', $fecha->copy()->startOfDay()))
            ->where('movimiento.fecharegistro', '<=', $fecha->copy()->endOfDay())
            ->select('movimiento.*')
            ->selectRaw("exists (select 1 from {$tabla} as deposito where deposito.{$columnaPadre} = movimiento.id and deposito.idresponsable <> 0) as deposito_confirmado")
            ->get();
        $sumar = function ($tipo, $fuente, $banco = null, $confirmado = false) use ($movimientos, $compraVenta) {
            return $movimientos->filter(function ($movimiento) use ($tipo, $fuente, $banco, $confirmado, $compraVenta) {
                return ($tipo === null || (int) $movimiento->idtipomovimientointerno === $tipo)
                    && (int) $movimiento->idfuenteretiro === $fuente
                    && ($banco === null || (int) $movimiento->idbanco === (int) $banco)
                    && (!$confirmado || ((int) $movimiento->deposito_confirmado !== 0 && (!$compraVenta || (int) $movimiento->idcvarqueocaja_cierre !== 0)));
            })->sum('monto');
        };
        $deposito = fn ($tipo, $fuente, $banco = null) => $movimientos->filter(fn ($movimiento) =>
            ($tipo === null || (int) $movimiento->idtipomovimientointerno === $tipo) && (int) $movimiento->idfuenteretiro === $fuente
            && (int) $movimiento->idresponsable !== 0 && ($banco === null || (int) $movimiento->idbanco === (int) $banco)
        )->sum('monto');
        $formato = fn ($valor) => number_format($valor, 2, '.', '');
        $retiroReserva = $sumar(1, 6);
        $retiroCaja = $sumar(1, 8);
        $depositoCaja = $deposito(2, 1);
        $depositoReserva = $deposito(2, 3);
        $retiroBanco = $retiroCajaBanco = $depositoBanco = $depositoBancoCaja = $retiroII = $depositoII = 0;
        $bancos = DB::table('banco')->where('estado', 'ACTIVO')->where('idtienda', $agencia)->get();
        $consolidado['ret_banco_caja_bancos'] = $consolidado['ret_caja_banco_bancos'] = $consolidado['ret_banco_reservacf_bancos'] = [];
        foreach ($bancos as $banco) {
            foreach ([['ret_banco_caja_bancos', 1, 7, 2, 2, false], ['ret_caja_banco_bancos', 1, 9, 2, 4, false], ['ret_banco_reservacf_bancos', 3, 10, 4, 5, false]] as [$clave, $tipoRetiro, $fuenteRetiro, $tipoDeposito, $fuenteDeposito, $confirmado]) {
                $ret = $sumar($tipoRetiro, $fuenteRetiro, $banco->id, $confirmado);
                $dep = $deposito($tipoDeposito, $fuenteDeposito, $banco->id);
                $consolidado[$clave][] = [
                    'banco_id' => $banco->id, 'banco_nombre' => $banco->nombre,
                    'banco_cuenta' => '(******'.substr($banco->cuenta, $compraVenta ? -4 : -5).')',
                    'banco' => $formato($ret), 'banco_dep' => $formato($dep),
                ];
                if ($clave === 'ret_banco_caja_bancos') { $retiroBanco += $ret; $depositoBanco += $dep; }
                elseif ($clave === 'ret_caja_banco_bancos') { $retiroCajaBanco += $ret; $depositoBancoCaja += $dep; }
                else { $retiroII += $ret; $depositoII += $dep; }
            }
        }
        foreach ([
            'ret_reservacf_caja_sum' => $retiroReserva, 'ret_banco_caja_sum' => $retiroBanco,
            'ret_caja_reservacf_sum' => $retiroCaja, 'ret_caja_banco_sum' => $retiroCajaBanco,
            ...($compraVenta ? [] : ['ret_reservacf_caja' => $retiroReserva, 'ret_banco_caja' => $retiroBanco,
                'ret_caja_reservacf' => $retiroCaja, 'ret_caja_banco' => $retiroCajaBanco]),
            'dep_caja_reservacf' => $depositoCaja, 'dep_caja_banco' => $depositoBanco,
            'dep_reservacf_caja' => $depositoReserva, 'dep_banco_caja' => $depositoBancoCaja,
            'ret_banco_reservacf' => $retiroII, 'ret_banco_reservacf_sum' => $retiroII,
            'dep_reservacf_banco' => $depositoII,
            'habilitacion_gestion_liquidez1' => $retiroReserva + $retiroBanco + $retiroCaja + $retiroCajaBanco - $depositoCaja - $depositoBanco - $depositoReserva - $depositoBancoCaja,
            'habilitacion_gestion_liquidez2' => $retiroII - $depositoII,
        ] as $clave => $valor) {
            $consolidado[$clave] = $formato($valor);
        }
        $delDia = $movimientos->filter(fn ($movimiento) => Carbon::parse($movimiento->fecharegistro)->toDateString() === $fecha->toDateString());
        $importeCierre = fn ($tipo, $fuente, $confirmado = false) => $delDia->filter(fn ($movimiento) =>
            (int) $movimiento->idtipomovimientointerno === $tipo
            && (int) $movimiento->idfuenteretiro === $fuente
            && (!$confirmado || (int) $movimiento->idresponsable !== 0)
        )->sum('monto');
        $apertura = $importeCierre(5, 6);
        $cierre = $importeCierre(5, 8);
        $depositoApertura = $importeCierre(6, 1, true);
        $depositoCierre = $importeCierre(6, 3, true);
        foreach ([
            'ret_reservacf_caja_total' => $apertura,
            'ret_caja_reservacf_total' => $cierre,
            'dep_caja_reservacf_total' => $depositoApertura,
            'dep_reservacf_caja_total' => $depositoCierre,
            'cierre_caja_apertura' => $apertura + $cierre - $depositoApertura - $depositoCierre,
        ] as $clave => $valor) {
            $consolidado[$clave] = $formato($valor);
        }
        return $consolidado;
    }
}
