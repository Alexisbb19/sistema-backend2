?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <style>
        body {
            font-family: Arial, sans-serif;
            line-height: 1.6;
            color: #333;
            max-width: 600px;
            margin: 0 auto;
            padding: 20px;
        }
        .header {
            background: linear-gradient(135deg, #ec4899, #db2777);
            color: white;
            padding: 30px;
            border-radius: 10px 10px 0 0;
            text-align: center;
        }
        .content {
            background: #f9fafb;
            padding: 30px;
            border-radius: 0 0 10px 10px;
        }
        .info-box {
            background: white;
            padding: 20px;
            border-radius: 8px;
            margin: 20px 0;
            border-left: 4px solid #ec4899;
        }
        .info-item {
            margin: 10px 0;
        }
        .label {
            font-weight: bold;
            color: #6b7280;
            font-size: 14px;
        }
        .value {
            color: #1f2937;
            font-size: 16px;
        }
        .footer {
            text-align: center;
            margin-top: 30px;
            color: #6b7280;
            font-size: 12px;
        }
        .button {
            display: inline-block;
            padding: 12px 30px;
            background: #ec4899;
            color: white;
            text-decoration: none;
            border-radius: 6px;
            margin: 20px 0;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>{{ $tipo === 'asignado' ? '✈️ Nuevo Vuelo Asignado' : ($tipo === 'modificado' ? '📝 Vuelo Modificado' : '❌ Vuelo Cancelado') }}</h1>
    </div>
    
    <div class="content">
        <p>Hola <strong>{{ $alumno->nombre }} {{ $alumno->apellido }}</strong>,</p>
        
        @if($tipo === 'asignado')
            <p>Se te ha asignado un nuevo vuelo de práctica.</p>
        @elseif($tipo === 'modificado')
            <p>Se han realizado cambios en tu vuelo programado.</p>
        @else
            <p>Tu vuelo programado ha sido cancelado.</p>
        @endif
        
        <div class="info-box">
            <h3>Detalles del Vuelo:</h3>
            
            <div class="info-item">
                <span class="label">📅 Fecha:</span>
                <span class="value">{{ \Carbon\Carbon::parse($vuelo->fecha)->locale('es')->isoFormat('dddd, D [de] MMMM [de] YYYY') }}</span>
            </div>
            
            <div class="info-item">
                <span class="label">🕐 Hora:</span>
                <span class="value">{{ $vuelo->hora_inicio }}</span>
            </div>
            
            <div class="info-item">
                <span class="label">👨‍✈️ Tutor:</span>
                <span class="value">{{ $vuelo->tutor->nombre }} {{ $vuelo->tutor->apellido }}</span>
            </div>
            
            <div class="info-item">
                <span class="label">✈️ Avioneta:</span>
                <span class="value">{{ $vuelo->avioneta->codigo }} - {{ $vuelo->avioneta->modelo }}</span>
            </div>
            
            @if($vuelo->observaciones)
            <div class="info-item">
                <span class="label">📝 Observaciones:</span>
                <span class="value">{{ $vuelo->observaciones }}</span>
            </div>
            @endif
        </div>
        
        @if($tipo !== 'cancelado')
        <center>
            <a href="{{ config('app.frontend_url') }}/alumno/mis-vuelos" class="button">
                Ver en la Plataforma
            </a>
        </center>
        @endif
        
        <p style="margin-top: 20px;">
            @if($tipo === 'asignado')
                Prepárate para tu vuelo y no olvides llegar con 15 minutos de anticipación.
            @elseif($tipo === 'modificado')
                Por favor, verifica los nuevos detalles de tu vuelo.
            @else
                Si tienes alguna duda sobre la cancelación, contacta a tu tutor.
            @endif
        </p>
    </div>
    
    <div class="footer">
        <p>Este es un correo automático, por favor no responder.</p>
        <p>&copy; {{ date('Y') }} Sistema de Gestión de Escuela de Aviación</p>
    </div>
</body>
</html>

<?php