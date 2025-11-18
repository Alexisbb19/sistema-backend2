<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>{{ $titulo }}</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: Arial, sans-serif;
            font-size: 12px;
            color: #333;
            line-height: 1.6;
        }
        
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            margin-bottom: 30px;
            border-radius: 8px;
        }
        
        .header h1 {
            font-size: 28px;
            margin-bottom: 10px;
        }
        
        .header p {
            font-size: 14px;
            opacity: 0.9;
        }
        
        .info-box {
            background: #f8fafc;
            padding: 15px;
            border-radius: 6px;
            margin-bottom: 20px;
            border-left: 4px solid #3b82f6;
        }
        
        .info-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 8px;
        }
        
        .info-label {
            font-weight: bold;
            color: #64748b;
        }
        
        .info-value {
            color: #1e293b;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
            background: white;
        }
        
        thead {
            background: #f1f5f9;
        }
        
        th {
            padding: 12px;
            text-align: left;
            font-weight: bold;
            color: #475569;
            border-bottom: 2px solid #e2e8f0;
            text-transform: uppercase;
            font-size: 11px;
        }
        
        td {
            padding: 10px 12px;
            border-bottom: 1px solid #f1f5f9;
        }
        
        tbody tr:hover {
            background: #f8fafc;
        }
        
        .text-right {
            text-align: right;
        }
        
        .text-center {
            text-align: center;
        }
        
        .font-bold {
            font-weight: bold;
        }
        
        .stat-card {
            display: inline-block;
            width: 23%;
            background: white;
            border-radius: 8px;
            padding: 15px;
            margin: 5px;
            border: 1px solid #e2e8f0;
            vertical-align: top;
        }
        
        .stat-value {
            font-size: 24px;
            font-weight: bold;
            color: #2563eb;
            margin-bottom: 5px;
        }
        
        .stat-label {
            font-size: 11px;
            color: #64748b;
            text-transform: uppercase;
        }
        
        .footer {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            text-align: center;
            padding: 15px;
            border-top: 1px solid #e2e8f0;
            font-size: 10px;
            color: #94a3b8;
        }
        
        .page-break {
            page-break-after: always;
        }
        
        .section-title {
            font-size: 18px;
            font-weight: bold;
            color: #1e293b;
            margin: 25px 0 15px 0;
            padding-bottom: 8px;
            border-bottom: 2px solid #3b82f6;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>{{ $titulo }}</h1>
        <p>Escuela de Aviación - Sistema de Gestión</p>
        <p>Generado el: {{ $fecha_generacion }}</p>
        @if(isset($periodo))
        <p>Periodo: {{ $periodo }}</p>
        @endif
    </div>

    @if(isset($dashboard))
        <!-- Dashboard General -->
        <div class="section-title">Estadísticas Generales</div>
        
        <div class="info-box">
            <h3 style="margin-bottom: 10px;">Usuarios</h3>
            <div class="info-row">
                <span class="info-label">Total Usuarios:</span>
                <span class="info-value">{{ $dashboard->usuarios->total }}</span>
            </div>
            <div class="info-row">
                <span class="info-label">Alumnos:</span>
                <span class="info-value">{{ $dashboard->usuarios->alumnos }}</span>
            </div>
            <div class="info-row">
                <span class="info-label">Tutores:</span>
                <span class="info-value">{{ $dashboard->usuarios->tutores }}</span>
            </div>
            <div class="info-row">
                <span class="info-label">Activos:</span>
                <span class="info-value">{{ $dashboard->usuarios->activos }}</span>
            </div>
        </div>

        <div class="info-box">
            <h3 style="margin-bottom: 10px;">Avionetas</h3>
            <div class="info-row">
                <span class="info-label">Total Avionetas:</span>
                <span class="info-value">{{ $dashboard->avionetas->total }}</span>
            </div>
            <div class="info-row">
                <span class="info-label">Activas:</span>
                <span class="info-value">{{ $dashboard->avionetas->activas }}</span>
            </div>
            <div class="info-row">
                <span class="info-label">En Mantenimiento:</span>
                <span class="info-value">{{ $dashboard->avionetas->mantenimiento }}</span>
            </div>
            <div class="info-row">
                <span class="info-label">Horas Totales:</span>
                <span class="info-value">{{ number_format($dashboard->avionetas->horas_totales, 2) }} hrs</span>
            </div>
        </div>

        <div class="info-box">
            <h3 style="margin-bottom: 10px;">Vuelos</h3>
            <div class="info-row">
                <span class="info-label">Total Vuelos:</span>
                <span class="info-value">{{ $dashboard->vuelos->total }}</span>
            </div>
            <div class="info-row">
                <span class="info-label">Programados:</span>
                <span class="info-value">{{ $dashboard->vuelos->programados }}</span>
            </div>
            <div class="info-row">
                <span class="info-label">Completados:</span>
                <span class="info-value">{{ $dashboard->vuelos->completados }}</span>
            </div>
            <div class="info-row">
                <span class="info-label">Horas Voladas:</span>
                <span class="info-value">{{ number_format($dashboard->vuelos->horas_voladas, 2) }} hrs</span>
            </div>
        </div>
    @endif

    @if(isset($datos) && count($datos) > 0)
        <div class="section-title">Detalle del Reporte</div>
        
        <table>
            <thead>
                <tr>
                    @if(isset($datos[0]['tutor']))
                        <th>Tutor</th>
                        <th class="text-center">Total Vuelos</th>
                        <th class="text-center">Horas Totales</th>
                        <th class="text-center">Promedio hrs/Vuelo</th>
                    @elseif(isset($datos[0]['alumno']))
                        <th>Alumno</th>
                        <th class="text-center">Total Vuelos</th>
                        <th class="text-center">Horas Totales</th>
                        <th class="text-center">Promedio hrs/Vuelo</th>
                    @elseif(isset($datos[0]['avioneta']))
                        <th>Código</th>
                        <th>Modelo</th>
                        <th class="text-center">Total Vuelos</th>
                        <th class="text-center">Horas Totales</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @foreach($datos as $item)
                    <tr>
                        @if(isset($item['tutor']))
                            <td class="font-bold">{{ $item['tutor']['nombre'] }} {{ $item['tutor']['apellido'] }}</td>
                            <td class="text-center">{{ $item['total_vuelos'] }}</td>
                            <td class="text-center">{{ number_format($item['total_horas'], 2) }} hrs</td>
                            <td class="text-center">{{ number_format($item['promedio_horas'], 2) }} hrs</td>
                        @elseif(isset($item['alumno']))
                            <td class="font-bold">{{ $item['alumno']['nombre'] }} {{ $item['alumno']['apellido'] }}</td>
                            <td class="text-center">{{ $item['total_vuelos'] }}</td>
                            <td class="text-center">{{ number_format($item['total_horas'], 2) }} hrs</td>
                            <td class="text-center">{{ number_format($item['promedio_horas'], 2) }} hrs</td>
                        @elseif(isset($item['avioneta']))
                            <td class="font-bold">{{ $item['avioneta']['codigo'] }}</td>
                            <td>{{ $item['avioneta']['modelo'] }}</td>
                            <td class="text-center">{{ $item['total_vuelos'] }}</td>
                            <td class="text-center">{{ number_format($item['total_horas'], 2) }} hrs</td>
                        @endif
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <div class="footer">
        <p>&copy; {{ date('Y') }} Escuela de Aviación - Sistema de Gestión Aeronáutica</p>
        <p>Documento generado automáticamente</p>
    </div>
</body>
</html>