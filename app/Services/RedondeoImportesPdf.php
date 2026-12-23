<?php

namespace App\Services;

class RedondeoImportesPdf
{
    public static function aplicar(string $html): string
    {
        return preg_replace_callback('~(<td\b[^>]*>)(.*?)(</td\s*>)~si', function ($celda) {
            $texto = trim(strip_tags($celda[2]));
            if (!preg_match('/^-?(?:\d{1,3}(?:,\d{3})+|\d+)\.\d+$/D', $texto)) {
                return $celda[0];
            }
            $importe = number_format(round((float) str_replace(',', '', $texto), 1), 2, '.', ',');
            $contenido = preg_replace_callback('/(^|>)(\s*)-?(?:\d{1,3}(?:,\d{3})+|\d+)\.\d+(\s*)(?=<|$)/',
                fn ($texto) => $texto[1].$texto[2].$importe.$texto[3], $celda[2], 1);
            return $celda[1].$contenido.$celda[3];
        }, $html);
    }
}
