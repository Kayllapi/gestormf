<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>H. RESUMEN</title>
    <style>
      *{
        font-family:helvetica;
        font-size:12px;
      }
      @page {
          margin: 0cm 0cm;
      }

      /** Defina ahora los márgenes reales de cada página en el PDF **/
      body {
          margin-top: 1.2cm;
          margin-left: 0.7cm;
          margin-right: 0.7cm;
          margin-bottom: 2cm;
      }
      header {
          position: fixed;
          top: 0cm;
          left: 0.7cm;
          right: 0.7cm;
          height: 0.6cm;
          color: #0f0f0f;
          text-align: center;
          line-height: 0.6cm;
          font-size:15px !important;
          font-weight: bold;
          margin:5px;
          text-align:right;
          padding:5px;
      }
      footer {
          position: fixed; 
          bottom: 0cm; 
          left: 0.7cm; 
          right: 0.7cm;
          height: 1cm;
          color: #000;
          text-align: center;
          line-height: 0.4cm;
          font-size:12px;
      }
      footer > .page:after { content: counter(page, decimal-leading-zero); }

      .saltopagina{
        display:block;
        page-break-before:always;
      }
      /** Definir las reglas para titulo principal **/
      .badge{
        background-color: #fff;
        text-align: left;
        font-size: 12px;
        color:#000;
        padding:3px;
        display:block;
        border-radius:5px;
        margin-bottom:2px;
        border: 1px solid #000;
      }
      /** Definir las reglas para subtitulo **/
      .subtitle{
        background-color: #fff; 
        color: #000;
        font-size:11px;
        border-width:0px;
      }
      .row {
        position:relative;
        padding: 2px;
      }
      .col {
        display: inline-block;
        padding: 2px;
        vertical-align: top;
      }
      .border-td{
        border:solid 1px #000;    
      }
      
      .table, .table th, .table td {
        border: 1px solid #000;
        border-collapse: collapse;
      }
      
      .table > thead > tr > th{
        background-color: #fff !important;color: #000 !important;text-align: center;
      }
      .table > tbody > tr > td{
        background-color: #fff !important;
      }
      .subtable{
        padding-left:10px;
      }
      .datafooter {
        position: absolute;
        bottom: 10px;
        text-align: right;
        right: 0.7cm;
      }
      .linea {
          width: 100%;
          border-top: 1px solid #000;
      }
     </style>
</head>
<body>
  <header>
    <div style="float:left;font-size:15px;">{{ $tienda->nombre }} | {{$tienda->nombreagencia}}</div> {{ Auth::user()->codigo ?? '' }} | {{ date('d/m/Y h:iA') }}
  </header>
  <main>
    <div class="container">
      <h4 align="center">HOJA DE RESUMEN DE PRÉSTAMO</h4>
      <table style="width:100%; border: 1px solid #000;">
        <tr>
          <td><b>Cuenta:</b> C{{ str_pad($credito->cuenta, 8, "0", STR_PAD_LEFT) }}</td>
          <td><b>Monto de préstamo S/.:</b> {{ formato_numero_visible($credito->monto_solicitado) }}</td>
        </tr>
        <tr>
          <td><b>Producto:</b> {{ $credito->nombreproductocredito }}</td>
          <td><b>Número de cuotas:</b> {{ $credito->cuotas }}</td>
        </tr>
        <tr>
          <td><b>Cliente:</b> {{ $credito->nombreclientecredito }}</td>
          <td><b>Interes Compensatorio de Periodo a Pagar S/.:</b> {{ formato_numero_visible($credito->interes_total) }}</td>
        </tr>
        <tr>
          <td><b>RUC/DNI/CE:</b> {{ $credito->docuementocliente }}</td>
          <td><b>Cargo x Custodia de Garantía S/.:</b> {{ formato_numero_visible($credito->total_cargo) }}</td>
        </tr>
        <tr>
          <td><b>Tipo de Cliente:</b> {{ $credito->tipo_operacion_credito_nombre }}</td>
          <td><b>Ss. Recaudo S/.:</b> {{ formato_numero_visible($credito->total_comision) }}</td>
        </tr>
        <tr>
          <td><b>Frecuencia de pago:</b> {{ $credito->forma_pago_credito_nombre }}</td>
          <td><b>Total a Pagar S/.:</b> {{ formato_numero_visible($credito->total_pagar) }}</td>
        </tr>
        <tr>
          <td><b>Destino de Crédito:</b> {{ $credito->tipo_destino_credito_nombre }}</td>
          <td><b>Lugar de Recaudo:</b> Domicilio / Negocio</td>
        </tr>
        <tr>
          <td><b>Modalidad de Crédito:</b> {{ $credito->modalidad_credito_nombre }}</td>
          @php
            $esCompuesto = $credito->modalidad_calculo == 'Interes Compuesto';
            $tem_label   = $esCompuesto ? 'Tasa de Interes Compensatorio Efectivo Mensual (TEM)' : 'Tasa de Interes Compensatorio Nominal Mensual (TNM)';
            $tcem_label  = $esCompuesto ? '(TCEM)' : '(TCNM)';
          @endphp
          <td>
            @if (configuracion($tienda->id,'activar_tem')['valor'] == '1')
              @if($credito->cuotas==1)
                <b>{{ $tem_label }}:</b> {{ $credito->tasa_tip }} %
              @else
                <b>{{ $tem_label }}:</b> {{ $credito->tasa_tem }} %
              @endif
            @endif
          </td>
        </tr>
          <td></td>
          <td>
            @if (configuracion($tienda->id,'activar_tcem')['valor'] == '1')
              <b>{{ $tcem_label }}:</b> {{ $credito->tasa_tcem }} %
            @endif
          </td>
        </tr>
      </table>
      <table style="width:100%; border: 1px solid #000;border-top:0px solid #000;">
        <tr>
          <td style="text-align: right">
            <span style="float: left"><b>Fecha de Desembolso:</b> {{ date_format(date_create($credito->fecha_desembolso),'d/m/Y h:i:s A') }}</span>
            <span><b>Días de gracia:</b> {{ $credito->dia_gracia }}</span>
          </td>
          <td style="text-align: right"><b>Fecha de Cancelación:</b> {{ date_format(date_create($credito->fecha_ultimopago),'d/m/Y') }}</td>
        </tr>
      </table>
      
      <table style="width:100%;">
        <tr>
          <td colspan="2">
              <b>Garantia del Cliente</b>
          </td>
          <td width="115px">
              <b>Cobertura Real (S/.)</b>
          </td>
        </tr>
        @if(count($garantias)>0)
        <?php $i=1;  ?>
            @foreach($garantias as $value)
        <tr>
          <td width="5px">{{$i}}.-</td>
          <td>{{ $value->garantias_codigo }} <b>{{ $value->garantias_noprendarias_tipo_garantia_noprendaria  }}:</b> {{ $value->descripcion }} 
          </td>
          <td>
              {{ formato_numero_visible($value->valor_realizacion) }}
          </td>
        </tr>
        <?php $i++ ?>
            @endforeach
        @else
        <tr>
          <td colspan="2">Cliente No tiene ninguna garantia.</td>
        </tr>
        @endif
      </table>
      @if($credito->nombreavalcredito!='')
      <br>
      <table style="width:100%; border: 1px solid #000;">
        <tr>
          <td colspan="2"><b>Aval:</b> {{ $credito->nombreavalcredito }}</td>
        </tr>
      </table>
      @endif
      
      <table style="width:100%;">
        <tr>
          <td colspan="2">
              <b>Garantia del Aval</b>
          </td>
          <td width="115px">
              <b>Cobertura Real (S/.)</b>
          </td>
        </tr>
        @if(count($garantiasaval)>0)
        <?php $i=1 ?>
            @foreach($garantiasaval as $value)
        <tr>
          <td width="5px">{{$i}}.-</td>
          <td>{{ $value->garantias_codigo }} <b>{{ $value->garantias_noprendarias_tipo_garantia_noprendaria  }}:</b> {{ $value->descripcion }} 
          <td>
              {{ formato_numero_visible($value->valor_realizacion) }}
          </td>
        </tr>
        <?php $i++ ?>
            @endforeach
        @else
        <tr>
          <td colspan="2">No tiene Aval/Garante/Fiador.</td>
        </tr>
        @endif
      </table>
      <br>
      <table style="width:100%; border: 1px solid #000;">
        <tr>
          <td colspan="4"><b>TOLERANCIA POR INCUMPLIMIENTO DE PAGO DE CUOTA:</b> {{ $credito->config_dias_tolerancia_garantia }} días </td>
        </tr>
        @if($credito->idforma_credito==1)
          <tr>
            <td colspan="4" style="border-top: 1px solid #000;">
              <b>>> Por custodia adicional de garantía prendaria al vencimiento del plazo, penalidad x dia (hasta {{ $credito->config_dias_maximo_penalidad }} días):</b>
            </td>
          </tr>
          <tr>
          @foreach($tipo_garantia1 as $value)
            <td><b>{{ $value->nombre }}:</b> S/. {{ $value->penalidad }}</td>
          @endforeach
          </tr>
          <tr>
          @foreach($tipo_garantia2 as $value)
            <td><b>{{ $value->nombre }}:</b> S/. {{ $value->penalidad }}</td>
          @endforeach
          </tr>
          <tr>
            <td colspan="4">
              <b>>> Alternativamente adicionará lo equivalente el cargo por custodia de garantía al vencimiento del plazo (hasta {{ $credito->config_dias_maximo_penalidad }} días)</b>
            </td>
          </tr>
        @endif
    <?php
    /*$penalidad = 0;
    if($credito->idforma_credito==1){
        if($credito->modalidad_calculo=='Interes Simple'){
            $penalidad =  $credito->config_penalidad_couta_simple;
        }
        elseif($credito->modalidad_calculo=='Interes Compuesto'){
            $penalidad =  $credito->config_penalidad_couta_compuesto;
        }
    }else{
        if($credito->modalidad_calculo=='Interes Simple'){
            $penalidad =  $credito->config_penalidad_couta_simple_noprendaria;
        }
        elseif($credito->modalidad_calculo=='Interes Compuesto'){
            $penalidad =  $credito->config_penalidad_couta_compuesto_noprendaria;
        }
    }*/
      
    ?>
        <!--tr>
          <td colspan="3"  style="border-top: 1px solid #000;">
            Por Incumplimiento de las cuotas: % de la cuota<br>
          </td>
        </tr-->
        <tr>
          <td colspan="4"  style="border-top: 1px solid #000;">
            <b>Tasa Nominal de Mora Mensual:</b> {{ $credito->config_tasa_moratoria }}%
          </td>
        </tr>
      </table>
        <br>
      @if($credito->idforma_credito==1)
     <b>GESTIÓN DE DEPÓSITARIOS</b>
      <table style="width:100%; border: 1px solid #000;">
        <tr>
          <td colspan="2"><b>Depósitario (Custodia de Garantía):</b> {{ $credito->constituciongarantia_nombre }} </td>
        </tr>
        <tr>
          <td colspan="2"><b>Depósitario:</b> {{ $credito->custodiagarantia_nombre }} - {{ formato_numero_visible($credito->custodiagarantia_comision) }} % Mes
          </td>
        </tr>
        <tr>
          <td>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
            &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
            &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
            &nbsp;&nbsp;&nbsp;&nbsp;<b>Nombre/Rason S.:</b> {{ $credito->gd_nombre }}</td>
          <td>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
            &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
            &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
            &nbsp;&nbsp;&nbsp;&nbsp;<b>RUC/DNI/CE:</b> {{ $credito->gd_doeruc }}</td>
        </tr>
        <tr>
          <td>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
            &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
            &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
            &nbsp;&nbsp;&nbsp;&nbsp;<b>Dirección:</b> {{ $credito->gd_direccion }}</td>
          <td></td>
        </tr>
        <tr>
          <td>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
            &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
            &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
            &nbsp;&nbsp;&nbsp;&nbsp;<b>A. y N. R. Legal:</b> {{ $credito->gd_representante_nombre }}</td>
          <td><b>Reprentante Legal (DNI) :</b> {{ $credito->gd_representante_doeruc }}</td>
        </tr>
      </table>
        <br>
      <b>PÓLIZA DE SEGUROS</b>
      <table class="table" style="width:100%; border: 1px solid #000;">
        <tr>
          <td><b>N° de Póliza</b></td>
          <td><b>Aseguradora:</b></td>
          <td><b>Prima (Precio S/.):</b></td>
          <td><b>Beneficiario (Derecho a la Indemnización):</b></td>
          <td><b>Asegurado (Objeto de Seguro):</b></td>
          <td><b>Tomador (El que suscribe):</b></td>
          <td><b>Vigencia Desde:</b></td>
          <td><b>Vigencia Hasta:</b></td>
        </tr>
        <?php $credito_polizaseguro = DB::table('credito_polizaseguro_prestamo')->where('id_credito',$credito->id)->get(); ?>
        @foreach($credito_polizaseguro as $value)
        <tr>
          <td> {{ $value->numero_poliza }}</td>
          <td> {{ $value->aseguradora }}</td>
          <td style="text-align:right;"> {{ $value->prima_recio }}</td>
          <td> {{ $value->beneficiario }}</td>
          <td> {{ $value->asegurado }}</td>
          <td> {{ $value->tomador }}</td>
          <td> {{ $value->vigencia_desde }}</td>
          <td> {{ $value->vigencia_hasta }}</td>
        </tr>
        @endforeach
      </table>
        <br>
      <b>REPRESENTANTE COMÚN</b>
      <table class="table" style="width:100%; border: 1px solid #000;">
        <tr>
          <td><b>Nombres y Apellidos</b></td>
          <td><b>RUC/DNI</b></td>
          <td><b>Dirección</b></td>
          <td><b>Distrito - Provincia - Departamento</b></td>
        </tr>
        <?php $credito_representantecomun = DB::table('credito_representantecomun_prestamo')->where('id_credito',$credito->id)->get(); ?>
        @foreach($credito_representantecomun as $value)
        <tr>
          <td> {{ $value->nombre }}</td>
          <td> {{ $value->doi }}</td>
          <td> {{ $value->direccion }}</td>}
          <td> {{ $value->ubigeo_nombre }}</td>
        </tr>
        @endforeach
      </table>
      @endif
          <?php
          $ubi = explode('-',$usuario->db_idubigeo);
          $departamento = '';
          $provincia = '';
          $distrito = '';
          if(count($ubi)>1){
              $departamento = $ubi[2];
              $provincia = $ubi[1];
              $distrito = $ubi[0];
          }
      
      
          $departamentoaval = '';
          $provinciaaval = '';
          $distritoaval = '';
      
          if($aval!=''){
          $ubiaval = explode('-',$aval->db_idubigeo);
          if(count($ubiaval)>1){
              $departamentoaval = $ubiaval[2];
              $provinciaaval = $ubiaval[1];
              $distritoaval = $ubiaval[0];
          }
          }
          ?>
      
<br>
<br> 
<br>
<br>
          <div style="width:175px;margin-top: 15px;float:left;margin-right:5px;">
            <div class="linea"></div>
            <span style="padding-top:10px;"><b>{{ $usuario->nombrecompleto }}</b></span>
            <br>
            <span><b>RUC/DNI/CE: </b>{{ $usuario->identificacion }}</span>
            <br>
            <span><b>Domicilio: </b>{{ $usuario->direccion }}, {{ $distrito }} - {{ $provincia }} - {{ $departamento }}</span>
            <br>
            <span><b>EL/LOS PRESTATARIO(S)</b></span>
      </div>
      <div style="width:100px;margin-top: 10px;height:100px;float:left;margin-right:10px;border: 1px solid #000;">
      </div>
      @if($aval!='')
        <div style="width:175px;margin-top: 15px;float:left;margin-right:5px;">
              <div class="linea"></div>
              <span style="padding-top:10px;"><b><?php echo $aval!=''?$aval->nombrecompleto:'' ?></b></span>
              <br>
              <span><b>RUC/DNI/CE: </b><?php echo $aval!=''?$aval->identificacion:'' ?></span>
              <br>
              <span><b>Domicilio: </b> {{ $aval!=''?$aval->direccion:'' }}, {{ $distritoaval }} - {{ $provinciaaval }} - {{ $departamentoaval }}</span>
              <br>
              <span><b>EL/LOS PRESTATARIO(S)</b></span>
        </div>
        <div style="width:100px;margin-top: 10px;height:100px;float:left;margin-right:10px;border: 1px solid #000;">
        </div>
      @elseif($credito->participarconyugue_titular=='on')
        <div style="width:175px;margin-top: 15px;float:left;margin-right:5px;">
          <div class="linea"></div>
          <span style="padding-top:10px;"><b><?php echo $users_prestamo->nombrecompleto_pareja ?></b></span>
          <br>
          <span><b>RUC/DNI/CE: </b><?php echo $users_prestamo->dni_pareja ?></span>
          <br>
          <span><b>Domicilio: </b>{{ $usuario->direccion }}, {{ $distrito }} - {{ $provincia }} - {{ $departamento }}</span>
          <br>
          <span><b>EL/LOS PRESTATARIO(S)</b></span>
        </div>
        <div style="width:100px;margin-top: 10px;height:100px;float:left;margin-right:10px;border: 1px solid #000;">
        </div>
      @endif
      <div style="width:157px;margin-top: -50px;float:left;">
            @if($tienda->firma!='')
            <div style="text-align:center">
            <img src="{{ public_path('backoffice/tienda/'.$tienda->id.'/sistema/'.$tienda->firma) }}" width="100px" alt="firma"></div>
            @endif
            <div class="linea"></div>
            <span style="padding-top:10px;"><b>{{ $tienda->nombre }}</b></span>
            <br>
            <span>{{ $tienda->representante }}</span>
            <br>
            <span><b>Representante Legal</b></span>
            <br>
            <span><b>EL ACREEDOR</b></span>
      </div>
      
      
    </div>
  </main>
</body>
</html>