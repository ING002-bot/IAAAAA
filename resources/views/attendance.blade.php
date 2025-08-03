<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Reporte de Asistencias</title>
  <style>
    body { font-family: sans-serif; font-size: 12px; }
    table { width: 100%; border-collapse: collapse; margin-top: 20px; }
    th, td { border: 1px solid #ccc; padding: 6px; text-align: left; }
    th { background-color: #EEE; }
  </style>
</head>
<body>
  <h2>Registro de Asistencias</h2>
  <table>
    <thead>
      <tr>
        <th>Empleado</th>
        <th>Entrada</th>
        <th>Salida</th>
        <th>Registrado el</th>
      </tr>
    </thead>
    <tbody>
      @foreach ($records as $attendance)
        <tr>
          <td>{{ $attendance->user->name }}</td>
          <td>{{ $attendance->clock_in_at ?? '–' }}</td>
          <td>{{ $attendance->clock_out_at ?: '–' }}</td>
          <td>{{ $attendance->created_at->format('d/m/Y H:i') }}</td>
        </tr>
      @endforeach
    </tbody>
  </table>
  <p>Total de registros: {{ $records->count() }}</p>
</body>
</html>
