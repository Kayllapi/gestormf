<?php

namespace Tests\Feature;

use App\Services\ExtornoMovimientoInterno;
use App\Http\Controllers\Layouts\Backoffice\Sistema\MovimientointernodineroController;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ExtornoAperturaConfirmadaTest extends TestCase
{
    public function test_rechaza_apertura_confirmada_y_permite_extornar_la_no_confirmada(): void
    {
        config(['database.default' => 'extorno_apertura_test', 'database.connections.extorno_apertura_test' => [
            'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '',
        ]]);
        Schema::create('movimientointernodinero', function (Blueprint $table) {
            $table->integer('id'); $table->integer('idmovimientointernodinero')->default(0);
            $table->integer('idtipomovimientointerno'); $table->integer('idresponsable')->default(0);
            $table->integer('idestadoeliminado')->default(1); $table->dateTime('fecha_eliminado')->nullable();
            $table->integer('idresponsble_eliminado')->default(0); $table->boolean('extorno_agrupado')->default(false);
        });
        Schema::create('users', function (Blueprint $table) { $table->integer('id'); $table->string('clave'); });
        DB::table('users')->insert(['id' => 10, 'clave' => '1234']);
        DB::table('movimientointernodinero')->insert([
            ['id' => 1, 'idtipomovimientointerno' => 5, 'idmovimientointernodinero' => 0, 'idresponsable' => 10],
            ['id' => 2, 'idtipomovimientointerno' => 6, 'idmovimientointernodinero' => 1, 'idresponsable' => 10],
        ]);
        try {
            ExtornoMovimientoInterno::eliminar(1, 10, true);
            $this->fail('No debe eliminar una apertura confirmada.');
        } catch (\DomainException $exception) {
            $this->assertSame('No se puede eliminar porque ya ha sido confirmado.', $exception->getMessage());
        }
        $this->assertSame(2, DB::table('movimientointernodinero')->where('idestadoeliminado', 1)->count());
        $response = (new MovimientointernodineroController)->destroy(Request::create('/', 'DELETE', [
            'view' => 'eliminar_retiro3', 'idresponsable_retiro3' => 10, 'responsableclave_retiro3' => '1234',
        ]), 1, 1)->getData(true);
        $this->assertSame('ERROR', $response['resultado']);
        $this->assertSame('No se puede eliminar porque ya ha sido confirmado.', $response['mensaje']);
        DB::table('movimientointernodinero')->where('id', 2)->update(['idresponsable' => 0]);
        ExtornoMovimientoInterno::eliminar(1, 10, true);
        $this->assertSame(2, DB::table('movimientointernodinero')->where('idestadoeliminado', 2)->count());
    }
}
