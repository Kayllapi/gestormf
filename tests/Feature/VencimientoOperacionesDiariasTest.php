<?php

namespace Tests\Feature;

use App\Services\VencimientoOperacionesDiarias;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class VencimientoOperacionesDiariasTest extends TestCase
{
    public function test_limpia_operaciones_vencidas_de_todas_las_agencias_sin_alterar_las_vigentes(): void
    {
        config(['database.default' => 'vencimientos_test', 'database.connections.vencimientos_test' => [
            'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '',
        ]]);
        Schema::create('credito', function (Blueprint $table) {
            $table->integer('id')->primary();
            $table->integer('idtienda');
            $table->string('estado');
            $table->timestamp('fecha_proceso');
            $table->string('aprobacion_tipo_validacion');
            $table->integer('aprobacion_nivel_validacion');
        });
        Schema::create('credito_aprobacion', fn (Blueprint $table) => $table->integer('idcredito'));
        Schema::create('credito_formapago', fn (Blueprint $table) => $table->integer('idcredito'));
        Schema::create('credito_descuentocuota', function (Blueprint $table) {
            $table->integer('id')->primary();
            $table->integer('idestadocredito_descuentocuota');
            $table->timestamp('fecharegistro');
        });
        foreach ([[1, 1, 'PROCESO', '2026-11-30 11:00:00'], [2, 2, 'APROBADO', '2026-11-30 12:00:00'], [3, 1, 'APROBADO', '2026-12-01 00:00:00'], [4, 1, 'DESEMBOLSADO', '2026-11-30 12:00:00']] as [$id, $tienda, $estado, $fecha]) {
            DB::table('credito')->insert(['id' => $id, 'idtienda' => $tienda, 'estado' => $estado, 'fecha_proceso' => $fecha, 'aprobacion_tipo_validacion' => 'COMITE', 'aprobacion_nivel_validacion' => 2]);
            DB::table('credito_aprobacion')->insert(['idcredito' => $id]);
            DB::table('credito_formapago')->insert(['idcredito' => $id]);
        }
        DB::table('credito_descuentocuota')->insert([
            ['id' => 1, 'idestadocredito_descuentocuota' => 1, 'fecharegistro' => '2026-11-30 23:59:59'],
            ['id' => 2, 'idestadocredito_descuentocuota' => 1, 'fecharegistro' => '2026-12-01 00:00:00'],
            ['id' => 3, 'idestadocredito_descuentocuota' => 2, 'fecharegistro' => '2026-11-30 10:00:00'],
        ]);
        Carbon::setTestNow(Carbon::parse('2026-12-01 10:00:00', 'America/Lima'));
        try {
            VencimientoOperacionesDiarias::aplicar();
            VencimientoOperacionesDiarias::aplicar();
            foreach ([1, 2] as $id) {
                $this->assertDatabaseHas('credito', ['id' => $id, 'estado' => 'PENDIENTE', 'aprobacion_tipo_validacion' => '', 'aprobacion_nivel_validacion' => 0]);
                $this->assertDatabaseMissing('credito_aprobacion', ['idcredito' => $id]);
                $this->assertDatabaseMissing('credito_formapago', ['idcredito' => $id]);
            }
            $this->assertDatabaseHas('credito', ['id' => 3, 'estado' => 'APROBADO']);
            $this->assertDatabaseHas('credito', ['id' => 4, 'estado' => 'DESEMBOLSADO']);
            $this->assertDatabaseHas('credito_aprobacion', ['idcredito' => 3]);
            $this->assertDatabaseHas('credito_formapago', ['idcredito' => 4]);
            $this->assertDatabaseMissing('credito_descuentocuota', ['id' => 1]);
            $this->assertDatabaseHas('credito_descuentocuota', ['id' => 2]);
            $this->assertDatabaseHas('credito_descuentocuota', ['id' => 3]);
        } finally {
            Carbon::setTestNow();
        }
    }
}