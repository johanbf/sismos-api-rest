<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class EarthquakeService
{
    private const BASE_URL = 'https://ide.igp.gob.pe/arcgis/rest/services/monitoreocensis/SismosReportados/MapServer/0/query';
    
    private const DEFAULT_PARAMS = [
        'orderByFields' => 'fechaevento DESC',
        'resultRecordCount' => 50,
        'returnGeometry' => 'true'
    ];

    /**
     * Obtiene sismos reportados del IGP
     *
     * @param array $params Parámetros de consulta
     * @return array|null
     */
    public function getEarthquakes(array $params = []): ?array
    {
        try {
            // Validar parámetros obligatorios
            $this->validateRequiredParams($params);
            
            // Construir parámetros de consulta
            $queryParams = $this->buildQueryParams($params);
            
            // Generar clave de caché
            $cacheKey = $this->generateCacheKey($queryParams);
            
            // Intentar obtener desde caché primero
            $cachedData = Cache::get($cacheKey);
            if ($cachedData) {
                Log::info('Datos de sismos obtenidos desde caché', ['cache_key' => $cacheKey]);
                return $cachedData;
            }
            
            // Realizar petición HTTP
            $response = $this->makeHttpRequest($queryParams);
            
            if ($response) {
                // Procesar y formatear datos
                $processedData = $this->processEarthquakeData($response);
                
                // Guardar en caché por 10 minutos
                Cache::put($cacheKey, $processedData, 600);
                
                Log::info('Datos de sismos obtenidos desde API del IGP', [
                    'total_sismos' => count($processedData['features'] ?? []),
                    'cache_key' => $cacheKey
                ]);
                
                return $processedData;
            }
            
            Log::warning('No se pudieron obtener datos de sismos desde el IGP');
            return null;
            
        } catch (\Exception $e) {
            Log::error('Error al obtener datos de sismos: ' . $e->getMessage(), [
                'params' => $params,
                'trace' => $e->getTraceAsString()
            ]);
            return null;
        }
    }

    /**
     * Obtiene sismos por rango de fechas
     *
     * @param string $startDate Fecha de inicio (YYYY-MM-DD)
     * @param string $endDate Fecha de fin (YYYY-MM-DD)
     * @param array $additionalParams Parámetros adicionales
     * @return array|null
     */
    public function getEarthquakesByDateRange(string $startDate, string $endDate, array $additionalParams = []): ?array
    {
        $params = array_merge($additionalParams, [
            'where' => "fecha BETWEEN DATE '{$startDate}' AND DATE '{$endDate}'"
        ]);
        
        return $this->getEarthquakes($params);
    }

    /**
     * Obtiene sismos por magnitud mínima
     *
     * @param float $minMagnitude Magnitud mínima
     * @param array $additionalParams Parámetros adicionales
     * @return array|null
     */
    public function getEarthquakesByMagnitude(float $minMagnitude, array $additionalParams = []): ?array
    {
        $whereClause = "magnitud >= {$minMagnitude}";
        
        // Si ya hay una cláusula WHERE, combinarla
        if (isset($additionalParams['where'])) {
            $whereClause = "({$additionalParams['where']}) AND ({$whereClause})";
        }
        
        $params = array_merge($additionalParams, [
            'where' => $whereClause
        ]);
        
        return $this->getEarthquakes($params);
    }

    /**
     * Obtiene sismos por departamento
     *
     * @param string $department Nombre del departamento
     * @param array $additionalParams Parámetros adicionales
     * @return array|null
     */
    public function getEarthquakesByDepartment(string $department, array $additionalParams = []): ?array
    {
        $whereClause = "departamento = '{$department}'";
        
        // Si ya hay una cláusula WHERE, combinarla
        if (isset($additionalParams['where'])) {
            $whereClause = "({$additionalParams['where']}) AND ({$whereClause})";
        }
        
        $params = array_merge($additionalParams, [
            'where' => $whereClause
        ]);
        
        return $this->getEarthquakes($params);
    }

    /**
     * Obtiene los sismos más recientes
     *
     * @param int $limit Límite de resultados (máximo 100)
     * @param array $additionalParams Parámetros adicionales
     * @return array|null
     */
    public function getRecentEarthquakes(int $limit = 10, array $additionalParams = []): ?array
    {
        $params = array_merge($additionalParams, [
            'resultRecordCount' => min($limit, 100)
        ]);
        
        return $this->getEarthquakes($params);
    }

    /**
     * Obtiene estadísticas de sismos
     *
     * @param array $params Parámetros de consulta
     * @return array|null
     */
    public function getEarthquakeStatistics(array $params = []): ?array
    {
        try {
            $data = $this->getEarthquakes($params);
            
            if (!$data || !isset($data['features'])) {
                return null;
            }
            
            $features = $data['features'];
            $totalSismos = count($features);
            
            if ($totalSismos === 0) {
                return [
                    'total_sismos' => 0,
                    'magnitud_promedio' => 0,
                    'magnitud_maxima' => 0,
                    'magnitud_minima' => 0,
                    'profundidad_promedio' => 0,
                    'departamentos_afectados' => [],
                    'rango_fechas' => null
                ];
            }
            
            $magnitudes = [];
            $profundidades = [];
            $departamentos = [];
            $fechas = [];
            
            foreach ($features as $feature) {
                $props = $feature['properties'] ?? [];
                
                if (isset($props['magnitud'])) {
                    $magnitudes[] = (float) $props['magnitud'];
                }
                
                if (isset($props['prof'])) {
                    $profundidades[] = (float) $props['prof'];
                }
                
                if (isset($props['departamento'])) {
                    $departamentos[] = $props['departamento'];
                }
                
                if (isset($props['fechaevento'])) {
                    $fechas[] = $props['fechaevento'];
                }
            }
            
            $departamentosUnicos = array_unique($departamentos);
            $departamentosCount = array_count_values($departamentos);
            arsort($departamentosCount);
            
            return [
                'total_sismos' => $totalSismos,
                'magnitud_promedio' => count($magnitudes) > 0 ? round(array_sum($magnitudes) / count($magnitudes), 2) : 0,
                'magnitud_maxima' => count($magnitudes) > 0 ? max($magnitudes) : 0,
                'magnitud_minima' => count($magnitudes) > 0 ? min($magnitudes) : 0,
                'profundidad_promedio' => count($profundidades) > 0 ? round(array_sum($profundidades) / count($profundidades), 2) : 0,
                'departamentos_afectados' => array_keys($departamentosCount),
                'departamentos_count' => $departamentosCount,
                'rango_fechas' => count($fechas) > 0 ? [
                    'inicio' => min($fechas),
                    'fin' => max($fechas)
                ] : null,
                'timestamp' => now()->toISOString()
            ];
            
        } catch (\Exception $e) {
            Log::error('Error al calcular estadísticas de sismos: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Valida parámetros obligatorios
     *
     * @param array $params
     * @throws \InvalidArgumentException
     */
    private function validateRequiredParams(array $params): void
    {
        $requiredParams = ['outFields', 'where', 'f'];
        
        foreach ($requiredParams as $param) {
            if (!isset($params[$param]) || empty($params[$param])) {
                throw new \InvalidArgumentException("El parámetro '{$param}' es obligatorio");
            }
        }
    }

    /**
     * Construye los parámetros de consulta
     *
     * @param array $params
     * @return array
     */
    private function buildQueryParams(array $params): array
    {
        return array_merge(self::DEFAULT_PARAMS, $params);
    }

    /**
     * Genera una clave de caché única basada en los parámetros
     *
     * @param array $params
     * @return string
     */
    private function generateCacheKey(array $params): string
    {
        // Ordenar parámetros para consistencia
        ksort($params);
        return 'earthquakes_' . md5(serialize($params));
    }

    /**
     * Realiza la petición HTTP al servicio del IGP
     *
     * @param array $params
     * @return array|null
     */
    private function makeHttpRequest(array $params): ?array
    {
        try {
            $response = Http::timeout(30)
                ->retry(3, 1000)
                ->get(self::BASE_URL, $params);
            
            if ($response->successful()) {
                $data = $response->json();
                
                if (json_last_error() === JSON_ERROR_NONE) {
                    return $data;
                } else {
                    Log::error('Error al decodificar JSON de respuesta del IGP', [
                        'json_error' => json_last_error_msg()
                    ]);
                }
            } else {
                Log::error('Error en petición HTTP al IGP', [
                    'status' => $response->status(),
                    'body' => $response->body()
                ]);
            }
            
            return null;
            
        } catch (\Exception $e) {
            Log::error('Excepción en petición HTTP al IGP: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Procesa y formatea los datos de sismos
     *
     * @param array $data
     * @return array
     */
    private function processEarthquakeData(array $data): array
    {
        if (!isset($data['features'])) {
            return $data;
        }
        
        $processedFeatures = [];
        
        foreach ($data['features'] as $feature) {
            $processedFeature = $feature;
            
            // Procesar propiedades
            if (isset($feature['properties'])) {
                $props = $feature['properties'];
                
                // Convertir timestamps a fechas legibles
                if (isset($props['fechaevento'])) {
                    $props['fecha_legible'] = date('Y-m-d H:i:s', $props['fechaevento'] / 1000);
                }
                
                if (isset($props['fecha'])) {
                    $props['fecha_legible_original'] = date('Y-m-d H:i:s', $props['fecha'] / 1000);
                }
                
                // Formatear coordenadas
                if (isset($feature['geometry']['coordinates'])) {
                    $coords = $feature['geometry']['coordinates'];
                    $props['coordenadas'] = [
                        'longitud' => $coords[0],
                        'latitud' => $coords[1]
                    ];
                }
                
                // Agregar información adicional
                $props['ubicacion_completa'] = $this->buildLocationString($props);
                $props['intensidad_interpretada'] = $this->interpretIntensity($props['int_'] ?? '');
                
                $processedFeature['properties'] = $props;
            }
            
            $processedFeatures[] = $processedFeature;
        }
        
        $data['features'] = $processedFeatures;
        $data['metadata'] = [
            'total_features' => count($processedFeatures),
            'processed_at' => now()->toISOString(),
            'source' => 'IGP - Instituto Geofísico del Perú'
        ];
        
        return $data;
    }

    /**
     * Construye una cadena de ubicación legible
     *
     * @param array $props
     * @return string
     */
    private function buildLocationString(array $props): string
    {
        $parts = [];
        
        if (isset($props['ref'])) {
            $parts[] = $props['ref'];
        }
        
        if (isset($props['departamento'])) {
            $parts[] = $props['departamento'];
        }
        
        return implode(', ', $parts);
    }

    /**
     * Interpreta la intensidad del sismo
     *
     * @param string $intensity
     * @return string
     */
    private function interpretIntensity(string $intensity): string
    {
        $intensities = [
            'I' => 'Muy débil',
            'II' => 'Débil',
            'III' => 'Leve',
            'IV' => 'Moderado',
            'V' => 'Fuerte',
            'VI' => 'Muy fuerte',
            'VII' => 'Intenso',
            'VIII' => 'Violento',
            'IX' => 'Extremo',
            'X' => 'Extremo',
            'XI' => 'Extremo',
            'XII' => 'Extremo'
        ];
        
        // Extraer el número romano
        preg_match('/^([IVX]+)/', $intensity, $matches);
        $romanNumeral = $matches[1] ?? '';
        
        return $intensities[$romanNumeral] ?? 'No especificada';
    }
}
