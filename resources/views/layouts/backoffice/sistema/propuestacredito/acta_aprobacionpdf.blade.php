<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ACTA APROBACIÓN</title>
    <style>
      *{
        font-family:helvetica;
        font-size:11px;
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
          bottom: 0.3cm; 
          left: 0.7cm; 
          right: 0.7cm;
          height: 1cm;
          color: #000;
          text-align: center;
          line-height: 0.4cm;
          font-size:12px;
      }
      footer > .page:after { content: counter(page, decimal-leading-zero); }

      .page {
          position: absolute;
          left:50%;
          margin-left: -5px;
          bottom:-5px;
      }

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
        
        
        
      .campo_moneda {
          text-align: right;
        
      } 
  
      .d-block {
        width: 725px !important;
      }
     </style>
</head>
<body>
  <header>
    <div style="float:left;font-size:15px;">{{ $tienda->nombre }} | {{ $tienda->nombreagencia }}</div> {{ Auth::user()->usuario }} | {{ date('d/m/Y H:iA') }}
  </header>
  <footer>
    <p class="page">Página </p>
  </footer>
  <main>
    <div class="row">
      <div style="font-size:14px;font-weight: bold;text-align: center; margin-top:-15px;">ACTA DE APROBACIÓN</div>
      <div class="col" style="width:500px;">
        <table style="width:100%;">
          <tr>
            <td width="150px">AGENCIA/OFICINA:</td>
            <td class="border-td">{{ $tienda->nombreagencia }}</td>
          </tr>
          <tr>
            <td>CLIENTE/RAZÓN SOCIAL:</td>
            <td class="border-td">{{ $credito->nombreclientecredito }}</td>
          </tr>
          @if($users_prestamo->dni_pareja!='' or $users_prestamo->nombrecompleto_pareja!='')
          <tr>
            <td>PAREJA:</td>
            <td class="border-td">{{ $users_prestamo->nombrecompleto_pareja }}</td>
          </tr>
          @endif
          <tr>
            <td>FECHA DE APROBACIÓN:</td>
            <td class="border-td">{{ date_format(date_create($credito->fecha_aprobacion),'d/m/Y H:i:s A') }}</td>
          </tr>
        </table>
      </div>
      <div class="col">
        <table>
          <tr>
            <td width="100px">NRO SOLICITUD:</td>
            <td class="border-td campo_moneda" width="111px">S{{ str_pad($credito->id, 8, '0', STR_PAD_LEFT)  }}</td>
          </tr>
          <tr>
            <td>RUC/DNI/CE:</td>
            <td class="border-td campo_moneda">{{ $credito->docuementocliente }}</td>
          </tr>
          @if($users_prestamo->dni_pareja!='' or $users_prestamo->nombrecompleto_pareja!='')
          <tr>
            <td>DNI/CE:</td>
            <td class="border-td campo_moneda">{{ $users_prestamo->dni_pareja }}</td>
          </tr>
          @endif
          <tr>
            <td>EJERCICIO:</td>
            <td class="border-td campo_moneda">{{ $users_prestamo->db_idforma_ac_economica }}</td>
          </tr>
        </table>
      </div>
    </div>
          <?php
          //$monto_financiar = $credito_cuantitativa_deudas->propuesta_monto;
          //$propuesta_tem = $credito_cuantitativa_deudas->propuesta_tem;
          //$nombre_forma_pago_credito = $credito_cuantitativa_deudas->nombre_forma_pago_credito;
          //$propuesta_total_pagar = $credito_cuantitativa_deudas->propuesta_total_pagar;
          //$propuesta_cuotas = $credito_cuantitativa_deudas->propuesta_cuotas;
          ?>
    <div class="mb-1 mt-2">
      <span class="badge d-block" style="font-weight: bold;">SOLICITUD: <span style="border-bottom: 1px solid #000; font-weight: bold; font-size: 12px;">{{ $credito->estado == 'DESEMBOLSADO' ? ($credito->idestadocredito == 2 ? 'CANCELADO' : 'APROBADO') : $credito->estado }}</span> - En comité de créditos{{ $aprobado_por_escalamiento ? ' de ESCALAMIENTO' : '' }} con las condiciones siguientes</span>
    </div>
    <div class="row">
      <div class="col">
        <table style="width:100%;">
          <tr>
            <td>Segmento de fuente Ing.:</td>
            <td class="border-td"  width="190px">{{ $users_prestamo->idfuenteingreso == 1 ? 'INDEPENDIENTE' : 'DEPENDIENTE' }}</td>
          </tr>
          <tr>
            <td>Tipo de crédito:</td>
            <td class="border-td">{{ $credito->tipo_creditonombre }}</td>
          </tr>
          <tr>
            <td>Tipo de cliente:</td>
            <td class="border-td">{{ $credito->tipo_operacion_credito_nombre }}</td>
          </tr>
          <tr>
            <td>Producto:</td>
            <td class="border-td">{{ $credito->nombreproductocredito }}</td>
          </tr>
          <tr>
            <td>Destino del crédito:</td>
            <td class="border-td">{{ $credito->tipo_destino_credito_nombre}}</td>
          </tr>
        </table>
      </div>
      <div class="col">
        <table>
          <tr>
            <td>Frecuencia de Pago:</td>
            <td class="border-td" width="80px">{{ strtoupper($credito->forma_pago_credito_nombre) }}</td>
          </tr>
          <tr>
            <td>Modalidad:</td>
            <td class="border-td">{{ $credito->modalidad_credito_nombre }}</td>
          </tr>
          <tr>
            <td>N° de cuotas:</td>
            <td class="border-td">{{ $credito->cuotas }}</td>
          </tr>
          <tr>
            <td>Dias de gracia:</td>
            <td class="border-td">{{ $credito->dia_gracia }}</td>
          </tr>
          <tr>
            <td>Fecha primer pago:</td>
            <td class="border-td">{{ sistema_fecha_pdf($credito->fecha_primerpago) }}</td>
          </tr>
        </table>
      </div>
      <div class="col">
        <table>
          <tr>
            <td>Monto Aprobado S/.:</td>
            <td class="border-td campo_moneda" style="background-color:#F9F3B5; width:60px;">{{ formato_numero_visible($credito->monto_solicitado) }}</td>
          </tr>
          <tr>
            <td>Tasa efectiva mensual %:</td>
            <td class="border-td campo_moneda">{{ $credito->tasa_tem }}</td>
          </tr>
          <tr>
            <td>Cuota S/.:</td>
            <td class="border-td campo_moneda">{{ formato_numero_visible($credito->cuota_pago) }}</td>
          </tr>
          <tr>  
            <td>Tipo de cambio %:</td>
            <td class="border-td campo_moneda">{{ configuracion($tienda->id,'tipo_cambio_dolar')['valor'] }}</td>
          </tr>
        </table>
      </div>
    </div>
    <div class="mb-1 mt-2">
      <span class="badge d-block" style="font-weight: bold;">GARANTÍAS:</span>
    </div>
    <div class="row">
      <div class="col" style="width:363px;">
        <span class="badge" style="margin-bottom:5px; font-weight: bold;">CLIENTE:</span>
        <table class="table table-bordered" id="table-garantia-cliente">
          <thead>
            <tr>
              <th style="font-size:10px;">Garantías</th>
              <th style="font-size:10px;">Descripción de garantía en Propuesta</th>
              <th style="font-size:10px;">Valor de mercado (S/.)</th>
              <th style="font-size:10px;">Valor comercial (Tasado) (S/.)</th>
              <th style="font-size:10px;">Valor de realización (Tasado) (S/.)</th>
            </tr>
          </thead>
          <tbody>
            @forelse($credito_garantias_cliente as $key => $value)
              <tr sumar_garantia>
                <td style="font-size:10px;">{{ $value->garantias_noprendarias_tipo_garantia_noprendaria }}</td>
                <td style="font-size:10px;">{{ $value->descripcion }}</td>
                <td style="font-size:10px;" class="campo_numero campo_moneda">{{ formato_numero_visible($value->valor_mercado) }}</td>
                <td style="font-size:10px;" class="campo_numero campo_moneda">{{ formato_numero_visible($value->valor_comercial) }}</td>
                <td style="font-size:10px;" class="campo_numero campo_moneda">{{ formato_numero_visible($value->valor_realizacion) }}</td>
              </tr>
            @empty
            <tr sumar_garantia>
              <td style="font-size:10px;" colspan="5">Sin Garantia</td>
            </tr>
            @endforelse

          </tbody>
        </table>
          <?php
            $garantias = DB::table('credito_garantia')
              ->where('credito_garantia.tipo', 'CLIENTE')
              ->where('credito_garantia.idcredito', $credito->id)
              ->where('credito_garantia.idtipo_garantia_noprendaria', 0)
              ->select(
                'credito_garantia.*',
              )
              ->get();
          ?>
        
            @if(count($garantias)>0)
              <b>GARANTIA PRENDARIA</b>
              <table style="width:100%;">
                <?php $i=1 ?>
                @foreach($garantias as $value)
                <tr>
                  <td width="5px">{{$i}}.-</td>
                  <td>{{$value->garantias_codigo }} <b>{{ $value->garantias_noprendarias_tipo_garantia_noprendaria  }}:</b> {{ $value->descripcion }} 
                  </td>
                </tr>
                <?php $i++ ?>
                @endforeach
              </table>
            @else
              <table style="width:100%;">
                <tr>
                  <td colspan="2">No tiene ninguna garantía prendaria.</td>
                </tr>
              </table>
            @endif
      </div>
      <div class="col" style="width:362px;">
        
        <span class="badge" style="margin-bottom:5px;font-weight: bold;">AVAL: <span style="font-size:10px;">{{ $credito->nombreavalcredito }}</span> 
        <div style="font-size:10px;text-align: right;margin-top:-13.5px;font-weight: bold;"><span>DNI: <span style="font-size:10px;">{{ $credito->documentoaval }}</span> </span></div>
        </span>
  
        <table class="table table-bordered" id="table-garantia-aval">
          <thead>
            <tr>
              <th style="font-size:10px;">Garantías</th>
              <th style="font-size:10px;">Descripción de garantía en Propuesta</th>
              <th style="font-size:10px;">Valor de mercado (S/.)</th>
              <th style="font-size:10px;">Valor comercial (Tasado) (S/.)</th>
              <th style="font-size:10px;">Valor de realización (Tasado) (S/.)</th>
            </tr>
          </thead>
          <tbody>           
            @forelse($credito_garantias_aval as $key => $value)
              <tr >
                <td style="font-size:10px;">{{ $value->garantias_noprendarias_tipo_garantia_noprendaria }}</td>
                <td style="font-size:10px;">{{ $value->descripcion }}</td>
                <td style="font-size:10px;" class="campo_numero campo_moneda">{{ formato_numero_visible($value->valor_mercado) }}</td>
                <td style="font-size:10px;" class="campo_numero campo_moneda">{{ formato_numero_visible($value->valor_comercial) }}</td>
                <td style="font-size:10px;" class="campo_numero campo_moneda">{{ formato_numero_visible($value->valor_realizacion) }}</td>
              </tr>
            @empty
            <tr sumar_garantia>
              <td style="font-size:10px;" colspan="5">Sin Garantia</td>
            </tr>
            @endforelse
          </tbody>
        </table>
        
                @if($users_prestamo_aval!='')
          <table class="table table-bordered" id="table-garantia-aval" style="width:100%;margin-top:5px;">
            <tbody>            
                    @if($users_prestamo_aval->dni_pareja!='' or $users_prestamo_aval->nombrecompleto_pareja!='')
                      <tr>
                        <th style="width:130px;">Pareja Aval(Garante)/Fiador:</th>
                        <td>{{ $users_prestamo_aval->nombrecompleto_pareja }}</td>
                        <th style="width:30px;">DNI:</th>
                        <td style="width:40px;">{{ $users_prestamo_aval->dni_pareja }}</td>
                      </tr>
                    @endif
            </tbody>
          </table>
                @endif
      </div>
    </div>

    <div class="row">
      <div class="col">
        <table style="width:100%;">
          <tr>
            <td>ASESOR(a) / EJECUTIVO(a) PROPONENTE QUE REGISTRA FIRMA: {{ $asesor->nombrecompleto }}</td>
            <td class="border-td" width="100px">{{ substr($asesor->nombre, 0, 1) }}{{ $asesor->apellidopaterno }}</td>
          </tr>
          <tr>
            <td>FUNCIONARIO(a) QUE APRUEBA:</td>
            <td class="border-td" width="100px">
            <?php $i=1 ?>
            <?php $funcionario='' ?>
            @foreach($credito_aprobacion as $value)
            <?php 
                if($i==1){
                    echo $funcionario = substr($value->nombre, 0, 1).' '.$value->apellidopaterno;
                }
                ?>
            <?php $i++ ?>
            @endforeach
            </td>
          </tr>
        </table>
      </div>
    </div>
    <span class="badge subtitle">Excepciones y autorizaciones:
    @if($usuario_excepcionyautorizacion!='')
    {{$usuario_excepcionyautorizacion->nombrecompleto}}
    @endif
    </span>
    <pre style="border: 1px solid #515151;padding:3px;margin-top:0px;white-space: pre-wrap;">{{ $credito->excepcionesautorizaciones }}</pre>
    <span class="badge subtitle">Opinión de área de Riesgos:
    @if($usuario_areariesgos!='')
    {{$usuario_areariesgos->nombrecompleto}}
    @endif</span>
   
    <pre style="border: 1px solid #515151;padding:3px;margin-top:0px;white-space: pre-wrap;">{{ $credito->areariesgos }}</pre>
    <span class="badge subtitle">Comentarios de visita y/o de verificación:
    @if($usuario_comentariovisita!='')
    {{$usuario_comentariovisita->nombrecompleto}}
    @endif</span>
    <pre style="border: 1px solid #515151;padding:3px;margin-top:0px;white-space: pre-wrap;">{{ $credito->comentariovisita }}</pre>

    <div class="mb-1 mt-2">
      <span class="badge d-block" style="font-weight: bold;">COMITÉ DE CRÉDITO:</span>
    </div>
    <span class="badge subtitle">Funcionarios que aprueban en comité de créditos la presente solicitud:</span>
     
    <div class="row"> 
        @foreach($credito_aprobacion as $key => $value)
          <div class="col">
              <table class="table table-bordered">
              <tbody>
                <tr>
                  <td>Firma Func.(a)&nbsp;</td>
                  <td>&nbsp;{{ substr($value->nombre, 0, 1) }}{{ $value->apellidopaterno }}</td>
                </tr>
                <tr>
                  <td>Cargo&nbsp;</td>
                  <td>&nbsp;{{ $value->nombre_permiso }}</td>
                </tr>
                <tr>
                  <td>Fecha&nbsp;</td>
                  <td>&nbsp;{{ date_format(date_create($value->fecha),"d/m/Y") }}</td>
                </tr>
                <tr>
                  <td>Hora&nbsp;</td>
                  <td>&nbsp;{{ date_format(date_create($value->fecha),"h:i A") }}</td>
                </tr>
              </tbody>
              </table>
          </div>
        @endforeach
    </div> 
  
              <table class="table table-bordered" style="width:100%;">
              <thead>
                <tr>
                    <th style="width:180px;">Funcionario</th>
                    <th>Comentario</th>
                    <th>Firma</th>
                </tr>
              </thead>
              <tbody>
        @foreach($credito_aprobacion as $key => $value)
                <tr>
                  <td style="height:50px;">
                    {{ substr($value->nombre, 0, 1) }}{{ $value->apellidopaterno }}
                    <br>
                    {{ $value->nombre_usuario }}
                    <br>
                    @if($value->idestado == 1)
                      (<b>APROBADO</b>)
                    @elseif($value->idestado == 2)
                      (<b>DESAPROBADO</b>)
                    @endif
                  </td>
                  <td style="vertical-align:top;"><pre style="padding:3px;margin-top:0px;white-space: pre-wrap;">{{ $value->comentario }}</pre></td>
                  <td width="200px"></td>
                </tr>
        @endforeach
              </tbody>
              </table>
  </main>
</body>
</html>