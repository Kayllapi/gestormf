<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>REPORTE CONSOLIDADO DE OPERACIONES INSTITUCIONAL</title>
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
          margin-bottom: 0.7cm;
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
    <div style="float:left;font-size:15px;">{{ $co_actual['tienda']->nombre }} | {{ $co_actual['agencia']->nombreagencia }}</div> {{ Auth::user()->codigo }} | {{ date('d/m/Y h:iA') }}
  </header>
  <footer>
    <p class="page">Página </p>
  </footer>
  <main>
    <div class="container">
      <h4 align="center">REPORTE CONSOLIDADO DE OPERACIONES INSTITUCIONAL</h4>
            <div ><b>AGENCIA: </b>{{ $co_actual['agencia']->nombreagencia }}  </div>
          @php
            $formatearImportePdf = function ($valor) {
              return number_format(round((float) $valor, 1), 2, '.', ',');
            };
          @endphp
          <table style="width:100%;">
            <tr>
              <th colspan="6" rowspan="2" style="border-bottom: 2px solid #000;border-top: 2px solid #000;">Saldos y Operaciones de Efectivo</th>
              <th colspan="2" rowspan="2" style="border-bottom: 2px solid #000;border-top: 2px solid #000; text-align: right;">Operac. Transitorio</th>
              <th style="border-bottom: 2px solid #000;border-top: 2px solid #000;width:60px;"></th>
              <th style="border-bottom: 2px solid #000;border-top: 2px solid #000;width:80px;">Corte</th>
              <th style="border-bottom: 2px solid #000;border-top: 2px solid #000;width:60px;"></th>
              <th style="border-bottom: 2px solid #000;border-top: 2px solid #000;width:80px;">Cierre Anterior</th>
            </tr>
            <tr>
              <th style="border-bottom: 2px solid #000;">Arqueo</th>
              <th style="border-bottom: 2px solid #000;">{{ sistema_fecha_pdf($co_actual['corte']) }}</th>
              <th style="border-bottom: 2px solid #000;">Arqueo</th>
              <th style="border-bottom: 2px solid #000;">{{$co_anterior?date("d/m/Y",strtotime(date($co_anterior->corte))):'---'}}</th>
            </tr>
            <tr>
              <td style="text-align:left;width:80px;"><b>Saldos</b></td>
              <td style="width:80px;"></td>
              <td colspan="4" style="border-bottom: 2px solid #000;text-align:left;">Capital Asignada</td>
              <td colspan="2" style="border-bottom: 2px solid #000;"></td>
              <td style="border-bottom: 2px solid #000;"></td>
              <td style="border-bottom: 2px solid #000;text-align:right;"><b>{{ $formatearImportePdf($co_actual['saldos_capitalasignada']) }}</b></td>
              <td style="border-bottom: 2px solid #000;"></td>
              <td style="border-bottom: 2px solid #000;text-align:right;"><b>{{ $formatearImportePdf($co_anterior?$co_anterior->saldos_capitalasignada:'0.00') }}</b></td>
            </tr>
            <tr>
              <td></td>
              <td></td>
              <td colspan="4" style="text-align:left;">Cuenta Banco</td>
              <td colspan="2"></td>
              <td></td>
              <td style="border-bottom: 1px solid #000;text-align:right;"><b>{{ $formatearImportePdf($co_actual['saldos_cuentabanco']) }}</b></td>
              <td></td>
              <td style="border-bottom: 1px solid #000;text-align:right;"><b>{{ $formatearImportePdf($co_anterior?$co_anterior->saldos_cuentabanco:'0.00') }}</b></td>
            </tr>
            @php
              $saldosAnteriores = [];
              foreach ($co_anterior->saldos_cuentabanco_bancos ?? [] as $bancoAnterior) {
                $saldosAnteriores[$bancoAnterior['banco_nombre'].'-'.$bancoAnterior['banco_cuenta']] = $bancoAnterior['banco'];
              }
            @endphp
            @foreach($co_actual['saldos_cuentabanco_bancos'] as $value)
            <tr>
              <td></td>
              <td></td>
              <td style="width:50px;"></td>
              <td colspan="4" style="text-align:left;">{{ $value['banco_nombre'] }}: {{ $value['banco_cuenta'] }}</td>
              <td></td>
              <td></td>
              <td style="text-align:right;">{{ $value['banco'] }}</td>
              <td></td>
              <td style="text-align:right;">{{ $formatearImportePdf($saldosAnteriores[$value['banco_nombre'].'-'.$value['banco_cuenta']] ?? '0.00') }}</td>
            </tr>
            @endforeach
            <tr>
              <td></td>
              <td></td>
              <td colspan="4" style="text-align:left;">Reserva CF</td>
              <td colspan="2"></td>
              <td></td>
              <td style="border-bottom: 1px solid #000;text-align:right;"><b>{{ $formatearImportePdf($co_actual['saldos_reserva']) }}</b></td>
              <td></td>
              <td style="border-bottom: 1px solid #000;text-align:right;"><b>{{ $formatearImportePdf($co_anterior?$co_anterior->saldos_reserva:'0.00') }}</b></td>
            </tr>
            <tr>
              <td></td>
              <td></td>
              <td colspan="4" style="text-align:left;">Caja</td>
              <td colspan="2"></td>
              <td style="text-align:right;"><b>{{$co_actual['arqueo_caja']}}</b></td>
              <td style="border-bottom: 1px solid #000;text-align:right;"><b>{{ $formatearImportePdf($co_actual['saldos_caja']) }}</b></td>
              <td style="border-bottom: 2px solid #000;text-align:right;"><b>{{ $formatearImportePdf($co_anterior?$co_anterior->arqueo_caja:'0.00') }}</b></td>
              <td style="border-bottom: 2px solid #000;text-align:right;"><b>{{ $formatearImportePdf($co_anterior?$co_anterior->saldos_caja:'0.00') }}</b></td>
            </tr>
            <tr>
              <td></td>
              <td></td>
              <td colspan="4" style="border-bottom: 2px solid #000;"></td>
              <td colspan="2" style="border-bottom: 2px solid #000;"></td>
              <td style="border-bottom: 2px solid #000;"></td>
              <td style="border-bottom: 2px solid #000;"></td>
              <td style="border-bottom: 2px solid #000;"></td>
              <td style="border-bottom: 2px solid #000;"></td>
            </tr>
            <tr>
              <td></td>
              <td></td>
              <td colspan="4" style="text-align:left;">Créditos Vigentes</td>
              <td colspan="2"></td>
              <td></td>
              <td style="border-bottom: 1px solid #000;text-align:right;"><b>{{ $formatearImportePdf($co_actual['saldos_creditovigente']) }}</b></td>
              <td></td>
              <td style="border-bottom: 1px solid #000;text-align:right;"><b>{{ $formatearImportePdf($co_anterior?$co_anterior->saldos_creditovigente:'0.00') }}</b></td>
            </tr>
            <tr>
              <td></td>
              <td></td>
              <td></td>
              <td colspan="3" style="text-align:left;">CNP</td>
              <td colspan="2"></td>
              <td></td>
              <td style="text-align:right;">{{ $formatearImportePdf($co_actual['saldos_creditovigente_cnp']) }}</td>
              <td></td>
              <td style="text-align:right;">{{ $formatearImportePdf($co_anterior?$co_anterior->saldos_creditovigente_cnp:'0.00') }}</td>
            </tr>
            <tr>
              <td></td>
              <td></td>
              <td></td>
              <td colspan="3" style="text-align:left;">CP</td>
              <td colspan="2"></td>
              <td></td>
              <td style="text-align:right;">{{ $formatearImportePdf($co_actual['saldos_creditovigente_cp']) }}</td>
              <td></td>
              <td style="text-align:right;">{{ $formatearImportePdf($co_anterior?$co_anterior->saldos_creditovigente_cp:'0.00') }}</td>
            </tr>
            <tr>
              <td></td>
              <td></td>
              <td colspan="4" style="text-align:left;">Interes de Créditos Vigentes por Cobrar</td>
              <td colspan="2"></td>
              <td></td>
              <td style="border-bottom: 1px solid #000;text-align:right;"><b>{{ $formatearImportePdf($co_actual['saldos_interescreditovigentexcobrar']) }}</b></td>
              <td></td>
              <td style="border-bottom: 1px solid #000;text-align:right;"><b>{{ $formatearImportePdf($co_anterior?$co_anterior->saldos_interescreditovigentexcobrar:'0.00') }}</b></td>
            </tr>
            <tr>
              <td></td>
              <td></td>
              <td></td>
              <td colspan="3" style="text-align:left;">CNP</td>
              <td colspan="2"></td>
              <td></td>
              <td style="text-align:right;">{{ $formatearImportePdf($co_actual['saldos_interescreditovigentexcobrar_cnp']) }}</td>
              <td></td>
              <td style="text-align:right;">{{ $formatearImportePdf($co_anterior?$co_anterior->saldos_interescreditovigentexcobrar_cnp:'0.00') }}</td>
            </tr>
            <tr>
              <td></td>
              <td></td>
              <td></td>
              <td colspan="3" style="text-align:left;">CP</td>
              <td colspan="2"></td>
              <td></td>
              <td style="text-align:right;">{{ $formatearImportePdf($co_actual['saldos_interescreditovigentexcobrar_cp']) }}</td>
              <td></td>
              <td style="text-align:right;">{{ $formatearImportePdf($co_anterior?$co_anterior->saldos_interescreditovigentexcobrar_cp:'0.00') }}</td>
            </tr>
            <tr>
              <td style="border-bottom: 2px solid #000;"></td>
              <td style="border-bottom: 2px solid #000;"></td>
              <td colspan="4" style="border-bottom: 2px solid #000;"></td>
              <td colspan="2" style="border-bottom: 2px solid #000;"></td>
              <td style="border-bottom: 2px solid #000;"></td>
              <td style="border-bottom: 2px solid #000;"></td>
              <td style="border-bottom: 2px solid #000;"></td>
              <td style="border-bottom: 2px solid #000;"></td>
            </tr>
            <tr>
              <td></td>
              <td></td>
              <td colspan="4" style="text-align:left;">Ahorros</td>
              <td colspan="2"></td>
              <td></td>
              <td style="text-align:right;"><b>{{ $formatearImportePdf($co_actual['saldos_ahorros']) }}</b></td>
              <td></td>
              <td style="text-align:right;"><b>{{ $formatearImportePdf($co_anterior?$co_anterior->saldos_ahorros:'0.00') }}</b></td>
            </tr>
            <tr>
              <td></td>
              <td></td>
              <td colspan="4" style="text-align:left;">Intereses generados x Pagar</td>
              <td colspan="2"></td>
              <td></td>
              <td style="text-align:right;"><b>{{ $formatearImportePdf($co_actual['saldos_interesgeneradosxpagar']) }}</b></td>
              <td></td>
              <td style="text-align:right;"><b>{{ $formatearImportePdf($co_anterior?$co_anterior->saldos_interesgeneradosxpagar:'0.00') }}</b></td>
            </tr>
            <tr>
              <td></td>
              <td></td>
              <td></td>
              <td colspan="3" style="text-align:left;">Ahorro PF</td>
              <td colspan="2"></td>
              <td></td>
              <td style="text-align:right;">{{ $formatearImportePdf($co_actual['saldos_interesgeneradosxpagar_ahorropf']) }}</td>
              <td></td>
              <td style="text-align:right;">{{ $formatearImportePdf($co_anterior?$co_anterior->saldos_interesgeneradosxpagar_ahorropf:'0.00') }}</td>
            </tr>
            <tr>
              <td></td>
              <td></td>
              <td></td>
              <td colspan="3" style="text-align:left;">Interés de Cuentas de ahorro PF programadas x Pagar</td>
              <td colspan="2"></td>
              <td></td>
              <td style="text-align:right;">{{ $formatearImportePdf($co_actual['saldos_interesgeneradosxpagar_interescuentaahorropdfprogramadas']) }}</td>
              <td></td>
              <td style="text-align:right;">{{ $formatearImportePdf($co_anterior?$co_anterior->saldos_interesgeneradosxpagar_interescuentaahorropdfprogramadas:'0.00') }}</td>
            </tr>
            <tr>
              <td></td>
              <td></td>
              <td></td>
              <td colspan="3" style="text-align:left;">Ahorro Corriente</td>
              <td colspan="2"></td>
              <td></td>
              <td style="text-align:right;">{{ $formatearImportePdf($co_actual['saldos_interesgeneradosxpagar_ahorrocorriente']) }}</td>
              <td></td>
              <td style="text-align:right;">{{ $formatearImportePdf($co_anterior?$co_anterior->saldos_interesgeneradosxpagar_ahorrocorriente:'0.00') }}</td>
            </tr>
            <tr>
              <td></td>
              <td></td>
              <td></td>
              <td colspan="3" style="text-align:left;">Interés de Cnta de Ahorro C. Generadas x pagar</td>
              <td colspan="2"></td>
              <td></td>
              <td style="text-align:right;">{{ $formatearImportePdf($co_actual['saldos_interesgeneradosxpagar_interescuentaahorrocgeneradas']) }}</td>
              <td></td>
              <td style="text-align:right;">{{ $formatearImportePdf($co_anterior?$co_anterior->saldos_interesgeneradosxpagar_interescuentaahorrocgeneradas:'0.00') }}</td>
            </tr>
            <tr>
              <td style="border-bottom: 2px solid #000;"></td>
              <td style="border-bottom: 2px solid #000;"></td>
              <td colspan="4" style="border-bottom: 2px solid #000;"></td>
              <td colspan="2" style="border-bottom: 2px solid #000;"></td>
              <td style="border-bottom: 2px solid #000;"></td>
              <td style="border-bottom: 2px solid #000;"></td>
              <td style="border-bottom: 2px solid #000;"></td>
              <td style="border-bottom: 2px solid #000;"></td>
            </tr>
            <tr>
              <td style="border-bottom: 2px solid #000;"></td>
              <td style="border-bottom: 2px solid #000;"></td>
              <td colspan="4" style="border-bottom: 2px solid #000;"></td>
              <td colspan="2" style="border-bottom: 2px solid #000;"></td>
              <td style="border-bottom: 2px solid #000;"></td>
              <td style="border-bottom: 2px solid #000;"></td>
              <td style="border-bottom: 2px solid #000;"></td>
              <td style="border-bottom: 2px solid #000;"></td>
            </tr>
            <tr>
              <td rowspan="2" style="text-align:left;"><b>Ingreso y Egreso por 
                <span style="border-bottom: 1px solid #000;">Caja</span></b></td>
              <td style="text-align:left;"><b>Ingreso</b></td>
              <td colspan="4" style="text-align:left;">Oper. Crediticias</td>
              <td></td>
              <td style="text-align:right;">{{$co_actual['ingresoyegresocaja_ingreso_crediticio_transitorio']}}</td>
              <td></td>
              <td style="text-align:right;"><b>{{$co_actual['ingresoyegresocaja_ingreso_crediticio']}}</b></td>
              <td></td>
              <td style="text-align:right;"><b>{{ $formatearImportePdf($co_anterior?$co_anterior->ingresoyegresocaja_ingreso_crediticio:'0.00') }}</b></td>
            </tr>
            <tr>
              <td></td>
              <td></td>
              <td colspan="5" style="text-align:left;">CNP</td>
              <td></td>
              <td style="text-align:right;"><b>{{$co_actual['ingresoyegresocaja_ingreso_crediticio_cnp']}}</b></td>
              <td></td>
              <td style="text-align:right;"><b>{{ $formatearImportePdf($co_anterior?$co_anterior->ingresoyegresocaja_ingreso_crediticio_cnp:'0.00') }}</b></td>
            </tr>
            <tr>
              <td></td>
              <td></td>
              <td></td>
              <td style="width:50px;"></td>
              <td colspan="4">Capital</td>
              <td></td>
              <td style="text-align:right;">{{ $formatearImportePdf($co_actual['ingresoyegresocaja_ingreso_crediticio_cnp_capital']) }}</td>
              <td></td>
              <td style="text-align:right;">{{ $formatearImportePdf($co_anterior?$co_anterior->ingresoyegresocaja_ingreso_crediticio_cnp_capital:'0.00') }}</td>
            </tr>
            <tr>
              <td></td>
              <td></td>
              <td></td>
              <td></td>
              <td colspan="4">Interés</td>
              <td></td>
              <td style="text-align:right;">{{ $formatearImportePdf($co_actual['ingresoyegresocaja_ingreso_crediticio_cnp_interes']) }}</td>
              <td></td>
              <td style="text-align:right;">{{ $formatearImportePdf($co_anterior?$co_anterior->ingresoyegresocaja_ingreso_crediticio_cnp_interes:'0.00') }}</td>
            </tr>
            <tr>
              <td></td>
              <td></td>
              <td></td>
              <td></td>
              <td colspan="4">Carg. X Cust. G./Ot. , SS. Recau.</td>
              <td></td>
              <td style="text-align:right;">{{ $formatearImportePdf($co_actual['ingresoyegresocaja_ingreso_crediticio_cnp_desgravcargo']) }}</td>
              <td></td>
              <td style="text-align:right;">{{ $formatearImportePdf($co_anterior?$co_anterior->ingresoyegresocaja_ingreso_crediticio_cnp_desgravcargo:'0.00') }}</td>
            </tr>
            <tr>
              <td></td>
              <td></td>
              <td></td>
              <td></td>
              <td colspan="4">P. Cust., CxC, IC, IM.</td>
              <td></td>
              <td style="text-align:right;">{{$co_actual['ingresoyegresocaja_ingreso_crediticio_cnp_tenencxc']}}</td>
              <td></td>
              <td style="text-align:right;">{{ $formatearImportePdf($co_anterior?$co_anterior->ingresoyegresocaja_ingreso_crediticio_cnp_tenencxc:'0.00') }}</td>
            </tr>
            <tr>
              <td></td>
              <td></td>
              <td></td>
              <td colspan="5" style="text-align:left;">CP</td>
              <td></td>
              <td style="text-align:right;"><b>{{$co_actual['ingresoyegresocaja_ingreso_crediticio_cp']}}</b></td>
              <td></td>
              <td style="text-align:right;"><b>{{ $formatearImportePdf($co_anterior?$co_anterior->ingresoyegresocaja_ingreso_crediticio_cp:'0.00') }}</b></td>
            </tr>
            <tr>
              <td></td>
              <td></td>
              <td></td>
              <td style="width:50px;"></td>
              <td colspan="4">Capital</td>
              <td></td>
              <td style="text-align:right;">{{ $formatearImportePdf($co_actual['ingresoyegresocaja_ingreso_crediticio_cp_capital']) }}</td>
              <td></td>
              <td style="text-align:right;">{{ $formatearImportePdf($co_anterior?$co_anterior->ingresoyegresocaja_ingreso_crediticio_cp_capital:'0.00') }}</td>
            </tr>
            <tr>
              <td></td>
              <td></td>
              <td></td>
              <td></td>
              <td colspan="4">Interés</td>
              <td></td>
              <td style="text-align:right;">{{ $formatearImportePdf($co_actual['ingresoyegresocaja_ingreso_crediticio_cp_interes']) }}</td>
              <td></td>
              <td style="text-align:right;">{{ $formatearImportePdf($co_anterior?$co_anterior->ingresoyegresocaja_ingreso_crediticio_cp_interes:'0.00') }}</td>
            </tr>
            <tr>
              <td></td>
              <td></td>
              <td></td>
              <td></td>
              <td colspan="4">Carg. X Cust. G./Ot. , SS. Recau.</td>
              <td></td>
              <td style="text-align:right;">{{ $formatearImportePdf($co_actual['ingresoyegresocaja_ingreso_crediticio_cp_desgravcargo']) }}</td>
              <td></td>
              <td style="text-align:right;">{{ $formatearImportePdf($co_anterior?$co_anterior->ingresoyegresocaja_ingreso_crediticio_cp_desgravcargo:'0.00') }}</td>
            </tr>
            <tr>
              <td></td>
              <td></td>
              <td></td>
              <td></td>
              <td colspan="4">P. Cust., CxC, IC, IM.</td>
              <td></td>
              <td style="text-align:right;">{{$co_actual['ingresoyegresocaja_ingreso_crediticio_cp_tenencxc']}}</td>
              <td></td>
              <td style="text-align:right;">{{ $formatearImportePdf($co_anterior?$co_anterior->ingresoyegresocaja_ingreso_crediticio_cp_tenencxc:'0.00') }}</td>
            </tr>
            <tr>
              <td></td>
              <td></td>
              <td colspan="4" style="text-align:left;">Oper. Ahorro</td>
              <td colspan="2"></td>
              <td></td>
              <td style="text-align:right;"><b>{{ $formatearImportePdf($co_actual['ingresoyegresocaja_ingreso_ahorro']) }}</b></td>
              <td></td>
              <td style="text-align:right;"><b>{{ $formatearImportePdf($co_anterior?$co_anterior->ingresoyegresocaja_ingreso_ahorro:'0.00') }}</b></td>
            </tr>
            <tr>
              <td></td>
              <td></td>
              <td></td>
              <td colspan="3" style="text-align:left;">A. Plazo F.</td>
              <td colspan="2"></td>
              <td></td>
              <td style="text-align:right;">{{ $formatearImportePdf($co_actual['ingresoyegresocaja_ingreso_ahorro_plazofijo']) }}</td>
              <td></td>
              <td style="text-align:right;">{{ $formatearImportePdf($co_anterior?$co_anterior->ingresoyegresocaja_ingreso_ahorro_plazofijo:'0.00') }}</td>
            </tr>
            <tr>
              <td></td>
              <td></td>
              <td></td>
              <td colspan="3" style="text-align:left;">Ahorro C.</td>
              <td colspan="2"></td>
              <td></td>
              <td style="text-align:right;">{{ $formatearImportePdf($co_actual['ingresoyegresocaja_ingreso_ahorro_ahorroc']) }}</td>
              <td></td>
              <td style="text-align:right;">{{ $formatearImportePdf($co_anterior?$co_anterior->ingresoyegresocaja_ingreso_ahorro_ahorroc:'0.00') }}</td>
            </tr>
            <tr>
              <td></td>
              <td></td>
              <td colspan="4" style="text-align:left;">Incremento de Capital</td>
              <td colspan="2"></td>
              <td></td>
              <td style="text-align:right;"><b>{{ $formatearImportePdf($co_actual['ingresoyegresocaja_ingreso_incrementocapital']) }}</b></td>
              <td></td>
              <td style="text-align:right;"><b>{{ $formatearImportePdf($co_anterior?$co_anterior->ingresoyegresocaja_ingreso_incrementocapital:'0.00') }}</b></td>
            </tr>
            <tr>
              <td></td>
              <td></td>
              <td colspan="4" style="border-bottom: 2px solid #000;text-align:left;">Ingresos Extraordinarios</td>
              <td colspan="2" style="border-bottom: 2px solid #000;"></td>
              <td style="border-bottom: 2px solid #000;"></td>
              <td style="border-bottom: 2px solid #000;text-align:right;"><b>{{$co_actual['ingresoyegresocaja_ingreso_ingresosextraordinarios']}}</b></td>
              <td style="border-bottom: 2px solid #000;"></td>
              <td style="border-bottom: 2px solid #000;text-align:right;"><b>{{ $formatearImportePdf($co_anterior?$co_anterior->ingresoyegresocaja_ingreso_ingresosextraordinarios:'0.00') }}</b></td>
            </tr>
            <tr>
              <td></td>
              <td style="text-align:left;"><b>Egreso</b></td>
              <td colspan="4" style="text-align:left;">Oper. Crediticia</td>
              <td></td>
              <td style="text-align:right;">{{$co_actual['ingresoyegresocaja_ingreso_crediticio_transitorio']}}</td>
              <td></td>
              <td style="text-align:right;"><b>{{$co_actual['ingresoyegresocaja_egreso_crediticio']}}</b></td>
              <td></td>
              <td style="text-align:right;"><b>{{ $formatearImportePdf($co_anterior?$co_anterior->ingresoyegresocaja_egreso_crediticio:'0.00') }}</b></td>
            </tr>
            <tr>
              <td></td>
              <td></td>
              <td colspan="4" style="text-align:left;">Oper. Ahorro</td>
              <td colspan="2"></td>
              <td></td>
              <td style="text-align:right;"><b>{{ $formatearImportePdf($co_actual['ingresoyegresocaja_egreso_ahorro']) }}</b></td>
              <td></td>
              <td style="text-align:right;"><b>{{ $formatearImportePdf($co_anterior?$co_anterior->ingresoyegresocaja_egreso_ahorro:'0.00') }}</b></td>
            </tr>
            <tr>
              <td></td>
              <td></td>
              <td></td>
              <td colspan="3" style="text-align:left;">A. Plazo F.</td>
              <td colspan="2"></td>
              <td></td>
              <td style="text-align:right;">{{ $formatearImportePdf($co_actual['ingresoyegresocaja_egreso_ahorro_plazofijo']) }}</td>
              <td></td>
              <td style="text-align:right;">{{ $formatearImportePdf($co_anterior?$co_anterior->ingresoyegresocaja_egreso_ahorro_plazofijo:'0.00') }}</td>
            </tr>
            <tr>
              <td></td>
              <td></td>
              <td></td>
              <td colspan="3" style="text-align:left;">Int. PF</td>
              <td colspan="2"></td>
              <td></td>
              <td style="text-align:right;">{{ $formatearImportePdf($co_actual['ingresoyegresocaja_egreso_ahorro_intplazofijo']) }}</td>
              <td></td>
              <td style="text-align:right;">{{ $formatearImportePdf($co_anterior?$co_anterior->ingresoyegresocaja_egreso_ahorro_intplazofijo:'0.00') }}</td>
            </tr>
            <tr>
              <td></td>
              <td></td>
              <td></td>
              <td colspan="3" style="text-align:left;">Ahorro Cte.</td>
              <td colspan="2"></td>
              <td></td>
              <td style="text-align:right;">{{ $formatearImportePdf($co_actual['ingresoyegresocaja_egreso_ahorro_ahorrocte']) }}</td>
              <td></td>
              <td style="text-align:right;">{{ $formatearImportePdf($co_anterior?$co_anterior->ingresoyegresocaja_egreso_ahorro_ahorrocte:'0.00') }}</td>
            </tr>
            <tr>
              <td></td>
              <td></td>
              <td></td>
              <td colspan="3" style="text-align:left;">Int. A. Cte</td>
              <td colspan="2"></td>
              <td></td>
              <td style="text-align:right;">{{ $formatearImportePdf($co_actual['ingresoyegresocaja_egreso_ahorro_intcte']) }}</td>
              <td></td>
              <td style="text-align:right;">{{ $formatearImportePdf($co_anterior?$co_anterior->ingresoyegresocaja_egreso_ahorro_intcte:'0.00') }}</td>
            </tr>
            <tr>
              <td></td>
              <td></td>
              <td colspan="4" style="text-align:left;">Reducción de Capital</td>
              <td colspan="2"></td>
              <td></td>
              <td style="text-align:right;"><b>{{ $formatearImportePdf($co_actual['ingresoyegresocaja_egreso_reduccioncapital']) }}</b></td>
              <td></td>
              <td style="text-align:right;"><b>{{ $formatearImportePdf($co_anterior?$co_anterior->ingresoyegresocaja_egreso_reduccioncapital:'0.00') }}</b></td>
            </tr>
            <tr>
              <td style="border-bottom: 2px solid #000;"></td>
              <td style="border-bottom: 2px solid #000;"></td>
              <td colspan="4" style="border-bottom: 2px solid #000;text-align:left;">Gastos admistrativos y operativos</td>
              <td colspan="2" style="border-bottom: 2px solid #000;"></td>
              <td style="border-bottom: 2px solid #000;"></td>
              <td style="border-bottom: 2px solid #000;text-align:right;"><b>{{$co_actual['ingresoyegresocaja_egreso_gastosadministrativosyoperativos']}}</b></td>
              <td style="border-bottom: 2px solid #000;"></td>
              <td style="border-bottom: 2px solid #000;text-align:right;"><b>{{ $formatearImportePdf($co_anterior?$co_anterior->ingresoyegresocaja_egreso_gastosadministrativosyoperativos:'0.00') }}</b></td>
            </tr>
            <tr>
              <td rowspan="3" style="text-align:left;"><b>Ingreso y Egreso por Cuenta 
                <span style="border-bottom: 1px solid #000;">Banco</span></b></td>
              <td style="text-align:left;"><b>Ingreso</b></td>
              <td colspan="4" style="text-align:left;">Oper. Crediticia (CNP, CP)</td>
              <td></td>
              <td></td>
              <td></td>
              <td style="text-align:right;"><b>{{$co_actual['ingresoyegresobanco_ingreso_crediticio_cnpcp']}}</b></td>
              <td></td>
              <td style="text-align:right;"><b>{{ $formatearImportePdf($co_anterior?$co_anterior->ingresoyegresobanco_ingreso_crediticio_cnpcp:'0.00') }}</b></td>
            </tr>
            <?php $i = 0 ?>
            @foreach($co_actual['ingresoyegresobanco_ingreso_crediticio_cnpcps_bancos'] as $value)
            <tr>
              @if($i>0)
              <td></td>
              @endif
              <td></td>
              <td></td>
              <td colspan="4" style="text-align:left;">{{ $value['banco_nombre'] }}: {{ $value['banco_cuenta'] }}</td>
              <td></td>
              <td></td>
              <td style="text-align:right;"><b>{{ $value['banco'] }}</b></td>
              <td></td>
              <td style="text-align:right;"><b>0.00</b></td>
            </tr>
            <tr>
              @if($i>0)
              <td></td>
              @endif
              <td></td>
              <td></td>
              <td></td>
              <td colspan="4">Capital</td>
              <td></td>
              <td style="text-align:right;">{{ $formatearImportePdf($value['banco_capital']) }}</td>
              <td></td>
              <td style="text-align:right;">0.00</td>
            </tr>
            <tr>
              <td></td>
              <td></td>
              <td></td>
              <td></td>
              <td colspan="4">Interés</td>
              <td></td>
              <td style="text-align:right;">{{ $formatearImportePdf($value['banco_interes']) }}</td>
              <td></td>
              <td style="text-align:right;">0.00</td>
            </tr>
            <tr>
              <td></td>
              <td></td>
              <td></td>
              <td></td>
              <td colspan="4">Carg. X Cust. G./Ot. , SS. Recau.</td>
              <td></td>
              <td style="text-align:right;">{{ $formatearImportePdf($value['banco_desgravcargo']) }}</td>
              <td></td>
              <td style="text-align:right;">0.00</td>
            </tr>
            <tr>
              <td></td>
              <td></td>
              <td></td>
              <td></td>
              <td colspan="4">P. Cust., CxC, IC, IM.</td>
              <td></td>
              <td style="text-align:right;">{{ $value['banco_tenencxc'] }}</td>
              <td></td>
              <td style="text-align:right;">0.00</td>
            </tr>
            <?php $i++ ?>
            @endforeach
            <tr>
              <td></td>
              <td></td>
              <td colspan="4" style="text-align:left;">Incremento de Capital</td>
              <td></td>
              <td></td>
              <td></td>
              <td style="text-align:right;"><b>{{ $formatearImportePdf($co_actual['ingresoyegresobanco_ingreso_incrementocapital']) }}</b></td>
              <td></td>
              <td style="text-align:right;"><b>{{ $formatearImportePdf($co_anterior?$co_anterior->ingresoyegresobanco_ingreso_incrementocapital:'0.00') }}</b></td>
            </tr>
            @foreach($co_actual['ingresoyegresobanco_ingreso_incrementocapital_bancos'] as $value)
            <tr>
              <td></td>
              <td></td>
              <td></td>
              <td colspan="4" style="text-align:left;">{{ $value['banco_nombre'] }}: {{ $value['banco_cuenta'] }}</td>
              <td></td>
              <td></td>
              <td style="text-align:right;">{{ $value['banco'] }}</td>
              <td></td>
              <td style="text-align:right;">0.00</td>
            </tr>
            @endforeach
            <tr>
              <td></td>
              <td></td>
              <td colspan="4" style="text-align:left;">Ingresos Extraordinarios</td>
              <td></td>
              <td></td>
              <td></td>
              <td style="text-align:right;"><b>{{$co_actual['ingresoyegresobanco_ingreso_ingresosextraordinarios']}}</b></td>
              <td></td>
              <td style="text-align:right;"><b>{{ $formatearImportePdf($co_anterior?$co_anterior->ingresoyegresobanco_ingreso_ingresosextraordinarios:'0.00') }}</b></td>
            </tr>
            @foreach($co_actual['ingresoyegresobanco_ingreso_ingresosextraordinarios_bancos'] as $value)
            <tr>
              <td></td>
              <td></td>
              <td></td>
              <td colspan="4" style="text-align:left;">{{ $value['banco_nombre'] }}: {{ $value['banco_cuenta'] }}</td>
              <td></td>
              <td></td>
              <td style="text-align:right;">{{ $value['banco'] }}</td>
              <td></td>
              <td style="text-align:right;">0.00</td>
            </tr>
            @endforeach
            <tr>
              <td></td>
              <td style="border-top: 2px solid #000;text-align:left;"><b>Egreso</b></td>
              <td colspan="4" style="border-top: 2px solid #000;text-align:left;">Oper. Crediticia</td>
              <td colspan="2" style="border-top: 2px solid #000;"></td>
              <td style="border-top: 2px solid #000;"></td>
              <td style="border-top: 2px solid #000;text-align:right;"><b>{{$co_actual['ingresoyegresobanco_egreso_crediticio']}}</b></td>
              <td style="border-top: 2px solid #000;"></td>
              <td style="border-top: 2px solid #000;text-align:right;"><b>{{ $formatearImportePdf($co_anterior?$co_anterior->ingresoyegresobanco_egreso_crediticio:'0.00') }}</b></td>
            </tr>
            @foreach($co_actual['ingresoyegresobanco_egreso_crediticio_bancos'] as $value)
            <tr>
              <td></td>
              <td></td>
              <td></td>
              <td colspan="4" style="text-align:left;">{{ $value['banco_nombre'] }}: {{ $value['banco_cuenta'] }}</td>
              <td></td>
              <td></td>
              <td style="text-align:right;">{{ $value['banco'] }}</td>
              <td></td>
              <td style="text-align:right;"><b>0.00</b></td>
            </tr>
            @endforeach
            <tr>
              <td></td>
              <td></td>
              <td colspan="4" style="text-align:left;">Reducción de Capital</td>
              <td></td>
              <td></td>
              <td></td>
              <td style="text-align:right;"><b>{{ $formatearImportePdf($co_actual['ingresoyegresobanco_egreso_reduccioncapital']) }}</b></td>
              <td></td>
              <td style="text-align:right;"><b>{{ $formatearImportePdf($co_anterior?$co_anterior->ingresoyegresobanco_egreso_reduccioncapital:'0.00') }}</b></td>
            </tr>
            @foreach($co_actual['ingresoyegresobanco_egreso_reduccioncapital_bancos'] as $value)
            <tr>
              <td></td>
              <td></td>
              <td></td>
              <td colspan="4" style="text-align:left;">{{ $value['banco_nombre'] }}: {{ $value['banco_cuenta'] }}</td>
              <td></td>
              <td></td>
              <td style="text-align:right;">{{ $value['banco'] }}</td>
              <td></td>
              <td style="text-align:right;">0.00</td>
            </tr>
            @endforeach
            <tr>
              <td></td>
              <td></td>
              <td colspan="4" style="text-align:left;">Gastos administrativos y operativos</td>
              <td></td>
              <td></td>
              <td></td>
              <td style="text-align:right;"><b>{{$co_actual['ingresoyegresobanco_egreso_gastosadministrativosyoperativos']}}</b></td>
              <td></td>
              <td style="text-align:right;"><b>{{ $formatearImportePdf($co_anterior?$co_anterior->ingresoyegresobanco_egreso_gastosadministrativosyoperativos:'0.00') }}</b></td>
            </tr>
            @foreach($co_actual['ingresoyegresobanco_egreso_gastosadministrativosyoperativos_bancos'] as $value)
            <tr>
              <td></td>
              <td></td>
              <td></td>
              <td colspan="4" style="text-align:left;">{{ $value['banco_nombre'] }}: {{ $value['banco_cuenta'] }}</td>
              <td></td>
              <td></td>
              <td style="text-align:right;">{{ $value['banco'] }}</td>
              <td></td>
              <td style="text-align:right;">0.00</td>
            </tr>
            @endforeach
            <tr>
              <td rowspan="3" style="text-align:left;border-top: 2px solid #000;"><b>Movimiento Interno de Efectivo</b></td>
              <td style="border-top: 2px solid #000;"></td>
              <td colspan="4" style="text-align:left;border-top: 2px solid #000;"><b>HABILITACIÓN Y GESTIÓN DE LIQUIDEZ ( I )</b></td>
              <td colspan="2" style="border-top: 2px solid #000;"></td>
              <td style="text-align:right;border-bottom: 1px solid #000;border-top: 2px solid #000;"><b>{{$co_actual['habilitacion_gestion_liquidez1']}}</b></td>
              <td style="border-top: 2px solid #000;"></td>
              <td style="border-top: 2px solid #000;"></td>
              <td style="border-top: 2px solid #000;"></td>
              <td style="border-top: 2px solid #000;"></td>
            </tr>
            <tr>
              <td></td>
              <td colspan="3" style="text-align:left;"><b>I.</b> Ret. de Reserva CF para Caja</td>
              <td style="text-align:right;padding-right:30px;"><b>{{$co_actual['ret_reservacf_caja']}}</b></td>
              <td colspan="2" ><b>I.</b> Dep. a Caja desde Reserva CF </td>
              <td style="text-align:right;"><b>{{$co_actual['dep_caja_reservacf']}}</b></td>
              <td></td>
              <td></td>
              <td></td>
              <td></td>
            </tr>
            <tr>
              <td></td>
              <td colspan="3" style="text-align:left;"><b>II.</b> Ret. de Banco para Caja</td>
              <td style="text-align:right;padding-right:30px;"><b>{{$co_actual['ret_banco_caja']}}</b></td>
              <td colspan="2"><b>II.</b> Dep.  a Caja desde Banco </td>
              <td style="text-align:right;"><b>{{$co_actual['dep_caja_banco']}}</b></td>
              <td></td>
              <td></td>
              <td></td>
              <td></td>
            </tr>
            @foreach($co_actual['ret_banco_caja_bancos'] as $value)
            <tr>
              <td></td>
              <td></td>
              <td></td>
              <td colspan="2" style="text-align:left;">{{ $value['banco_nombre'] }}: {{ $value['banco_cuenta'] }}</td>
              <td style="text-align:right;padding-right:30px;">{{ $value['banco'] }}</td>
              <td style="width:50px;"></td>
              <td style="text-align:left;">{{ $value['banco_nombre'] }}: {{ $value['banco_cuenta'] }}</td>
              <td style="text-align:right;">{{ $value['banco_dep'] }}</td>
              <td></td>
              <td></td>
              <td></td>
            </tr>
            @endforeach
            <tr>
              <td></td>
              <td></td>
              <td colspan="3" style="text-align:left;"><b>III.</b> Ret. de Caja para Reserva CF</td>
              <td style="text-align:right;padding-right:30px;"><b>{{$co_actual['ret_caja_reservacf']}}</b></td>
              <td colspan="2"><b>III.</b> Dep.  a Reserva CF desde Caja</td>
              <td style="text-align:right;"><b>{{$co_actual['dep_reservacf_caja']}}</b></td>
              <td></td>
              <td></td>
              <td></td>
              <td></td>
            </tr>
            <tr>
              <td></td>
              <td></td>
              <td colspan="3" style="text-align:left;"><b>IV.</b> Ret. de Caja para Banco</td>
              <td style="text-align:right;padding-right:30px;"><b>{{$co_actual['ret_caja_banco']}}</b></td>
              <td colspan="2"><b>IV.</b> Dep. a Banco desde Caja</td>
              <td style="text-align:right;"><b>{{$co_actual['dep_banco_caja']}}</b></td>
              <td></td>
              <td></td>
              <td></td>
              <td></td>
            </tr>
            @foreach($co_actual['ret_caja_banco_bancos'] as $value)
            <tr>
              <td></td>
              <td></td>
              <td></td>
              <td colspan="2" style="text-align:left;">{{ $value['banco_nombre'] }}: {{ $value['banco_cuenta'] }}</td>
              <td style="text-align:right;padding-right:30px;">{{ $value['banco'] }}</td>
              <td></td>
              <td style="text-align:left;">{{ $value['banco_nombre'] }}: {{ $value['banco_cuenta'] }}</td>
              <td style="text-align:right;">{{ $value['banco_dep'] }}</td>
              <td></td>
              <td></td>
              <td></td>
            </tr>
            @endforeach
            <tr>
              <td></td>
              <td></td>
              <td colspan="4" style="text-align:left;"><b>HABILITACIÓN Y GESTIÓN DE LIQUIDEZ ( II )</b></td>
              <td colspan="2"></td>
              <td style="text-align:right;border-bottom: 1px solid #000;"><b>{{$co_actual['habilitacion_gestion_liquidez2']}}</b></td>
              <td></td>
              <td></td>
              <td></td>
              <td></td>
            </tr>
            <tr>
              <td></td>
              <td></td>
              <td colspan="3" style="text-align:left;"><b>V.</b> Ret. de Banco para Reserva CF</td>
              <td style="text-align:right;padding-right:30px;"><b>{{$co_actual['ret_banco_reservacf']}}</b></td>
              <td colspan="2"><b>V.</b> Dep. a Reserva CF desde Banco</td>
              <td style="text-align:right;"><b>{{$co_actual['dep_reservacf_banco']}}</b></td>
              <td></td>
              <td></td>
              <td></td>
              <td></td>
            </tr>
            @foreach($co_actual['ret_banco_reservacf_bancos'] as $value)
            <tr>
              <td></td>
              <td></td>
              <td></td>
              <td colspan="2" style="text-align:left;">{{ $value['banco_nombre'] }}: {{ $value['banco_cuenta'] }}</td>
              <td style="text-align:right;padding-right:30px;">{{ $value['banco'] }}</td>
              <td></td>
              <td style="text-align:left;">{{ $value['banco_nombre'] }}: {{ $value['banco_cuenta'] }}</td>
              <td style="text-align:right;">{{ $value['banco_dep'] }}</td>
              <td></td>
              <td></td>
              <td></td>
            </tr>
            @endforeach
            <tr>
              <td></td>
              <td></td>
              <td colspan="4" style="text-align:left;"><b>APERTURA Y CIERRE DE CAJA</b></td>
              <td colspan="2"></td>
              <td style="text-align:right;border-bottom: 1px solid #000;"><b>{{$co_actual['cierre_caja_apertura']}}</b></td>
              <td></td>
              <td></td>
              <td></td>
              <td></td>
            </tr>
            <tr>
              <td></td>
              <td></td>
              <td colspan="3" style="text-align:left;"><b>I*.</b> Ret. de Reserva CF para Caja</td>
              <td style="text-align:right;padding-right:30px;"><b>{{ $formatearImportePdf($co_actual['ret_reservacf_caja_total']) }}</b></td>
              <td colspan="2"><b>I.</b> Dep. a Caja desde Reserva CF</td>
              <td style="text-align:right;"><b>{{ $formatearImportePdf($co_actual['dep_caja_reservacf_total']) }}</b></td>
              <td></td>
              <td></td>
              <td></td>
              <td></td>
            </tr>
            <tr>
              <td></td>
              <td></td>
              <td colspan="3" style="text-align:left;"><b>III*.</b> Ret. de Caja para Reserva CF</td>
              <td style="text-align:right;padding-right:30px;"><b>{{ $formatearImportePdf($co_actual['ret_caja_reservacf_total']) }}</b></td>
              <td colspan="2"><b>III.</b> Dep. a Reserva CF desde Caja</td>
              <td style="text-align:right;"><b>{{ $formatearImportePdf($co_actual['dep_reservacf_caja_total']) }}</b></td>
              <td></td>
              <td></td>
              <td></td>
              <td></td>
            </tr>
            <tr>
              <td style="border-bottom: 2px solid #000;"></td>
              <td style="border-bottom: 2px solid #000;"></td>
              <td colspan="4" style="border-bottom: 2px solid #000;"></td>
              <td colspan="2" style="border-bottom: 2px solid #000;"></td>
              <td style="border-bottom: 2px solid #000;"></td>
              <td style="border-bottom: 2px solid #000;"></td>
              <td style="border-bottom: 2px solid #000;"></td>
              <td style="border-bottom: 2px solid #000;"></td>
            </tr>
            <tr>
              <td colspan="11"></td>
            </tr>
            <tr>
              <td></td>
              <td></td>
              <td colspan="4" style="text-align:left;">Total de Efectivo en Ejercicio (S/.)</td>
              <td></td>
              <td></td>
              <td></td>
              <td style="text-align:right;border-bottom: 1px solid #000;border-top: 1px solid #000;"><b>{{ $formatearImportePdf($co_actual['total_efectivo_ejercicio']) }}</b></td>
              <td></td>
              <td style="text-align:right;border-bottom: 1px solid #000;border-top: 1px solid #000;"><b>{{ $formatearImportePdf($co_anterior?$co_anterior->total_efectivo_ejercicio:'0.00') }}</b></td>
            </tr>
            <tr>
              <td colspan="11"></td>
            </tr>
            <tr>
              <td></td>
              <td></td>
              <td colspan="4" style="text-align:left;">Incremental  del Capital Asignado (S/.)</td>
              <td></td>
              <td></td>
              <td></td>
              <td style="text-align:right;border-bottom: 1px solid #000;border-top: 1px solid #000;"><b>{{ $formatearImportePdf($co_actual['incremental_capital_asignado']) }}</b></td>
              <td></td>
              <td style="text-align:right;border-bottom: 1px solid #000;border-top: 1px solid #000;"><b>{{ $formatearImportePdf($co_anterior?$co_anterior->incremental_capital_asignado:'0.00') }}</b></td>
            </tr>
            <tr>
              <td colspan="11"></td>
            </tr>
            <tr>
              <td></td>
              <td></td>
              <td colspan="4" style="border-bottom: 2px solid #000;"></td>
              <td colspan="2" style="border-bottom: 2px solid #000;"></td>
              <td style="border-bottom: 2px solid #000;"></td>
              <td style="border-bottom: 2px solid #000;"></td>
              <td style="border-bottom: 2px solid #000;"></td>
              <td style="border-bottom: 2px solid #000;"></td>
            </tr><tr>
              <td style="border-bottom: 2px solid #000;"></td>
              <td style="border-bottom: 2px solid #000;"></td>
              <td colspan="4" style="border-bottom: 2px solid #000;"></td>
              <td colspan="2" style="border-bottom: 2px solid #000;"></td>
              <td style="border-bottom: 2px solid #000;"></td>
              <td style="border-bottom: 2px solid #000;"></td>
              <td style="border-bottom: 2px solid #000;"></td>
              <td style="border-bottom: 2px solid #000;"></td>
            </tr>
            <tr>
              <td colspan="11"></td>
            </tr>
            <tr>
              <td></td>
              <td></td>
              <td colspan="4" style="text-align:left;">Spread Financiero Proyectado (S/.)</td>
              <td></td>
              <td></td>
              <td></td>
              <td style="text-align:right;border-bottom: 1px solid #000;border-top: 1px solid #000;"><b>{{$co_actual['spread_financiero_proyectado']}}</b></td>
              <td></td>
              <td style="text-align:right;border-bottom: 1px solid #000;border-top: 1px solid #000;"><b>{{ $formatearImportePdf($co_anterior?$co_anterior->spread_financiero_proyectado:'0.00') }}</b></td>
            </tr>
            <tr>
              <td colspan="11"></td>
            </tr>
            <tr>
              <td></td>
              <td></td>
              <td colspan="4" style="text-align:left;">Indicador de Reserva Legal (Encaje bancario) (%)</td>
              <td>5.00%</td>
              <td></td>
              <td></td>
              <td style="text-align:right;border-bottom: 1px solid #000;border-top: 1px solid #000;"><b>{{$co_actual['indicador_reserva_legal']}}</b></td>
              <td></td>
              <td style="text-align:right;border-bottom: 1px solid #000;border-top: 1px solid #000;"><b>{{ $formatearImportePdf($co_anterior?$co_anterior->indicador_reserva_legal:'0.00') }}</b></td>
            </tr>
            <tr>
              <td colspan="11"></td>
            </tr>
            <tr>
              <td style="border-bottom: 2px solid #000;"></td>
              <td style="border-bottom: 2px solid #000;"></td>
              <td colspan="4" style="border-bottom: 2px solid #000;"></td>
              <td colspan="2" style="border-bottom: 2px solid #000;"></td>
              <td style="border-bottom: 2px solid #000;"></td>
              <td style="border-bottom: 2px solid #000;"></td>
              <td style="border-bottom: 2px solid #000;"></td>
              <td style="border-bottom: 2px solid #000;"></td>
            </tr>
          </table>
    </div>
  </main>
</body>
</html>
