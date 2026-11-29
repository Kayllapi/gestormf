<script>
  (function () {
    const formularios = [document.getElementById('form-result-giro_retiro3'), document.getElementById('form-result-giro_deposito3')];
    const observador = new ResizeObserver(function () {
      if (!formularios.every(function (formulario) { return formulario.isConnected; })) {
        observador.disconnect();
        return;
      }
      const altura = Math.max.apply(null, formularios.map(function (formulario) { return formulario.offsetHeight; }));
      formularios.forEach(function (formulario) { formulario.style.minHeight = altura + 'px'; });
    });
    formularios.forEach(function (formulario) { observador.observe(formulario); });
  })();
</script>
