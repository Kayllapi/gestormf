<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Layouts\Backoffice\Sistema\BackupController;
use App\Http\Controllers\Layouts\Backoffice\Sistema\CobranzacuotaController;
use App\Http\Controllers\Layouts\Backoffice\Sistema\DesembolsoController;

Route::resource('/', 'Layouts\InicioController');
//Route::get('/login', 'Layouts\Buscador\Tienda\LoginController@index');
Route::resource('/inicio', 'Layouts\InicioController');

// Ruta para mostrar el voucher al público 
Route::get('/voucher', [CobranzacuotaController::class, 'voucher_publico'])
     ->name('voucher.publico');
Route::get('/documento', [DesembolsoController::class, 'documento_publico'])
     ->name('documento.publico');

Auth::routes(); //Auth::routes(['verify' => true]);

Route::group(['middleware' => ['auth','verified']], function () {

    Route::get('/descargar-bd', [BackupController::class, 'descargar'])->name('bd.descargar');

    $modulos = Cache::remember('modulo', 1, function() {
        return DB::table('modulo')
            ->where('modulo.vista','<>','')
            ->where('modulo.vista','<>','SOLO-ACCESO')
            ->where('modulo.controlador','<>','')
            ->where('modulo.idestado',1)
            ->get();
    });

    //BACKOFFICE
    Route::resource('/backoffice/inicio', 'Layouts\Backoffice\InicioController');
    Route::resource('/backoffice/perfil', 'Layouts\Backoffice\PerfilController');
    Route::resource('/backoffice/modulo', 'Layouts\Backoffice\ModuloController');
    Route::resource('/backoffice/permiso', 'Layouts\Backoffice\PermisoController');
  
        Route::resource('/backoffice/{idtienda}/inicio', 'Layouts\Backoffice\Sistema\MasterController');
        foreach($modulos as $value) {
            // Route::resource usa el ultimo segmento de la vista como nombre del parametro
            // ({ese_nombre}) en las rutas show/edit/update/destroy. Symfony no permite nombres
            // de parametro de mas de 32 caracteres, asi que para vistas largas se usa "id" en
            // su lugar (no afecta a los controladores: el binding de parametros es posicional,
            // no por nombre, por eso todos siguen recibiendo $id igual).
            $segmentos = explode('/', $value->vista);
            $baseResource = end($segmentos);
            $options = [];
            if (strlen($baseResource) > 32) {
                $options['parameters'] = [$baseResource => 'id'];
            }
            Route::resource($value->vista, $value->controlador, $options);
        }
});
