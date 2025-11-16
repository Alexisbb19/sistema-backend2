<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class Usuario extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $table = 'usuario';
    protected $primaryKey = 'id_usuario';

    protected $fillable = [
        'nombre',
        'apellido',
        'correo',
        'password',
        'telefono',
        'rol',
        'activo',
        'tutor_asignado_id',
        'notas',
    ];

    protected $hidden = [
        'password',
    ];

    protected $casts = [
        'activo' => 'boolean',
    ];

    // Accessor para obtener nombre completo
    public function getNombreCompletoAttribute()
    {
        return "{$this->nombre} {$this->apellido}";
    }

    // Verificar si el usuario tiene un rol específico
    public function esAdministrador()
    {
        return $this->rol === 'Administrador';
    }

    public function esTutor()
    {
        return $this->rol === 'Tutor';
    }

    public function esAlumno()
    {
        return $this->rol === 'Alumno';
    }

    // Relación: Tutor asignado (para alumnos)
    public function tutorAsignado()
    {
        return $this->belongsTo(Usuario::class, 'tutor_asignado_id', 'id_usuario');
    }

    // Relación: Alumnos asignados (para tutores)
    public function alumnosAsignados()
    {
        return $this->hasMany(Usuario::class, 'tutor_asignado_id', 'id_usuario');
    }

    public function vuelosComoAlumno()
    {
        return $this->hasMany(Vuelo::class, 'alumno_id', 'id_usuario');
    }

    public function vuelosComoTutor()
    {
        return $this->hasMany(Vuelo::class, 'tutor_id', 'id_usuario');
    }

    public function notificaciones()
    {
        return $this->hasMany(Notificacion::class, 'usuario_id', 'id_usuario');
    }

     // NUEVAS RELACIONES
    public function disponibilidad()
    {
        return $this->hasMany(DisponibilidadTutor::class, 'tutor_id', 'id_usuario');
    }

    public function reportesFallas()
    {
        return $this->hasMany(ReporteFalla::class, 'reportado_por', 'id_usuario');
    }


    // Scopes para filtrar por rol
    public function scopeAdministradores($query)
    {
        return $query->where('rol', 'Administrador');
    }

    public function scopeTutores($query)
    {
        return $query->where('rol', 'Tutor');
    }

    public function scopeAlumnos($query)
    {
        return $query->where('rol', 'Alumno');
    }

    public function scopeActivos($query)
    {
        return $query->where('activo', true);
    }
}