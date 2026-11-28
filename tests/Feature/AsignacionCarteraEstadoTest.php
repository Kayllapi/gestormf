<?php

namespace Tests\Feature;

use App\Http\Controllers\Layouts\Backoffice\Sistema\AsignaciondecarteraController;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AsignacionCarteraEstadoTest extends TestCase
{
    public function test_muestra_saldo_y_motivo_global_independientemente(): void
    {
        config(['database.default' => 'cartera_estado_test', 'database.connections.cartera_estado_test' => [
            'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '',
        ]]);
        Schema::create('users', function (Blueprint $table) {
            $table->integer('id'); $table->integer('idtienda'); $table->integer('idasesor');
            $table->integer('idestado'); $table->integer('idtipousuario'); $table->string('nombre');
            $table->string('nombrecompleto'); $table->string('identificacion'); $table->string('origen_global')->nullable();
        });
        Schema::create('credito_prendatario', function (Blueprint $table) { $table->integer('id'); });
        Schema::create('credito', function (Blueprint $table) {
            $table->integer('idcliente'); $table->integer('idcredito_prendatario'); $table->integer('idestadocredito');
        });
        foreach ([[1, 0, 'CASTIGADO'], [2, 0, null], [3, 10, 'CASTIGADO']] as [$id, $asesor, $origen]) {
            DB::table('users')->insert(['id' => $id, 'idtienda' => 1, 'idasesor' => $asesor, 'idestado' => 1, 'idtipousuario' => 2, 'nombre' => (string) $id, 'nombrecompleto' => 'Cliente '.$id, 'identificacion' => (string) $id, 'origen_global' => $origen]);
        }
        DB::table('credito_prendatario')->insert(['id' => 1]);
        DB::table('credito')->insert(['idcliente' => 1, 'idcredito_prendatario' => 1, 'idestadocredito' => 1]);

        $controller = new AsignaciondecarteraController;
        $globales = $controller->show(Request::create('/', 'GET', ['idagencia' => 1, 'idasesororigen' => 0]), 1, 'showcliente_origen')->getData(true)['data'];
        $this->assertSame('SI', $globales[0]['saldo']);
        $this->assertSame('CASTIGADO', $globales[0]['estado']);
        $this->assertSame('NO', $globales[1]['saldo']);
        $this->assertSame('INACTIVIDAD', $globales[1]['estado']);
        $asignado = $controller->show(Request::create('/', 'GET', ['idagencia' => 1, 'idasesororigen' => 10]), 1, 'showcliente_origen')->getData(true)['data'];
        $this->assertSame('ACTIVO', $asignado[0]['estado']);

        try {
            $controller->store(Request::create('/', 'POST', ['view' => 'enviar', 'idagencia' => 1, 'idasesororigen' => 0, 'idasesordestino' => 10, 'check_origen' => '[1,2]']), 1);
            $this->fail('Debe rechazar la selección que incluye un cliente castigado.');
        } catch (\Illuminate\Validation\ValidationException $exception) {
            $this->assertArrayHasKey('check_origen', $exception->errors());
        }
        $this->assertEquals(0, DB::table('users')->where('id', 2)->value('idasesor'));
        $controller->store(Request::create('/', 'POST', ['view' => 'enviar', 'idagencia' => 1, 'idasesororigen' => 0, 'idasesordestino' => 10, 'check_origen' => '[2]']), 1);
        $this->assertEquals(10, DB::table('users')->where('id', 2)->value('idasesor'));
        $controller->store(Request::create('/', 'POST', ['view' => 'enviar', 'idagencia' => 1, 'idasesororigen' => 10, 'idasesordestino' => 99, 'check_origen' => '[2]']), 1);
        $this->assertEquals(0, DB::table('users')->where('id', 2)->value('idasesor'));
        $this->assertSame('INACTIVIDAD', DB::table('users')->where('id', 2)->value('origen_global'));
        $destino = $controller->show(Request::create('/', 'GET', ['idagencia' => 1, 'idasesordestino' => 99]), 1, 'showcliente_destino')->getData(true)['data'];
        $this->assertCount(2, $destino);
    }
}
