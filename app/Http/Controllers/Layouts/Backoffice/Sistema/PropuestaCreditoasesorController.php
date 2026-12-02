<?php

namespace App\Http\Controllers\Layouts\Backoffice\Sistema;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use DB;
use Auth;
use Carbon\Carbon;
use PDF;

class PropuestaCreditoasesorController extends Controller
{
    public function __construct()
    {
        //
    }
    public function index(Request $request,$idtienda)
    {
        \App\Services\VencimientoOperacionesDiarias::aplicar();
      
        $tienda = DB::table('tienda')->whereId($idtienda)->first();
        $agencias = DB::table('tienda')->get();
        if($request->input('view') == 'tabla'){
            return view(sistema_view().'/propuestacreditoasesor/tabla',[
              'tienda' => $tienda,
                'agencias' => $agencias,
            ]);
        }
            
    }
  
    public function create(Request $request,$idtienda)
    {
        //
    }
  
    public function store(Request $request, $idtienda)
    {
        //
    }

    public function show(Request $request, $idtienda, $id)
    {
        //
    }

    public function edit(Request $request, $idtienda, $id)
    {
        //
      
    }

    public function update(Request $request, $idtienda, $id)
    {
        //
    }


    public function destroy(Request $request, $idtienda, $id)
    {
        //
    }
}
