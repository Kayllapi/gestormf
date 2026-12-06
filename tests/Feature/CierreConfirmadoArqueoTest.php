<?php

namespace Tests\Feature;

use App\Support\ArqueoCajaEliminado;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CierreConfirmadoArqueoTest extends TestCase
{
    public function test_detecta_solo_el_cierre_confirmado_de_la_agencia_y_corte(): void
    {
        config(['database.default' => 'cierre_arqueo_test', 'database.connections.cierre_arqueo_test' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']]);
        Schema::create('cvmovimientointernodinero', function (Blueprint $table) {
            $table->integer('id'); $table->integer('idtienda'); $table->integer('idestadoeliminado');
            $table->integer('idtipomovimientointerno'); $table->integer('idfuenteretiro');
            $table->dateTime('fecharegistro'); $table->integer('idresponsable'); $table->integer('idcvmovimientointernodinero');
        });
        $arqueo = (object) ['idagencia' => 1, 'corte' => '2026-12-04'];
        DB::table('cvmovimientointernodinero')->insert([
            ['id' => 1, 'idtienda' => 1, 'idestadoeliminado' => 1, 'idtipomovimientointerno' => 5, 'idfuenteretiro' => 8, 'fecharegistro' => '2026-12-04 20:00:00', 'idresponsable' => 0, 'idcvmovimientointernodinero' => 0],
            ['id' => 2, 'idtienda' => 1, 'idestadoeliminado' => 1, 'idtipomovimientointerno' => 6, 'idfuenteretiro' => 3, 'fecharegistro' => '2026-12-04 20:00:00', 'idresponsable' => 0, 'idcvmovimientointernodinero' => 1],
        ]);
        $this->assertFalse(ArqueoCajaEliminado::cierreConfirmado('cv', $arqueo));
        DB::table('cvmovimientointernodinero')->where('id', 2)->update(['idresponsable' => 7]);
        $this->assertTrue(ArqueoCajaEliminado::cierreConfirmado('cv', $arqueo));
        $this->assertFalse(ArqueoCajaEliminado::cierreConfirmado('cv', (object) ['idagencia' => 1, 'corte' => '2026-12-05']));
        $this->assertFalse(ArqueoCajaEliminado::cierreConfirmado('cv', (object) ['idagencia' => 2, 'corte' => '2026-12-04']));
        DB::table('cvmovimientointernodinero')->where('id', 2)->update(['idestadoeliminado' => 0]);
        $this->assertFalse(ArqueoCajaEliminado::cierreConfirmado('cv', $arqueo));
    }
}
