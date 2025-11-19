<?php
// routes/api.php
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\UsuarioController;
use App\Http\Controllers\Api\AvionetaController;
use App\Http\Controllers\Api\VueloController;
use App\Http\Controllers\Api\NotificacionController;
use App\Http\Controllers\Api\ReporteController;
use App\Http\Controllers\Api\BitacoraController;
use App\Http\Controllers\Api\TutorAlumnoController;
use App\Http\Controllers\Api\TutorDisponibilidadController;
use App\Http\Controllers\Api\AlumnoController;


// Rutas públicas
Route::post('/login', [AuthController::class, 'login']);

// Rutas protegidas
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);
    
    // Notificaciones (disponible para todos los usuarios autenticados)
    Route::get('notificaciones', [NotificacionController::class, 'index']);
    Route::get('notificaciones/no-leidas/count', [NotificacionController::class, 'contarNoLeidas']);
    Route::post('notificaciones/{id}/marcar-leida', [NotificacionController::class, 'marcarComoLeida']);
    Route::post('notificaciones/marcar-todas-leidas', [NotificacionController::class, 'marcarTodasComoLeidas']);
    Route::delete('notificaciones/{id}', [NotificacionController::class, 'destroy']);
    
    // Rutas de Administrador
    Route::middleware('checkRole:Administrador')->group(function () {
        // Gestión de Usuarios
        Route::apiResource('usuarios', UsuarioController::class);
        Route::get('usuarios-tutores', [UsuarioController::class, 'getTutores']);
        Route::get('usuarios-alumnos', [UsuarioController::class, 'getAlumnos']);
        Route::post('usuarios/{id}/activate', [UsuarioController::class, 'activate']);
        Route::get('usuarios-estadisticas', [UsuarioController::class, 'estadisticas']);
        
        // Gestión de Avionetas
        Route::apiResource('avionetas', AvionetaController::class);
        Route::post('avionetas/{id}/cambiar-estado', [AvionetaController::class, 'cambiarEstado']);
        Route::get('avionetas-estadisticas', [AvionetaController::class, 'estadisticas']);
        
        // Gestión de Vuelos
        Route::apiResource('vuelos', VueloController::class);
        Route::post('vuelos/{id}/cambiar-estado', [VueloController::class, 'cambiarEstado']);
        Route::get('vuelos-estadisticas', [VueloController::class, 'estadisticas']);

        // Nuevas rutas para búsqueda/autocompletado
        Route::get('buscar-usuarios', [VueloController::class, 'buscarUsuarios']);
        Route::get('buscar-avionetas', [VueloController::class, 'buscarAvionetas']);
        
        // Reportes y Dashboard
        Route::get('reportes/dashboard', [ReporteController::class, 'dashboard']);
        Route::get('reportes/vuelos-por-tutor', [ReporteController::class, 'vuelosPorTutor']);
        Route::get('reportes/vuelos-por-alumno', [ReporteController::class, 'vuelosPorAlumno']);
        Route::get('reportes/uso-avionetas', [ReporteController::class, 'usoAvionetas']);
        Route::get('reportes/mapa-calor-horarios', [ReporteController::class, 'mapaCalorHorarios']);
        Route::get('reportes/vuelos-por-mes', [ReporteController::class, 'vuelosPorMes']);
        Route::get('reportes/estado-flota', [ReporteController::class, 'estadoFlota']);
        Route::get('reportes/top-alumnos', [ReporteController::class, 'topAlumnos']);
        Route::get('reportes/tendencia-vuelos', [ReporteController::class, 'tendenciaVuelos']);

        // Nuevas rutas para exportación
        Route::middleware(['auth:sanctum', 'checkRole:Administrador'])
        ->get('/reportes/exportar-pdf', [ReporteController::class, 'exportarPDF']);

        Route::middleware(['auth:sanctum', 'checkRole:Administrador'])
        ->get('reportes/exportar-excel', [ReporteController::class, 'exportarExcel']);
    });
    
    Route::middleware('checkRole:Tutor')->group(function () {
        // Vuelos del tutor
        Route::get('tutor/mis-vuelos', [VueloController::class, 'misVuelos']);
        Route::put('tutor/vuelos/{id}/estado', [VueloController::class, 'actualizarEstadoTutor']);

        // Bitácora de vuelos
        Route::get('tutor/bitacora/vuelo/{vueloId}', [BitacoraController::class, 'show']);
        Route::post('tutor/bitacora/vuelo/{vueloId}', [BitacoraController::class, 'store']);
        Route::get('tutor/bitacora/alumno/{alumnoId}', [BitacoraController::class, 'historialAlumno']);
        Route::get('tutor/maniobras', [BitacoraController::class, 'listarManiobras']);

        
        // Alumnos
        Route::get('tutor/mis-alumnos', [TutorAlumnoController::class, 'misAlumnos']);
        Route::get('tutor/alumno/{alumnoId}/progreso', [TutorAlumnoController::class, 'progresoAlumno']);

        // Disponibilidad
        Route::get('tutor/disponibilidad', [TutorDisponibilidadController::class, 'getDisponibilidad']);
        Route::post('tutor/disponibilidad', [TutorDisponibilidadController::class, 'updateDisponibilidad']);

        // Reportes de fallas
        Route::get('tutor/reportes-fallas', [TutorDisponibilidadController::class, 'misReportes']);
        Route::get('tutor/reportes-fallas/{id}', [TutorDisponibilidadController::class, 'verReporte']);
        Route::post('tutor/reportar-falla', [TutorDisponibilidadController::class, 'reportarFalla']);
        
        // Avionetas disponibles para reportar
        Route::get('tutor/avionetas-disponibles', [AvionetaController::class, 'index']);
    });
    
    Route::middleware('checkRole:Alumno')->group(function () {
        // Rutas solo para alumnos
        // Dashboard y estadísticas
        Route::get('alumno/dashboard', [AlumnoController::class, 'dashboard']);
        Route::get('alumno/mi-progreso', [AlumnoController::class, 'miProgreso']);
        
        // Horario y vuelos
        Route::get('alumno/horario-semanal', [AlumnoController::class, 'horarioSemanal']);
        Route::get('alumno/historial-vuelos', [AlumnoController::class, 'historialVuelos']);
        Route::get('alumno/vuelo/{id}', [AlumnoController::class, 'verVuelo']);
        
        // Bitácoras
        Route::get('alumno/bitacora/{vueloId}', [AlumnoController::class, 'verBitacora']);
    });
});