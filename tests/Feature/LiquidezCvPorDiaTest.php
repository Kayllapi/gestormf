<?php

namespace Tests\Feature;

use App\Services\LiquidezPorDia;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class LiquidezCvPorDiaTest extends TestCase
{
    public function test_saldo_apertura_cierre_conserva_el_estado_y_omite_liquidez(): void
    {
        config(['database.default' => 'saldo_cierre_test', 'database.connections.saldo_cierre_test' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']]);
        Schema::create('cvmovimientointernodinero', function (Blueprint $table) {
            $table->integer('id'); $table->integer('idtienda'); $table->integer('idestadoeliminado');
            $table->dateTime('fecharegistro'); $table->integer('idtipomovimientointerno'); $table->integer('idfuenteretiro');
            $table->integer('idresponsable'); $table->integer('idcvmovimientointernodinero'); $table->decimal('monto');
        });
        foreach ([
            [1, '2026-12-04 08:00:00', 5, 6, 700, 0, 0],
            [2, '2026-12-04 08:01:00', 6, 1, 700, 1, 1],
            [3, '2026-12-04 12:00:00', 1, 8, 100, 0, 0],
            [4, '2026-12-04 12:01:00', 2, 3, 100, 1, 3],
            [5, '2026-12-04 18:00:00', 5, 8, 700, 0, 0],
            [6, '2026-12-04 18:01:00', 6, 3, 700, 1, 5],
            [7, '2026-12-06 08:00:00', 5, 6, 350, 0, 0],
            [8, '2026-12-06 08:01:00', 6, 1, 350, 1, 7],
        ] as [$id, $fecha, $tipo, $fuente, $monto, $responsable, $padre]) {
            DB::table('cvmovimientointernodinero')->insert(['id' => $id, 'idtienda' => 1, 'idestadoeliminado' => 1, 'fecharegistro' => $fecha, 'idtipomovimientointerno' => $tipo, 'idfuenteretiro' => $fuente, 'monto' => $monto, 'idresponsable' => $responsable, 'idcvmovimientointernodinero' => $padre]);
        }
        $this->assertSame(0.0, LiquidezPorDia::saldoAperturaCierre(1, '2026-12-04'));
        $this->assertSame(0.0, LiquidezPorDia::saldoAperturaCierre(1, '2026-12-05'));
        $this->assertSame(350.0, LiquidezPorDia::saldoAperturaCierre(1, '2026-12-06'));
        $this->assertNull(LiquidezPorDia::saldoAperturaCierre(1, '2026-12-03'));
    }

    public function test_caja_filtra_el_corte_y_retiros_con_deposito_confirmado(): void
    {
        config(['database.default' => 'liquidez_caja_test', 'database.connections.liquidez_caja_test' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']]);
        Schema::create('banco', function (Blueprint $table) {
            $table->integer('id'); $table->integer('idtienda'); $table->string('estado'); $table->string('nombre'); $table->string('cuenta');
        });
        Schema::create('movimientointernodinero', function (Blueprint $table) {
            $table->integer('id'); $table->integer('idtienda')->default(1); $table->integer('idestadoeliminado')->default(1);
            $table->dateTime('fecharegistro'); $table->integer('idtipomovimientointerno'); $table->integer('idfuenteretiro');
            $table->integer('idbanco')->default(1); $table->integer('idresponsable')->default(0);
            $table->integer('idmovimientointernodinero')->default(0); $table->decimal('monto');
        });
        DB::table('banco')->insert(['id' => 1, 'idtienda' => 1, 'estado' => 'ACTIVO', 'nombre' => 'Banco', 'cuenta' => '12345678']);
        foreach ([
            [1, '2026-11-28 10:00:00', 1, 6, 100, 0, 0],
            [2, '2026-11-29 10:00:00', 1, 6, 50, 0, 0],
            [3, '2026-11-29 11:00:00', 3, 10, 40, 0, 0],
            [4, '2026-11-29 12:00:00', 4, 5, 40, 5, 3],
            [5, '2026-11-29 13:00:00', 3, 10, 70, 0, 0],
        ] as [$id, $fecha, $tipo, $fuente, $monto, $responsable, $padre]) {
            DB::table('movimientointernodinero')->insert(['id' => $id, 'fecharegistro' => $fecha, 'idtipomovimientointerno' => $tipo, 'idfuenteretiro' => $fuente, 'monto' => $monto, 'idresponsable' => $responsable, 'idmovimientointernodinero' => $padre]);
        }
        $resultado = LiquidezPorDia::aplicar(['otro_saldo' => '123.00'], 1, '2026-11-29', false);
        $this->assertSame('50.00', $resultado['ret_reservacf_caja']);
        $this->assertSame('50.00', $resultado['habilitacion_gestion_liquidez1']);
        $this->assertSame('40.00', $resultado['ret_banco_reservacf']);
        $this->assertSame('40.00', $resultado['ret_banco_reservacf_bancos'][0]['banco']);
        $this->assertSame('0.00', $resultado['habilitacion_gestion_liquidez2']);
        $this->assertSame('123.00', $resultado['otro_saldo']);
        foreach ([[6, 5, 6], [7, 6, 1], [8, 5, 8], [9, 6, 3]] as [$id, $tipo, $fuente]) {
            DB::table('movimientointernodinero')->insert(['id' => $id, 'fecharegistro' => '2026-11-29 14:00:00', 'idtipomovimientointerno' => $tipo, 'idfuenteretiro' => $fuente, 'monto' => 200, 'idresponsable' => 1]);
        }
        DB::table('movimientointernodinero')->insert(['id' => 10, 'fecharegistro' => '2026-11-28 14:00:00', 'idtipomovimientointerno' => 5, 'idfuenteretiro' => 6, 'monto' => 900, 'idresponsable' => 1]);
        $liquidez = LiquidezPorDia::aplicar([], 1, '2026-11-29', false);
        $this->assertSame('50.00', $liquidez['ret_reservacf_caja']);
        $this->assertSame('0.00', $liquidez['dep_caja_reservacf']);
        $this->assertSame('0.00', $liquidez['ret_caja_reservacf']);
        $this->assertSame('0.00', $liquidez['dep_reservacf_caja']);
        $this->assertSame('50.00', $liquidez['habilitacion_gestion_liquidez1']);
        $this->assertSame('200.00', $liquidez['ret_reservacf_caja_total']);
        $this->assertSame('200.00', $liquidez['dep_caja_reservacf_total']);
        $this->assertSame('200.00', $liquidez['ret_caja_reservacf_total']);
        $this->assertSame('200.00', $liquidez['dep_reservacf_caja_total']);
        $this->assertSame('0.00', $liquidez['cierre_caja_apertura']);
        $acumulado = LiquidezPorDia::separarAperturas([
            'ret_reservacf_caja' => 350, 'dep_caja_reservacf' => 200,
            'ret_caja_reservacf' => 200, 'dep_reservacf_caja' => 200,
            'habilitacion_gestion_liquidez1' => 150, 'habilitacion_gestion_liquidez2' => '77.00',
        ], 1, '2026-11-29');
        $this->assertSame('150.00', $acumulado['ret_reservacf_caja']);
        $this->assertSame('150.00', $acumulado['habilitacion_gestion_liquidez1']);
        $this->assertSame('77.00', $acumulado['habilitacion_gestion_liquidez2']);
        $this->assertSame('200.00', $acumulado['ret_reservacf_caja_total']);
    }

    public function test_filtra_el_dia_y_muestra_retiros_v_de_la_seccion_dos_aunque_el_deposito_este_pendiente(): void
    {
        config(['database.default' => 'liquidez_cv_test', 'database.connections.liquidez_cv_test' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']]);
        Schema::create('banco', function (Blueprint $table) {
            $table->integer('id'); $table->integer('idtienda'); $table->string('estado'); $table->string('nombre'); $table->string('cuenta');
        });
        Schema::create('cvmovimientointernodinero', function (Blueprint $table) {
            $table->integer('id'); $table->integer('idtienda')->default(1); $table->integer('idestadoeliminado')->default(1);
            $table->dateTime('fecharegistro'); $table->integer('idtipomovimientointerno'); $table->integer('idfuenteretiro');
            $table->integer('idbanco')->default(1); $table->integer('idresponsable')->default(0);
            $table->integer('idcvmovimientointernodinero')->default(0); $table->integer('idcvarqueocaja_cierre')->default(0); $table->decimal('monto');
        });
        DB::table('banco')->insert(['id' => 1, 'idtienda' => 1, 'estado' => 'ACTIVO', 'nombre' => 'Banco', 'cuenta' => '12345678']);
        foreach ([
            [1, '2026-11-28 12:00:00', 1, 6, 100, 0, 0, 0],
            [2, '2026-11-29 08:00:00', 1, 6, 50, 0, 0, 0],
            [3, '2026-11-29 09:00:00', 2, 1, 20, 8, 2, 0],
            [4, '2026-11-29 10:00:00', 3, 10, 40, 0, 0, 1],
            [5, '2026-11-29 11:00:00', 4, 5, 40, 8, 4, 0],
            [6, '2026-11-29 12:00:00', 3, 10, 70, 0, 0, 1],
            [7, '2026-11-30 12:00:00', 3, 10, 90, 0, 0, 1],
        ] as [$id, $fecha, $tipo, $fuente, $monto, $responsable, $padre, $arqueo]) {
            DB::table('cvmovimientointernodinero')->insert(['id' => $id, 'fecharegistro' => $fecha, 'idtipomovimientointerno' => $tipo, 'idfuenteretiro' => $fuente, 'monto' => $monto, 'idresponsable' => $responsable, 'idcvmovimientointernodinero' => $padre, 'idcvarqueocaja_cierre' => $arqueo]);
        }
        $resultado = LiquidezPorDia::aplicar(['otro_saldo' => '123.00'], 1, '2026-11-29');
        $this->assertSame('50.00', $resultado['ret_reservacf_caja_sum']);
        $this->assertSame('30.00', $resultado['habilitacion_gestion_liquidez1']);
        $this->assertSame('110.00', $resultado['ret_banco_reservacf']);
        $this->assertSame('110.00', $resultado['ret_banco_reservacf_bancos'][0]['banco']);
        $this->assertSame('70.00', $resultado['habilitacion_gestion_liquidez2']);
        $this->assertSame('123.00', $resultado['otro_saldo']);
        DB::table('cvmovimientointernodinero')->insert(['id' => 8, 'fecharegistro' => '2026-11-28 10:00:00', 'idtipomovimientointerno' => 5, 'idfuenteretiro' => 6, 'monto' => 999]);
        DB::table('cvmovimientointernodinero')->insert(['id' => 9, 'fecharegistro' => '2026-11-29 10:00:00', 'idtipomovimientointerno' => 5, 'idfuenteretiro' => 6, 'monto' => 120]);
        $this->assertSame('120.00', LiquidezPorDia::aplicar([], 1, '2026-11-29')['ret_reservacf_caja_total']);
    }
}
