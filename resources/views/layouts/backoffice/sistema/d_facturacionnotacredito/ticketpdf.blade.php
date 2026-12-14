<!DOCTYPE html>
<html>
<head>
	<title>Nota de Crédito</title>
	<style>
		html, body {
			margin: 0px;
			padding: 15px;
			font-size: 11px;
      font-weight: bold;
      font-family: <?php echo  configuracion($tienda->id,'facturacion_tipoletra')['resultado']=='CORRECTO'?configuracion($tienda->id,'facturacion_tipoletra')['valor']:'Courier' ?>,sans-serif;
		}
		.contenedor {
			width: <?php echo  configuracion($tienda->id,'facturacion_anchoticket')['resultado']=='CORRECTO'?(configuracion($tienda->id,'facturacion_anchoticket')['valor']-1):'7' ?>cm;
			text-align: center;
      /*background-color:red;*/
		}
		.table {
			width: 100%;
      margin:0px;
      padding:0px;
			font-size:11px;
		}
		.nombrecomercial {
			font-size: 11px;
		}
		.datocomprobante {
			text-align: left;
      padding: 5px;
		}
		.datofinal {
			text-align: center;
		}
		.datodetalle {
			text-align: left;
		}
     .datofacturaoboleta{
      text-align: center;
      padding:5px;
      font-weight:bold;
    }
		.qr {
			  text-align: center;
        margin-top:5px;
        margin-bottom:10px;
		}
    .autorizacion{
        text-align:center;
        font-size:9px;
    }
    .logo {
            height: 60px;
        }
	</style>
</head>
<body>
  <div class="contenedor">
    <div class="nombrecomercial">
      @if($facturacionnotacredito->agencialogo!='')
          <img class="logo" src="{{ url('public/backoffice/tienda/'.$tienda->id.'/sistema/'.$facturacionnotacredito->agencialogo) }}" height=50px><br>
      @endif
      {{ strtoupper($facturacionnotacredito->emisor_nombrecomercial) }}
      <br>    
    </div>
        RUC:  {{ $facturacionnotacredito->emisor_ruc }}<br>
              {{ strtoupper($facturacionnotacredito->emisor_direccion) }}<br>
              {{ strtoupper($facturacionnotacredito->emisor_departamento.'/'.$facturacionnotacredito->emisor_provincia.'/'.$facturacionnotacredito->emisor_distrito) }}<br><br>
    <div class="datocomprobante">
        NOTA DE CRÉDITO: {{$facturacionnotacredito->notacredito_serie}}-{{ str_pad($facturacionnotacredito->notacredito_correlativo, 8, "0", STR_PAD_LEFT) }}<br>
        EMISIÓN: {{ date_format(date_create($facturacionnotacredito->notacredito_fechaemision),"d/m/Y h:i:s A") }}<br>
        @if($facturacionnotacredito->	notacredito_tipomoneda=='PEN')
        MONEDA: SOLES<br>
        @else($facturacionnotacredito->	notacredito_tipomoneda=='USD')
        MONEDA: DOLARES<br>
        @endif
        CLIENTE: {{ strtoupper($facturacionnotacredito->cliente_razonsocial) }}<br>
        DNI/RUC: {{ $facturacionnotacredito->cliente_numerodocumento }}<br>
        DIRECCIÓN: {{ strtoupper($facturacionnotacredito->cliente_direccion) }}<br>
        {{ strtoupper($facturacionnotacredito->cliente_departamento.'/'.$facturacionnotacredito->cliente_provincia.'/'.$facturacionnotacredito->cliente_distrito) }}<br>
        RESPONSABLE: {{ strtoupper($facturacionnotacredito->responsablenombre) }}<br><br>
    </div>
    <?php 
    $facturacionboletafactura = DB::table('s_facturacionboletafactura')
        ->where('s_facturacionboletafactura.id',$facturacionnotacredito->idfacturacionboletafactura)
        ->first(); 
    ?>
        COMPROBANTE MODIFICADO<br>
    <div class="datocomprobante">
        @if($facturacionboletafactura->venta_tipodocumento==3)
           BOLETA: {{$facturacionboletafactura->venta_serie}}-{{ str_pad($facturacionboletafactura->venta_correlativo, 8, "0", STR_PAD_LEFT) }}
        @elseif($facturacionboletafactura->venta_tipodocumento==1)
           FACTURA: {{$facturacionboletafactura->venta_serie}}-{{ str_pad($facturacionboletafactura->venta_correlativo, 8, "0", STR_PAD_LEFT) }}
        @endif<br>
        EMISIÓN: {{ date_format(date_create($facturacionboletafactura->venta_fechaemision),"d/m/Y h:i:s A") }}<br>
        MOTIVO: {{strtoupper($facturacionnotacredito->notacredito_descripcionmotivo) }}
    </div>
   	<table class="table" style="margin-top:5px;">
		<thead>
			<tr>
				<td colspan="3" style="text-align: center;height:5px;"><div style="border-top: 1px dashed #31353d;width:100%;"></div></td>
			</tr>
			<tr>
				<td style="white-space: nowrap;text-align: center;">CANT</td>
				<td style="white-space: nowrap;text-align: center;width:60px;">P.UNIT.</td>
				<td style="white-space: nowrap;text-align: right;width:30px;">TOTAL</td>
			</tr>
			<tr>
				<td colspan="3" style="text-align: center;height:5px;"><div style="border-top: 1px dashed #31353d;width:100%;"></div></td>
			</tr>
		</thead>
		<tbody>
			@foreach($notacreditodetalle as $value)
			<tr>
				<td colspan="3"> {{ strtoupper($value->descripcion) }}</td>
			</tr>
			<tr>
				<td style="white-space: nowrap;text-align: center;">{{ $value->cantidad }}</td>
				<td style="white-space: nowrap;text-align: center;">{{ formato_numero_visible($value->montopreciounitario) }}</td>
				<td style="white-space: nowrap;text-align: right;">{{number_format($value->cantidad*$value->montopreciounitario, 2, '.', ',') }}</td>
			</tr>
			@endforeach
			<tr>
				<td colspan="3" style="text-align: center;height:5px;"><div style="border-top: 1px dashed #31353d;width:100%;"></div></td>
			</tr>
     <tr>
				<td colspan="2" style="text-align: right;">SUB TOTAL:</td>
				<td style="white-space: nowrap;text-align: right;">
          {{ formato_numero_visible($facturacionnotacredito->notacredito_valorventa) }}
        </td>
			</tr>
      <tr>
				<td colspan="2" style="text-align: right;">IGV:</td>
				<td style="white-space: nowrap;text-align: right;">
          {{ formato_numero_visible($facturacionnotacredito->notacredito_totalimpuestos) }}
        </td>
			</tr>
      <tr>
				<td colspan="2" style="text-align: right;">TOTAL:</td>
				<td style="white-space: nowrap;text-align: right;">
          {{ formato_numero_visible($facturacionnotacredito->notacredito_montoimpuestoventa) }}
        </td>
			</tr>
			<tr>
				<td colspan="3" style="text-align: center;height:5px;"><div style="border-top: 1px dashed #31353d;width:100%;"></div></td>
			</tr>
			<tr>
				<td colspan="3" style="text-align: center;height:5px;">{{ $facturacionnotacredito->leyenda_value }}</td>
			</tr>
			<tr>
				<td colspan="3" style="text-align: center;height:5px;"><div style="border-top: 1px dashed #31353d;width:100%;"></div></td>
			</tr>
		</tbody>
	</table>
	<div class="qr">
    <img src="<?php echo $facturacionnotacredito->respuestaqr ?>" width="100px"><br>
	</div>
	<div class="autorizacion">
      Representación impresa del comprobante electrónico, esta puede ser consultada en: <br><b>kayllapi.com/{{$tienda->link}}/comprobante</b><br><br>
  </div>

	<div class="datofinal">
	¡GRACIAS POR SU COMPRA!
	</div>
</div>
</body>
</html>
