<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\IpService;
use App\Services\UserActivityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class IpController extends Controller
{
    protected IpService $ipService;
    protected UserActivityService $userActivityService;

    public function __construct(
        IpService $ipService,
        UserActivityService $userActivityService
    ) {
        $this->ipService = $ipService;
        $this->userActivityService = $userActivityService;
    }

    /**
     * @group IP
     * 
     * Obtiene la IP pública
     * 
     * @response 200 {
     *   "success": true,
     *   "data": {
     *     "ip": "38.253.150.154",
     *     "type": "public"
     *   },
     *   "message": "IP pública obtenida exitosamente"
     * }
     * 
     * @response 500 {
     *   "success": false,
     *   "data": null,
     *   "message": "No se pudo obtener la IP pública"
     * }
     */
    public function getPublicIp(): JsonResponse
    {
        try {
            $ip = $this->ipService->getPublicIp();
            
            if ($ip) {
                // Registrar actividad del usuario
                $this->userActivityService->logIpQuery([
                    'action' => 'get_public_ip',
                    'ip_obtained' => $ip,
                    'ip_type' => 'public'
                ], request());

                return response()->json([
                    'success' => true,
                    'data' => [
                        'ip' => $ip,
                        'type' => 'public'
                    ],
                    'message' => 'IP pública obtenida exitosamente'
                ]);
            }

            return response()->json([
                'success' => false,
                'data' => null,
                'message' => 'No se pudo obtener la IP pública'
            ], 500);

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
     * @group IP
     * 
     * Obtiene la IP local
     * 
     * @response 200 {
     *   "success": true,
     *   "data": {
     *     "ip": "192.168.18.71",
     *     "type": "local"
     *   },
     *   "message": "IP local obtenida exitosamente"
     * }
     * 
     * @response 500 {
     *   "success": false,
     *   "data": null,
     *   "message": "No se pudo obtener la IP local"
     * }
     */
    public function getLocalIp(): JsonResponse
    {
        try {
            $ip = $this->ipService->getLocalIp();
            
            if ($ip) {
                return response()->json([
                    'success' => true,
                    'data' => [
                        'ip' => $ip,
                        'type' => 'local'
                    ],
                    'message' => 'IP local obtenida exitosamente'
                ]);
            }

            return response()->json([
                'success' => false,
                'data' => null,
                'message' => 'No se pudo obtener la IP local'
            ], 500);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'data' => null,
                'message' => 'Error interno del servidor',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    // /**
    //  * @group IP
    //  * 
    //  * Obtiene la IP del cliente
    //  * 
    //  * @response 200 {
    //  *   "success": true,
    //  *   "data": {
    //  *     "ip": "127.0.0.1",
    //  *     "type": "client"
    //  *   },
    //  *   "message": "IP del cliente obtenida exitosamente"
    //  * }
    //  * 
    //  * @response 500 {
    //  *   "success": false,
    //  *   "data": null,
    //  *   "message": "No se pudo obtener la IP del cliente"
    //  * }
    //  */
    public function getClientIp(Request $request): JsonResponse
    {
        try {
            $ip = $this->ipService->getClientIp($request);
            
            if ($ip) {
                return response()->json([
                    'success' => true,
                    'data' => [
                        'ip' => $ip,
                        'type' => 'client'
                    ],
                    'message' => 'IP del cliente obtenida exitosamente'
                ]);
            }

            return response()->json([
                'success' => false,
                'data' => null,
                'message' => 'No se pudo obtener la IP del cliente'
            ], 500);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'data' => null,
                'message' => 'Error interno del servidor',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    // /**
    //  * @group IP
    //  * 
    //  * Obtiene toda la información de IPs disponible
    //  * 
    //  * @response 200 {
    //  *   "success": true,
    //  *   "data": {
    //  *     "public_ip": "38.253.150.154",
    //  *     "local_ip": "192.168.18.71",
    //  *     "client_ip": "127.0.0.1",
    //  *     "timestamp": "2025-01-18T12:00:00.000000Z",
    //  *     "server_info": {
    //  *       "server_ip": null,
    //  *       "server_name": null,
    //  *       "http_host": null
    //  *     }
    //  *   },
    //  *   "message": "Información de IPs obtenida exitosamente"
    //  * }
    //  * 
    //  * @response 500 {
    //  *   "success": false,
    //  *   "data": null,
    //  *   "message": "Error interno del servidor"
    //  * }
    //  */
    public function getAllIps(Request $request): JsonResponse
    {
        try {
            $ips = $this->ipService->getAllIps($request);
            
            return response()->json([
                'success' => true,
                'data' => $ips,
                'message' => 'Información de IPs obtenida exitosamente'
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

    // /**
    //  * @group IP
    //  * 
    //  * Obtiene la IP pública sin servicios externos
    //  * 
    //  * @response 200 {
    //  *   "success": true,
    //  *   "data": {
    //  *     "ip": "38.253.150.154",
    //  *     "type": "public_local",
    //  *     "method": "local_methods_only"
    //  *   },
    //  *   "message": "IP pública obtenida usando métodos locales"
    //  * }
    //  * 
    //  * @response 500 {
    //  *   "success": false,
    //  *   "data": null,
    //  *   "message": "No se pudo obtener la IP pública usando métodos locales"
    //  * }
    //  */
    public function getPublicIpLocal(): JsonResponse
    {
        try {
            $ip = $this->ipService->getPublicIp();
            
            if ($ip) {
                return response()->json([
                    'success' => true,
                    'data' => [
                        'ip' => $ip,
                        'type' => 'public_local',
                        'method' => 'local_methods_only'
                    ],
                    'message' => 'IP pública obtenida usando métodos locales'
                ]);
            }

            return response()->json([
                'success' => false,
                'data' => null,
                'message' => 'No se pudo obtener la IP pública usando métodos locales'
            ], 500);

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
