<?php

namespace App\Http\Controllers\Layouts\Backoffice\Sistema;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use DB;

class CvreporteconsolidadoopecajainstiController extends Controller
{
    public function index(Request $request,$idtienda)
    {
        $tienda = DB::table('tienda')->whereId($idtienda)->first();
      
        if($request->input('view') == 'tabla'){
            
            $agencias = DB::table('tienda')->get();
            return view(sistema_view().'/cvreporteconsolidadoopecajainsti/tabla',[
                'tienda' => $tienda,
                'agencias' => $agencias,
            ]);
        }
    }
}
