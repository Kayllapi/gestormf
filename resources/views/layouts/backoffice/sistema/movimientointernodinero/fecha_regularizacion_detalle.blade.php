<div class="row">
  <label class="col-sm-4 col-form-label" style="text-align: right;">Fecha <span style="background-color: #ffc107;">Regul.</span> Cierre:</label>
  <div class="col-sm-8">
    <input type="date" class="form-control" value="{{ $movimientointernodinero->fecharegularizacion ? \Carbon\Carbon::parse($movimientointernodinero->fecharegistro)->format('Y-m-d') : '' }}" disabled>
  </div>
</div>
