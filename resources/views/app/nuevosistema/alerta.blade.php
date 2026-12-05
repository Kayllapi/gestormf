<div class="modal-header" data-cerrar-con-escape>
    <h5 class="modal-title">Alerta</h5>
    <button type="button" class="btn-close" id="modal-close-usuario-autorizacion" data-bs-dismiss="modal" aria-label="Close"></button>
</div>
<div class="modal-body">
    <div class="alert alert-danger">
        <i class="fa-solid fa-triangle-exclamation"></i>
        @php
            $mensaje = preg_replace_callback(
                '/(?<![\w-])(\d{4})-(\d{2})-(\d{2})(?![\d-])/',
                static function ($fecha) {
                    return checkdate((int) $fecha[2], (int) $fecha[3], (int) $fecha[1])
                        ? $fecha[3].'-'.$fecha[2].'-'.$fecha[1]
                        : $fecha[0];
                },
                $mensaje
            );
        @endphp
        <b>{{$mensaje}}</b>
    </div>
</div>
