<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ReporteFalla extends Model
{
    use HasFactory;

    protected $table = 'reporte_falla';
    protected $primaryKey = 'id_reporte';

    protected $fillable = [
        'avioneta_id',
        'reportado_por',
        'tipo_falla',
        'severidad',
        'descripcion',
        'requiere_atencion_inmediata',
        'estado',
        'notas_resolucion',
        'fecha_resolucion',
    ];

    protected $casts = [
        'requiere_atencion_inmediata' => 'boolean',
        'fecha_resolucion' => 'datetime',
    ];

    public function avioneta()
    {
        return $this->belongsTo(Avioneta::class, 'avioneta_id', 'id_avioneta');
    }

    public function reportadoPor()
    {
        return $this->belongsTo(Usuario::class, 'reportado_por', 'id_usuario');
    }

    // Verificar si está resuelto
    public function estaResuelto()
    {
        return $this->estado === 'Resuelto';
    }

    // Scopes
    public function scopeReportados($query)
    {
        return $query->where('estado', 'Reportado');
    }

    public function scopeCriticos($query)
    {
        return $query->where('severidad', 'Crítica')
                    ->orWhere('requiere_atencion_inmediata', true);
    }
}