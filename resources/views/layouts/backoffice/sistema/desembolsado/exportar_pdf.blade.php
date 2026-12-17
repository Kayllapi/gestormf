<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CRÉDITOS DESEMBOLSADOS</title>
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
          margin-bottom: 0cm;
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
        border:solid 1px #888888;    
      }
      
      .table, .table th, .table td {
        border: 1px solid #888888;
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
     </style>
</head>
<body>
  <header>
    <div style="float:left;font-size:15px;">{{ $tienda->nombre }} | {{ $tienda->nombreagencia }}</div> {{ Auth::user()->codigo }} | {{ date('d/m/Y h:iA') }}
  </header>
  <footer>
    <p class="page">Página </p>
  </footer>
  <main>
    <div class="container">
      <h4 align="center">CRÉDITOS DESEMBOLSADOS</h4>
          <b>Agencia: <span style="font-weight: normal;">{{ $agencia ? $agencia->nombreagencia : 'TODAS LAS AGENCIAS' }}</span>
            &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
            &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;Ejecutivo: <span style="font-weight: normal;">{{ $ejecutivo }}</span>
            @if($fecha_inicio!='' && $fecha_fin!='')
              &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
              &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;De: <span style="font-weight: normal;">{{ sistema_fecha_pdf($fecha_inicio) }}</span> Al: <span style="font-weight: normal;">{{ sistema_fecha_pdf($fecha_fin) }}</span>
            @endif
          </b>
            
            <table style="width:100%;">
              <thead class="table-dark">
                <tr>
                  <td  style="border-top: 2px solid #000;border-bottom: 2px solid #000;text-align:center;font-weight: bold;">N°</td>
                  <td  style="border-top: 2px solid #000;border-bottom: 2px solid #000;text-align:center;font-weight: bold;">CLIENTE</td>
                  <td  style="border-top: 2px solid #000;border-bottom: 2px solid #000;text-align:center;font-weight: bold;">AVAL</td>
                  <td  style="border-top: 2px solid #000;border-bottom: 2px solid #000;text-align:center;font-weight: bold;width:10px">DESEMBOLSO</td>
                  <td  style="border-top: 2px solid #000;border-bottom: 2px solid #000;text-align:center;font-weight: bold;">CUOTAS</td>
                  <td  style="border-top: 2px solid #000;border-bottom: 2px solid #000;text-align:center;font-weight: bold;">F.C.</td>
                  <td  style="border-top: 2px solid #000;border-bottom: 2px solid #000;text-align:center;font-weight: bold;">F. PAGO</td>
                  <td  style="border-top: 2px solid #000;border-bottom: 2px solid #000;text-align:center;font-weight: bold;">F. DESEMBOLSO</td>
                  <td  style="border-top: 2px solid #000;border-bottom: 2px solid #000;text-align:center;font-weight: bold;">CAJERO</td>
                  <td  style="border-top: 2px solid #000;border-bottom: 2px solid #000;text-align:center;font-weight: bold;">OPERACIÓN EN</td>
                  <td  style="border-top: 2px solid #000;border-bottom: 2px solid #000;text-align:center;font-weight: bold;">MODA. CRÉDITO</td>
                  <td  style="border-top: 2px solid #000;border-bottom: 2px solid #000;text-align:center;font-weight: bold;">ASESOR</td>
                </tr>
              </thead>
              <tbody>
            
              <?php  
          $html = '';
          $total_desembolsado = 0;
          $total_refinanciado = 0;
          $total_neto = 0;
          foreach($creditos as $key => $value){
            
              $credito_formapago = DB::table('credito_formapago')->where('credito_formapago.idcredito',$value->id)->first();
              $operacionen = '';
              if($credito_formapago){
                  if($credito_formapago->idformapago==1){
                      $operacionen = 'CAJA';
                  }elseif($credito_formapago->idformapago==2){
                      $operacionen = 'BANCO';
                  }
              }

              $fechaFormateado = Carbon\Carbon::parse($value->fecha_desembolso)->format('d/m/Y h:i A');
              $formacredito = $value->idforma_credito == 1 ? 'CP' : ($value->idforma_credito == 2 ? 'CNP' : '');
            
              $html .= "<tr id='show_data_select' idcredito='{$value->id}'>
                            <td>".($key+1)."</td>
                            <td>{$value->nombrecliente}</td>
                            <td>{$value->nombreaval}</td>
                            <td style='text-align:right;'>{$value->monto_solicitado}</td>
                            <td style='text-align:right;'>{$value->cuotas}</td>
                            <td>{$formacredito}</td>
                            <td>{$value->frecuencianombre}</td>
                            <td>".e(sistema_fecha_pdf($fechaFormateado))."</td>
                            <td>{$value->codigocajero}</td>
                            <td>{$operacionen}</td>
                            <td>{$value->nombremodalidadcredito}</td>
                            <td>{$value->codigoasesor}</td>
                        </tr>";
              if($value->nombremodalidadcredito=='Regular'){
                  $total_neto += $value->monto_solicitado;
              }elseif($value->nombremodalidadcredito=='Refinanciado'){
                  $total_refinanciado += $value->monto_solicitado;
              }
              $total_desembolsado += $value->monto_solicitado;
          }
          if(count($creditos)==0){
              $html.= '<tr><td colspan="12" style="border-bottom: 2px solid #000;text-align: center;font-weight: bold;">No hay ningún dato!!</td></tr>';
          }
              $html .= '
                <tr>
                  <th style="border-top: 2px solid #000;border-bottom: 2px solid #000;text-align:center;" colspan="12">RESUMEN: &nbsp;&nbsp;&nbsp; TOTAL GENERAL (S/): '.number_format($total_desembolsado, 2, '.', ',').' &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
                  TOTAL REFINANCIADO (S/.): '.number_format($total_refinanciado, 2, '.', ',').' &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
                  TOTAL NETO (S/.): '.number_format($total_neto, 2, '.', ',').'</th>
                </tr>';
            echo $html;
              ?>
              
              </tbody>
            </table>  
                
    </div>
  </main>
</body>
</html>
