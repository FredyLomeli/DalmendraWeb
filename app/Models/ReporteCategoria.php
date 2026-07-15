<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReporteCategoria extends Model
{
    protected $table = 'reportes_categorias';

    protected $fillable = [
        'payload',
        'checksum',
        'fecha_generacion',
    ];

    protected $casts = [
        'fecha_generacion' => 'datetime',
    ];

    /**
     * Obtiene la única fila del reporte (siempre id = 1).
     */
    public static function actual(): ?self
    {
        return static::find(1);
    }

    /**
     * Devuelve el payload ya decodificado como array.
     */
    public function data(): array
    {
        return json_decode($this->payload, true) ?? [];
    }
}
