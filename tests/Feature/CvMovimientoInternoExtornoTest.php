<?php

namespace Tests\Feature;

use App\Http\Controllers\Layouts\Backoffice\Sistema\CvmovimientointernodineroController;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CvMovimientoInternoExtornoTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'cv_extorno_test', 'database.connections.cv_extorno_test' => [
            'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '',
        ]]);
        Schema::create('users', function (Blueprint $table) {
            $table->integer('id');
            $table->string('clave');
        });
        Schema::create('cvmovimientointernodinero', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('idcvmovimientointernodinero')->default(0);
            $table->integer('idtipomovimientointerno');
            $table->integer('idresponsable')->default(0);
            $table->integer('idcvarqueocaja_cierre')->default(0);
            $table->integer('idestadoeliminado')->default(1);
            $table->dateTime('fecharegistro');
            $table->dateTime('fecha_eliminado')->nullable();
            $table->integer('idresponsble_eliminado')->default(0);
        });
        DB::table('users')->insert(['id' => 10, 'clave' => '1234']);
    }

    public function test_permite_extornar_movimiento_anterior_si_el_deposito_no_esta_confirmado(): void
    {
        $this->insertPair(0);

        $response = $this->eliminar(1);

        $this->assertSame('CORRECTO', $response['resultado']);
        $this->assertSame(2, DB::table('cvmovimientointernodinero')->where('idestadoeliminado', 2)->count());
    }

    public function test_impide_extornar_si_el_deposito_esta_confirmado(): void
    {
        $this->insertPair(10);

        $response = $this->eliminar(1);

        $this->assertSame('ERROR', $response['resultado']);
        $this->assertSame('No se puede eliminar porque ya ha sido confirmado.', $response['mensaje']);
        $this->assertSame(2, DB::table('cvmovimientointernodinero')->where('idestadoeliminado', 1)->count());
    }

    private function insertPair(int $responsable): void
    {
        DB::table('cvmovimientointernodinero')->insert([
            ['id' => 1, 'idtipomovimientointerno' => 5, 'idcvmovimientointernodinero' => 0, 'idresponsable' => 10, 'fecharegistro' => '2026-12-05 17:00:00'],
            ['id' => 2, 'idtipomovimientointerno' => 6, 'idcvmovimientointernodinero' => 1, 'idresponsable' => $responsable, 'fecharegistro' => '2026-12-05 17:00:00'],
        ]);
    }

    private function eliminar(int $id): array
    {
        return (new CvmovimientointernodineroController)->destroy(Request::create('/', 'DELETE', [
            'view' => 'eliminar_retiro3',
            'idresponsable_retiro3' => 10,
            'responsableclave_retiro3' => '1234',
        ]), 1, $id)->getData(true);
    }
}
