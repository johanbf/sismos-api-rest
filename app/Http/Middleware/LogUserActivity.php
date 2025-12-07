<?php

namespace App\Http\Middleware;

use App\Services\UserActivityService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class LogUserActivity
{
    protected UserActivityService $userActivityService;

    public function __construct(UserActivityService $userActivityService)
    {
        $this->userActivityService = $userActivityService;
    }

    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Solo registrar actividades para usuarios autenticados
        if (auth('api')->check()) {
            $this->logApiAccess($request, $response);
        }

        return $response;
    }

    /**
     * Registra el acceso a la API
     */
    private function logApiAccess(Request $request, Response $response): void
    {
        try {
            $activityData = [
                'endpoint' => $request->fullUrl(),
                'method' => $request->method(),
                'status_code' => $response->getStatusCode(),
                'response_time_ms' => $this->calculateResponseTime($request),
                'user_agent' => $request->userAgent(),
                'ip_address' => $this->getClientIp($request)
            ];

            $this->userActivityService->logActivity(
                'api_access',
                $activityData,
                $request
            );
        } catch (\Exception $e) {
            // Log del error pero no interrumpir la respuesta
            Log::error('Error al registrar actividad de API: ' . $e->getMessage());
        }
    }

    /**
     * Calcula el tiempo de respuesta aproximado
     */
    private function calculateResponseTime(Request $request): int
    {
        $startTime = $request->server('REQUEST_TIME_FLOAT', microtime(true));
        return (int) ((microtime(true) - $startTime) * 1000);
    }

    /**
     * Obtiene la IP del cliente
     */
    private function getClientIp(Request $request): ?string
    {
        $ipService = app(\App\Services\IpService::class);
        return $ipService->getClientIp($request);
    }
}