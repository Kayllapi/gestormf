@extends('layouts.backoffice.tienda.sistema.master')
@section('cuerpotiendasistema')
<div class="list-single-main-wrapper fl-wrap">
    <div class="breadcrumbs gradient-bg fl-wrap">
      <span>Editar Reprogramación</span>
      <a class="btn btn-success" href="{{ url('backoffice/tienda/sistema/'.$tienda->id.'/prestamoreprogramacion') }}"><i class="fa fa-angle-left"></i> Ir Atras</a></a>
    </div>
</div>
<div id="carga-refinanciacion">
  <div class="row">
      <div class="col-sm-12">
          <label>Crédito del Cliente</label>
          <select id="idcliente" disabled>
              <option value="{{$s_prestamo_credito->id}}">
                {{$s_prestamo_credito->tipocredito}} / {{$s_prestamo_credito->estado}} / {{$s_prestamo_credito->codigo}} / {{$s_prestamo_credito->cliente_identificacion}} - {{$s_prestamo_credito->cliente_apellidos}}, {{$s_prestamo_credito->cliente_nombre}} / {{date_format(date_create($s_prestamo_credito->fechadesembolsado),"d-m-Y")}} / {{$s_prestamo_credito->monedasimbolo}} {{ formato_numero_visible($s_prestamo_credito->monto) }}</option>
          </select>
      </div>
      <div id="cont-clientecredito"></div>
  </div>
</div>
<form action="javascript:;" 
      onsubmit="callback({
            route:  'backoffice/tienda/sistema/{{ $tienda->id }}/prestamoreprogramacion/{{$s_prestamo_credito->idprestamo_reprogramacion}}',
            method: 'PUT',
            data:   {
                view: 'editar',
                idprestamo_credito: $('#idcliente').val()
            }
        },
        function(resultado){
          location.href = '{{ url('backoffice/tienda/sistema/'.$tienda->id.'/prestamoreprogramacion') }}';
        }, this)">
<div class="col-sm-6">
    <div class="list-single-main-wrapper fl-wrap">
        <div class="breadcrumbs gradient-bg fl-wrap">
          <span>Reprogramar Crédito</span>
        </div>
    </div>

    <div class="row">
        <div class="col-md-6">
            <label>Frecuencia</label>
            <select id="idfrecuencia" disabled>
                <option></option>
                @foreach($frecuencias as $value)
                    <option value="{{ $value->id }}">{{ $value->nombre }}</option>
                @endforeach
            </select>
            <label>Fecha de Inicio *</label>
            <input type="date" value="{{$s_prestamo_credito->fechainicio}}" id="fechainicio" onchange="mostrar_credito_reprogramado()"/>
              <label>Motivo de reprogramación *</label>
              <textarea id="reprogramar_motivo" style="height:85px;" onkeyup="texto_mayucula(this)">{{$s_prestamo_credito->motivo}}</textarea>
        </div>
        <div class="col-md-6">
                  <label>Foto de sustento *</label>
                  <div class="fuzone" id="cont-reprogramar_documento">
                      <div class="fu-text"><span><i class="fa fa-picture-o"></i> Haga clic aquí o suelte para cargar</span></div>
                      <input type="file" class="upload" id="reprogramar_documento">
                      <input type="hidden" id="reprogramar_documento_anterior">
                  </div>
                  <div id="resultado-reprogramar_documento" style="display: none;"></div>
        </div>
    </div> 
    <button type="submit" class="btn mx-btn-post" style="margin-bottom: 5px;">Guardar Reprogramación</button>
</div>
<div class="col-sm-6">
    <div id="cont-credito_reprogramado"></div>
</div> 
<style>

  #cont-reprogramar_documento {
      height:223px;
  }
  #resultado-reprogramar_documento {
      background-repeat: no-repeat;
      background-size: contain;
      background-position: center;
      height:223px;
      width:100%;
      background-color: #eae7e7;
      border-radius: 5px;
      border: 1px solid #aaa;
      float: left;
      margin-bottom: 10px;
  }
  #resultado-reprogramar_documento-cerrar {
      margin-top:10px;
      margin-left:10px;
      font-size:18px;
      background-color:#c12e2e;
      padding:0px;
      padding-left:9px;
      padding-right:9px;
      padding-bottom: 3px;
      border-radius:15px;
      color:#fff;
      font-weight:bold;
      cursor:pointer;
      position: absolute;
      z-index: 100;
  }
</style> 
</form>
@endsection
@section('subscripts')
<script>
    $('#idcliente').select2({
        placeholder: "-- Seleccionar Cliente --",
        allowClear: true,
        minimumInputLength: 2,
    });
  
    tab({click:'#tab-credito'});
  
    $('#idfrecuencia').select2({
        placeholder: '-- Seleccionar Frecuencia --',
        minimumResultsForSearch: -1,
    }).val({{ $s_prestamo_credito->idprestamo_frecuencia }}).trigger('change');
  
    mostrar_credito_reprogramado();
  
    function mostrar_credito_reprogramado(){
        $.ajax({
            url:  "{{ url('backoffice/tienda/sistema/'.$tienda->id.'/prestamoreprogramacion/'.$s_prestamo_credito->id.'/edit') }}",
            type: 'GET',
            data: {
                view: 'credito_reprogramado',
                fechainicio: $('#fechainicio').val()
            },
            beforeSend: function (data) {
                load('#cont-credito_reprogramado');
            },
            success: function (res) {
                $('#cont-credito_reprogramado').html(res);
            }
        });
    }
  //documento
  
  mostrar_documento("{{url('/public/backoffice/tienda/'.$tienda->id.'/prestamoreprogramacion/'.$s_prestamo_credito->documento)}}",'{{$s_prestamo_credito->documento}}');
  
  subir_archivo({
          input:"#reprogramar_documento"
      }, 
      function(resultado){ 
           mostrar_documento(resultado.archivo);
      }
  );
  
  function mostrar_documento(archivo,imagen=''){
          $('#cont-reprogramar_documento').css('display','none');
          $('#resultado-reprogramar_documento').attr('style','background-image: url('+archivo+')');
          $('#resultado-reprogramar_documento').append('<div id="resultado-reprogramar_documento-cerrar" onclick="limpiar_documento()">x</div>');
          $('#reprogramar_documento_anterior').val(imagen);
  }
  function limpiar_documento(){
          $('#cont-reprogramar_documento').css('display','block');
          $('#resultado-reprogramar_documento').removeAttr('style');
          $('#resultado-reprogramar_documento').css('display','none');
          $('#resultado-reprogramar_documento').html('');
          $('#reprogramar_documento').val(null);
          $('#reprogramar_documento_anterior').val('');
  }

</script>
@endsection