<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Department extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'code',
        'capital',
        'latitude',
        'longitude',
        'population',
        'area_km2',
        'is_active'
    ];

    protected $casts = [
        'latitude' => 'decimal:8',
        'longitude' => 'decimal:8',
        'area_km2' => 'decimal:2',
        'is_active' => 'boolean'
    ];

    /**
     * Scope para obtener solo departamentos activos
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope para ordenar por nombre
     */
    public function scopeOrderByName($query)
    {
        return $query->orderBy('name');
    }
}
