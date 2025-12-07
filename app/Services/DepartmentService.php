<?php

namespace App\Services;

use App\Models\Department;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class DepartmentService
{
    /**
     * Obtener todos los departamentos activos
     */
    public function getAllActiveDepartments(): Collection
    {
        return Department::active()
            ->orderByName()
            ->get();
    }

    /**
     * Obtener todos los departamentos con paginación
     */
    public function getDepartmentsPaginated(int $perPage = 15): LengthAwarePaginator
    {
        return Department::active()
            ->orderByName()
            ->paginate($perPage);
    }

    /**
     * Obtener un departamento por ID
     */
    public function getDepartmentById(int $id): ?Department
    {
        return Department::active()->find($id);
    }

    /**
     * Obtener un departamento por código
     */
    public function getDepartmentByCode(string $code): ?Department
    {
        return Department::active()
            ->where('code', $code)
            ->first();
    }

    /**
     * Buscar departamentos por nombre
     */
    public function searchDepartmentsByName(string $name): Collection
    {
        return Department::active()
            ->where('name', 'LIKE', "%{$name}%")
            ->orderByName()
            ->get();
    }

    /**
     * Obtener departamentos por región (costa, sierra, selva)
     */
    public function getDepartmentsByRegion(string $region): Collection
    {
        $departments = [];
        
        switch (strtolower($region)) {
            case 'costa':
                $departments = ['Tumbes', 'Piura', 'Lambayeque', 'La Libertad', 'Áncash', 'Lima', 'Ica', 'Arequipa', 'Moquegua', 'Tacna', 'Callao'];
                break;
            case 'sierra':
                $departments = ['Cajamarca', 'Huánuco', 'Pasco', 'Junín', 'Huancavelica', 'Ayacucho', 'Apurímac', 'Cusco', 'Puno'];
                break;
            case 'selva':
                $departments = ['Amazonas', 'San Martín', 'Loreto', 'Ucayali', 'Madre de Dios'];
                break;
        }

        return Department::active()
            ->whereIn('name', $departments)
            ->orderByName()
            ->get();
    }

    /**
     * Obtener estadísticas de departamentos
     */
    public function getDepartmentStatistics(): array
    {
        $totalDepartments = Department::active()->count();
        $totalPopulation = Department::active()->sum('population');
        $totalArea = Department::active()->sum('area_km2');
        
        $mostPopulated = Department::active()
            ->orderBy('population', 'desc')
            ->first();
            
        $largest = Department::active()
            ->orderBy('area_km2', 'desc')
            ->first();

        return [
            'total_departments' => $totalDepartments,
            'total_population' => $totalPopulation,
            'total_area_km2' => $totalArea,
            'most_populated' => $mostPopulated ? [
                'name' => $mostPopulated->name,
                'population' => $mostPopulated->population
            ] : null,
            'largest' => $largest ? [
                'name' => $largest->name,
                'area_km2' => $largest->area_km2
            ] : null
        ];
    }

    /**
     * Obtener departamentos ordenados por población
     */
    public function getDepartmentsByPopulation(string $order = 'desc'): Collection
    {
        return Department::active()
            ->orderBy('population', $order)
            ->get();
    }

    /**
     * Obtener departamentos ordenados por área
     */
    public function getDepartmentsByArea(string $order = 'desc'): Collection
    {
        return Department::active()
            ->orderBy('area_km2', $order)
            ->get();
    }
}
