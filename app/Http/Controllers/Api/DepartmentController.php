<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\DepartmentService;
use App\Services\UserActivityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DepartmentController extends Controller
{
    protected DepartmentService $departmentService;
    protected UserActivityService $userActivityService;

    public function __construct(
        DepartmentService $departmentService,
        UserActivityService $userActivityService
    ) {
        $this->departmentService = $departmentService;
        $this->userActivityService = $userActivityService;
    }

    // /**
    //  * Obtener todos los departamentos con paginación
    //  * 
    //  * Obtiene una lista paginada de todos los departamentos del Perú.
    //  * 
    //  * @group Departamentos
    //  * @queryParam per_page integer Número de departamentos por página. Ejemplo: 10
    //  * @response 200 {
    //  *   "success": true,
    //  *   "message": "Departamentos obtenidos exitosamente",
    //  *   "data": {
    //  *     "current_page": 1,
    //  *     "data": [
    //  *       {
    //  *         "id": 1,
    //  *         "name": "Amazonas",
    //  *         "code": "01",
    //  *         "capital": "Chachapoyas",
    //  *         "latitude": "-6.23170000",
    //  *         "longitude": "-77.86900000",
    //  *         "population": 379384,
    //  *         "area_km2": "39249.13",
    //  *         "is_active": true
    //  *       }
    //  *     ],
    //  *     "total": 25
    //  *   }
    //  * }
    //  */
    public function index(Request $request): JsonResponse
    {
        try {
            $perPage = $request->get('per_page', 15);
            $departments = $this->departmentService->getDepartmentsPaginated($perPage);

            // Registrar actividad del usuario
            $this->userActivityService->logDepartmentQuery([
                'action' => 'index',
                'per_page' => $perPage,
                'total_departments' => $departments['total'] ?? 0,
                'current_page' => $departments['current_page'] ?? 1
            ], $request);

            return response()->json([
                'success' => true,
                'message' => 'Departamentos obtenidos exitosamente',
                'data' => $departments
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al obtener los departamentos',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Lista de activos
     * 
     * Obtiene la lista completa de todos los departamentos del Perú sin paginación.
     * Útil para obtener todos los departamentos de una vez.
     * 
     * @group Departamentos
     * @response 200 {
     *   "success": true,
     *   "message": "Departamentos obtenidos exitosamente",
     *   "data": [
     *     {
     *       "id": 1,
     *       "name": "Amazonas",
     *       "code": "01",
     *       "capital": "Chachapoyas",
     *       "latitude": "-6.23170000",
     *       "longitude": "-77.86900000",
     *       "population": 379384,
     *       "area_km2": "39249.13",
     *       "is_active": true,
     *       "created_at": "2025-10-18T08:47:52.000000Z",
     *       "updated_at": "2025-10-18T08:47:52.000000Z"
     *     },
     *     {
     *       "id": 15,
     *       "name": "Lima",
     *       "code": "15",
     *       "capital": "Lima",
     *       "latitude": "-12.04640000",
     *       "longitude": "-77.04280000",
     *       "population": 9485405,
     *       "area_km2": "34801.59",
     *       "is_active": true,
     *       "created_at": "2025-10-18T08:47:52.000000Z",
     *       "updated_at": "2025-10-18T08:47:52.000000Z"
     *     }
     *   ]
     * }
     */
    public function all(): JsonResponse
    {
        try {
            $departments = $this->departmentService->getAllActiveDepartments();

            // Registrar actividad del usuario
            $this->userActivityService->logDepartmentQuery([
                'action' => 'all',
                'total_departments' => count($departments)
            ], request());

            return response()->json([
                'success' => true,
                'message' => 'Departamentos obtenidos exitosamente',
                'data' => $departments
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al obtener los departamentos',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    // /**
    //  * Obtener un departamento por ID
    //  * 
    //  * Obtiene la información completa de un departamento específico usando su ID.
    //  * 
    //  * @group Departamentos
    //  * @urlParam id integer required ID del departamento. Ejemplo: 15
    //  * @response 200 {
    //  *   "success": true,
    //  *   "message": "Departamento obtenido exitosamente",
    //  *   "data": {
    //  *     "id": 15,
    //  *     "name": "Lima",
    //  *     "code": "15",
    //  *     "capital": "Lima",
    //  *     "latitude": "-12.04640000",
    //  *     "longitude": "-77.04280000",
    //  *     "population": 9485405,
    //  *     "area_km2": "34801.59",
    //  *     "is_active": true,
    //  *     "created_at": "2025-10-18T08:47:52.000000Z",
    //  *     "updated_at": "2025-10-18T08:47:52.000000Z"
    //  *   }
    //  * }
    //  * @response 404 {
    //  *   "success": false,
    //  *   "message": "Departamento no encontrado"
    //  * }
    //  */
    public function show(int $id): JsonResponse
    {
        try {
            $department = $this->departmentService->getDepartmentById($id);

            if (!$department) {
                return response()->json([
                    'success' => false,
                    'message' => 'Departamento no encontrado'
                ], 404);
            }

            return response()->json([
                'success' => true,
                'message' => 'Departamento obtenido exitosamente',
                'data' => $department
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al obtener el departamento',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    // /**
    //  * Obtener un departamento por código
    //  * 
    //  * Obtiene la información completa de un departamento específico usando su código de 2 dígitos.
    //  * 
    //  * @group Departamentos
    //  * @urlParam code string required Código de 2 dígitos del departamento. Ejemplo: 15
    //  * @response 200 {
    //  *   "success": true,
    //  *   "message": "Departamento obtenido exitosamente",
    //  *   "data": {
    //  *     "id": 15,
    //  *     "name": "Lima",
    //  *     "code": "15",
    //  *     "capital": "Lima",
    //  *     "latitude": "-12.04640000",
    //  *     "longitude": "-77.04280000",
    //  *     "population": 9485405,
    //  *     "area_km2": "34801.59",
    //  *     "is_active": true,
    //  *     "created_at": "2025-10-18T08:47:52.000000Z",
    //  *     "updated_at": "2025-10-18T08:47:52.000000Z"
    //  *   }
    //  * }
    //  * @response 404 {
    //  *   "success": false,
    //  *   "message": "Departamento no encontrado"
    //  * }
    //  */
    public function getByCode(string $code): JsonResponse
    {
        try {
            $department = $this->departmentService->getDepartmentByCode($code);

            if (!$department) {
                return response()->json([
                    'success' => false,
                    'message' => 'Departamento no encontrado'
                ], 404);
            }

            return response()->json([
                'success' => true,
                'message' => 'Departamento obtenido exitosamente',
                'data' => $department
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al obtener el departamento',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Buscar por nombre
     * 
     * Busca departamentos que contengan el texto especificado en su nombre.
     * La búsqueda es case-insensitive y busca coincidencias parciales.
     * Si el parámetro "name" está vacío o no se proporciona, devuelve todos los departamentos.
     * 
     * @group Departamentos
     * @queryParam name string Texto a buscar en el nombre del departamento. Si está vacío, devuelve todos los departamentos. Ejemplo: lima
     * @response 200 {
     *   "success": true,
     *   "message": "Búsqueda realizada exitosamente",
     *   "data": [
     *     {
     *       "id": 15,
     *       "name": "Lima",
     *       "code": "15",
     *       "capital": "Lima",
     *       "latitude": "-12.04640000",
     *       "longitude": "-77.04280000",
     *       "population": 9485405,
     *       "area_km2": "34801.59",
     *       "is_active": true,
     *       "created_at": "2025-10-18T08:47:52.000000Z",
     *       "updated_at": "2025-10-18T08:47:52.000000Z"
     *     }
     *   ]
     * }
     */
    public function search(Request $request): JsonResponse
    {
        try {
            $name = $request->get('name');
            
            if (!$name || trim($name) === '') {
                $departments = $this->departmentService->getAllActiveDepartments();
                
                return response()->json([
                    'success' => true,
                    'message' => 'Departamentos obtenidos exitosamente',
                    'data' => $departments
                ]);
            }

            $departments = $this->departmentService->searchDepartmentsByName($name);

            return response()->json([
                'success' => true,
                'message' => 'Búsqueda realizada exitosamente',
                'data' => $departments
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al buscar departamentos',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    // /**
    //  * Obtener departamentos por región
    //  * 
    //  * Obtiene todos los departamentos que pertenecen a una región específica del Perú.
    //  * Las regiones disponibles son: costa, sierra, selva.
    //  * 
    //  * @group Departamentos
    //  * @urlParam region string required Región del Perú. Valores permitidos: costa, sierra, selva. Ejemplo: costa
    //  * @response 200 {
    //  *   "success": true,
    //  *   "message": "Departamentos de la región costa obtenidos exitosamente",
    //  *   "data": [
    //  *     {
    //  *       "id": 7,
    //  *       "name": "Callao",
    //  *       "code": "07",
    //  *       "capital": "Callao",
    //  *       "latitude": "-12.05660000",
    //  *       "longitude": "-77.11810000",
    //  *       "population": 994494,
    //  *       "area_km2": "146.98",
    //  *       "is_active": true,
    //  *       "created_at": "2025-10-18T08:47:52.000000Z",
    //  *       "updated_at": "2025-10-18T08:47:52.000000Z"
    //  *     },
    //  *     {
    //  *       "id": 15,
    //  *       "name": "Lima",
    //  *       "code": "15",
    //  *       "capital": "Lima",
    //  *       "latitude": "-12.04640000",
    //  *       "longitude": "-77.04280000",
    //  *       "population": 9485405,
    //  *       "area_km2": "34801.59",
    //  *       "is_active": true,
    //  *       "created_at": "2025-10-18T08:47:52.000000Z",
    //  *       "updated_at": "2025-10-18T08:47:52.000000Z"
    //  *     }
    //  *   ]
    //  * }
    //  */
    public function getByRegion(string $region): JsonResponse
    {
        try {
            $departments = $this->departmentService->getDepartmentsByRegion($region);

            return response()->json([
                'success' => true,
                'message' => "Departamentos de la región {$region} obtenidos exitosamente",
                'data' => $departments
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al obtener departamentos por región',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    // /**
    //  * Obtener estadísticas de departamentos
    //  * 
    //  * Obtiene estadísticas generales de todos los departamentos del Perú,
    //  * incluyendo totales, departamento más poblado y más grande.
    //  * 
    //  * @group Departamentos
    //  * @response 200 {
    //  *   "success": true,
    //  *   "message": "Estadísticas obtenidas exitosamente",
    //  *   "data": {
    //  *     "total_departments": 25,
    //  *     "total_population": "29381891",
    //  *     "total_area_km2": "1284299.90",
    //  *     "most_populated": {
    //  *       "name": "Lima",
    //  *       "population": 9485405
    //  *     },
    //  *     "largest": {
    //  *       "name": "Loreto",
    //  *       "area_km2": "368851.95"
    //  *     }
    //  *   }
    //  * }
    //  */
    public function statistics(): JsonResponse
    {
        try {
            $statistics = $this->departmentService->getDepartmentStatistics();

            return response()->json([
                'success' => true,
                'message' => 'Estadísticas obtenidas exitosamente',
                'data' => $statistics
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al obtener estadísticas',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    // /**
    //  * Obtener departamentos ordenados por población
    //  * 
    //  * Obtiene todos los departamentos ordenados por población en orden ascendente o descendente.
    //  * 
    //  * @group Departamentos
    //  * @queryParam order string Orden de clasificación. Valores permitidos: asc, desc. Ejemplo: desc
    //  * @response 200 {
    //  *   "success": true,
    //  *   "message": "Departamentos ordenados por población obtenidos exitosamente",
    //  *   "data": [
    //  *     {
    //  *       "id": 15,
    //  *       "name": "Lima",
    //  *       "code": "15",
    //  *       "capital": "Lima",
    //  *       "latitude": "-12.04640000",
    //  *       "longitude": "-77.04280000",
    //  *       "population": 9485405,
    //  *       "area_km2": "34801.59",
    //  *       "is_active": true,
    //  *       "created_at": "2025-10-18T08:47:52.000000Z",
    //  *       "updated_at": "2025-10-18T08:47:52.000000Z"
    //  *     },
    //  *     {
    //  *       "id": 20,
    //  *       "name": "Piura",
    //  *       "code": "20",
    //  *       "capital": "Piura",
    //  *       "latitude": "-5.19450000",
    //  *       "longitude": "-80.63280000",
    //  *       "population": 1856809,
    //  *       "area_km2": "35892.49",
    //  *       "is_active": true,
    //  *       "created_at": "2025-10-18T08:47:52.000000Z",
    //  *       "updated_at": "2025-10-18T08:47:52.000000Z"
    //  *     }
    //  *   ]
    //  * }
    //  */
    public function getByPopulation(Request $request): JsonResponse
    {
        try {
            $order = $request->get('order', 'desc');
            $departments = $this->departmentService->getDepartmentsByPopulation($order);

            return response()->json([
                'success' => true,
                'message' => 'Departamentos ordenados por población obtenidos exitosamente',
                'data' => $departments
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al obtener departamentos por población',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    // /**
    //  * Obtener departamentos ordenados por área
    //  * 
    //  * Obtiene todos los departamentos ordenados por área en km² en orden ascendente o descendente.
    //  * 
    //  * @group Departamentos
    //  * @queryParam order string Orden de clasificación. Valores permitidos: asc, desc. Ejemplo: desc
    //  * @response 200 {
    //  *   "success": true,
    //  *   "message": "Departamentos ordenados por área obtenidos exitosamente",
    //  *   "data": [
    //  *     {
    //  *       "id": 16,
    //  *       "name": "Loreto",
    //  *       "code": "16",
    //  *       "capital": "Iquitos",
    //  *       "latitude": "-3.74910000",
    //  *       "longitude": "-73.25380000",
    //  *       "population": 883510,
    //  *       "area_km2": "368851.95",
    //  *       "is_active": true,
    //  *       "created_at": "2025-10-18T08:47:52.000000Z",
    //  *       "updated_at": "2025-10-18T08:47:52.000000Z"
    //  *     },
    //  *     {
    //  *       "id": 17,
    //  *       "name": "Madre de Dios",
    //  *       "code": "17",
    //  *       "capital": "Puerto Maldonado",
    //  *       "latitude": "-12.59900000",
    //  *       "longitude": "-69.18910000",
    //  *       "population": 141070,
    //  *       "area_km2": "85182.63",
    //  *       "is_active": true,
    //  *       "created_at": "2025-10-18T08:47:52.000000Z",
    //  *       "updated_at": "2025-10-18T08:47:52.000000Z"
    //  *     }
    //  *   ]
    //  * }
    //  */
    public function getByArea(Request $request): JsonResponse
    {
        try {
            $order = $request->get('order', 'desc');
            $departments = $this->departmentService->getDepartmentsByArea($order);

            return response()->json([
                'success' => true,
                'message' => 'Departamentos ordenados por área obtenidos exitosamente',
                'data' => $departments
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al obtener departamentos por área',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
