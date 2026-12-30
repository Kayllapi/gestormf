<table style="width:100%">
    <thead>
        <tr></tr>
        <tr>
            <th></th>
            <th style="font-weight: 900; text-align: center; font-size: 12px; " colspan="15">
              {{ $titulo }}
            </th>
        </tr>
    
        <tr>
            <th></th>
            <th style="font-weight: 900;">Agencia:</th>
            <th style="font-weight: 900;" colspan="14">{{ $agencia?$agencia->nombreagencia:'TODA LAS AGENCIAS' }}</th>
        </tr>
        <tr>
            <th></th>
            <th style="font-weight: 900;">Forma de Crédito:</th>
            <th style="font-weight: 900;" colspan="14">{{ $idformacredito!=0?$idformacredito:'TODO' }}</th>
        </tr>
        <tr>
            <th></th>
            <th style="font-weight: 900;">Ejecutivo:</th>
            <th style="font-weight: 900;" colspan="14">{{ $asesor?$asesor->usuario:'TODO' }}</th>
        </tr>
        <tr></tr>
        <tr>
                  <td></td>
                  <td style="border-top: 2px solid #000;border-bottom: 2px solid #000;text-align:center">N°</td>
                  <td style="border-top: 2px solid #000;border-bottom: 2px solid #000;text-align:center">Cod. Cliente</td>
                  <td style="border-top: 2px solid #000;border-bottom: 2px solid #000;text-align:center">DOC</td>
                  <td style="border-top: 2px solid #000;border-bottom: 2px solid #000;text-align:center">Nombre</td>
                  <td style="border-top: 2px solid #000;border-bottom: 2px solid #000;text-align:center">Ejec. Origen</td>
                  <td style="border-top: 2px solid #000;border-bottom: 2px solid #000;text-align:center">Saldo C. (S/.)</td>
                  <td style="border-top: 2px solid #000;border-bottom: 2px solid #000;text-align:center">F. Pago</td>
                  <td style="border-top: 2px solid #000;border-bottom: 2px solid #000;text-align:center">Cuotas</td>
                  <td style="border-top: 2px solid #000;border-bottom: 2px solid #000;text-align:center">Form. C.</td>
                  <td style="border-top: 2px solid #000;border-bottom: 2px solid #000;text-align:center">Producto</td>
                  <td style="border-top: 2px solid #000;border-bottom: 2px solid #000;text-align:center">F. Cancelación / F. Registro</td>
                  <td style="border-top: 2px solid #000;border-bottom: 2px solid #000;text-align:center">Telefóno</td>
                  <td style="border-top: 2px solid #000;border-bottom: 2px solid #000;text-align:center">Direc/Domicilio</td>
                  <td style="border-top: 2px solid #000;border-bottom: 2px solid #000;text-align:center">Direc/Negocio</td>
                  <td style="border-top: 2px solid #000;border-bottom: 2px solid #000;text-align:center">Motivo (D. Global)</td>
        </tr>
    </thead>
    <tbody>
        @foreach($users as $value)
            <tr>
                <td></td>
                <td>{{ $value['orden'] }}</td>
                <td>C{{ $value['codigo'] }}</td>
                <td>{{ $value['doc'] }}</td>
                <td>{{ $value['nombre'] }}</td>
                <td>{{ $value['asesororigen'] }}</td>
                <td>{{ $value['saldo'] }}</td>
                <td>{{ $value['formapago'] }}</td>
                <td>{{ $value['cuota'] }}</td>
                <td>{{ $value['fomac'] }}</td>
                <td>{{ $value['producto'] }}</td>
                <td>
                    {{ strip_tags($value['fechacancelado']) }}
                </td>
                <td>{{ $value['telefono'] }}</td>
                <td>{{ $value['direcciondomicilio'] }}</td>
                <td>{{ $value['direccionnegocio'] }}</td>
                <td>{{ $value['motivo'] }}</td>
            </tr>
        @endforeach
        <tr>
            <td></td>
            @for($i = 0; $i < 15; $i++)
                <td style="border-top: 2px solid #000;"></td>
            @endfor
        </tr>
    </tbody>
</table>
