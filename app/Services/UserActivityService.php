<?php

namespace App\Services;

use App\Models\UserActivity;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;
use Tymon\JWTAuth\Facades\JWTAuth;

class UserActivityService
{
    /**
     * Tipos de actividad disponibles
     */
    public const ACTIVITY_TYPES = [
        'earthquake_query' => 'Consulta de sismos',
        'department_query' => 'Consulta de departamentos',
        'ip_query' => 'Consulta de IP',
        'login' => 'Inicio de sesión',
        'logout' => 'Cierre de sesión',
        'api_access' => 'Acceso a API',
    ];

    /**
     * Registra una actividad del usuario
     *
     * @param string $activityType Tipo de actividad
     * @param array|null $activityData Datos específicos de la actividad
     * @param Request|null $request Request HTTP (opcional)
     * @param User|null $user Usuario específico (opcional, si no se proporciona se obtiene del token)
     * @return UserActivity|null
     */
    public function logActivity(
        string $activityType,
        ?array $activityData = null,
        ?Request $request = null,
        ?User $user = null
    ): ?UserActivity {
        // Obtener usuario
        $user = $user ?? $this->getUserFromToken();
        if (!$user) {
            Log::warning('No se pudo obtener el usuario para registrar la actividad');
            throw new \RuntimeException('No se pudo obtener el usuario para registrar la actividad');
        }

        try {
            // Obtener información de la request
            $requestInfo = $this->extractRequestInfo($request);

            // Crear registro de actividad
            $activity = UserActivity::create([
                'user_id' => $user->id,
                'ip_address' => $requestInfo['ip_address'],
                'activity_type' => $activityType,
                'activity_data' => $activityData,
                'endpoint' => $requestInfo['endpoint'],
                'user_agent' => $requestInfo['user_agent'],
                'method' => $requestInfo['method'],
                'request_params' => $requestInfo['request_params'],
                'activity_date' => now(),
            ]);

            Log::info('Actividad de usuario registrada', [
                'user_id' => $user->id,
                'activity_type' => $activityType,
                'ip_address' => $requestInfo['ip_address'],
                'endpoint' => $requestInfo['endpoint']
            ]);

            return $activity;

        } catch (\Illuminate\Database\QueryException $e) {
            Log::error('Error de base de datos al registrar actividad de usuario: ' . $e->getMessage(), [
                'activity_type' => $activityType,
                'user_id' => $user->id,
                'sql' => $e->getSql(),
                'bindings' => $e->getBindings(),
                'trace' => $e->getTraceAsString()
            ]);
            throw new \RuntimeException('Error de base de datos al guardar la actividad: ' . $e->getMessage(), 0, $e);
        } catch (\Exception $e) {
            Log::error('Error al registrar actividad de usuario: ' . $e->getMessage(), [
                'activity_type' => $activityType,
                'user_id' => $user->id,
                'trace' => $e->getTraceAsString()
            ]);
            throw $e;
        }
    }

    /**
     * Registra una consulta de sismo
     *
     * @param array $earthquakeData Datos del sismo consultado
     * @param Request|null $request Request HTTP
     * @param User|null $user Usuario específico
     * @return UserActivity|null
     */
    public function logEarthquakeQuery(
        array $earthquakeData,
        ?Request $request = null,
        ?User $user = null
    ): ?UserActivity {
        return $this->logActivity(
            'earthquake_query',
            $earthquakeData,
            $request,
            $user
        );
    }

    /**
     * Registra una consulta de departamento
     *
     * @param array $departmentData Datos del departamento consultado
     * @param Request|null $request Request HTTP
     * @param User|null $user Usuario específico
     * @return UserActivity|null
     */
    public function logDepartmentQuery(
        array $departmentData,
        ?Request $request = null,
        ?User $user = null
    ): ?UserActivity {
        return $this->logActivity(
            'department_query',
            $departmentData,
            $request,
            $user
        );
    }

    /**
     * Registra una consulta de IP
     *
     * @param array $ipData Datos de IP consultados
     * @param Request|null $request Request HTTP
     * @param User|null $user Usuario específico
     * @return UserActivity|null
     */
    public function logIpQuery(
        array $ipData,
        ?Request $request = null,
        ?User $user = null
    ): ?UserActivity {
        return $this->logActivity(
            'ip_query',
            $ipData,
            $request,
            $user
        );
    }

    /**
     * Obtiene las actividades de un usuario
     *
     * @param int $userId ID del usuario
     * @param array $filters Filtros adicionales
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getUserActivities(int $userId, array $filters = [])
    {
        $query = UserActivity::byUser($userId)
            ->with('user:id,name,email')
            ->orderBy('activity_date', 'desc');

        // Aplicar filtros
        if (isset($filters['activity_type'])) {
            $query->byActivityType($filters['activity_type']);
        }

        if (isset($filters['start_date']) && isset($filters['end_date'])) {
            $query->byDateRange($filters['start_date'], $filters['end_date']);
        }

        if (isset($filters['ip_address'])) {
            $query->byIpAddress($filters['ip_address']);
        }

        if (isset($filters['recent_days'])) {
            $query->recent($filters['recent_days']);
        }

        if (isset($filters['limit'])) {
            $query->limit($filters['limit']);
        }

        return $query->get();
    }

    /**
     * Obtiene estadísticas de actividades
     *
     * @param array $filters Filtros para las estadísticas
     * @return array
     */
    public function getActivityStatistics(array $filters = []): array
    {
        try {
            $query = UserActivity::query();

            // Aplicar filtros
            if (isset($filters['user_id'])) {
                $query->byUser($filters['user_id']);
            }

            if (isset($filters['start_date']) && isset($filters['end_date'])) {
                $query->byDateRange($filters['start_date'], $filters['end_date']);
            }

            if (isset($filters['recent_days'])) {
                $query->recent($filters['recent_days']);
            }

            $activities = $query->get();

            // Calcular estadísticas
            $totalActivities = $activities->count();
            $activityTypes = $activities->groupBy('activity_type');
            $uniqueUsers = $activities->pluck('user_id')->unique()->count();
            $uniqueIps = $activities->pluck('ip_address')->unique()->count();

            $typeStats = [];
            foreach ($activityTypes as $type => $typeActivities) {
                $typeStats[$type] = [
                    'count' => $typeActivities->count(),
                    'percentage' => $totalActivities > 0 ? round(($typeActivities->count() / $totalActivities) * 100, 2) : 0,
                    'description' => self::ACTIVITY_TYPES[$type] ?? $type
                ];
            }

            // Actividades por día
            $dailyStats = $activities->groupBy(function ($activity) {
                return $activity->activity_date->format('Y-m-d');
            })->map(function ($dayActivities) {
                return $dayActivities->count();
            });

            return [
                'total_activities' => $totalActivities,
                'unique_users' => $uniqueUsers,
                'unique_ips' => $uniqueIps,
                'activity_types' => $typeStats,
                'daily_activities' => $dailyStats,
                'period' => [
                    'start_date' => $filters['start_date'] ?? $activities->min('activity_date')?->format('Y-m-d'),
                    'end_date' => $filters['end_date'] ?? $activities->max('activity_date')?->format('Y-m-d'),
                ],
                'generated_at' => now()->toISOString()
            ];

        } catch (\Exception $e) {
            Log::error('Error al calcular estadísticas de actividades: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Obtiene el usuario desde el token JWT
     *
     * @return User|null
     */
    private function getUserFromToken(): ?User
    {
        try {
            if (Auth::check()) {
                return Auth::user();
            }

            // Intentar obtener desde JWT
            $token = JWTAuth::getToken();
            if ($token) {
                $user = JWTAuth::parseToken()->authenticate();
                return $user;
            }

            return null;
        } catch (\Exception $e) {
            Log::debug('Error al obtener usuario desde token: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Extrae información relevante de la request
     *
     * @param Request|null $request
     * @return array
     */
    private function extractRequestInfo(?Request $request): array
    {
        if (!$request) {
            return [
                'ip_address' => null,
                'endpoint' => null,
                'user_agent' => null,
                'method' => null,
                'request_params' => null,
            ];
        }

        // Obtener IP del cliente desde el header x-client-ip
        $clientIp = $request->header('x-client-ip') ?? $request->ip();

        // Truncar endpoint y user_agent si son muy largos (endpoint: 1000, user_agent: 500)
        $endpoint = $request->fullUrl();
        $userAgent = $request->userAgent();

        return [
            'ip_address' => $clientIp,
            'endpoint' => $endpoint ? mb_substr($endpoint, 0, 1000) : null,
            'user_agent' => $userAgent ? mb_substr($userAgent, 0, 500) : null,
            'method' => $request->method(),
            'request_params' => $this->sanitizeRequestParams($request->all()),
        ];
    }

    /**
     * Sanitiza los parámetros de la request para evitar datos sensibles
     *
     * @param array $params
     * @return array
     */
    private function sanitizeRequestParams(array $params): array
    {
        $sensitiveKeys = ['password', 'token', 'secret', 'key', 'authorization'];
        
        foreach ($sensitiveKeys as $key) {
            if (isset($params[$key])) {
                $params[$key] = '[REDACTED]';
            }
        }

        return $params;
    }

    /**
     * Limpia actividades antiguas
     *
     * @param int $daysToKeep Días de actividades a mantener
     * @return int Número de registros eliminados
     */
    public function cleanOldActivities(int $daysToKeep = 90): int
    {
        try {
            $cutoffDate = now()->subDays($daysToKeep);
            
            $deletedCount = UserActivity::where('activity_date', '<', $cutoffDate)->delete();
            
            Log::info("Actividades antiguas limpiadas", [
                'deleted_count' => $deletedCount,
                'cutoff_date' => $cutoffDate->format('Y-m-d H:i:s'),
                'days_kept' => $daysToKeep
            ]);

            return $deletedCount;
        } catch (\Exception $e) {
            Log::error('Error al limpiar actividades antiguas: ' . $e->getMessage());
            return 0;
        }
    }

    /**
     * Obtiene actividades por IP
     *
     * @param string $ipAddress
     * @param array $filters
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getActivitiesByIp(string $ipAddress, array $filters = [])
    {
        $query = UserActivity::byIpAddress($ipAddress)
            ->with('user:id,name,email')
            ->orderBy('activity_date', 'desc');

        // Aplicar filtros adicionales
        if (isset($filters['activity_type'])) {
            $query->byActivityType($filters['activity_type']);
        }

        if (isset($filters['start_date']) && isset($filters['end_date'])) {
            $query->byDateRange($filters['start_date'], $filters['end_date']);
        }

        if (isset($filters['limit'])) {
            $query->limit($filters['limit']);
        }

        return $query->get();
    }
}
