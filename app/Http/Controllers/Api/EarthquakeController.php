<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\EarthquakeService;
use App\Services\UserActivityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class EarthquakeController extends Controller
{
    protected EarthquakeService $earthquakeService;
    protected UserActivityService $userActivityService;

    public function __construct(
        EarthquakeService $earthquakeService,
        UserActivityService $userActivityService
    ) {
        $this->earthquakeService = $earthquakeService;
        $this->userActivityService = $userActivityService;
    }

    /**
     * @group Sismos
     * 
     * Sismos reportados
     * 
     * @queryParam outFields string required Campos a retornar en la respuesta. Example: *
     * @queryParam where string required Condición WHERE para filtrar los datos. Example: magnitud >= 4.0
     * @queryParam f string required Formato de respuesta. Must be one of: json, geojson. Example: geojson
     * @queryParam orderByFields string optional Campos para ordenar los resultados. Example: fechaevento DESC
     * @queryParam resultRecordCount integer optional Número máximo de registros a retornar (1-100). Example: 50
     * @queryParam returnGeometry string optional Incluir geometría en la respuesta. Example: true
     * 
     * @response 200 {
     *   "success": true,
     *   "data": {
     *     "type": "FeatureCollection",
     *     "features": []
     *   },
     *   "message": "Sismos obtenidos exitosamente"
     * }
     * 
     * @response 422 {
     *   "success": false,
     *   "data": null,
     *   "message": "Parámetros de validación fallidos",
     *   "errors": {
     *     "outFields": ["El campo outFields es obligatorio."],
     *     "where": ["El campo where es obligatorio."],
     *     "f": ["El campo f es obligatorio."]
     *   }
     * }
     * 
     * @response 500 {
     *   "success": false,
     *   "data": null,
     *   "message": "Error interno del servidor"
     * }
     */
    public function getEarthquakes(Request $request): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'outFields' => 'required|string',
                'where' => 'required|string',
                'f' => 'required|string|in:json,geojson',
                'orderByFields' => 'nullable|string',
                'resultRecordCount' => 'nullable|integer|min:1|max:100',
                'returnGeometry' => 'nullable|string'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'data' => null,
                    'message' => 'Parámetros de validación fallidos',
                    'errors' => $validator->errors()
                ], 422);
            }

            $params = $request->only([
                'outFields', 'where', 'f', 'orderByFields', 
                'resultRecordCount', 'returnGeometry'
            ]);

            $data = $this->earthquakeService->getEarthquakes($params);

            if ($data) {
                // Registrar actividad del usuario
                $this->userActivityService->logEarthquakeQuery([
                    'query_params' => $params,
                    'results_count' => count($data['features'] ?? []),
                    'total_features' => $data['metadata']['total_features'] ?? 0,
                    'source' => $data['metadata']['source'] ?? 'IGP',
                    'processed_at' => $data['metadata']['processed_at'] ?? null
                ], $request);

                return response()->json([
                    'success' => true,
                    'data' => $data,
                    'message' => 'Sismos obtenidos exitosamente'
                ]);
            }

            return response()->json([
                'success' => false,
                'data' => null,
                'message' => 'No se pudieron obtener los datos de sismos'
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
