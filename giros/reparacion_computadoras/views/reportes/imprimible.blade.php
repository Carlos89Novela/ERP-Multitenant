<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>{{ $titulo ?? 'Reporte' }}</title>
<style>
    body { font-family: Arial, Helvetica, sans-serif; margin: 24px; color: #0f172a; font-size: 12px; }
    .top { display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; border-bottom: 2px solid #0f172a; padding-bottom: 10px; }
    h1 { margin: 0; font-size: 18px; }
    .sub { color: #475569; font-size: 11px; margin-top: 4px; }
    .btn-print { background: #0f172a; color: #fff; border: 0; padding: 8px 14px; border-radius: 6px; cursor: pointer; font-weight: bold; }
    table { width: 100%; border-collapse: collapse; margin-top: 12px; }
    th, td { border: 1px solid #cbd5e1; padding: 6px 8px; text-align: left; }
    th { background: #f1f5f9; font-weight: bold; }
    @media print { .no-print { display: none !important; } body { margin: 8px; } }
</style>
</head>
<body>
<div class="top">
    <div>
        <h1>{{ $titulo }}</h1>
        <div class="sub">{{ $subtitulo }}</div>
    </div>
    <div class="no-print">
        <button type="button" class="btn-print" onclick="window.print()">Imprimir / Guardar PDF</button>
    </div>
</div>
<table>
    <thead>
        <tr>
            @foreach(($encabezados ?? []) as $col)
                <th>{{ $col }}</th>
            @endforeach
        </tr>
    </thead>
    <tbody>
        @forelse(($filas ?? []) as $fila)
            <tr>
                @foreach($fila as $celda)
                    <td>{{ $celda }}</td>
                @endforeach
            </tr>
        @empty
            <tr>
                <td colspan="{{ count($encabezados ?? []) ?: 1 }}">Sin registros en el rango seleccionado.</td>
            </tr>
        @endforelse
    </tbody>
</table>
</body>
</html>
