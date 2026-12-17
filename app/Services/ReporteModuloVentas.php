<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/**
 * Datos y cálculos reutilizables del módulo de ventas.
 */
class ReporteModuloVentas
{
    /**
     * Devuelve la estructura inicial del reporte. Los importes comienzan en
     * cero; las colecciones de detalle comienzan vacías.
     */
    public function datosIniciales(): array
    {
        return [
            'corte' => '',
            'tienda' => null,
            'agencia' => null,

            'saldos_capitalasignada' => '0.00',
            'saldos_cuentabanco' => '0.00',
            'saldos_cuentabanco_bancos' => [],
            'saldos_reserva' => '0.00',
            'saldos_caja' => '0.00',
            'efectivo_caja_corte' => '0.00',
            'arqueo_caja' => '0.00',
            'saldos_bienescomprados' => '0.00',

            'ingresoyegresocaja_ingreso_cvventa' => '0.00',
            'ingresoyegresocaja_ingreso_incrementocapital' => '0.00',
            'ingresoyegresocaja_ingreso_ingresosextraordinarios' => '0.00',
            'ingresoyegresocaja_egreso_cvcompra' => '0.00',
            'ingresoyegresocaja_egreso_reduccioncapital' => '0.00',
            'ingresoyegresocaja_egreso_gastosadministrativosyoperativos' => '0.00',

            'ingresoyegresobanco_ingreso_cvventa' => '0.00',
            'ingresoyegresobanco_ingreso_cvventas' => [],
            'ingresoyegresobanco_ingreso_cvventa_validacion' => '',
            'ingresoyegresobanco_ingreso_cvventa_validacion_cantidad' => 0,
            'ingresoyegresobanco_ingreso_incrementocapital' => '0.00',
            'ingresoyegresobanco_ingreso_incrementocapital_bancos' => [],
            'ingresoyegresobanco_ingreso_incrementocapital_validacion' => '',
            'ingresoyegresobanco_ingreso_incrementocapital_validacion_cantidad' => 0,
            'ingresoyegresobanco_ingreso_ingresosextraordinarios' => '0.00',
            'ingresoyegresobanco_ingreso_ingresosextraordinarios_bancos' => [],
            'ingresoyegresobanco_ingreso_ingresosextraordinarios_validacion' => '',
            'ingresoyegresobanco_ingreso_ingresosextraordinarios_validacion_cantidad' => 0,
            'ingresoyegresobanco_egreso_cvcompra' => '0.00',
            'ingresoyegresobanco_egreso_cvcompras' => [],
            'ingresoyegresobanco_egreso_cvcompra_validacion' => '',
            'ingresoyegresobanco_egreso_cvcompra_validacion_cantidad' => 0,
            'ingresoyegresobanco_egreso_reduccioncapital' => '0.00',
            'ingresoyegresobanco_egreso_reduccioncapital_bancos' => [],
            'ingresoyegresobanco_egreso_reduccioncapital_validacion' => '',
            'ingresoyegresobanco_egreso_reduccioncapital_validacion_cantidad' => 0,
            'ingresoyegresobanco_egreso_gastosadministrativosyoperativos' => '0.00',
            'ingresoyegresobanco_egreso_gastosadministrativosyoperativos_bancos' => [],
            'ingresoyegresobanco_egreso_gastosadministrativosyoperativos_validacion' => '',
            'ingresoyegresobanco_egreso_gastosadministrativosyoperativos_validacion_cantidad' => 0,

            'ret_reservacf_caja_sum' => '0.00',
            'ret_banco_caja_sum' => '0.00',
            'ret_banco_caja_bancos' => [],
            'ret_caja_reservacf_sum' => '0.00',
            'ret_caja_banco_sum' => '0.00',
            'ret_caja_banco_bancos' => [],
            'ret_banco_reservacf_sum' => '0.00',
            'ret_banco_reservacf_bancos' => [],
            'dep_caja_reservacf' => '0.00',
            'dep_caja_banco' => '0.00',
            'dep_reservacf_caja' => '0.00',
            'dep_banco_caja' => '0.00',
            'dep_reservacf_banco' => '0.00',
            'habilitacion_gestion_liquidez1' => '0.00',
            'habilitacion_gestion_liquidez2' => '0.00',
            'ret_reservacf_caja_total' => '0.00',
            'ret_caja_reservacf_total' => '0.00',
            'dep_caja_reservacf_total' => '0.00',
            'dep_reservacf_caja_total' => '0.00',
            'cierre_caja_apertura' => '0.00',

            'total_efectivo_ejercicio' => '0.00',
            'incremental_capital_asignado' => '0.00',
            'indicador_reserva_legal' => '0.00',
            'validacion_operaciones_cuenta_banco' => 'SIN OPERACIONES',
            'validacion_operaciones_cuenta_banco_cant' => 0,
            'validacion_cantidad' => 0,
            'valid_habilitacion' => 0,
            'efectivo_caja_arqueo' => '0.00',
            'resultado' => '0.00',
            'saldos_operaciones_efectivo_validacion_existe' => false,
            'saldos_operaciones_efectivo_validacion_cantidad' => 0,
            'saldos_operaciones_efectivo_validacion_recepcionado' => 0,
        ];
    }   

    /** Construye todos los datos que consume el PDF para una agencia y corte. */
    public function generarDatosReporte($tienda, $agencia, string $corte): array
    {
        $datos = array_replace($this->datosIniciales(), [
            'tienda' => is_object($tienda) ? $tienda : DB::table('tienda')->whereId($tienda)->first(),
            'agencia' => is_object($agencia) ? $agencia : DB::table('tienda')->whereId($agencia)->first(),
            'corte' => date('d-m-Y', strtotime($corte)),
        ]);
        $idAgencia = is_object($agencia) ? $agencia->id : $agencia;

        $datos = $this->calcularMovimientosInternos($datos, $idAgencia, $corte);
        $datos = $this->calcularIngresosEgresosPorBanco($datos, $idAgencia, $corte);
        $datos = $this->calcularIngresosEgresosPorCaja($datos, $idAgencia, $corte);
        $datos = $this->calcularSaldos($datos, $idAgencia, $corte);
        $datos = $this->calcularValidacionEfectivo($datos, $idAgencia, $corte);
        $datos = $this->calcularIndicadoresCaja($datos, $datos['tienda'], $idAgencia, $corte);
        $datos = $this->calcularValidacionOperacionesCuentaBanco($datos);

        return $this->calcularTotalesEjercicio($datos);
    }

    /** Calcula los saldos acumulados de la sección Saldos al cierre indicado. */
    public function calcularSaldos(array $datos, $agencia, string $corte): array
    {
        $datos = array_replace($this->datosIniciales(), $datos);
        $hasta = $corte.' 23:59:59';
        $acumulado = function (string $tabla, string $monto, array $filtros = []) use ($agencia, $hasta) {
            $query = DB::table($tabla)->where($tabla.'.idtienda', $agencia)
                ->where($tabla.'.fecharegistro', '<=', $hasta);
            foreach ($filtros as $columna => $valor) {
                if ($columna === 'tipo_operacion_in') {
                    $query->whereIn($tabla.'.idtipooperacion', $valor);
                } elseif ($columna === 'tipo_destino_in') {
                    $query->whereIn($tabla.'.idtipodestino', $valor);
                } elseif ($columna === 'compra_forma_in') {
                    $query->whereIn($tabla.'.compra_idformapago', $valor);
                } elseif ($columna === 'responsable_no_cero') {
                    $query->where($tabla.'.idresponsable_recfinal', '<>', 0);
                } else {
                    $query->where($tabla.'.'.$columna, $valor);
                }
            }
            return (float) $query->sum($tabla.'.'.$monto);
        };

        $bancos = DB::table('banco')->where('estado', 'ACTIVO')->where('idtienda', $agencia)->get();
        $saldosBancos = [];
        $totalBancos = 0.0;
        $depositosBancoCaja = 0.0;
        foreach ($bancos as $banco) {
            $asignado = $acumulado('cvasignacioncapital', 'monto', [
                'idestadoeliminado' => 1, 'responsable_no_cero' => true,
                'tipo_operacion_in' => [1, 4], 'idbanco' => $banco->id,
            ]);
            $retirado = $acumulado('cvasignacioncapital', 'monto', [
                'idestadoeliminado' => 1, 'responsable_no_cero' => true,
                'idtipooperacion' => 2, 'idbanco' => $banco->id,
            ]);
            $retiroMovimientoBanco = function (int $tipo, int $fuente) use ($agencia, $hasta, $banco) {
                return (float) DB::table('cvmovimientointernodinero as movimiento')
                    ->where('movimiento.idtienda', $agencia)->where('movimiento.idestadoeliminado', 1)
                    ->where('movimiento.idtipomovimientointerno', $tipo)
                    ->where('movimiento.idfuenteretiro', $fuente)->where('movimiento.idbanco', $banco->id)
                    ->where('movimiento.fecharegistro', '<=', $hasta)->sum('movimiento.monto');
            };
            $depositoMovimientoBanco = function (int $tipoRetiro, int $fuenteRetiro, int $tipoDeposito, int $fuenteDeposito) use ($agencia, $hasta, $banco) {
                return (float) DB::table('cvmovimientointernodinero as movimiento')
                    ->join('cvmovimientointernodinero as deposito', 'movimiento.id', '=', 'deposito.idcvmovimientointernodinero')
                    ->where('movimiento.idtienda', $agencia)->where('movimiento.idestadoeliminado', 1)
                    ->where('movimiento.idtipomovimientointerno', $tipoRetiro)->where('movimiento.idfuenteretiro', $fuenteRetiro)
                    ->where('deposito.idtipomovimientointerno', $tipoDeposito)->where('deposito.idfuenteretiro', $fuenteDeposito)
                    ->where('movimiento.idbanco', $banco->id)->where('deposito.idresponsable', '<>', 0)
                    ->where('deposito.idestadoeliminado', 1)->where('movimiento.fecharegistro', '<=', $hasta)
                    ->where('deposito.fecharegistro', '<=', $hasta)
                    ->sum('deposito.monto');
            };
            $retiroBancoCaja = $retiroMovimientoBanco(1, 7);
            $depositoBancoCaja = $depositoMovimientoBanco(1, 7, 2, 2);
            $depositosBancoCaja += $depositoBancoCaja;
            $depositoCajaBanco = $depositoMovimientoBanco(1, 9, 2, 4);
            $retiroBancoReserva = $retiroMovimientoBanco(3, 10);
            $gastos = $acumulado('cvgastoadministrativooperativo', 'monto', [
                'idestadoeliminado' => 1, 'idformapago' => 2, 'idbanco' => $banco->id,
            ]);
            $extraordinarios = $acumulado('cvingresoextraordinario', 'monto', [
                'idestadoeliminado' => 1, 'idformapago' => 2, 'idbanco' => $banco->id,
            ]);
            $compras = $acumulado('cvcompra', 'valorcompra', [
                'idestadoeliminado' => 1, 'compra_idformapago' => 2, 'compra_idbanco' => $banco->id,
            ]);
            $ventas = $acumulado('cvventa', 'venta_montoventa', [
                'idestadoeliminado' => 1, 'venta_idformapago' => 2, 'venta_idbanco' => $banco->id,
            ]);
            $saldo = $asignado - $retirado - $retiroBancoCaja + $depositoCajaBanco - $retiroBancoReserva
                - $gastos + $extraordinarios - $compras + $ventas;
            $totalBancos += $saldo;
            $saldosBancos[] = [
                'banco_id' => $banco->id,
                'banco_nombre' => $banco->nombre,
                'banco_cuenta' => '(******'.substr($banco->cuenta, -4).')',
                'banco' => number_format($saldo, 2, '.', ''),
            ];
        }

        $capitalDepositosReserva = $acumulado('cvasignacioncapital', 'monto', [
            'idestadoeliminado' => 1, 'responsable_no_cero' => true, 'idtipodestino' => 2, 'tipo_operacion_in' => [1, 4],
        ]);
        $capitalRetirosReserva = $acumulado('cvasignacioncapital', 'monto', [
            'idestadoeliminado' => 1, 'responsable_no_cero' => true, 'idtipodestino' => 2, 'idtipooperacion' => 2,
        ]);
        $movimientoRegistrado = function (int $tipo, int $fuente) use ($agencia, $hasta) {
            return (float) DB::table('cvmovimientointernodinero')
                ->where('idtienda', $agencia)->where('idestadoeliminado', 1)
                ->where('idtipomovimientointerno', $tipo)->where('idfuenteretiro', $fuente)
                ->where('fecharegistro', '<=', $hasta)->sum('monto');
        };
        $depositoConfirmado = function (int $tipoRetiro, int $fuenteRetiro, int $tipoDeposito, int $fuenteDeposito) use ($agencia, $hasta) {
            $query = DB::table('cvmovimientointernodinero as movimiento')
                ->join('cvmovimientointernodinero as deposito', 'movimiento.id', '=', 'deposito.idcvmovimientointernodinero')
                ->where('movimiento.idtienda', $agencia)->where('movimiento.idestadoeliminado', 1)
                ->where('movimiento.idtipomovimientointerno', $tipoRetiro)->where('movimiento.idfuenteretiro', $fuenteRetiro)
                ->where('deposito.idtipomovimientointerno', $tipoDeposito)->where('deposito.idfuenteretiro', $fuenteDeposito)
                ->where('deposito.idestadoeliminado', 1)->where('deposito.idresponsable', '<>', 0)
                ->where('movimiento.fecharegistro', '<=', $hasta)->where('deposito.fecharegistro', '<=', $hasta);
            return (float) $query->sum('deposito.monto');
        };
        $retiroReservaCaja = $movimientoRegistrado(1, 6);
        $depositoReservaCaja = $depositoConfirmado(1, 6, 2, 1);
        $retiroAperturaCaja = $movimientoRegistrado(5, 6);
        $depositoCierreCajaReserva = $depositoConfirmado(5, 8, 6, 3);
        $retiroCajaReserva = $movimientoRegistrado(1, 8);
        $depositoCajaReserva = $depositoConfirmado(1, 8, 2, 3);
        $retiroBancoReserva = $movimientoRegistrado(3, 10);
        $depositoBancoReserva = $depositoConfirmado(3, 10, 4, 5);
        $retiroCajaBanco = $movimientoRegistrado(1, 9);
        $saldoReserva = $capitalDepositosReserva - $capitalRetirosReserva
            - $retiroReservaCaja - $retiroAperturaCaja
            + $depositoCajaReserva + $depositoCierreCajaReserva + $depositoBancoReserva;

        $depositosCaja = $acumulado('cvasignacioncapital', 'monto', [
            'idestadoeliminado' => 1, 'responsable_no_cero' => true, 'idtipodestino' => 1, 'idtipooperacion' => 4,
        ]);
        $retirosCaja = $acumulado('cvasignacioncapital', 'monto', [
            'idestadoeliminado' => 1, 'responsable_no_cero' => true, 'idtipodestino' => 1, 'idtipooperacion' => 2,
        ]);
        $incrementosCaja = $acumulado('cvasignacioncapital', 'monto', [
            'idestadoeliminado' => 1, 'responsable_no_cero' => true, 'idtipodestino' => 1, 'idtipooperacion' => 1,
        ]);
        $extraordinariosCaja = $acumulado('cvingresoextraordinario', 'monto', ['idestadoeliminado' => 1, 'idformapago' => 1]);
        $gastosCaja = $acumulado('cvgastoadministrativooperativo', 'monto', ['idestadoeliminado' => 1, 'idformapago' => 1]);
        $comprasCaja = $acumulado('cvcompra', 'valorcompra', ['idestadoeliminado' => 1, 'compra_idformapago' => 1]);
        $ventasCaja = $acumulado('cvventa', 'venta_montoventa', ['idestadoeliminado' => 1, 'venta_idformapago' => 1]);
        $saldoCaja = $depositosCaja - $retirosCaja + $depositoReservaCaja + $depositosBancoCaja
            - $retiroCajaReserva - $retiroCajaBanco + $incrementosCaja + $extraordinariosCaja
            - $gastosCaja - $comprasCaja + $ventasCaja;

        $costoCompras = $acumulado('cvcompra', 'valorcompra', ['idestadoeliminado' => 1, 'compra_forma_in' => [1, 2]]);
        $costoVentas = (float) DB::table('cvventa')->join('cvcompra', 'cvcompra.id', '=', 'cvventa.idcvcompra')
            ->where('cvventa.idtienda', $agencia)->where('cvventa.idestadoeliminado', 1)
            ->whereIn('cvventa.venta_idformapago', [1, 2])
            ->where('cvventa.fecharegistro', '<=', $hasta)->sum('cvcompra.valorcompra');
        $capitalAsignado = $acumulado('cvasignacioncapital', 'monto', [
            'idestadoeliminado' => 1, 'responsable_no_cero' => true, 'tipo_operacion_in' => [1, 4],
        ]) - $acumulado('cvasignacioncapital', 'monto', [
            'idestadoeliminado' => 1, 'responsable_no_cero' => true, 'tipo_operacion_in' => [2, 3],
        ]);
        $arqueo = DB::table('cvarqueocaja')->where('idagencia', $agencia)->where('corte', $corte)
            ->where('idestado', 1)->sum('total');

        return array_replace($datos, [
            'saldos_capitalasignada' => number_format($capitalAsignado, 2, '.', ''),
            'saldos_cuentabanco' => number_format($totalBancos, 2, '.', ''),
            'saldos_cuentabanco_bancos' => $saldosBancos,
            'saldos_reserva' => number_format($saldoReserva, 2, '.', ''),
            'saldos_caja' => number_format($saldoCaja, 2, '.', ''),
            'arqueo_caja' => number_format((float) $arqueo, 2, '.', ''),
            'saldos_bienescomprados' => number_format($costoCompras - $costoVentas, 2, '.', ''),
        ]);
    }

    /** Calcula los ingresos y egresos de caja correspondientes al día del corte. */
    public function calcularIngresosEgresosPorCaja(array $datos, $agencia, string $corte): array
    {
        $datos = array_replace($this->datosIniciales(), $datos);
        $desde = $corte.' 00:00:00';
        $hasta = $corte.' 23:59:59';

        $sumar = function (string $tabla, string $columnaMonto, array $filtros) use ($agencia, $desde, $hasta) {
            $query = DB::table($tabla)->where($tabla.'.idtienda', $agencia)
                ->where($tabla.'.fecharegistro', '>=', $desde)
                ->where($tabla.'.fecharegistro', '<=', $hasta);

            foreach ($filtros as $columna => $valor) {
                if ($columna === 'idtipodestino_in') {
                    $query->whereIn($tabla.'.idtipodestino', $valor);
                } elseif ($columna === 'tipo_operacion_in') {
                    $query->whereIn($tabla.'.idtipooperacion', $valor);
                } elseif ($columna === 'idresponsable_recfinal_not_zero') {
                    $query->where($tabla.'.idresponsable_recfinal', '<>', 0);
                } else {
                    $query->where($tabla.'.'.$columna, $valor);
                }
            }

            return number_format((float) $query->sum($tabla.'.'.$columnaMonto), 2, '.', '');
        };

        return array_replace($datos, [
            'ingresoyegresocaja_ingreso_cvventa' => $sumar('cvventa', 'venta_montoventa', [
                'idestadoeliminado' => 1, 'venta_idformapago' => 1,
            ]),
            'ingresoyegresocaja_ingreso_incrementocapital' => $sumar('cvasignacioncapital', 'monto', [
                'idestadoeliminado' => 1, 'idtipodestino' => 1,
                'idresponsable_recfinal_not_zero' => true, 'tipo_operacion_in' => [1, 4],
            ]),
            'ingresoyegresocaja_ingreso_ingresosextraordinarios' => $sumar('cvingresoextraordinario', 'monto', [
                'idestadoeliminado' => 1, 'idformapago' => 1,
            ]),
            'ingresoyegresocaja_egreso_cvcompra' => $sumar('cvcompra', 'valorcompra', [
                'idestadoeliminado' => 1, 'compra_idformapago' => 1,
            ]),
            'ingresoyegresocaja_egreso_reduccioncapital' => $sumar('cvasignacioncapital', 'monto', [
                'idestadoeliminado' => 1, 'idtipodestino_in' => [0, 1],
                'idresponsable_recfinal_not_zero' => true, 'idtipooperacion' => 2,
            ]),
            'ingresoyegresocaja_egreso_gastosadministrativosyoperativos' => $sumar('cvgastoadministrativooperativo', 'monto', [
                'idestadoeliminado' => 1, 'idformapago' => 1,
            ]),
        ]);
    }

    /** Calcula ingresos y egresos bancarios del día, desglosados por cuenta. */
    public function calcularIngresosEgresosPorBanco(array $datos, $agencia, string $corte): array
    {
        $datos = array_replace($this->datosIniciales(), $datos);
        $bancos = DB::table('banco')->where('estado', 'ACTIVO')->where('idtienda', $agencia)->get();
        $secciones = [
            'ingresoyegresobanco_ingreso_cvventa' => ['cvventa', 'venta_idbanco', 'venta_montoventa', ['idestadoeliminado' => 1, 'venta_idformapago' => 2], 'ingresoyegresobanco_ingreso_cvventas', 'ingresoyegresobanco_ingreso_cvventa_validacion', 'ingresoyegresobanco_ingreso_cvventa_validacion_cantidad', true],
            'ingresoyegresobanco_ingreso_incrementocapital' => ['cvasignacioncapital', 'idbanco', 'monto', ['idestadoeliminado' => 1, 'idtipodestino' => 3, 'idresponsable_recfinal_not_zero' => true, 'idtipooperacion' => 1], 'ingresoyegresobanco_ingreso_incrementocapital_bancos', 'ingresoyegresobanco_ingreso_incrementocapital_validacion', 'ingresoyegresobanco_ingreso_incrementocapital_validacion_cantidad', false],
            'ingresoyegresobanco_ingreso_ingresosextraordinarios' => ['cvingresoextraordinario', 'idbanco', 'monto', ['idestadoeliminado' => 1, 'idformapago' => 2], 'ingresoyegresobanco_ingreso_ingresosextraordinarios_bancos', 'ingresoyegresobanco_ingreso_ingresosextraordinarios_validacion', 'ingresoyegresobanco_ingreso_ingresosextraordinarios_validacion_cantidad', false],
            'ingresoyegresobanco_egreso_cvcompra' => ['cvcompra', 'compra_idbanco', 'valorcompra', ['idestadoeliminado' => 1, 'compra_idformapago' => 2], 'ingresoyegresobanco_egreso_cvcompras', 'ingresoyegresobanco_egreso_cvcompra_validacion', 'ingresoyegresobanco_egreso_cvcompra_validacion_cantidad', true],
            'ingresoyegresobanco_egreso_reduccioncapital' => ['cvasignacioncapital', 'idbanco', 'monto', ['idestadoeliminado' => 1, 'idtipodestino' => 3, 'idresponsable_recfinal_not_zero' => true, 'idtipooperacion' => 2], 'ingresoyegresobanco_egreso_reduccioncapital_bancos', 'ingresoyegresobanco_egreso_reduccioncapital_validacion', 'ingresoyegresobanco_egreso_reduccioncapital_validacion_cantidad', false],
            'ingresoyegresobanco_egreso_gastosadministrativosyoperativos' => ['cvgastoadministrativooperativo', 'idbanco', 'monto', ['idestadoeliminado' => 1, 'idformapago' => 2], 'ingresoyegresobanco_egreso_gastosadministrativosyoperativos_bancos', 'ingresoyegresobanco_egreso_gastosadministrativosyoperativos_validacion', 'ingresoyegresobanco_egreso_gastosadministrativosyoperativos_validacion_cantidad', false],
        ];
        $operacionesBanco = 0;
        $operacionesBancoValidadas = 0;

        foreach ($secciones as $claveTotal => [$tabla, $columnaBanco, $columnaMonto, $filtros, $claveDetalle, $claveValidacion, $claveCantidad, $tieneOperaciones]) {
            $query = DB::table($tabla)->where('idtienda', $agencia)
                ->where($tabla.'.fecharegistro', '>=', $corte.' 00:00:00')
                ->where($tabla.'.fecharegistro', '<=', $corte.' 23:59:59');
            foreach ($filtros as $columna => $valor) {
                if ($columna === 'idresponsable_recfinal_not_zero') {
                    $query->where('idresponsable_recfinal', '<>', 0);
                } else {
                    $query->where($columna, $valor);
                }
            }
            $agrupados = $query->select($columnaBanco)
                ->selectRaw('SUM('.$columnaMonto.') as monto, COUNT(*) as cantidad, SUM(CASE WHEN validar_estado = 1 THEN 1 ELSE 0 END) as validados')
                ->groupBy($columnaBanco)->get()->keyBy($columnaBanco);

            $detalle = [];
            $total = $tieneOperaciones ? (float) $agrupados->sum('monto') : 0.0;
            $cantidad = 0;
            $validacion = 'CHECK';
            foreach ($bancos as $banco) {
                $registro = $agrupados->get($banco->id);
                $monto = (float) ($registro->monto ?? 0);
                $operaciones = (int) ($registro->cantidad ?? 0);
                $validado = $operaciones > 0 && (int) $registro->validados === $operaciones;
                if (!$tieneOperaciones) {
                    $total += $monto;
                }
                if ($operaciones > 0) {
                    $cantidad++;
                    $operacionesBanco += $operaciones;
                    $operacionesBancoValidadas += (int) $registro->validados;
                }
                if ($monto > 0 && !$validado) {
                    $validacion = '';
                }
                $item = [
                    'banco_nombre' => $banco->nombre,
                    'banco_cuenta' => '(******'.substr($banco->cuenta, -4).')',
                    'banco' => number_format($monto, 2, '.', ''),
                    'validacion' => $validado ? 'CHECK' : '',
                ];
                if ($tieneOperaciones) {
                    $item['tiene_operaciones'] = $operaciones > 0;
                }
                $detalle[] = $item;
            }
            $datos[$claveTotal] = number_format($total, 2, '.', '');
            $datos[$claveDetalle] = $detalle;
            $datos[$claveValidacion] = $validacion;
            $datos[$claveCantidad] = $cantidad;
        }

        $datos['validacion_cuenta_banco_cantidad'] = $operacionesBanco;
        $datos['validacion_cuenta_banco_validadas'] = $operacionesBancoValidadas;
        $datos['validacion_operaciones_cuenta_banco_cant'] = $operacionesBancoValidadas;
        $datos['validacion_cantidad'] = $operacionesBanco;

        return $datos;
    }

    /**
     * Completa los datos de movimientos internos para una agencia y fecha.
     * Los demás campos conservan sus valores iniciales o los datos recibidos.
     */
    public function calcularMovimientosInternos(array $datos, $agencia, string $corte): array
    {
        $datosCompletos = array_replace($this->datosIniciales(), $datos);

        return LiquidezPorDia::aplicar($datosCompletos, $agencia, $corte);
    }

    /** Determina el estado general de validación de las operaciones bancarias. */
    public function calcularValidacionOperacionesCuentaBanco(
        array $datos,
        ?int $validadas = null,
        ?int $operaciones = null,
        ?int $pendientes = null
    ): array
    {
        $incluyeContadores = $validadas !== null && $operaciones !== null;
        if (!$incluyeContadores) {
            $incluyeContadores = array_key_exists('validacion_operaciones_cuenta_banco_cant', $datos)
                && array_key_exists('validacion_cantidad', $datos);
        }
        $datos = array_replace($this->datosIniciales(), $datos);
        if (!$incluyeContadores) {
            return $datos;
        }
        $validadas = $validadas ?? (int) $datos['validacion_operaciones_cuenta_banco_cant'];
        $operaciones = $operaciones ?? (int) $datos['validacion_cantidad'];
        $pendientes = $pendientes ?? (int) ($datos['valid_habilitacion'] ?? 0);

        if ($validadas === 0 && $operaciones === 0) {
            $estado = $pendientes > 0 ? 'PENDIENTE' : 'SIN OPERACIONES';
        } elseif ($validadas !== $operaciones) {
            $estado = 'PENDIENTE';
        } else {
            $estado = 'VERIFICADO';
        }

        $datos['validacion_operaciones_cuenta_banco'] = $estado;
        return $datos;
    }

    /** Calcula las alertas de depósitos de capital en cuentas bancarias. */
    private function calcularValidacionEfectivo(array $datos, $agencia, string $corte): array
    {
        $ultimoCierre = DB::table('cvarqueocaja')
            ->where('idagencia', $agencia)
            ->where('idestado', 1)
            ->where('corte', '<', $corte)
            ->orderByDesc('corte')
            ->orderByDesc('id')
            ->value('corte');

        $asignacionesBanco = DB::table('cvasignacioncapital')->where('idtienda', $agencia)
            ->when($ultimoCierre, fn ($query) => $query->where('fecharegistro', '>', $ultimoCierre.' 23:59:59'))
            ->where('fecharegistro', '<=', $corte.' 23:59:59')
            ->where('idestadoeliminado', 1)->where('idtipooperacion', 4)
            ->where('idtipodestino', 3);
        $query = (clone $asignacionesBanco)->where('idresponsable_recfinal', '<>', 0);

        $datos['saldos_operaciones_efectivo_validacion_existe'] = (clone $asignacionesBanco)->exists();
        $datos['saldos_operaciones_efectivo_validacion_cantidad'] = (clone $asignacionesBanco)
            ->where('validar_estado', 0)->count();
        $datos['saldos_operaciones_efectivo_validacion_recepcionado'] = (clone $query)->count();

        $totalDepAsignacionBanco = (int) (clone $asignacionesBanco)->count();
        $depAsignacionBancoValidados = (int) (clone $asignacionesBanco)->where('validar_estado', 1)->count();
        $datos['validacion_cantidad'] = (int) $datos['validacion_cantidad'] + $totalDepAsignacionBanco;
        $datos['validacion_operaciones_cuenta_banco_cant'] = (int) $datos['validacion_operaciones_cuenta_banco_cant'] + $depAsignacionBancoValidados;
        $datos['validacion_cuenta_banco_cantidad'] = (int) ($datos['validacion_cuenta_banco_cantidad'] ?? 0) + $totalDepAsignacionBanco;
        $datos['validacion_cuenta_banco_validadas'] = (int) ($datos['validacion_cuenta_banco_validadas'] ?? 0) + $depAsignacionBancoValidados;

        return $datos;
    }

    /** Agrega los importes contable, físico y la diferencia del arqueo. */
    public function calcularIndicadoresCaja(array $datos, $tienda, $agencia, string $corte, ?object $arqueo = null): array
    {
        $datos = array_replace($this->datosIniciales(), $datos);
        $fechaUltimoMovimiento = LiquidezPorDia::corteUltimoMovimientoCaja($agencia, $corte);
        $fechaCalculoCaja = $fechaUltimoMovimiento ?? $corte;
        $saldoBase = $fechaUltimoMovimiento
            ? LiquidezPorDia::saldoAperturaCierre($agencia, $fechaCalculoCaja)
            : (float) $datos['saldos_caja'];
        if ($saldoBase === null) {
            $saldoBase = (float) $this->calcularSaldos($this->datosIniciales(), $agencia, $fechaCalculoCaja)['saldos_caja'];
        }
        $movimientosCaja = $this->calcularIngresosEgresosPorCaja($this->datosIniciales(), $agencia, $fechaCalculoCaja);
        $movimientosInternosCaja = 0.0;
        if ($fechaUltimoMovimiento) {
            $movimientosInternosFechaCalculo = $this->calcularMovimientosInternos(
                $this->datosIniciales(),
                $agencia,
                $fechaCalculoCaja
            );
            $movimientosInternosCaja = (float) $movimientosInternosFechaCalculo['dep_caja_reservacf']
                + (float) $movimientosInternosFechaCalculo['dep_caja_banco']
                - (float) $movimientosInternosFechaCalculo['ret_caja_reservacf_sum']
                - (float) $movimientosInternosFechaCalculo['ret_caja_banco_sum'];
        }
        $efectivoContable = (float) $saldoBase
            + $movimientosInternosCaja
            + (float) $movimientosCaja['ingresoyegresocaja_ingreso_cvventa']
            + (float) $movimientosCaja['ingresoyegresocaja_ingreso_incrementocapital']
            + (float) $movimientosCaja['ingresoyegresocaja_ingreso_ingresosextraordinarios']
            - (float) $movimientosCaja['ingresoyegresocaja_egreso_cvcompra']
            - (float) $movimientosCaja['ingresoyegresocaja_egreso_reduccioncapital']
            - (float) $movimientosCaja['ingresoyegresocaja_egreso_gastosadministrativosyoperativos'];
        $arqueo = $arqueo ?? DB::table('cvarqueocaja')->where('idagencia', $agencia)
            ->where('corte', $corte)->where('idestado', 1)->orderByDesc('id')->first();

        $efectivoFisico = $arqueo ? (float) $arqueo->total : 0.0;
        $diferencia = $arqueo
            ? $efectivoFisico - LiquidezPorDia::saldoContableArqueo($arqueo)
            : 0.0;

        $datos['efectivo_caja_corte'] = number_format((float) $efectivoContable, 2, '.', '');
        $datos['efectivo_caja_arqueo'] = number_format($efectivoFisico, 2, '.', '');
        $datos['resultado'] = number_format($diferencia, 2, '.', '');
        return $datos;
    }

    /** Calcula los totales presentados al pie de la sección Saldos. */
    public function calcularTotalesEjercicio(array $datos): array
    {
        $datos = array_replace($this->datosIniciales(), $datos);
        $totalEfectivo = (float) $datos['saldos_cuentabanco']
            + (float) $datos['saldos_reserva']
            + (float) $datos['efectivo_caja_corte']
            + (float) $datos['saldos_bienescomprados'];

        return array_replace($datos, [
            'total_efectivo_ejercicio' => number_format($totalEfectivo, 2, '.', ''),
            'indicador_reserva_legal' => number_format(
                (float) $datos['saldos_cuentabanco'] + (float) $datos['saldos_caja'],
                2,
                '.',
                ''
            ),
            'incremental_capital_asignado' => number_format(
                $totalEfectivo - (float) $datos['saldos_capitalasignada'],
                2,
                '.',
                ''
            ),
        ]);
    }
}
