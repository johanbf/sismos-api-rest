<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\UserActivityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class UserActivityController extends Controller
{
    protected UserActivityService $userActivityService;

    public function __construct(UserActivityService $userActivityService)
    {
        $this->userActivityService = $userActivityService;
    }

    /**
     * @group Actividades de Usuario
     * 
     * Obtiene las actividades del usuario autenticado
     * 
     * @queryParam activity_type string Tipo de actividad a filtrar. Example: earthquake_query
     * @queryParam start_date string Fecha de inicio (YYYY-MM-DD). Example: 2025-01-01
     * @queryParam end_date string Fecha de fin (YYYY-MM-DD). Example: 2025-12-31
     * @queryParam ip_address string Filtrar por dirección IP. Example: 192.168.1.1
     * @queryParam recent_days integer Filtrar por días recientes. Example: 7
     * @queryParam limit integer Límite de resultados. Example: 50
     * 
     * @response 200 {
     *   "success": true,
     *   "data": [
     *     {
     *       "id": 1,
     *       "user_id": 1,
     *       "ip_address": "192.168.1.1",
     *       "activity_type": "earthquake_query",
     *       "activity_data": {
     *         "query_params": {"where": "magnitud >= 4.0"},
     *         "results_count": 15
     *       },
     *       "endpoint": "https://api.example.com/earthquakes",
     *       "user_agent": "Mozilla/5.0...",
     *       "method": "GET",
     *       "activity_date": "2025-10-18T17:40:53.000000Z",
     *       "created_at": "2025-10-18T17:40:53.000000Z",
     *       "updated_at": "2025-10-18T17:40:53.000000Z",
     *       "user": {
     *         "id": 1,
     *         "name": "Usuario Ejemplo",
     *         "email": "usuario@ejemplo.com"
     *       }
     *     }
     *   ],
     *   "message": "Actividades obtenidas exitosamente"
     * }
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'activity_type' => 'nullable|string|in:earthquake_query,department_query,ip_query,login,logout,api_access',
                'start_date' => 'nullable|date_format:Y-m-d',
                'end_date' => 'nullable|date_format:Y-m-d|after_or_equal:start_date',
                'ip_address' => 'nullable|ip',
                'recent_days' => 'nullable|integer|min:1|max:365',
                'limit' => 'nullable|integer|min:1|max:1000'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'data' => null,
                    'message' => 'Parámetros de validación fallidos',
                    'errors' => $validator->errors()
                ], 422);
            }

            $userId = auth('api')->id();
            if (!$userId) {
                return response()->json([
                    'success' => false,
                    'data' => null,
                    'message' => 'Usuario no autenticado'
                ], 401);
            }

            $filters = $request->only([
                'activity_type', 'start_date', 'end_date', 
                'ip_address', 'recent_days', 'limit'
            ]);

            $activities = $this->userActivityService->getUserActivities($userId, $filters);

            return response()->json([
                'success' => true,
                'data' => $activities,
                'message' => 'Actividades obtenidas exitosamente'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'data' => null,
                'message' => 'Error interno del servidor',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * @group Actividades de Usuario
     * @authenticated
     * 
     * Obtiene estadísticas de actividades del usuario autenticado
     * 
     * @queryParam start_date string Fecha de inicio (YYYY-MM-DD). Example: 2025-01-01
     * @queryParam end_date string Fecha de fin (YYYY-MM-DD). Example: 2025-12-31
     * @queryParam recent_days integer Filtrar por días recientes. Example: 30
     * 
     * @response 200 {
     *   "success": true,
     *   "data": {
     *     "total_activities": 150,
     *     "unique_users": 1,
     *     "unique_ips": 3,
     *     "activity_types": {
     *       "earthquake_query": {
     *         "count": 100,
     *         "percentage": 66.67,
     *         "description": "Consulta de sismos"
     *       },
     *       "department_query": {
     *         "count": 50,
     *         "percentage": 33.33,
     *         "description": "Consulta de departamentos"
     *       }
     *     },
     *     "daily_activities": {
     *       "2025-10-18": 25,
     *       "2025-10-17": 20
     *     },
     *     "period": {
     *       "start_date": "2025-10-01",
     *       "end_date": "2025-10-18"
     *     },
     *     "generated_at": "2025-10-18T17:40:53.000000Z"
     *   },
     *   "message": "Estadísticas obtenidas exitosamente"
     * }
     */
    public function statistics(Request $request): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'start_date' => 'nullable|date_format:Y-m-d',
                'end_date' => 'nullable|date_format:Y-m-d|after_or_equal:start_date',
                'recent_days' => 'nullable|integer|min:1|max:365'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'data' => null,
                    'message' => 'Parámetros de validación fallidos',
                    'errors' => $validator->errors()
                ], 422);
            }

            $userId = auth('api')->id();
            if (!$userId) {
                return response()->json([
                    'success' => false,
                    'data' => null,
                    'message' => 'Usuario no autenticado'
                ], 401);
            }

            $filters = $request->only(['start_date', 'end_date', 'recent_days']);
            $filters['user_id'] = $userId;

            $statistics = $this->userActivityService->getActivityStatistics($filters);

            return response()->json([
                'success' => true,
                'data' => $statistics,
                'message' => 'Estadísticas obtenidas exitosamente'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'data' => null,
                'message' => 'Error interno del servidor',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * @group Actividades de Usuario
     * @authenticated
     * 
     * Guarda una nueva actividad del usuario autenticado
     * 
     * 
     * @bodyParam activity_type string required Tipo de actividad. Valores permitidos: earthquake_query, department_query, ip_query, login, logout, api_access. Example: earthquake_query
     * @bodyParam activity_data object optional Datos específicos de la actividad en formato JSON. Example: {"query_params": {"where": "magnitud >= 4.0"}, "results_count": 15}
     * 
     * @response 201 {
     *   "success": true,
     *   "data": {
     *     "id": 1,
     *     "user_id": 1,
     *     "ip_address": "192.168.1.1",
     *     "activity_type": "earthquake_query",
     *     "activity_data": {
     *       "query_params": {"where": "magnitud >= 4.0"},
     *       "results_count": 15
     *     },
     *     "endpoint": "https://api.example.com/user-activities",
     *     "user_agent": "Mozilla/5.0...",
     *     "method": "POST",
     *     "activity_date": "2025-10-18T17:40:53.000000Z",
     *     "created_at": "2025-10-18T17:40:53.000000Z",
     *     "updated_at": "2025-10-18T17:40:53.000000Z"
     *   },
     *   "message": "Actividad guardada exitosamente"
     * }
     * 
     * @response 422 {
     *   "success": false,
     *   "data": null,
     *   "message": "Parámetros de validación fallidos",
     *   "errors": {
     *     "activity_type": ["El campo activity_type es obligatorio."]
     *   }
     * }
     * 
     * @response 401 {
     *   "success": false,
     *   "data": null,
     *   "message": "Usuario no autenticado"
     * }
     */
    public function store(Request $request): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'activity_type' => 'required|string',
                'activity_data' => ''
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'data' => null,
                    'message' => 'Parámetros de validación fallidos',
                    'errors' => $validator->errors()
                ], 422);
            }

            $userId = auth('api')->id();
            if (!$userId) {
                return response()->json([
                    'success' => false,
                    'data' => null,
                    'message' => 'Usuario no autenticado'
                ], 401);
            }

            // Convertir activity_data a array si es necesario (acepta cualquier tipo de dato)
            $activityData = null;
            if ($request->has('activity_data') && $request->activity_data !== null) {
                $rawData = $request->activity_data;
                
                if (is_array($rawData)) {
                    // Si ya es un array, usarlo directamente
                    $activityData = $rawData;
                } elseif (is_string($rawData)) {
                    // Si es un string, intentar decodificarlo como JSON
                    $decoded = json_decode($rawData, true);
                    if (json_last_error() === JSON_ERROR_NONE) {
                        $activityData = $decoded;
                    } else {
                        // Si no es JSON válido, tratarlo como string simple y envolverlo
                        $activityData = ['value' => $rawData];
                    }
                } elseif (is_object($rawData)) {
                    // Si es un objeto, convertirlo a array
                    $activityData = (array) $rawData;
                } else {
                    // Para cualquier otro tipo (int, bool, float, etc.), envolverlo en un array
                    $activityData = ['value' => $rawData];
                }
            }

            try {
                $activity = $this->userActivityService->logActivity(
                    $request->activity_type,
                    $activityData,
                    $request
                );

                return response()->json([
                    'success' => true,
                    'data' => $activity,
                    'message' => 'Actividad guardada exitosamente'
                ], 201);

            } catch (\InvalidArgumentException $e) {
                // Error de validación (tipo de actividad inválido)
                return response()->json([
                    'success' => false,
                    'data' => null,
                    'message' => $e->getMessage(),
                    'valid_types' => array_keys(\App\Services\UserActivityService::ACTIVITY_TYPES)
                ], 422);

            } catch (\RuntimeException $e) {
                // Error al obtener usuario o error de base de datos
                return response()->json([
                    'success' => false,
                    'data' => null,
                    'message' => $e->getMessage(),
                    'error' => config('app.debug') ? $e->getMessage() : 'Error al guardar la actividad'
                ], 500);

            } catch (\Illuminate\Database\QueryException $e) {
                // Error específico de base de datos
                return response()->json([
                    'success' => false,
                    'data' => null,
                    'message' => 'Error de base de datos al guardar la actividad',
                    'error' => config('app.debug') ? $e->getMessage() : 'Error interno del servidor'
                ], 500);

            } catch (\Exception $e) {
                // Cualquier otro error
                return response()->json([
                    'success' => false,
                    'data' => null,
                    'message' => 'Error al guardar la actividad',
                    'error' => config('app.debug') ? $e->getMessage() : 'Error interno del servidor'
                ], 500);
            }

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'data' => null,
                'message' => 'Error interno del servidor',
                'error' => config('app.debug') ? $e->getMessage() : 'Error interno del servidor'
            ], 500);
        }
    }

    /**
     * @group Actividades de Usuario
     * @authenticated
     * 
     * Obtiene actividades por dirección IP
     * 
     * @queryParam ip_address string required Dirección IP a consultar. Example: 192.168.1.1
     * @queryParam activity_type string Tipo de actividad a filtrar. Example: earthquake_query
     * @queryParam start_date string Fecha de inicio (YYYY-MM-DD). Example: 2025-01-01
     * @queryParam end_date string Fecha de fin (YYYY-MM-DD). Example: 2025-12-31
     * @queryParam limit integer Límite de resultados. Example: 50
     * 
     * @response 200 {
     *   "success": true,
     *   "data": [
     *     {
     *       "id": 1,
     *       "user_id": 1,
     *       "ip_address": "192.168.1.1",
     *       "activity_type": "earthquake_query",
     *       "activity_data": {...},
     *       "endpoint": "https://api.example.com/earthquakes",
     *       "user_agent": "Mozilla/5.0...",
     *       "method": "GET",
     *       "activity_date": "2025-10-18T17:40:53.000000Z",
     *       "user": {
     *         "id": 1,
     *         "name": "Usuario Ejemplo",
     *         "email": "usuario@ejemplo.com"
     *       }
     *     }
     *   ],
     *   "message": "Actividades por IP obtenidas exitosamente"
     * }
     */
    public function getByIp(Request $request): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'ip_address' => 'required|ip',
                'activity_type' => 'nullable|string|in:earthquake_query,department_query,ip_query,login,logout,api_access',
                'start_date' => 'nullable|date_format:Y-m-d',
                'end_date' => 'nullable|date_format:Y-m-d|after_or_equal:start_date',
                'limit' => 'nullable|integer|min:1|max:1000'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'data' => null,
                    'message' => 'Parámetros de validación fallidos',
                    'errors' => $validator->errors()
                ], 422);
            }

            $filters = $request->only([
                'activity_type', 'start_date', 'end_date', 'limit'
            ]);

            $activities = $this->userActivityService->getActivitiesByIp(
                $request->ip_address, 
                $filters
            );

            return response()->json([
                'success' => true,
                'data' => $activities,
                'message' => 'Actividades por IP obtenidas exitosamente'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'data' => null,
                'message' => 'Error interno del servidor',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}