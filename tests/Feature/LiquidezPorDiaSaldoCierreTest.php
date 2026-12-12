<?php

namespace Tests\Feature;

use App\Services\LiquidezPorDia;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class LiquidezPorDiaSaldoCierreTest extends TestCase
{
    public function test_usa_apertura_confirmada_y_recurre_al_consolidado_si_no_hay_confirmacion(): void
    {
        config(['database.default' => 'liquidez_saldo_cierre_test', 'database.connections.liquidez_saldo_cierre_test' => [
            'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '',
        ]]);
        foreach (['cvmovimientointernodinero', 'movimientointernodinero'] as $tabla) {
            Schema::create($tabla, function (Blueprint $table) {
                $table->increments('id');
                $table->integer('idtienda');
                $table->integer('idestadoeliminado');
                $table->integer('idtipomovimientointerno');
                $table->integer('idfuenteretiro');
                $table->dateTime('fecharegistro');
                $table->integer('idcvmovimientointernodinero')->default(0);
                $table->integer('idmovimientointernodinero')->default(0);
                $table->integer('idresponsable')->default(0);
                $table->decimal('monto', 10, 2);
            });
        }

        $this->insertConfirmedOpening('cvmovimientointernodinero', 'idcvmovimientointernodinero');
        $this->insertConfirmedOpening('movimientointernodinero', 'idmovimientointernodinero');
        $consolidado = ['saldos_caja' => '800.00'];

        $this->assertSame(900.0, LiquidezPorDia::saldoCierreCaja($consolidado, 1, '2026-12-05'));
        $this->assertSame(900.0, LiquidezPorDia::saldoCierreCaja($consolidado, 1, '2026-12-05', false));

        $cierreOperacionesId = DB::table('movimientointernodinero')->insertGetId([
            'idtienda' => 1,
            'idestadoeliminado' => 1,
            'idtipomovimientointerno' => 5,
            'idfuenteretiro' => 8,
            'fecharegistro' => '2026-12-05 17:00:00',
            'monto' => 900,
        ]);
        DB::table('movimientointernodinero')->insert([
            'idtienda' => 1,
            'idestadoeliminado' => 1,
            'idtipomovimientointerno' => 6,
            'idfuenteretiro' => 3,
            'fecharegistro' => '2026-12-05 17:00:00',
            'idmovimientointernodinero' => $cierreOperacionesId,
            'idresponsable' => 10,
            'monto' => 900,
        ]);
        $this->assertSame(0.0, LiquidezPorDia::saldoCierreCaja($consolidado, 1, '2026-12-05', false));

        $cierreId = DB::table('cvmovimientointernodinero')->insertGetId([
            'idtienda' => 1,
            'idestadoeliminado' => 1,
            'idtipomovimientointerno' => 5,
            'idfuenteretiro' => 8,
            'fecharegistro' => '2026-12-05 17:00:00',
            'monto' => 900,
        ]);
        DB::table('cvmovimientointernodinero')->insert([
            'idtienda' => 1,
            'idestadoeliminado' => 1,
            'idtipomovimientointerno' => 6,
            'idfuenteretiro' => 3,
            'fecharegistro' => '2026-12-05 17:00:00',
            'idcvmovimientointernodinero' => $cierreId,
            'idresponsable' => 0,
            'monto' => 900,
        ]);
        $this->assertSame(900.0, LiquidezPorDia::saldoCierreCaja($consolidado, 1, '2026-12-05'));

        DB::table('cvmovimientointernodinero')->where('id', 2)->update(['idresponsable' => 0]);
        $this->assertSame(800.0, LiquidezPorDia::saldoCierreCaja($consolidado, 1, '2026-12-05'));
        DB::table('cvmovimientointernodinero')->where('id', 4)->update(['idresponsable' => 10]);
        $this->assertSame(0.0, LiquidezPorDia::saldoCierreCaja($consolidado, 1, '2026-12-05'));
        DB::table('cvmovimientointernodinero')->where('id', 2)->update(['idresponsable' => 10]);
        DB::table('cvmovimientointernodinero')->where('id', 3)->update(['monto' => 800]);
        $this->assertSame(100.0, LiquidezPorDia::saldoCierreCaja($consolidado, 1, '2026-12-05'));
    }

    public function test_exige_que_el_monto_de_cierre_coincida_al_centimo(): void
    {
        $this->assertTrue(LiquidezPorDia::montoCierreCoincide('900.00', 900.0));
        $this->assertFalse(LiquidezPorDia::montoCierreCoincide('899.99', 900.0));
        $this->assertFalse(LiquidezPorDia::montoCierreCoincide('900.01', 900.0));
        $this->assertFalse(LiquidezPorDia::montoCierreCoincide('no valido', 900.0));
    }

    public function test_recupera_el_saldo_y_diferencia_del_arqueo_congelado(): void
    {
        $arqueo = (object) [
            'total' => '950.00',
            'efectivo_caja_arqueo' => '950.00',
            'efectivo_caja_corte' => '-100.00',
            'resultado' => '50.00',
        ];

        $saldo = LiquidezPorDia::saldoContableArqueo($arqueo);

        $this->assertSame(900.0, $saldo);
        $this->assertSame(50.0, (float) $arqueo->total - $saldo);
    }

    private function insertConfirmedOpening(string $tabla, string $columnaPadre): void
    {
        $parentId = DB::table($tabla)->insertGetId([
            'idtienda' => 1,
            'idestadoeliminado' => 1,
            'idtipomovimientointerno' => 5,
            'idfuenteretiro' => 6,
            'fecharegistro' => '2026-12-05 08:00:00',
            'monto' => 900,
        ]);
        DB::table($tabla)->insert([
            'idtienda' => 1,
            'idestadoeliminado' => 1,
            'idtipomovimientointerno' => 6,
            'idfuenteretiro' => 1,
            'fecharegistro' => '2026-12-05 08:00:00',
            $columnaPadre => $parentId,
            'idresponsable' => 10,
            'monto' => 900,
        ]);
    }
}
