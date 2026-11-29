<?php

namespace Tests\Unit;

use App\Services\RedondeoImportesPdf;
use PHPUnit\Framework\TestCase;

class RedondeoImportesPdfTest extends TestCase
{
    public function test_redondea_importes_sin_alterar_fechas_codigos_ni_estilos(): void
    {
        $html = '<table><tr><td><b style="font-size:1.25px">10.26</b></td><td>-3.14</td><td>29/11/2026</td><td>C00000123</td><td>10.26 %</td><td>123</td></tr></table>';
        $this->assertSame('<table><tr><td><b style="font-size:1.25px">10.30</b></td><td>-3.10</td><td>29/11/2026</td><td>C00000123</td><td>10.26 %</td><td>123</td></tr></table>', RedondeoImportesPdf::aplicar($html));
    }
}
