<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/**
 * Cálculos por sección del reporte institucional del módulo de créditos.
 */
class ReporteModuloCreditos
{
    /** Devuelve los valores iniciales que consume el PDF del reporte. */
    public function datosIniciales(): array
    {
        return [
            'tienda' => null,
            'agencia' => null,
            'bancos' => [],
            'corte' => '',
            'ingresoyegresocaja_ingreso_crediticio_cnp_capital' => '0.00',
            'ingresoyegresocaja_ingreso_crediticio_cnp_interes' => '0.00',
            'ingresoyegresocaja_ingreso_crediticio_cnp_desgravcargo' => '0.00',
            'ingresoyegresocaja_ingreso_crediticio_cnp_tenencxc' => '0.00',
            'ingresoyegresocaja_ingreso_crediticio_cnp' => '0.00',
            'ingresoyegresocaja_ingreso_crediticio_cp_capital' => '0.00',
            'ingresoyegresocaja_ingreso_crediticio_cp_interes' => '0.00',
            'ingresoyegresocaja_ingreso_crediticio_cp_desgravcargo' => '0.00',
            'ingresoyegresocaja_ingreso_crediticio_cp_tenencxc' => '0.00',
            'ingresoyegresocaja_ingreso_crediticio_cp' => '0.00',
            'ingresoyegresocaja_ingreso_ahorro_plazofijo' => '0.00',
            'ingresoyegresocaja_ingreso_ahorro_ahorroc' => '0.00',
            'ingresoyegresocaja_ingreso_ahorro' => '0.00',
            'ingresoyegresocaja_ingreso_incrementocapital' => '0.00',
            'ingresoyegresocaja_ingreso_ingresosextraordinarios' => '0.00',
            'ingresoyegresocaja_ingreso_crediticio' => '0.00',
            'ingresoyegresocaja_ingreso_crediticio_transitorio' => '0.00',
            'ingresoyegresocaja_egreso_crediticio' => '0.00',
            'ingresoyegresocaja_egreso_ahorro_plazofijo' => '0.00',
            'ingresoyegresocaja_egreso_ahorro_intplazofijo' => '0.00',
            'ingresoyegresocaja_egreso_ahorro_ahorrocte' => '0.00',
            'ingresoyegresocaja_egreso_ahorro_intcte' => '0.00',
            'ingresoyegresocaja_egreso_ahorro' => '0.00',
            'ingresoyegresocaja_egreso_reduccioncapital' => '0.00',
            'ingresoyegresocaja_egreso_gastosadministrativosyoperativos' => '0.00',
            'ingresoyegresobanco_ingreso_crediticio_cnpcp' => '0.00',
            'ingresoyegresobanco_ingreso_crediticio_cnpcps_bancos' => [],
            'ingresoyegresobanco_ingreso_crediticio_cnpcps_validacion' => '',
            'ingresoyegresobanco_ingreso_crediticio_cnpcps_validacion_cantidad' => 0,
            'ingresoyegresobanco_ingreso_incrementocapital' => '0.00',
            'ingresoyegresobanco_ingreso_incrementocapital_bancos' => [],
            'ingresoyegresobanco_ingreso_incrementocapital_validacion' => '',
            'ingresoyegresobanco_ingreso_incrementocapital_validacion_cantidad' => 0,
            'ingresoyegresobanco_ingreso_ingresosextraordinarios' => '0.00',
            'ingresoyegresobanco_ingreso_ingresosextraordinarios_bancos' => [],
            'ingresoyegresobanco_ingreso_ingresosextraordinarios_validacion' => '',
            'ingresoyegresobanco_ingreso_ingresosextraordinarios_validacion_cantidad' => 0,
            'ingresoyegresobanco_egreso_crediticio' => '0.00',
            'ingresoyegresobanco_egreso_crediticio_bancos' => [],
            'ingresoyegresobanco_egreso_crediticio_validacion' => '',
            'ingresoyegresobanco_egreso_crediticio_validacion_cantidad' => 0,
            'ingresoyegresobanco_egreso_reduccioncapital' => '0.00',
            'ingresoyegresobanco_egreso_reduccioncapital_bancos' => [],
            'ingresoyegresobanco_egreso_reduccioncapital_validacion' => '',
            'ingresoyegresobanco_egreso_reduccioncapital_validacion_cantidad' => 0,
            'ingresoyegresobanco_egreso_gastosadministrativosyoperativos' => '0.00',
            'ingresoyegresobanco_egreso_gastosadministrativosyoperativos_bancos' => [],
            'ingresoyegresobanco_egreso_gastosadministrativosyoperativos_validacion' => '',
            'ingresoyegresobanco_egreso_gastosadministrativosyoperativos_validacion_cantidad' => 0,
            'ret_reservacf_caja' => '0.00',
            'ret_banco_caja' => '0.00',
            'ret_banco_caja_bancos' => [],
            'ret_caja_reservacf' => '0.00',
            'ret_caja_banco' => '0.00',
            'ret_caja_banco_bancos' => [],
            'ret_banco_reservacf' => '0.00',
            'ret_banco_reservacf_bancos' => [],
            'ret_reservacf_caja_total' => '0.00',
            'ret_caja_reservacf_total' => '0.00',
            'dep_caja_reservacf' => '0.00',
            'dep_caja_banco' => '0.00',
            'dep_caja_banco_bancos' => [],
            'dep_reservacf_caja' => '0.00',
            'dep_banco_caja' => '0.00',
            'dep_banco_caja_bancos' => [],
            'dep_reservacf_banco' => '0.00',
            'dep_reservacf_banco_bancos' => [],
            'dep_caja_reservacf_total' => '0.00',
            'dep_reservacf_caja_total' => '0.00',
            'habilitacion_gestion_liquidez1' => '0.00',
            'habilitacion_gestion_liquidez2' => '0.00',
            'cierre_caja_apertura' => '0.00',
            'saldos_capitalasignada' => '0.00',
            'saldos_cuentabanco' => '0.00',
            'saldos_cuentabanco_bancos' => [],
            'saldos_reserva' => '0.00',
            'saldos_caja' => '0.00',
            'arqueo_caja' => '0.00',
            'saldos_creditovigente_cnp' => '0.00',
            'saldos_creditovigente_cp' => '0.00',
            'saldos_creditovigente' => '0.00',
            'saldos_interescreditovigentexcobrar_cnp' => '0.00',
            'saldos_interescreditovigentexcobrar_cp' => '0.00',
            'saldos_interescreditovigentexcobrar' => '0.00',
            'saldos_ahorros' => '0.00',
            'saldos_interesgeneradosxpagar_ahorropf' => '0.00',
            'saldos_interesgeneradosxpagar_interescuentaahorropdfprogramadas' => '0.00',
            'saldos_interesgeneradosxpagar_ahorrocorriente' => '0.00',
            'saldos_interesgeneradosxpagar_interescuentaahorrocgeneradas' => '0.00',
            'saldos_interesgeneradosxpagar' => '0.00',
            'total_efectivo_ejercicio' => '0.00',
            'incremental_capital_asignado' => '0.00',
            'spread_financiero_proyectado' => '0.00',
            'indicador_reserva_legal' => '0.00',
            'validacion_operaciones_cuenta_banco' => '',
            'efectivo_caja_corte' => '0.00',
            'efectivo_caja_arqueo' => '0.00',
            'resultado' => '0.00',
        ];
    }

    /** Calcula las secciones para la agencia y el corte solicitados. */
    public function generarDatosReporte($tienda, $idagencia, $fechacorte): array
    {
        $agencia = DB::table('tienda')->whereId($idagencia)->first();
        $bancos = DB::table('banco')->where('estado', 'ACTIVO')->where('idtienda', $idagencia)->get();

        $datos = array_replace($this->datosIniciales(), [
            'tienda' => $tienda,
            'agencia' => $agencia,
            'bancos' => $bancos,
            'corte' => date('d-m-Y', strtotime($fechacorte)),
            'idagencia' => $idagencia,
            'fechacorte' => $fechacorte,
        ]);

        $datos = array_replace($datos, $this->calcularIngresoEgresoPorCaja($datos));
        $datos = array_replace($datos, $this->calcularIngresoEgresoPorCuentaBanco($datos));
        $datos = array_replace($datos, $this->calcularMovimientoInternoEfectivo($datos));
        $datos = array_replace($datos, $this->calcularSaldos($datos));

        return $this->construirDatosReporte($datos);
    }

    
    private function calcularSaldos(array $datos): array
    {
        extract($datos, EXTR_SKIP);

        // Los saldos representan el acumulado hasta el cierre, aunque la fila
        // de movimientos internos del reporte solo muestra el día del corte.
        $movimientosAcumulados = LiquidezPorDia::aplicar(
            $datos,
            $idagencia,
            $fechacorte,
            false,
            false
        );
        $retReservaCajaAcumulado = (float) $movimientosAcumulados['ret_reservacf_caja'];
        $retBancoCajaAcumulado = (float) $movimientosAcumulados['ret_banco_caja'];
        $retCajaReservaAcumulado = (float) $movimientosAcumulados['ret_caja_reservacf'];
        $retCajaBancoAcumulado = (float) $movimientosAcumulados['ret_caja_banco'];
        $retBancoReservaAcumulado = (float) $movimientosAcumulados['ret_banco_reservacf'];

        $movimientosDia = LiquidezPorDia::aplicar(
            $datos,
            $idagencia,
            $fechacorte,
            false,
            true
        );
        $saldoAperturaCaja = LiquidezPorDia::saldoAperturaCierre(
            $idagencia,
            $fechacorte,
            false
        ) ?? 0.0;

        // ----------- SALDOS  FINALES ----------- //
        // --------------------------------------- //
        
        $where = [];
        if($idagencia!=''){
            $where[] = ['arqueocaja.idagencia',$idagencia];
        }
        if($fechacorte!=''){
            $where[] = ['arqueocaja.corte',$fechacorte];
        }
        $arqueo_caja = DB::table('arqueocaja')
            ->where('arqueocaja.idestado',1)
            ->where($where)
            ->sum('arqueocaja.total');

        $where1 = [];
        $where2 = [];
        $where3 = [];
        $where4 = [];
        $where5 = [];
        $where6 = [];
        if($idagencia!=''){
            $where1[] = ['credito_cobranzacuota.idtienda',$idagencia];
            $where2[] = ['credito.idtienda',$idagencia];
            $where3[] = ['asignacioncapital.idtienda',$idagencia];
            $where4[] = ['movimientointernodinero.idtienda',$idagencia];
            $where5[] = ['gastoadministrativooperativo.idtienda',$idagencia];
            $where6[] = ['ingresoextraordinario.idtienda',$idagencia];
        }
        if($fechacorte!=''){
            $where1[] = ['credito_cobranzacuota.fecharegistro','<=',$fechacorte.' 23:59:59'];
            $where2[] = ['credito_formapago.fechapago','<=',$fechacorte.' 23:59:59'];
            $where3[] = ['asignacioncapital.fecharegistro','<=',$fechacorte.' 23:59:59'];
            $where4[] = ['movimientointernodinero.fecharegistro','<=',$fechacorte.' 23:59:59'];
            $where5[] = ['gastoadministrativooperativo.fechapago','<=',$fechacorte.' 23:59:59'];
            $where6[] = ['ingresoextraordinario.fechapago','<=',$fechacorte.' 23:59:59'];
        }

        $saldos_cuentabanco = 0;
        $saldos_cuentabanco_bancos = [];

        // Agregado por banco en una sola consulta por cada condicion (antes: 9 consultas por banco).
        $saldos_capitalasignada_1_porbanco = DB::table('asignacioncapital')
            ->where('asignacioncapital.idestadoeliminado',1)
            ->whereIn('asignacioncapital.idtipooperacion',[1,4])
            ->where($where3)
            ->select('asignacioncapital.idbanco', DB::raw('SUM(asignacioncapital.monto) as monto'))
            ->groupBy('asignacioncapital.idbanco')
            ->get()->keyBy('idbanco');
        $saldos_capitalasignada_2_porbanco = DB::table('asignacioncapital')
            ->where('asignacioncapital.idestadoeliminado',1)
            ->whereIn('asignacioncapital.idtipooperacion',[2])
            ->where($where3)
            ->select('asignacioncapital.idbanco', DB::raw('SUM(asignacioncapital.monto) as monto'))
            ->groupBy('asignacioncapital.idbanco')
            ->get()->keyBy('idbanco');
        $cobranzas_porbanco = DB::table('credito_cobranzacuota')
            ->join('credito','credito.id','credito_cobranzacuota.idcredito')
            ->where('credito_cobranzacuota.idestadocredito_cobranzacuota',1)
            ->where('credito_cobranzacuota.idestadoextorno',0)
            ->where('credito_cobranzacuota.idformapago',2)
            ->where($where1)
            ->select('credito_cobranzacuota.idbanco', DB::raw('SUM(credito_cobranzacuota.total_recibido) as monto'))
            ->groupBy('credito_cobranzacuota.idbanco')
            ->get()->keyBy('idbanco');
        $desembolsos_porbanco = DB::table('credito_formapago')
            ->join('credito','credito.id','credito_formapago.idcredito')
            ->where('credito_formapago.idformapago',2)
            ->where('credito.estado','DESEMBOLSADO')
            ->where($where2)
            ->select('credito_formapago.idbanco', DB::raw('SUM(credito.monto_solicitado) as monto'))
            ->groupBy('credito_formapago.idbanco')
            ->get()->keyBy('idbanco');
        $movimientointernodineros1_porbanco = DB::table('movimientointernodinero')
            ->where('movimientointernodinero.idestadoeliminado',1)
            ->where('movimientointernodinero.idfuenteretiro',7)
            ->where($where4)
            ->select('movimientointernodinero.idbanco', DB::raw('SUM(movimientointernodinero.monto) as monto'))
            ->groupBy('movimientointernodinero.idbanco')
            ->get()->keyBy('idbanco');
        $movimientointernodineros2_porbanco = DB::table('movimientointernodinero')
            ->where('movimientointernodinero.idestadoeliminado',1)
            ->where('movimientointernodinero.idfuenteretiro',9)
            ->where($where4)
            ->select('movimientointernodinero.idbanco', DB::raw('SUM(movimientointernodinero.monto) as monto'))
            ->groupBy('movimientointernodinero.idbanco')
            ->get()->keyBy('idbanco');
        $movimientointernodineros5_porbanco = DB::table('movimientointernodinero')
            ->where('movimientointernodinero.idestadoeliminado',1)
            ->where('movimientointernodinero.idfuenteretiro',10)
            ->where($where4)
            ->select('movimientointernodinero.idbanco', DB::raw('SUM(movimientointernodinero.monto) as monto'))
            ->groupBy('movimientointernodinero.idbanco')
            ->get()->keyBy('idbanco');
        $gastosadministrativosyoperativos_porbanco = DB::table('gastoadministrativooperativo')
            ->where('gastoadministrativooperativo.idformapago',2)
            ->where('gastoadministrativooperativo.idestadoeliminado',1)
            ->where($where5)
            ->select('gastoadministrativooperativo.idbanco', DB::raw('SUM(gastoadministrativooperativo.monto) as monto'))
            ->groupBy('gastoadministrativooperativo.idbanco')
            ->get()->keyBy('idbanco');
        $ingresosextraordinarios_porbanco = DB::table('ingresoextraordinario')
            ->where('ingresoextraordinario.idformapago',2)
            ->where('ingresoextraordinario.idestadoeliminado',1)
            ->where($where6)
            ->select('ingresoextraordinario.idbanco', DB::raw('SUM(ingresoextraordinario.monto) as monto'))
            ->groupBy('ingresoextraordinario.idbanco')
            ->get()->keyBy('idbanco');

        foreach($bancos as $valuebancos){

            $saldos_capitalasignada_1 = $saldos_capitalasignada_1_porbanco->get($valuebancos->id)->monto ?? 0;
            $saldos_capitalasignada_2 = $saldos_capitalasignada_2_porbanco->get($valuebancos->id)->monto ?? 0;
            $cobranzas = $cobranzas_porbanco->get($valuebancos->id)->monto ?? 0;
            $desembolsos = $desembolsos_porbanco->get($valuebancos->id)->monto ?? 0;
            $movimientointernodineros1 = $movimientointernodineros1_porbanco->get($valuebancos->id)->monto ?? 0;
            $movimientointernodineros2 = $movimientointernodineros2_porbanco->get($valuebancos->id)->monto ?? 0;
            $movimientointernodineros5 = $movimientointernodineros5_porbanco->get($valuebancos->id)->monto ?? 0;
            $gastosadministrativosyoperativos_monto = $gastosadministrativosyoperativos_porbanco->get($valuebancos->id)->monto ?? 0;
            $ingresosextraordinarios_monto = $ingresosextraordinarios_porbanco->get($valuebancos->id)->monto ?? 0;

            $saldos_cuentabanco += number_format($saldos_capitalasignada_1-
                                                $saldos_capitalasignada_2+
                                                $cobranzas-
                                                $desembolsos-
                                                $movimientointernodineros1+
                                                $movimientointernodineros2-
                                                $movimientointernodineros5-
                                                $gastosadministrativosyoperativos_monto+
                                                $ingresosextraordinarios_monto
                                                , 2, '.', '');
            $saldos_cuentabanco_bancos[] = [
                'banco_id' => $valuebancos->id,
                'banco_nombre' => $valuebancos->nombre,
                'banco_cuenta' => '(******'.substr($valuebancos->cuenta, -5).')',
                'banco' => number_format($saldos_capitalasignada_1-
                                        $saldos_capitalasignada_2+
                                        $cobranzas-$desembolsos-
                                        $movimientointernodineros1+
                                        $movimientointernodineros2-
                                        $movimientointernodineros5-
                                        $gastosadministrativosyoperativos_monto+
                                        $ingresosextraordinarios_monto
                                        , 2, '.', ''),
            ];
        }
        
        $where = [];
        $where1 = [];
        $where2 = [];
        $where3 = [];
        $where4 = [];
        if($idagencia!=''){
            $where[] = ['asignacioncapital.idtienda',$idagencia];
            $where1[] = ['credito.idtienda',$idagencia];
            $where2[] = ['ingresoextraordinario.idtienda',$idagencia];
            $where3[] = ['credito.idtienda',$idagencia];
            $where4[] = ['gastoadministrativooperativo.idtienda',$idagencia];
        }
        if($fechacorte!=''){
            $where[] = ['asignacioncapital.fecharegistro','<=',$fechacorte.' 23:59:59'];
            $where1[] = ['credito_cobranzacuota.fecharegistro','<=',$fechacorte.' 23:59:59'];
            $where2[] = ['ingresoextraordinario.fechapago','<=',$fechacorte.' 23:59:59'];
            $where3[] = ['credito_formapago.fechapago','<=',$fechacorte.' 23:59:59'];
            $where4[] = ['gastoadministrativooperativo.fechapago','<=',$fechacorte.' 23:59:59'];
        }

        $asignacioncapital_deposito_reserva = DB::table('asignacioncapital')
            ->where('asignacioncapital.idtipodestino',2)
            ->where('asignacioncapital.idestadoeliminado',1)
            ->whereIn('asignacioncapital.idtipooperacion',[1,4])
            ->where($where)
            ->sum('asignacioncapital.monto');
        $asignacioncapital_retiro_reserva = DB::table('asignacioncapital')
            ->where('asignacioncapital.idtipodestino',2)
            ->where('asignacioncapital.idestadoeliminado',1)
            ->where('asignacioncapital.idtipooperacion',2)
            ->where($where)
            ->sum('asignacioncapital.monto');
        $saldos_reserva = $asignacioncapital_deposito_reserva-
            $asignacioncapital_retiro_reserva-
            $retReservaCajaAcumulado+
            $retCajaReservaAcumulado+
            $retBancoReservaAcumulado;
    
        $asignacioncapital_deposito_caja = DB::table('asignacioncapital')
            ->where('asignacioncapital.idtipodestino',1)
            ->where('asignacioncapital.idestadoeliminado',1)
            ->whereIn('asignacioncapital.idtipooperacion',[1,4])
            ->where($where)
            ->sum('asignacioncapital.monto');
        $asignacioncapital_retiro_caja = DB::table('asignacioncapital')
            ->where('asignacioncapital.idtipodestino',1)
            ->where('asignacioncapital.idestadoeliminado',1)
            ->where('asignacioncapital.idtipooperacion',2)
            ->where($where)
            ->sum('asignacioncapital.monto');
        $ingresoyegresocaja_ingreso_crediticio_cps = DB::table('credito_cobranzacuota')
            ->join('credito','credito.id','credito_cobranzacuota.idcredito')
            ->where('credito_cobranzacuota.idestadocredito_cobranzacuota',1)
            ->where('credito_cobranzacuota.idestadoextorno',0)
            ->where('credito_cobranzacuota.idformapago',1)
            ->where($where1)
            ->select(
                'credito_cobranzacuota.*',
            )
            ->get();
        $ingresoyegresocaja_ingreso_crediticio_saldofinal = 0;
        foreach($ingresoyegresocaja_ingreso_crediticio_cps as $value){
            $ingresoyegresocaja_ingreso_crediticio_saldofinal += $value->total_pagar_amortizacion+
                $value->total_pagar_interes+
                $value->total_pagar_comision+$value->total_pagar_cargo+
                $value->total_pagar_tenencia+$value->total_pagar_penalidad+$value->total_pagar_compensatorio;
        }
        $ingresoyegresocaja_ingreso_incrementocapital_saldofinal = DB::table('asignacioncapital')
            ->where('asignacioncapital.idtipodestino',1)
            ->where('asignacioncapital.idestadoeliminado',1)
            ->where('asignacioncapital.idtipooperacion',1)
            ->where($where)
            ->sum('asignacioncapital.monto');
        $ingresoyegresocaja_ingreso_ingresosextraordinarios_saldofinal = DB::table('ingresoextraordinario')
            ->where('ingresoextraordinario.idformapago',1) 
            ->where('ingresoextraordinario.idestadoeliminado',1) 
            ->where($where2)
            ->sum('ingresoextraordinario.monto');
        $ingresoyegresocaja_egreso_crediticio_saldofinal = DB::table('credito_formapago')
            ->join('credito','credito.id','credito_formapago.idcredito')
            ->where('credito_formapago.idformapago',1)
            ->where('credito.estado','DESEMBOLSADO')
            ->where($where3)
            ->sum('credito.monto_solicitado');
        $ingresoyegresocaja_egreso_reduccioncapital_saldocapital = DB::table('asignacioncapital')
            ->whereIn('asignacioncapital.idtipodestino',[0,1])
            ->where('asignacioncapital.idestadoeliminado',1)
            ->where('asignacioncapital.idtipooperacion',2)
            ->where($where)
            ->sum('asignacioncapital.monto');
        $ingresoyegresocaja_egreso_gastosadministrativosyoperativos_saldocapital = DB::table('gastoadministrativooperativo')
            ->where('gastoadministrativooperativo.idformapago',1) 
            ->where('gastoadministrativooperativo.idestadoeliminado',1) 
            ->where($where4)
            ->sum('gastoadministrativooperativo.monto');

        $saldos_caja = $saldoAperturaCaja+
            (float) $movimientosDia['ret_reservacf_caja']+
            (float) $movimientosDia['ret_banco_caja']-
            (float) $movimientosDia['ret_caja_reservacf']-
            (float) $movimientosDia['ret_caja_banco']+
            (float) $ingresoyegresocaja_ingreso_crediticio+
            (float) $ingresoyegresocaja_ingreso_ahorro+
            (float) $ingresoyegresocaja_ingreso_incrementocapital+
            (float) $ingresoyegresocaja_ingreso_ingresosextraordinarios-
            (float) $ingresoyegresocaja_egreso_crediticio-
            (float) $ingresoyegresocaja_egreso_ahorro-
            (float) $ingresoyegresocaja_egreso_reduccioncapital-
            (float) $ingresoyegresocaja_egreso_gastosadministrativosyoperativos;
            /*+
            $dep_caja_reservacf+
            $dep_caja_banco-
            $dep_reservacf_caja-
            $dep_banco_caja;*/
        
        
        $where = [];
        if($idagencia!=''){
            $where[] = ['credito.idtienda',$idagencia];
        }
        if($fechacorte!=''){
            $where[] = ['credito.fecha_desembolso','<=',$fechacorte];
        }
        
        $saldos_creditovigente_cnp = DB::table('credito')
            ->where('credito.estado','DESEMBOLSADO')
            ->where('credito.idestadocredito',1)
            ->where('credito.idforma_credito',2)
            ->where($where)
            ->sum('credito.saldo_pendientepago');
        $saldos_creditovigente_cp = DB::table('credito')
            ->where('credito.estado','DESEMBOLSADO')
            ->where('credito.idestadocredito',1)
            ->where('credito.idforma_credito',1)
            ->where($where)
            ->sum('credito.saldo_pendientepago');
        $saldos_creditovigente = $saldos_creditovigente_cnp+
                                $saldos_creditovigente_cp;
        
        $saldos_interescreditovigentexcobrar_cnp = DB::table('credito_cronograma')
            ->join('credito','credito.id','credito_cronograma.idcredito')
            ->where('credito_cronograma.idestadocronograma_pago',0)
            ->where('credito.estado','DESEMBOLSADO')
            ->where('credito.idestadocredito',1)
            ->where('credito.idforma_credito',2)
            ->where($where)
            ->sum('credito_cronograma.interes');
        $saldos_interescreditovigentexcobrar_cp = DB::table('credito_cronograma')
            ->join('credito','credito.id','credito_cronograma.idcredito')
            ->where('credito_cronograma.idestadocronograma_pago',0)
            ->where('credito.estado','DESEMBOLSADO')
            ->where('credito.idestadocredito',1)
            ->where('credito.idforma_credito',1)
            ->where($where)
            ->sum('credito_cronograma.interes');
        $saldos_interescreditovigentexcobrar = $saldos_interescreditovigentexcobrar_cnp+
                                                $saldos_interescreditovigentexcobrar_cp;
        $saldos_ahorros = 0;
        $saldos_interesgeneradosxpagar_ahorropf = 0;
        $saldos_interesgeneradosxpagar_interescuentaahorropdfprogramadas = 0;
        $saldos_interesgeneradosxpagar_ahorrocorriente = 0;
        $saldos_interesgeneradosxpagar_interescuentaahorrocgeneradas = 0;
        $saldos_interesgeneradosxpagar = $saldos_interesgeneradosxpagar_ahorropf+
                                        $saldos_interesgeneradosxpagar_interescuentaahorropdfprogramadas+
                                        $saldos_interesgeneradosxpagar_ahorrocorriente+
                                        $saldos_interesgeneradosxpagar_interescuentaahorrocgeneradas;
        
        $where = [];
        if($idagencia!=''){
            $where[] = ['asignacioncapital.idtienda',$idagencia];
        }
        if($fechacorte!=''){
            $where[] = ['asignacioncapital.fecharegistro','<=',$fechacorte.' 23:59:59'];
        }
        /*$ret_correc = DB::table('asignacioncapital')
            ->where('asignacioncapital.idestadoeliminado',1)
            ->where('asignacioncapital.idtipooperacion',3)
            ->where($where)
            ->sum('asignacioncapital.monto');
        $saldos_capitalasignada = $saldos_cuentabanco+$saldos_reserva+$saldos_caja-$ret_correc;*/
        
        $monto_suma = DB::table('asignacioncapital')
            ->where('asignacioncapital.idestadoeliminado',1)
            ->whereIn('asignacioncapital.idtipooperacion',[1,4])
            ->where('asignacioncapital.idresponsable_recfinal','<>',0)
            ->where('asignacioncapital.idtienda',$idagencia)
            ->where($where)
            ->sum('asignacioncapital.monto');

        $monto_resta = DB::table('asignacioncapital')
            ->where('asignacioncapital.idestadoeliminado',1)
            ->whereIn('asignacioncapital.idtipooperacion',[2,3])
            ->where('asignacioncapital.idresponsable_recfinal','<>',0)
            ->where('asignacioncapital.idtienda',$idagencia)
            ->where($where)
            ->sum('asignacioncapital.monto');
        $saldos_capitalasignada = $monto_suma-$monto_resta;
        
        $total_efectivo_ejercicio = $saldos_cuentabanco+$saldos_reserva+$saldos_caja+$saldos_creditovigente;
        $incremental_capital_asignado = $total_efectivo_ejercicio-$saldos_capitalasignada;
        
        $spread_financiero_proyectado = $saldos_interesgeneradosxpagar;
        $indicador_reserva_legal = ($saldos_cuentabanco+$saldos_caja);

        $validacion_operaciones_cuenta_banco = '';
        //dd($validacion_operaciones_cuenta_banco_cant);
        if($validacion_operaciones_cuenta_banco_cant==0 && 
            $validacion_cantidad==0){
            $validacion_operaciones_cuenta_banco = 'SIN OPERACIONES';
        }
        /*elseif(($validacion_operaciones_cuenta_banco_cant>0 && 
                $validacion_operaciones_cuenta_banco_cant<$validacion_cantidad) ||
            ){*/
        elseif($validacion_operaciones_cuenta_banco_cant!=$validacion_cantidad){
            $validacion_operaciones_cuenta_banco = 'PENDIENTE';
        }
        elseif($validacion_operaciones_cuenta_banco_cant==$validacion_cantidad){
            $validacion_operaciones_cuenta_banco = 'VERIFICADO';
        }

        $efectivo_caja_corte = round($saldos_caja, 1);
        $efectivo_caja_arqueo = round($arqueo_caja, 1);
        $resultado = $efectivo_caja_arqueo-$efectivo_caja_corte;
        

        return array_diff_key(get_defined_vars(), ['datos' => true]);
    }

    private function calcularIngresoEgresoPorCaja(array $datos): array
    {
        extract($datos, EXTR_SKIP);

        $where = [];
        if($idagencia!=''){
            $where[] = ['credito.idtienda',$idagencia];
        }
        if($fechacorte!=''){
            $where[] = ['credito_cobranzacuota.fecharegistro','>=',$fechacorte.' 00:00:00'];
            $where[] = ['credito_cobranzacuota.fecharegistro','<=',$fechacorte.' 23:59:59'];
        }
        $ingresoyegresocaja_ingreso_crediticio_cnps = DB::table('credito_cobranzacuota')
            ->join('credito','credito.id','credito_cobranzacuota.idcredito')
            ->where('credito_cobranzacuota.idestadocredito_cobranzacuota',1)
            ->where('credito_cobranzacuota.idestadoextorno',0)
            ->where('credito.idforma_credito',2)
            ->where('credito_cobranzacuota.idformapago',1)
            ->where($where)
            ->select(
                'credito_cobranzacuota.*',
            )
            ->orderBy('credito_cobranzacuota.id','asc')
            ->get();
        
        $ingresoyegresocaja_ingreso_crediticio_cnp_capital = 0;
        $ingresoyegresocaja_ingreso_crediticio_cnp_interes = 0;
        $ingresoyegresocaja_ingreso_crediticio_cnp_desgravcargo = 0;
        $ingresoyegresocaja_ingreso_crediticio_cnp_tenencxc = 0;
        $ingresoyegresocaja_ingreso_crediticio_cnp = 0;
        $ingresoyegresocaja_ingreso_crediticio = 0;
        
        foreach($ingresoyegresocaja_ingreso_crediticio_cnps as $value){
            $ingresoyegresocaja_ingreso_crediticio_cnp_capital += $value->total_pagar_amortizacion;
            $ingresoyegresocaja_ingreso_crediticio_cnp_interes += $value->total_pagar_interes;
            $ingresoyegresocaja_ingreso_crediticio_cnp_desgravcargo += $value->total_pagar_comision+$value->total_pagar_cargo;
            $ingresoyegresocaja_ingreso_crediticio_cnp_tenencxc += $value->total_pagar_tenencia+$value->total_pagar_penalidad+$value->total_pagar_compensatorio;
        }
        
        $ingresoyegresocaja_ingreso_crediticio_cnp = $ingresoyegresocaja_ingreso_crediticio_cnp_capital+
                                            $ingresoyegresocaja_ingreso_crediticio_cnp_interes+
                                            $ingresoyegresocaja_ingreso_crediticio_cnp_desgravcargo+
                                            $ingresoyegresocaja_ingreso_crediticio_cnp_tenencxc;
        
        
        $where = [];
        if($idagencia!=''){
            $where[] = ['credito.idtienda',$idagencia];
        }
        if($fechacorte!=''){
            $where[] = ['credito_cobranzacuota.fecharegistro','>=',$fechacorte.' 00:00:00'];
            $where[] = ['credito_cobranzacuota.fecharegistro','<=',$fechacorte.' 23:59:59'];
        }
        
        $ingresoyegresocaja_ingreso_crediticio_cps = DB::table('credito_cobranzacuota')
            ->join('credito','credito.id','credito_cobranzacuota.idcredito')
            ->where('credito_cobranzacuota.idestadocredito_cobranzacuota',1)
            ->where('credito_cobranzacuota.idestadoextorno',0)
            ->where('credito.idforma_credito',1)
            ->where('credito_cobranzacuota.idformapago',1)
            ->where($where)
            ->select(
                'credito_cobranzacuota.*',
            )
            ->orderBy('credito_cobranzacuota.id','asc')
            ->get();
        
        $ingresoyegresocaja_ingreso_crediticio_cp_capital = 0;
        $ingresoyegresocaja_ingreso_crediticio_cp_interes = 0;
        $ingresoyegresocaja_ingreso_crediticio_cp_desgravcargo = 0;
        $ingresoyegresocaja_ingreso_crediticio_cp_tenencxc = 0;
        $ingresoyegresocaja_ingreso_crediticio_cp = 0;
        
        foreach($ingresoyegresocaja_ingreso_crediticio_cps as $value){
            $ingresoyegresocaja_ingreso_crediticio_cp_capital += $value->total_pagar_amortizacion;
            $ingresoyegresocaja_ingreso_crediticio_cp_interes += $value->total_pagar_interes;
            $ingresoyegresocaja_ingreso_crediticio_cp_desgravcargo += $value->total_pagar_comision+$value->total_pagar_cargo;
            $ingresoyegresocaja_ingreso_crediticio_cp_tenencxc += $value->total_pagar_tenencia+$value->total_pagar_penalidad+$value->total_pagar_compensatorio;
        }
        
        $ingresoyegresocaja_ingreso_crediticio_cp = $ingresoyegresocaja_ingreso_crediticio_cp_capital+
                                            $ingresoyegresocaja_ingreso_crediticio_cp_interes+
                                            $ingresoyegresocaja_ingreso_crediticio_cp_desgravcargo+
                                            $ingresoyegresocaja_ingreso_crediticio_cp_tenencxc;
        
        $ingresoyegresocaja_ingreso_crediticio = $ingresoyegresocaja_ingreso_crediticio_cnp+
                                                $ingresoyegresocaja_ingreso_crediticio_cp;
        
        $where = [];
        if($idagencia!=''){
            $where[] = ['credito.idtienda',$idagencia];
        }
        if($fechacorte!=''){
            //$where[] = ['credito_formapago.fechapago','>=',$fechacorte.' 00:00:00'];
            $where[] = ['credito_formapago.fechapago','<=',$fechacorte.' 23:59:59'];
        }
        $ingresoyegresocaja_ingreso_crediticio_transitorio = DB::table('credito_formapago')
            ->join('credito','credito.id','credito_formapago.idcredito')
            ->where('credito.estado','DESEMBOLSADO')
            ->where('credito.idestadorefinanciamiento',1)
            ->where($where)
            ->sum('credito.monto_solicitado');
        
        $ingresoyegresocaja_ingreso_ahorro_plazofijo = 0;
        $ingresoyegresocaja_ingreso_ahorro_ahorroc = 0;
        
        $ingresoyegresocaja_ingreso_ahorro = $ingresoyegresocaja_ingreso_ahorro_plazofijo+
                                            $ingresoyegresocaja_ingreso_ahorro_ahorroc;
        
        $where = [];
        if($idagencia!=''){
            $where[] = ['asignacioncapital.idtienda',$idagencia];
        }
        if($fechacorte!=''){
            $where[] = ['asignacioncapital.fecharegistro','>=',$fechacorte.' 00:00:00'];
            $where[] = ['asignacioncapital.fecharegistro','<=',$fechacorte.' 23:59:59'];
        }
        $ingresoyegresocaja_ingreso_incrementocapital = DB::table('asignacioncapital')
            ->where('asignacioncapital.idtipodestino',1)
            ->where('asignacioncapital.idestadoeliminado',1)
            ->where('asignacioncapital.idtipooperacion',1)
            ->where($where)
            ->sum('asignacioncapital.monto');
        
        $where = [];
        if($idagencia!=''){
            $where[] = ['ingresoextraordinario.idtienda',$idagencia];
        }
        if($fechacorte!=''){
            $where[] = ['ingresoextraordinario.fechapago','>=',$fechacorte.' 00:00:00'];
            $where[] = ['ingresoextraordinario.fechapago','<=',$fechacorte.' 23:59:59'];
        }
        $ingresoyegresocaja_ingreso_ingresosextraordinarios = DB::table('ingresoextraordinario')
            ->where('ingresoextraordinario.idformapago',1) 
            ->where('ingresoextraordinario.idestadoeliminado',1) 
            ->where($where)
            ->sum('ingresoextraordinario.monto');
        
        //-------
        
        $where = [];
        if($idagencia!=''){
            $where[] = ['credito.idtienda',$idagencia];
        }
        if($fechacorte!=''){
            $where[] = ['credito_formapago.fechapago','>=',$fechacorte.' 00:00:00'];
            $where[] = ['credito_formapago.fechapago','<=',$fechacorte.' 23:59:59'];
        }
        $ingresoyegresocaja_egreso_crediticio = DB::table('credito_formapago')
            ->join('credito','credito.id','credito_formapago.idcredito')
            ->where('credito_formapago.idformapago',1)
            ->where('credito.estado','DESEMBOLSADO')
            ->where($where)
            ->sum('credito.monto_solicitado');
        
        $ingresoyegresocaja_egreso_ahorro_plazofijo = 0;
        $ingresoyegresocaja_egreso_ahorro_intplazofijo = 0;
        $ingresoyegresocaja_egreso_ahorro_ahorrocte = 0;
        $ingresoyegresocaja_egreso_ahorro_intcte = 0;
        
        $ingresoyegresocaja_egreso_ahorro = $ingresoyegresocaja_egreso_ahorro_plazofijo+
                                            $ingresoyegresocaja_egreso_ahorro_intplazofijo+
                                            $ingresoyegresocaja_egreso_ahorro_ahorrocte+
                                            $ingresoyegresocaja_egreso_ahorro_intcte;
        
        $where = [];
        if($idagencia!=''){
            $where[] = ['asignacioncapital.idtienda',$idagencia];
        }
        if($fechacorte!=''){
            $where[] = ['asignacioncapital.fecharegistro','>=',$fechacorte.' 00:00:00'];
            $where[] = ['asignacioncapital.fecharegistro','<=',$fechacorte.' 23:59:59'];
        }
        $ingresoyegresocaja_egreso_reduccioncapital = DB::table('asignacioncapital')
            ->whereIn('asignacioncapital.idtipodestino',[0,1])
            ->where('asignacioncapital.idestadoeliminado',1)
            ->where('asignacioncapital.idtipooperacion',2)
            ->where($where)
            ->sum('asignacioncapital.monto');
        
        $where = [];
        if($idagencia!=''){
            $where[] = ['gastoadministrativooperativo.idtienda',$idagencia];
        }
        if($fechacorte!=''){
            $where[] = ['gastoadministrativooperativo.fechapago','>=',$fechacorte.' 00:00:00'];
            $where[] = ['gastoadministrativooperativo.fechapago','<=',$fechacorte.' 23:59:59'];
        }
        $ingresoyegresocaja_egreso_gastosadministrativosyoperativos = DB::table('gastoadministrativooperativo')
            ->where('gastoadministrativooperativo.idformapago',1) 
            ->where('gastoadministrativooperativo.idestadoeliminado',1) 
            ->where($where)
            ->sum('gastoadministrativooperativo.monto');
        

        return array_diff_key(get_defined_vars(), ['datos' => true]);
    }
    private function calcularIngresoEgresoPorCuentaBanco(array $datos): array
    {
        extract($datos, EXTR_SKIP);

        // Ingreso y Egreso por Cuenta Banco
        $validacion_operaciones_cuenta_banco_cant = 0;

        $where = [];
        if($idagencia!=''){
            $where[] = ['credito.idtienda',$idagencia];
        }
        if($fechacorte!=''){
            $where[] = ['credito_cobranzacuota.fecharegistro','>=',$fechacorte.' 00:00:00'];
            $where[] = ['credito_cobranzacuota.fecharegistro','<=',$fechacorte.' 23:59:59'];
        }
        $ingresoyegresobanco_ingreso_crediticio_cnpcp = 0;
        $ingresoyegresobanco_ingreso_crediticio_cnpcps_bancos = [];
        $ingresoyegresobanco_ingreso_crediticio_cnpcps_validacion = '';
        $bancos_validados = 0;
        $validacion_cantidad = 0;
        $ingresoyegresobanco_ingreso_crediticio_cnpcps_validacion_cantidad = 0;

        // Agregado por banco en una sola consulta (antes: 1 consulta por banco).
        $ingresoyegresobanco_ingreso_crediticio_cnpcps_porbanco = DB::table('credito_cobranzacuota')
            ->join('credito','credito.id','credito_cobranzacuota.idcredito')
            ->where('credito_cobranzacuota.idestadocredito_cobranzacuota',1)
            ->where('credito_cobranzacuota.idestadoextorno',0)
            ->where('credito_cobranzacuota.idformapago',2)
            ->where($where)
            ->select(
                'credito_cobranzacuota.idbanco',
                DB::raw('SUM(credito_cobranzacuota.total_pagar_amortizacion) as banco_capital'),
                DB::raw('SUM(credito_cobranzacuota.total_pagar_interes) as banco_interes'),
                DB::raw('SUM(credito_cobranzacuota.total_pagar_comision + credito_cobranzacuota.total_pagar_cargo) as banco_desgravcargo'),
                DB::raw('SUM(credito_cobranzacuota.total_pagar_tenencia + credito_cobranzacuota.total_pagar_penalidad + credito_cobranzacuota.total_pagar_compensatorio) as banco_tenencxc'),
                DB::raw('MIN(COALESCE(credito_cobranzacuota.validar_estado, 0)) as validar_estado'),
                DB::raw('COUNT(*) as cantidad'),
            )
            ->groupBy('credito_cobranzacuota.idbanco')
            ->get()
            ->keyBy('idbanco');

        foreach($bancos as $valuebancos){
            $bancodatas_agg = $ingresoyegresobanco_ingreso_crediticio_cnpcps_porbanco->get($valuebancos->id);

            $banco_capital = $bancodatas_agg->banco_capital ?? 0;
            $banco_interes = $bancodatas_agg->banco_interes ?? 0;
            $banco_desgravcargo = $bancodatas_agg->banco_desgravcargo ?? 0;
            $banco_tenencxc = $bancodatas_agg->banco_tenencxc ?? 0;
            $validacion_1 = ($bancodatas_agg && $bancodatas_agg->validar_estado==1) ? 'CHECK' : '';

            if($validacion_1=='CHECK'){
                $bancos_validados += 1;
                $validacion_operaciones_cuenta_banco_cant += 1;
            }

            if($bancodatas_agg && $bancodatas_agg->cantidad>0){
                $validacion_cantidad += 1;
                $ingresoyegresobanco_ingreso_crediticio_cnpcps_validacion_cantidad += 1;
            }
        
            $ingresoyegresobanco_ingreso_crediticio_cnpcp += number_format($banco_capital+$banco_interes+$banco_desgravcargo+$banco_tenencxc, 2, '.', '');
        
            $ingresoyegresobanco_ingreso_crediticio_cnpcps_bancos[] = [
                'banco_nombre' => $valuebancos->nombre,
                'banco_cuenta' => '(******'.substr($valuebancos->cuenta, -5).')',
                'banco_capital' => number_format($banco_capital, 2, '.', ''),
                'banco_interes' => number_format($banco_interes, 2, '.', ''),
                'banco_desgravcargo' => number_format($banco_desgravcargo, 2, '.', ''),
                'banco_tenencxc' => number_format($banco_tenencxc, 2, '.', ''),
                'banco' => number_format($banco_capital+$banco_interes+$banco_desgravcargo+$banco_tenencxc, 2, '.', ''),
                'validacion' => $validacion_1,
                'tiene_operaciones' => $bancodatas_agg && $bancodatas_agg->cantidad > 0,
            ];
        }
        $ingresoyegresobanco_ingreso_crediticio_cnpcps_validacion = $ingresoyegresobanco_ingreso_crediticio_cnpcps_validacion_cantidad > 0 && $bancos_validados === $ingresoyegresobanco_ingreso_crediticio_cnpcps_validacion_cantidad ? 'CHECK' : '';
        
        $where = [];
        if($idagencia!=''){
            $where[] = ['asignacioncapital.idtienda',$idagencia];
        }
        if($fechacorte!=''){
            $where[] = ['asignacioncapital.fecharegistro','>=',$fechacorte.' 00:00:00'];
            $where[] = ['asignacioncapital.fecharegistro','<=',$fechacorte.' 23:59:59'];
        }
        $ingresoyegresobanco_ingreso_incrementocapital = 0;
        $ingresoyegresobanco_ingreso_incrementocapital_bancos = [];
        $ingresoyegresobanco_ingreso_incrementocapital_validacion = '';
        $validacion_0 = '';
        $ingresoyegresobanco_ingreso_incrementocapital_validacion_cantidad = 0;
        $bancos_validados = 0;

        // Agregado por banco en una sola consulta (antes: 1 consulta por banco).
        $ingresoyegresobanco_ingreso_incrementocapital_porbanco = DB::table('asignacioncapital')
            ->where('asignacioncapital.idtipodestino',3)
            ->where('asignacioncapital.idestadoeliminado',1)
            ->where('asignacioncapital.idtipooperacion',1)
            ->where($where)
            ->select(
                'asignacioncapital.idbanco',
                DB::raw('SUM(asignacioncapital.monto) as monto'),
                DB::raw('MIN(COALESCE(asignacioncapital.validar_estado, 0)) as validar_estado'),
                DB::raw('COUNT(*) as cantidad'),
            )
            ->groupBy('asignacioncapital.idbanco')
            ->get()
            ->keyBy('idbanco');

        foreach($bancos as $valuebancos){

            $agg = $ingresoyegresobanco_ingreso_incrementocapital_porbanco->get($valuebancos->id);

            $ingresoyegresobanco_ingreso_incrementocapital_monto = $agg->monto ?? 0;
            $validacion_1 = ($agg && $agg->validar_estado==1) ? 'CHECK' : '';

            if($validacion_1=='CHECK'){
                $bancos_validados += 1;
                $validacion_operaciones_cuenta_banco_cant += 1;
            }

            if($agg && $agg->cantidad>0){
                $validacion_cantidad += 1;
                $ingresoyegresobanco_ingreso_incrementocapital_validacion_cantidad += 1;
            }
        
            $ingresoyegresobanco_ingreso_incrementocapital += number_format($ingresoyegresobanco_ingreso_incrementocapital_monto, 2, '.', '');
        
            $ingresoyegresobanco_ingreso_incrementocapital_bancos[] = [
                'banco_nombre' => $valuebancos->nombre,
                'banco_cuenta' => '(******'.substr($valuebancos->cuenta, -5).')',
                'banco' => number_format($ingresoyegresobanco_ingreso_incrementocapital_monto, 2, '.', ''),
                'validacion' => $validacion_1
            ];
        }
        $ingresoyegresobanco_ingreso_incrementocapital_validacion = $ingresoyegresobanco_ingreso_incrementocapital_validacion_cantidad > 0 && $bancos_validados === $ingresoyegresobanco_ingreso_incrementocapital_validacion_cantidad ? 'CHECK' : '';
        
        $where = [];
        if($idagencia!=''){
            $where[] = ['ingresoextraordinario.idtienda',$idagencia];
        }
        if($fechacorte!=''){
            $where[] = ['ingresoextraordinario.fechapago','>=',$fechacorte.' 00:00:00'];
            $where[] = ['ingresoextraordinario.fechapago','<=',$fechacorte.' 23:59:59'];
        }
        $ingresoyegresobanco_ingreso_ingresosextraordinarios = 0;
        $ingresoyegresobanco_ingreso_ingresosextraordinarios_bancos = [];
        $ingresoyegresobanco_ingreso_ingresosextraordinarios_validacion = '';
        $validacion_0 = '';
        $ingresoyegresobanco_ingreso_ingresosextraordinarios_validacion_cantidad = 0;
        $bancos_validados = 0;

        // Agregado por banco en una sola consulta (antes: 1 consulta por banco).
        $ingresoyegresobanco_ingreso_ingresosextraordinarios_porbanco = DB::table('ingresoextraordinario')
            ->where('ingresoextraordinario.idformapago',2)
            ->where('ingresoextraordinario.idestadoeliminado',1)
            ->where($where)
            ->select(
                'ingresoextraordinario.idbanco',
                DB::raw('SUM(ingresoextraordinario.monto) as monto'),
                DB::raw('MIN(COALESCE(ingresoextraordinario.validar_estado, 0)) as validar_estado'),
                DB::raw('COUNT(*) as cantidad'),
            )
            ->groupBy('ingresoextraordinario.idbanco')
            ->get()
            ->keyBy('idbanco');

        foreach($bancos as $valuebancos){

            $agg = $ingresoyegresobanco_ingreso_ingresosextraordinarios_porbanco->get($valuebancos->id);

            $ingresoyegresobanco_ingreso_ingresosextraordinarios_monto = $agg->monto ?? 0;
            $validacion_1 = ($agg && $agg->validar_estado==1) ? 'CHECK' : '';

            if($validacion_1=='CHECK'){
                $bancos_validados += 1;
                $validacion_operaciones_cuenta_banco_cant += 1;
            }

            if($agg && $agg->cantidad>0){
                $validacion_cantidad += 1;
                $ingresoyegresobanco_ingreso_ingresosextraordinarios_validacion_cantidad += 1;
            }
        
            $ingresoyegresobanco_ingreso_ingresosextraordinarios += number_format($ingresoyegresobanco_ingreso_ingresosextraordinarios_monto, 2, '.', '');
        
            $ingresoyegresobanco_ingreso_ingresosextraordinarios_bancos[] = [
                'banco_nombre' => $valuebancos->nombre,
                'banco_cuenta' => '(******'.substr($valuebancos->cuenta, -5).')',
                'banco' => number_format($ingresoyegresobanco_ingreso_ingresosextraordinarios_monto, 2, '.', ''),
                'validacion' => $validacion_1
            ];
        }
        $ingresoyegresobanco_ingreso_ingresosextraordinarios_validacion = $ingresoyegresobanco_ingreso_ingresosextraordinarios_validacion_cantidad > 0 && $bancos_validados === $ingresoyegresobanco_ingreso_ingresosextraordinarios_validacion_cantidad ? 'CHECK' : '';
        
        //-------
        
        $where = [];
        if($idagencia!=''){
            $where[] = ['credito.idtienda',$idagencia];
        }
        if($fechacorte!=''){
            $where[] = ['credito_formapago.fechapago','>=',$fechacorte.' 00:00:00'];
            $where[] = ['credito_formapago.fechapago','<=',$fechacorte.' 23:59:59'];
        }
        $ingresoyegresobanco_egreso_crediticio = 0;
        $ingresoyegresobanco_egreso_crediticio_bancos = [];
        $ingresoyegresobanco_egreso_crediticio_validacion = '';
        $bancos_validados = 0;
        $ingresoyegresobanco_egreso_crediticio_validacion_cantidad = 0;

        // Agregado por banco en una sola consulta (antes: 1 consulta por banco).
        // validar_estado se lee de "credito" (credito_formapago no tiene esa columna).
        $ingresoyegresobanco_egreso_crediticio_porbanco = DB::table('credito_formapago')
            ->join('credito','credito.id','credito_formapago.idcredito')
            ->where('credito_formapago.idformapago',2)
            ->where('credito.estado','DESEMBOLSADO')
            ->where($where)
            ->select(
                'credito_formapago.idbanco',
                DB::raw('SUM(credito.monto_solicitado) as monto_solicitado'),
                DB::raw('MIN(COALESCE(credito.validar_estado, 0)) as validar_estado'),
                DB::raw('COUNT(*) as cantidad'),
            )
            ->groupBy('credito_formapago.idbanco')
            ->get()
            ->keyBy('idbanco');

        foreach($bancos as $valuebancos){

            $agg = $ingresoyegresobanco_egreso_crediticio_porbanco->get($valuebancos->id);

            $desembolsos_ingresoyegresobanco_egreso_crediticio = $agg->monto_solicitado ?? 0;
            $validacion_1 = ($agg && $agg->validar_estado==1) ? 'CHECK' : '';

            if($validacion_1=='CHECK'){
                $bancos_validados += 1;
                $validacion_operaciones_cuenta_banco_cant += 1;
            }

            if($agg && $agg->cantidad>0){
                $validacion_cantidad += 1;
                $ingresoyegresobanco_egreso_crediticio_validacion_cantidad += 1;
            }
        
            $ingresoyegresobanco_egreso_crediticio += number_format($desembolsos_ingresoyegresobanco_egreso_crediticio, 2, '.', '');
            
            $ingresoyegresobanco_egreso_crediticio_bancos[] = [
                'banco_nombre' => $valuebancos->nombre,
                'banco_cuenta' => '(******'.substr($valuebancos->cuenta, -5).')',
                'banco' => number_format($desembolsos_ingresoyegresobanco_egreso_crediticio, 2, '.', ''),
                'validacion' => $validacion_1,
                'tiene_operaciones' => $agg && $agg->cantidad > 0,
            ];
        }
        $ingresoyegresobanco_egreso_crediticio_validacion = $ingresoyegresobanco_egreso_crediticio_validacion_cantidad > 0 && $bancos_validados === $ingresoyegresobanco_egreso_crediticio_validacion_cantidad ? 'CHECK' : '';
        
        $where = [];
        if($idagencia!=''){
            $where[] = ['asignacioncapital.idtienda',$idagencia];
        }
        if($fechacorte!=''){
            $where[] = ['asignacioncapital.fecharegistro','>=',$fechacorte.' 00:00:00'];
            $where[] = ['asignacioncapital.fecharegistro','<=',$fechacorte.' 23:59:59'];
        }
        $ingresoyegresobanco_egreso_reduccioncapital = 0;
        $ingresoyegresobanco_egreso_reduccioncapital_bancos = [];
        $ingresoyegresobanco_egreso_reduccioncapital_validacion = '';
        $validacion_0 = '';
        $ingresoyegresobanco_egreso_reduccioncapital_validacion_cantidad = 0;
        $bancos_validados = 0;

        // Agregado por banco en una sola consulta (antes: 1 consulta por banco).
        $ingresoyegresobanco_egreso_reduccioncapital_porbanco = DB::table('asignacioncapital')
            ->where('asignacioncapital.idtipodestino',3)
            ->where('asignacioncapital.idestadoeliminado',1)
            ->where('asignacioncapital.idtipooperacion',2)
            ->where($where)
            ->select(
                'asignacioncapital.idbanco',
                DB::raw('SUM(asignacioncapital.monto) as monto'),
                DB::raw('MIN(COALESCE(asignacioncapital.validar_estado, 0)) as validar_estado'),
                DB::raw('COUNT(*) as cantidad'),
            )
            ->groupBy('asignacioncapital.idbanco')
            ->get()
            ->keyBy('idbanco');

        foreach($bancos as $valuebancos){

            $agg = $ingresoyegresobanco_egreso_reduccioncapital_porbanco->get($valuebancos->id);

            $ingresoyegresobanco_egreso_reduccioncapital_monto = $agg->monto ?? 0;
            $validacion_1 = ($agg && $agg->validar_estado==1) ? 'CHECK' : '';

            if($validacion_1=='CHECK'){
                $bancos_validados += 1;
                $validacion_operaciones_cuenta_banco_cant += 1;
            }

            if($agg && $agg->cantidad>0){
                $validacion_cantidad += 1;
                $ingresoyegresobanco_egreso_reduccioncapital_validacion_cantidad += 1;
            }
        
            $ingresoyegresobanco_egreso_reduccioncapital += number_format($ingresoyegresobanco_egreso_reduccioncapital_monto, 2, '.', '');
        
            $ingresoyegresobanco_egreso_reduccioncapital_bancos[] = [
                'banco_nombre' => $valuebancos->nombre,
                'banco_cuenta' => '(******'.substr($valuebancos->cuenta, -5).')',
                'banco' => number_format($ingresoyegresobanco_egreso_reduccioncapital_monto, 2, '.', ''),
                'validacion' => $validacion_1,
            ];
        }
        $ingresoyegresobanco_egreso_reduccioncapital_validacion = $ingresoyegresobanco_egreso_reduccioncapital_validacion_cantidad > 0 && $bancos_validados === $ingresoyegresobanco_egreso_reduccioncapital_validacion_cantidad ? 'CHECK' : '';
        
        $where = [];
        if($idagencia!=''){
            $where[] = ['gastoadministrativooperativo.idtienda',$idagencia];
        }
        if($fechacorte!=''){
            $where[] = ['gastoadministrativooperativo.fechapago','>=',$fechacorte.' 00:00:00'];
            $where[] = ['gastoadministrativooperativo.fechapago','<=',$fechacorte.' 23:59:59'];
        }
        $ingresoyegresobanco_egreso_gastosadministrativosyoperativos = 0;
        $ingresoyegresobanco_egreso_gastosadministrativosyoperativos_bancos = [];
        $ingresoyegresobanco_egreso_gastosadministrativosyoperativos_validacion = '';
        $validacion_0 = '';
        $ingresoyegresobanco_egreso_gastosadministrativosyoperativos_validacion_cantidad = 0;
        $gastos_bancos_validados = 0;

        // Agregado por banco en una sola consulta (antes: 1 consulta por banco).
        $ingresoyegresobanco_egreso_gastosadministrativosyoperativos_porbanco = DB::table('gastoadministrativooperativo')
            ->where('gastoadministrativooperativo.idformapago',2)
            ->where('gastoadministrativooperativo.idestadoeliminado',1)
            ->where($where)
            ->select(
                'gastoadministrativooperativo.idbanco',
                DB::raw('SUM(gastoadministrativooperativo.monto) as monto'),
                DB::raw('MIN(COALESCE(gastoadministrativooperativo.validar_estado, 0)) as validar_estado'),
                DB::raw('COUNT(*) as cantidad'),
            )
            ->groupBy('gastoadministrativooperativo.idbanco')
            ->get()
            ->keyBy('idbanco');

        foreach($bancos as $valuebancos){

            $agg = $ingresoyegresobanco_egreso_gastosadministrativosyoperativos_porbanco->get($valuebancos->id);

            $ingresoyegresocaja_egreso_gastosadministrativosyoperativos_monto = $agg->monto ?? 0;
            $validacion_1 = ($agg && $agg->validar_estado==1) ? 'CHECK' : '';

            if($validacion_1=='CHECK'){
                $gastos_bancos_validados += 1;
                $validacion_operaciones_cuenta_banco_cant += 1;
            }

            if($agg && $agg->cantidad>0){
                $validacion_cantidad += 1;
                $ingresoyegresobanco_egreso_gastosadministrativosyoperativos_validacion_cantidad += 1;
            }
        
            $ingresoyegresobanco_egreso_gastosadministrativosyoperativos += number_format($ingresoyegresocaja_egreso_gastosadministrativosyoperativos_monto, 2, '.', '');
        
            $ingresoyegresobanco_egreso_gastosadministrativosyoperativos_bancos[] = [
                'banco_nombre' => $valuebancos->nombre,
                'banco_cuenta' => '(******'.substr($valuebancos->cuenta, -5).')',
                'banco' => number_format($ingresoyegresocaja_egreso_gastosadministrativosyoperativos_monto, 2, '.', ''),
                'validacion' => $validacion_1,
            ];
        }
        if ($ingresoyegresobanco_egreso_gastosadministrativosyoperativos_validacion_cantidad > 0 &&
            $gastos_bancos_validados === $ingresoyegresobanco_egreso_gastosadministrativosyoperativos_validacion_cantidad) {
            $ingresoyegresobanco_egreso_gastosadministrativosyoperativos_validacion = 'CHECK';
        }


        return array_diff_key(get_defined_vars(), ['datos' => true]);
    }
    private function calcularMovimientoInternoEfectivo(array $datos): array
    {
        extract($datos, EXTR_SKIP);

        // HABILITACIÃ“N Y GESTIÃ“N DE LIQUIDEZ ( I )
        $valid_habilitacion = 0;
        
        $where = [];
        if($idagencia!=''){
            $where[] = ['movimientointernodinero.idtienda',$idagencia];
        }
        if($fechacorte!=''){
            $where[] = ['movimientointernodinero.fecharegistro','>=',$fechacorte.' 00:00:00'];
            $where[] = ['movimientointernodinero.fecharegistro','<=',$fechacorte.' 23:59:59'];
        }
        
        $ret_reservacf_caja = DB::table('movimientointernodinero')
            ->where('movimientointernodinero.idestadoeliminado',1)
            ->where('movimientointernodinero.idfuenteretiro',6)
            ->where($where)
            ->select(
                'movimientointernodinero.*',
            )
            ->sum('movimientointernodinero.monto');
        
        $ret_banco_caja = 0;
        $ret_banco_caja_bancos = [];
        $dep_caja_banco = 0;
        $dep_caja_banco_bancos = [];

        // Agregado por banco en una sola consulta por cada condicion (antes: 2 consultas por banco).
        $ret_banco_caja_porbanco = DB::table('movimientointernodinero')
            ->where('movimientointernodinero.idestadoeliminado',1)
            ->where('movimientointernodinero.idfuenteretiro',7)
            ->where('movimientointernodinero.idtipomovimientointerno',1)
            ->where($where)
            ->select('movimientointernodinero.idbanco', DB::raw('SUM(movimientointernodinero.monto) as monto'))
            ->groupBy('movimientointernodinero.idbanco')
            ->get()->keyBy('idbanco');
        $dep_caja_banco_porbanco = DB::table('movimientointernodinero')
            ->where('movimientointernodinero.idestadoeliminado',1)
            ->where('movimientointernodinero.idfuenteretiro',2)
            ->where('movimientointernodinero.idtipomovimientointerno',2)
            ->where('movimientointernodinero.idresponsable','<>',0)
            ->where($where)
            ->select('movimientointernodinero.idbanco', DB::raw('SUM(movimientointernodinero.monto) as monto'))
            ->groupBy('movimientointernodinero.idbanco')
            ->get()->keyBy('idbanco');

        foreach($bancos as $valuebancos){
            $movimientointernodineros = $ret_banco_caja_porbanco->get($valuebancos->id)->monto ?? 0;
            $movimientointernodineros1 = $dep_caja_banco_porbanco->get($valuebancos->id)->monto ?? 0;
            $ret_banco_caja += number_format($movimientointernodineros, 2, '.', '');
            $dep_caja_banco += number_format($movimientointernodineros1, 2, '.', '');
        
            $ret_banco_caja_bancos[] = [
                'banco_id' => $valuebancos->id,
                'banco_nombre' => $valuebancos->nombre,
                'banco_cuenta' => '(******'.substr($valuebancos->cuenta, -5).')',
                'banco' => number_format($movimientointernodineros, 2, '.', ''),
                'banco_dep' => number_format($movimientointernodineros1, 2, '.', ''),
            ];
        
            if($ret_banco_caja!=$dep_caja_banco){
                $valid_habilitacion++;
            }
        }
        
        $ret_caja_reservacf = DB::table('movimientointernodinero')
            ->where('movimientointernodinero.idestadoeliminado',1)
            ->where('movimientointernodinero.idfuenteretiro',8)
            ->where($where)
            ->sum('movimientointernodinero.monto');
        
        $ret_caja_banco = 0;
        $ret_caja_banco_bancos = [];
        $dep_banco_caja = 0;
        $dep_banco_caja_bancos = [];

        // Agregado por banco en una sola consulta por cada condicion (antes: 2 consultas por banco).
        $ret_caja_banco_porbanco = DB::table('movimientointernodinero')
            ->where('movimientointernodinero.idestadoeliminado',1)
            ->where('movimientointernodinero.idfuenteretiro',9)
            ->where('movimientointernodinero.idtipomovimientointerno',1)
            ->where($where)
            ->select('movimientointernodinero.idbanco', DB::raw('SUM(movimientointernodinero.monto) as monto'))
            ->groupBy('movimientointernodinero.idbanco')
            ->get()->keyBy('idbanco');
        $dep_banco_caja_porbanco = DB::table('movimientointernodinero')
            ->where('movimientointernodinero.idestadoeliminado',1)
            ->where('movimientointernodinero.idfuenteretiro',4)
            ->where('movimientointernodinero.idtipomovimientointerno',2)
            ->where('movimientointernodinero.idresponsable','<>',0)
            ->where($where)
            ->select('movimientointernodinero.idbanco', DB::raw('SUM(movimientointernodinero.monto) as monto'))
            ->groupBy('movimientointernodinero.idbanco')
            ->get()->keyBy('idbanco');

        foreach($bancos as $valuebancos){
            $movimientointernodineros = $ret_caja_banco_porbanco->get($valuebancos->id)->monto ?? 0;
            $movimientointernodineros1 = $dep_banco_caja_porbanco->get($valuebancos->id)->monto ?? 0;

            $ret_caja_banco += number_format($movimientointernodineros, 2, '.', '');
            $dep_banco_caja += number_format($movimientointernodineros1, 2, '.', '');
            $ret_caja_banco_bancos[] = [
                'banco_nombre' => $valuebancos->nombre,
                'banco_cuenta' => '(******'.substr($valuebancos->cuenta, -5).')',
                'banco' => number_format($movimientointernodineros, 2, '.', ''),
                'banco_dep' => number_format($movimientointernodineros1, 2, '.', ''),
            ];
        
            if($ret_caja_banco!=$dep_banco_caja){
                $valid_habilitacion++;
            }
        }
        //----
        $dep_caja_reservacf = DB::table('movimientointernodinero')
            ->where('movimientointernodinero.idestadoeliminado',1)
            ->where('movimientointernodinero.idfuenteretiro',1)
            ->where('movimientointernodinero.idresponsable','<>',0)
            ->where($where)
            ->sum('movimientointernodinero.monto');
        
        if($ret_reservacf_caja!=$dep_caja_reservacf){
            $valid_habilitacion++;
        }
        
        $dep_reservacf_caja = DB::table('movimientointernodinero')
            ->where('movimientointernodinero.idestadoeliminado',1)
            ->where('movimientointernodinero.idfuenteretiro',3)
            ->where('movimientointernodinero.idresponsable','<>',0)
            ->where($where)
            ->sum('movimientointernodinero.monto');

        if($ret_caja_reservacf!=$dep_reservacf_caja){
            $valid_habilitacion++;
        }
        
        $habilitacion_gestion_liquidez1 = $ret_reservacf_caja+
                                        $ret_banco_caja+
                                        $ret_caja_reservacf+
                                        $ret_caja_banco-
                                        $dep_caja_reservacf-
                                        $dep_caja_banco-
                                        $dep_reservacf_caja-
                                        $dep_banco_caja;
        
        // HABILITACIÃ“N Y GESTIÃ“N DE LIQUIDEZ ( II )
        
        $ret_banco_reservacf = 0;
        $ret_banco_reservacf_bancos = [];
        $dep_reservacf_banco = 0;
        $dep_reservacf_banco_bancos = [];

        // Agregado por banco en una sola consulta por cada condicion (antes: 2 consultas por banco).
        $ret_banco_reservacf_porbanco = DB::table('movimientointernodinero')
            ->where('movimientointernodinero.idestadoeliminado',1)
            ->where('movimientointernodinero.idfuenteretiro',10)
            ->where('movimientointernodinero.idtipomovimientointerno',3)
            ->where($where)
            ->select('movimientointernodinero.idbanco', DB::raw('SUM(movimientointernodinero.monto) as monto'))
            ->groupBy('movimientointernodinero.idbanco')
            ->get()->keyBy('idbanco');
        $dep_reservacf_banco_porbanco = DB::table('movimientointernodinero')
            ->where('movimientointernodinero.idestadoeliminado',1)
            ->where('movimientointernodinero.idfuenteretiro',5)
            ->where('movimientointernodinero.idtipomovimientointerno',4)
            ->where('movimientointernodinero.idresponsable','<>',0)
            ->where($where)
            ->select('movimientointernodinero.idbanco', DB::raw('SUM(movimientointernodinero.monto) as monto'))
            ->groupBy('movimientointernodinero.idbanco')
            ->get()->keyBy('idbanco');

        foreach($bancos as $valuebancos){
            $movimientointernodineros = $ret_banco_reservacf_porbanco->get($valuebancos->id)->monto ?? 0;
            $movimientointernodineros1 = $dep_reservacf_banco_porbanco->get($valuebancos->id)->monto ?? 0;
            $ret_banco_reservacf += number_format($movimientointernodineros, 2, '.', '');
            $dep_reservacf_banco += number_format($movimientointernodineros1, 2, '.', '');
            $ret_banco_reservacf_bancos[] = [
                'banco_nombre' => $valuebancos->nombre,
                'banco_cuenta' => '(******'.substr($valuebancos->cuenta, -5).')',
                'banco' => number_format($movimientointernodineros, 2, '.', ''),
                'banco_dep' => number_format($movimientointernodineros1, 2, '.', ''),
            ];
        
            if($ret_banco_reservacf!=$dep_reservacf_banco){
                $valid_habilitacion++;
            }
        }
        
        $habilitacion_gestion_liquidez2 = $ret_banco_reservacf-$dep_reservacf_banco;
        
        // APERTURA Y CIERRE DE CAJA
        
        $ret_reservacf_caja_total = DB::table('movimientointernodinero')
            ->where('movimientointernodinero.idestadoeliminado',1)
            ->where('movimientointernodinero.idfuenteretiro',6)
            ->where('movimientointernodinero.idtipomovimientointerno',5)
            ->where($where)
            ->sum('movimientointernodinero.monto');
        $ret_caja_reservacf_total = DB::table('movimientointernodinero')
            ->where('movimientointernodinero.idestadoeliminado',1)
            ->where('movimientointernodinero.idfuenteretiro',8)
            ->where('movimientointernodinero.idtipomovimientointerno',5)
            ->where($where)
            ->sum('movimientointernodinero.monto');
        
        $dep_caja_reservacf_total = DB::table('movimientointernodinero')
            ->where('movimientointernodinero.idestadoeliminado',1)
            ->where('movimientointernodinero.idfuenteretiro',1)
            ->where('movimientointernodinero.idtipomovimientointerno',6)
            ->where('movimientointernodinero.idresponsable','<>',0)
            ->where($where)
            ->sum('movimientointernodinero.monto');
        $dep_reservacf_caja_total = DB::table('movimientointernodinero')
            ->where('movimientointernodinero.idestadoeliminado',1)
            ->where('movimientointernodinero.idfuenteretiro',3)
            ->where('movimientointernodinero.idtipomovimientointerno',6)
            ->where('movimientointernodinero.idresponsable','<>',0)
            ->where($where)
            ->sum('movimientointernodinero.monto');


        if($ret_reservacf_caja_total!=$dep_caja_reservacf_total){
            $valid_habilitacion++;
        }
        if($ret_caja_reservacf_total!=$dep_reservacf_caja_total){
            $valid_habilitacion++;
        }
        
        $cierre_caja_apertura = $ret_reservacf_caja_total+
                                $ret_caja_reservacf_total-
                                $dep_caja_reservacf_total-
                                $dep_reservacf_caja_total;
        
        // --------------------------------------- //

        return array_diff_key(get_defined_vars(), ['datos' => true]);
    }
    private function construirDatosReporte(array $datos): array
    {
        extract($datos, EXTR_SKIP);

        $data = [
            'tienda' => $tienda,
            'agencia' => $agencia,
            'bancos' => $bancos,
            'corte' => date("d-m-Y",strtotime(date($fechacorte))),
        
            'ingresoyegresocaja_ingreso_crediticio_cnp_capital' => number_format($ingresoyegresocaja_ingreso_crediticio_cnp_capital, 2, '.', ''),
            'ingresoyegresocaja_ingreso_crediticio_cnp_interes' => number_format($ingresoyegresocaja_ingreso_crediticio_cnp_interes, 2, '.', ''),
            'ingresoyegresocaja_ingreso_crediticio_cnp_desgravcargo' => number_format($ingresoyegresocaja_ingreso_crediticio_cnp_desgravcargo, 2, '.', ''),
            'ingresoyegresocaja_ingreso_crediticio_cnp_tenencxc' => number_format($ingresoyegresocaja_ingreso_crediticio_cnp_tenencxc, 2, '.', ''),
            'ingresoyegresocaja_ingreso_crediticio_cnp' => number_format($ingresoyegresocaja_ingreso_crediticio_cnp, 2, '.', ''),   
            'ingresoyegresocaja_ingreso_crediticio_cp_capital' => number_format($ingresoyegresocaja_ingreso_crediticio_cp_capital, 2, '.', ''),
            'ingresoyegresocaja_ingreso_crediticio_cp_interes' => number_format($ingresoyegresocaja_ingreso_crediticio_cp_interes, 2, '.', ''),
            'ingresoyegresocaja_ingreso_crediticio_cp_desgravcargo' => number_format($ingresoyegresocaja_ingreso_crediticio_cp_desgravcargo, 2, '.', ''),
            'ingresoyegresocaja_ingreso_crediticio_cp_tenencxc' => number_format($ingresoyegresocaja_ingreso_crediticio_cp_tenencxc, 2, '.', ''),
            'ingresoyegresocaja_ingreso_crediticio_cp' => number_format($ingresoyegresocaja_ingreso_crediticio_cp, 2, '.', ''),
            'ingresoyegresocaja_ingreso_ahorro_plazofijo' => number_format($ingresoyegresocaja_ingreso_ahorro_plazofijo, 2, '.', ''),
            'ingresoyegresocaja_ingreso_ahorro_ahorroc' => number_format($ingresoyegresocaja_ingreso_ahorro_ahorroc, 2, '.', ''),
            'ingresoyegresocaja_ingreso_ahorro' => number_format($ingresoyegresocaja_ingreso_ahorro, 2, '.', ''),
            'ingresoyegresocaja_ingreso_incrementocapital' => number_format($ingresoyegresocaja_ingreso_incrementocapital, 2, '.', ''),
            'ingresoyegresocaja_ingreso_ingresosextraordinarios' => number_format($ingresoyegresocaja_ingreso_ingresosextraordinarios, 2, '.', ''),
            'ingresoyegresocaja_ingreso_crediticio' => number_format($ingresoyegresocaja_ingreso_crediticio, 2, '.', ''),
            'ingresoyegresocaja_ingreso_crediticio_transitorio' => number_format($ingresoyegresocaja_ingreso_crediticio_transitorio, 2, '.', ''),
        
            'ingresoyegresocaja_egreso_crediticio' => number_format($ingresoyegresocaja_egreso_crediticio, 2, '.', ''),
            'ingresoyegresocaja_egreso_ahorro_plazofijo' => number_format($ingresoyegresocaja_egreso_ahorro_plazofijo, 2, '.', ''),
            'ingresoyegresocaja_egreso_ahorro_intplazofijo' => number_format($ingresoyegresocaja_egreso_ahorro_intplazofijo, 2, '.', ''),
            'ingresoyegresocaja_egreso_ahorro_ahorrocte' => number_format($ingresoyegresocaja_egreso_ahorro_ahorrocte, 2, '.', ''),
            'ingresoyegresocaja_egreso_ahorro_intcte' => number_format($ingresoyegresocaja_egreso_ahorro_intcte, 2, '.', ''),
            'ingresoyegresocaja_egreso_ahorro' => number_format($ingresoyegresocaja_egreso_ahorro, 2, '.', ''),
            'ingresoyegresocaja_egreso_reduccioncapital' => number_format($ingresoyegresocaja_egreso_reduccioncapital, 2, '.', ''),
            'ingresoyegresocaja_egreso_gastosadministrativosyoperativos' => number_format($ingresoyegresocaja_egreso_gastosadministrativosyoperativos, 2, '.', ''),

            'ingresoyegresobanco_ingreso_crediticio_cnpcp' => number_format($ingresoyegresobanco_ingreso_crediticio_cnpcp, 2, '.', ''),
            'ingresoyegresobanco_ingreso_crediticio_cnpcps_bancos' => $ingresoyegresobanco_ingreso_crediticio_cnpcps_bancos,
            'ingresoyegresobanco_ingreso_crediticio_cnpcps_validacion' => $ingresoyegresobanco_ingreso_crediticio_cnpcps_validacion,
            'ingresoyegresobanco_ingreso_crediticio_cnpcps_validacion_cantidad' => $ingresoyegresobanco_ingreso_crediticio_cnpcps_validacion_cantidad,
            'ingresoyegresobanco_ingreso_incrementocapital' => number_format($ingresoyegresobanco_ingreso_incrementocapital, 2, '.', ''),
            'ingresoyegresobanco_ingreso_incrementocapital_bancos' => $ingresoyegresobanco_ingreso_incrementocapital_bancos,
            'ingresoyegresobanco_ingreso_incrementocapital_validacion' => $ingresoyegresobanco_ingreso_incrementocapital_validacion,
            'ingresoyegresobanco_ingreso_incrementocapital_validacion_cantidad' => $ingresoyegresobanco_ingreso_incrementocapital_validacion_cantidad,
            'ingresoyegresobanco_ingreso_ingresosextraordinarios' => number_format($ingresoyegresobanco_ingreso_ingresosextraordinarios, 2, '.', ''),
            'ingresoyegresobanco_ingreso_ingresosextraordinarios_bancos' => $ingresoyegresobanco_ingreso_ingresosextraordinarios_bancos,
            'ingresoyegresobanco_ingreso_ingresosextraordinarios_validacion' => $ingresoyegresobanco_ingreso_ingresosextraordinarios_validacion,
            'ingresoyegresobanco_ingreso_ingresosextraordinarios_validacion_cantidad' => $ingresoyegresobanco_ingreso_ingresosextraordinarios_validacion_cantidad,

        
            'ingresoyegresobanco_egreso_crediticio' => number_format($ingresoyegresobanco_egreso_crediticio, 2, '.', ''),
            'ingresoyegresobanco_egreso_crediticio_bancos' => $ingresoyegresobanco_egreso_crediticio_bancos,
            'ingresoyegresobanco_egreso_crediticio_validacion' => $ingresoyegresobanco_egreso_crediticio_validacion,
            'ingresoyegresobanco_egreso_crediticio_validacion_cantidad' => $ingresoyegresobanco_egreso_crediticio_validacion_cantidad,
            'ingresoyegresobanco_egreso_reduccioncapital' => number_format($ingresoyegresobanco_egreso_reduccioncapital, 2, '.', ''),
            'ingresoyegresobanco_egreso_reduccioncapital_bancos' => $ingresoyegresobanco_egreso_reduccioncapital_bancos,
            'ingresoyegresobanco_egreso_reduccioncapital_validacion' => $ingresoyegresobanco_egreso_reduccioncapital_validacion,
            'ingresoyegresobanco_egreso_reduccioncapital_validacion_cantidad' => $ingresoyegresobanco_egreso_reduccioncapital_validacion_cantidad,
            'ingresoyegresobanco_egreso_gastosadministrativosyoperativos' => number_format($ingresoyegresobanco_egreso_gastosadministrativosyoperativos, 2, '.', ''),
            'ingresoyegresobanco_egreso_gastosadministrativosyoperativos_bancos' => $ingresoyegresobanco_egreso_gastosadministrativosyoperativos_bancos,
            'ingresoyegresobanco_egreso_gastosadministrativosyoperativos_validacion' => $ingresoyegresobanco_egreso_gastosadministrativosyoperativos_validacion,
            'ingresoyegresobanco_egreso_gastosadministrativosyoperativos_validacion_cantidad' => $ingresoyegresobanco_egreso_gastosadministrativosyoperativos_validacion_cantidad,
        
            'ret_reservacf_caja' => number_format($ret_reservacf_caja, 2, '.', ''),
            'ret_banco_caja' => number_format($ret_banco_caja, 2, '.', ''),
            'ret_banco_caja_bancos' => $ret_banco_caja_bancos,
            'ret_caja_reservacf' => number_format($ret_caja_reservacf, 2, '.', ''),
            'ret_caja_banco' => number_format($ret_caja_banco, 2, '.', ''),
            'ret_caja_banco_bancos' => $ret_caja_banco_bancos,
            'ret_banco_reservacf' => number_format($ret_banco_reservacf, 2, '.', ''),
            'ret_banco_reservacf_bancos' => $ret_banco_reservacf_bancos,
            'ret_reservacf_caja_total' => number_format($ret_reservacf_caja_total, 2, '.', ''),
            'ret_caja_reservacf_total' => number_format($ret_caja_reservacf_total, 2, '.', ''),

            'dep_caja_reservacf' => number_format($dep_caja_reservacf, 2, '.', ''),
            'dep_caja_banco' => number_format($dep_caja_banco, 2, '.', ''),
            'dep_caja_banco_bancos' => $dep_caja_banco_bancos,
            'dep_reservacf_caja' => number_format($dep_reservacf_caja, 2, '.', ''),
            'dep_banco_caja' => number_format($dep_banco_caja, 2, '.', ''),
            'dep_banco_caja_bancos' => $dep_banco_caja_bancos,
            'dep_reservacf_banco' => number_format($dep_reservacf_banco, 2, '.', ''),
            'dep_reservacf_banco_bancos' => $dep_reservacf_banco_bancos,
            'dep_caja_reservacf_total' => number_format($dep_caja_reservacf_total, 2, '.', ''),
            'dep_reservacf_caja_total' => number_format($dep_reservacf_caja_total, 2, '.', ''),
        
            'habilitacion_gestion_liquidez1' => number_format($habilitacion_gestion_liquidez1, 2, '.', ''),
            'habilitacion_gestion_liquidez2' => number_format($habilitacion_gestion_liquidez2, 2, '.', ''),
            'cierre_caja_apertura' => number_format($cierre_caja_apertura, 2, '.', ''),
    
            'saldos_capitalasignada' => number_format($saldos_capitalasignada, 2, '.', ''),
            'saldos_cuentabanco' => number_format($saldos_cuentabanco, 2, '.', ''),
            'saldos_cuentabanco_bancos' => $saldos_cuentabanco_bancos,
            'saldos_reserva' => number_format($saldos_reserva, 2, '.', ''),
            'saldos_caja' => number_format($saldos_caja, 2, '.', ''),
            'arqueo_caja' => number_format($arqueo_caja, 2, '.', ''),
            'saldos_creditovigente_cnp' => number_format($saldos_creditovigente_cnp, 2, '.', ''),
            'saldos_creditovigente_cp' => number_format($saldos_creditovigente_cp, 2, '.', ''),
            'saldos_creditovigente' => number_format($saldos_creditovigente, 2, '.', ''),
            'saldos_interescreditovigentexcobrar_cnp' => number_format($saldos_interescreditovigentexcobrar_cnp, 2, '.', ''),
            'saldos_interescreditovigentexcobrar_cp' => number_format($saldos_interescreditovigentexcobrar_cp, 2, '.', ''),
            'saldos_interescreditovigentexcobrar' => number_format($saldos_interescreditovigentexcobrar, 2, '.', ''),
            'saldos_ahorros' => number_format($saldos_ahorros, 2, '.', ''),
            'saldos_interesgeneradosxpagar_ahorropf' => number_format($saldos_interesgeneradosxpagar_ahorropf, 2, '.', ''),
            'saldos_interesgeneradosxpagar_interescuentaahorropdfprogramadas' => number_format($saldos_interesgeneradosxpagar_interescuentaahorropdfprogramadas, 2, '.', ''),
            'saldos_interesgeneradosxpagar_ahorrocorriente' => number_format($saldos_interesgeneradosxpagar_ahorrocorriente, 2, '.', ''),
            'saldos_interesgeneradosxpagar_interescuentaahorrocgeneradas' => number_format($saldos_interesgeneradosxpagar_interescuentaahorrocgeneradas, 2, '.', ''),
            'saldos_interesgeneradosxpagar' => number_format($saldos_interesgeneradosxpagar, 2, '.', ''),

            'total_efectivo_ejercicio' => number_format($total_efectivo_ejercicio, 2, '.', ''),
            'incremental_capital_asignado' => number_format($incremental_capital_asignado, 2, '.', ''),
        
            'spread_financiero_proyectado' => number_format($spread_financiero_proyectado, 2, '.', ''),
            'indicador_reserva_legal' => number_format($indicador_reserva_legal, 2, '.', ''),
        
            'validacion_operaciones_cuenta_banco' => $validacion_operaciones_cuenta_banco,
            'efectivo_caja_corte' => number_format($efectivo_caja_corte, 2, '.', ''),
            'efectivo_caja_arqueo' => number_format($efectivo_caja_arqueo, 2, '.', ''),
            'resultado' => number_format($resultado, 2, '.', ''),

        ];
        return $data;
    }
}
