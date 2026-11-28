<?php

namespace Tests\Feature;

use App\Http\Controllers\Layouts\Backoffice\Sistema\MovimientointernodineroController;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MovimientoInternoAperturaTest extends TestCase
{
    public function test_exige_apertura_vigente_de_la_agencia_para_liquidez_y_cierre(): void
    {
        config(['database.default' => 'movimiento_apertura_test', 'database.connections.movimiento_apertura_test' => [
            'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '',
        ]]);
        Schema::create('users', function (Blueprint $table) { $table->integer('id'); $table->boolean('es_master'); $table->integer('idtienda'); });
        Schema::create('tienda', function (Blueprint $table) { $table->integer('id'); $table->string('nombre'); $table->integer('idestado'); });
        Schema::create('permiso', function (Blueprint $table) { $table->integer('id'); $table->integer('rango'); $table->string('nombre'); });
        Schema::create('users_permiso', function (Blueprint $table) { $table->integer('idusers'); $table->integer('idtienda'); $table->integer('idpermiso'); $table->integer('idsession'); });
        Schema::create('movimientointernodinero', function (Blueprint $table) {
            $table->integer('idtienda'); $table->integer('idtipomovimientointerno'); $table->integer('idfuenteretiro');
            $table->integer('idestadoeliminado'); $table->dateTime('fecharegistro');
        });
        DB::table('users')->insert(['id' => 1, 'es_master' => true, 'idtienda' => 1]);
        DB::table('tienda')->insert(['id' => 1, 'nombre' => 'Agencia', 'idestado' => 1]);
        DB::table('permiso')->insert(['id' => 1, 'rango' => 1, 'nombre' => 'Gerente']);
        DB::table('users_permiso')->insert(['idusers' => 1, 'idtienda' => 1, 'idpermiso' => 1, 'idsession' => 2]);
        $this->actingAs(User::find(1));
        $controller = new MovimientointernodineroController;
        $cierre = ['view' => 'registrar_retiro3', 'idfuenteretiro_retiro3' => 8, 'monto_retiro3' => 10, 'descripcion_retiro3' => 'Cierre'];
        foreach (['registrar_retiro3', 'registrar_retiro3_insert'] as $view) {
            $data = $controller->store(Request::create('/', 'POST', array_merge($cierre, ['view' => $view])), 1)->getData(true);
            $this->assertSame('No puede cerrar caja porque no hay apertura de caja.', $data['mensaje']);
        }
        $liquidez = $controller->store(Request::create('/', 'POST', ['view' => 'registrar_retiro1_insert']), 1)->getData(true);
        $this->assertSame('Falta aperturar caja.', $liquidez['mensaje']);
        DB::table('movimientointernodinero')->insert(['idtienda' => 1, 'idtipomovimientointerno' => 5, 'idfuenteretiro' => 6, 'idestadoeliminado' => 1, 'fecharegistro' => now()]);
        $this->assertSame('CORRECTO', $controller->store(Request::create('/', 'POST', $cierre), 1)->getData(true)['resultado']);
    }
}
