<?php

namespace Tests\Feature;

use App\Http\Controllers\Layouts\Backoffice\Sistema\AsignaciondeCuentaController;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class AsignaciondeCuentaTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'asignacion_test', 'database.connections.asignacion_test' => [
            'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '',
        ]]);
        Schema::create('users', function (Blueprint $table) {
            $table->integer('id'); $table->string('nombrecompleto'); $table->string('identificacion');
        });
        Schema::create('users_permiso', function (Blueprint $table) {
            $table->integer('idusers'); $table->integer('idtienda'); $table->integer('idpermiso');
        });
        Schema::create('credito', function (Blueprint $table) {
            $table->integer('id'); $table->integer('idcliente'); $table->integer('cuenta');
            $table->integer('idtienda'); $table->string('estado'); $table->integer('idestadocredito');
            $table->string('castigo_estado'); $table->integer('idusuariocobranza')->nullable();
        });
        DB::table('users')->insert(['id' => 1, 'nombrecompleto' => 'Cliente', 'identificacion' => '12345678']);
        DB::table('users_permiso')->insert([['idusers' => 20, 'idtienda' => 1, 'idpermiso' => 12], ['idusers' => 30, 'idtienda' => 1, 'idpermiso' => 3]]);
        foreach ([[1, 10, 'CONFIRMADO'], [2, 20, 'CONFIRMADO'], [3, 10, 'NINGUNO'], [4, null, 'CONFIRMADO']] as [$id, $asesor, $castigo]) {
            DB::table('credito')->insert(['id' => $id, 'idcliente' => 1, 'cuenta' => $id, 'idtienda' => 1, 'estado' => 'DESEMBOLSADO', 'idestadocredito' => 1, 'castigo_estado' => $castigo, 'idusuariocobranza' => $asesor]);
        }
    }

    public function test_lista_y_traslada_solo_la_cuenta_seleccionada(): void
    {
        $controller = new AsignaciondeCuentaController;
        $data = $controller->show(Request::create('/', 'GET', ['idagencia' => 1, 'idasesororigen' => 10]), 1, 'showcliente_origen')->getData(true)['data'];
        $this->assertCount(1, $data);
        $this->assertSame('C00000001', $data[0]['cuenta']);
        $controller->store(Request::create('/', 'POST', ['view' => 'enviar', 'idagencia' => 1, 'idasesororigen' => 10, 'idasesordestino' => 20, 'check_origen' => '[1]']), 1);
        $this->assertEquals(20, DB::table('credito')->where('id', 1)->value('idusuariocobranza'));
        $this->assertEquals(10, DB::table('credito')->where('id', 3)->value('idusuariocobranza'));
        $todos = $controller->show(Request::create('/', 'GET', ['idagencia' => 1, 'idasesororigen' => 0]), 1, 'showcliente_origen')->getData(true)['data'];
        $this->assertCount(3, $todos);
        $controller->store(Request::create('/', 'POST', ['view' => 'enviar', 'idagencia' => 1, 'idasesororigen' => 0, 'idasesordestino' => 20, 'check_origen' => '[4]']), 1);
        $this->assertEquals(20, DB::table('credito')->where('id', 4)->value('idusuariocobranza'));
    }

    public function test_rechaza_destino_que_no_es_de_cobranza(): void
    {
        $this->expectException(ValidationException::class);
        (new AsignaciondeCuentaController)->store(Request::create('/', 'POST', ['view' => 'enviar', 'idagencia' => 1, 'idasesororigen' => 10, 'idasesordestino' => 30, 'check_origen' => '[1]']), 1);
    }
}
