  function buscarcliente(alIngresar = false){
    function abrirBuscador(){
      $('#exampleModal').modal('show');
      setTimeout(function () { $('#idclientesearch').select2('open'); }, 500);
    }

    $.ajax({
      url: "{{url('backoffice/'.$tienda->id.'/cobranzacuota/validar_caja_pendiente')}}",
      type: 'GET',
      success: function (res) {
        if (res.mensaje_caja_pendiente) {
          modal({ route: "{{url('backoffice/'.$tienda->id.'/inicio/create?view=alerta')}}&mensaje=" + encodeURIComponent(res.mensaje_caja_pendiente), size: 'modal-sm' });
          return;
        }
        if (!alIngresar) {
          abrirBuscador();
          return;
        }
        $.ajax({
          url: "{{url('backoffice/'.$tienda->id.'/reporteconsolidadoopecaja/0/edit?view=validar_limites')}}",
          type: 'GET',
          data: { corte: @json(now()->toDateString()) },
          success: function (limite) {
            if (!limite.mensaje) {
              abrirBuscador();
              return;
            }
            modal({ route: "{{url('backoffice/'.$tienda->id.'/inicio/create?view=alerta')}}&mensaje=" + encodeURIComponent(limite.mensaje), size: 'modal-sm' });
            $('.modal[id^="mx-modal"]').last().one('hide.bs.modal', function () {
              setTimeout(abrirBuscador, 350);
            });
          },
          error: function () { abrirBuscador(); }
        });
      },
      error: function () {
        modal({ route: "{{url('backoffice/'.$tienda->id.'/inicio/create?view=alerta')}}&mensaje=" + encodeURIComponent('No se pudo verificar el estado de caja. Intente nuevamente.'), size: 'modal-sm' });
      }
    });
  }