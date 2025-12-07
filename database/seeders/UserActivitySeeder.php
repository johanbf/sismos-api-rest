<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\UserActivity;
use Illuminate\Database\Seeder;
use Carbon\Carbon;

class UserActivitySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Obtener usuarios existentes
        $users = User::all();
        
        if ($users->isEmpty()) {
            $this->command->warn('No hay usuarios en la base de datos. Ejecuta primero UserSeeder.');
            return;
        }

        $this->command->info('Creando actividades de ejemplo...');

        $activityTypes = [
            'earthquake_query' => 'Consulta de sismos',
            'department_query' => 'Consulta de departamentos',
            'ip_query' => 'Consulta de IP',
            'api_access' => 'Acceso a API'
        ];

        $ipAddresses = [
            '192.168.1.100',
            '192.168.1.101',
            '10.0.0.50',
            '172.16.0.25',
            '203.0.113.1'
        ];

        $endpoints = [
            'https://api.sistema-sismos.com/earthquakes',
            'https://api.sistema-sismos.com/departments/all',
            'https://api.sistema-sismos.com/ip/public',
            'https://api.sistema-sismos.com/departments/search'
        ];

        $userAgents = [
            'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36',
            'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36',
            'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36',
            'PostmanRuntime/7.28.4',
            'curl/7.68.0'
        ];

        $activities = [];

        // Crear actividades para los últimos 30 días
        for ($i = 0; $i < 200; $i++) {
            $user = $users->random();
            $activityType = array_rand($activityTypes);
            $ipAddress = $ipAddresses[array_rand($ipAddresses)];
            $endpoint = $endpoints[array_rand($endpoints)];
            $userAgent = $userAgents[array_rand($userAgents)];
            
            // Fecha aleatoria en los últimos 30 días
            $activityDate = Carbon::now()->subDays(rand(0, 30))->subHours(rand(0, 23))->subMinutes(rand(0, 59));

            $activityData = $this->generateActivityData($activityType);

            $activities[] = [
                'user_id' => $user->id,
                'ip_address' => $ipAddress,
                'activity_type' => $activityType,
                'activity_data' => $activityData,
                'endpoint' => $endpoint,
                'user_agent' => $userAgent,
                'method' => 'GET',
                'request_params' => $this->generateRequestParams($activityType),
                'activity_date' => $activityDate,
                'created_at' => $activityDate,
                'updated_at' => $activityDate,
            ];
        }

        // Insertar en lotes para mejor rendimiento
        $chunks = array_chunk($activities, 50);
        foreach ($chunks as $chunk) {
            UserActivity::insert($chunk);
        }

        $this->command->info('✅ Se crearon ' . count($activities) . ' actividades de ejemplo');
    }

    /**
     * Genera datos específicos según el tipo de actividad
     */
    private function generateActivityData(string $activityType): array
    {
        switch ($activityType) {
            case 'earthquake_query':
                return [
                    'query_params' => [
                        'where' => 'magnitud >= ' . rand(3, 6) . '.0',
                        'outFields' => '*',
                        'f' => 'geojson'
                    ],
                    'results_count' => rand(5, 50),
                    'total_features' => rand(10, 100),
                    'source' => 'IGP',
                    'processed_at' => now()->toISOString()
                ];

            case 'department_query':
                return [
                    'action' => ['index', 'all', 'search'][array_rand(['index', 'all', 'search'])],
                    'total_departments' => rand(20, 25),
                    'search_term' => rand(0, 1) ? ['Lima', 'Cusco', 'Arequipa'][array_rand(['Lima', 'Cusco', 'Arequipa'])] : null
                ];

            case 'ip_query':
                return [
                    'action' => ['get_public_ip', 'get_local_ip', 'get_all_ips'][array_rand(['get_public_ip', 'get_local_ip', 'get_all_ips'])],
                    'ip_obtained' => '192.168.1.' . rand(1, 254),
                    'ip_type' => ['public', 'local'][array_rand(['public', 'local'])]
                ];

            case 'api_access':
                return [
                    'endpoint_accessed' => '/api/health',
                    'response_time_ms' => rand(50, 500),
                    'status_code' => 200
                ];

            default:
                return [];
        }
    }

    /**
     * Genera parámetros de request según el tipo de actividad
     */
    private function generateRequestParams(string $activityType): array
    {
        switch ($activityType) {
            case 'earthquake_query':
                return [
                    'outFields' => '*',
                    'where' => 'magnitud >= ' . rand(3, 6) . '.0',
                    'f' => 'geojson',
                    'resultRecordCount' => rand(10, 50)
                ];

            case 'department_query':
                return [
                    'per_page' => rand(10, 25),
                    'search' => rand(0, 1) ? ['Lima', 'Cusco'][array_rand(['Lima', 'Cusco'])] : null
                ];

            case 'ip_query':
                return [];

            case 'api_access':
                return [
                    'format' => 'json'
                ];

            default:
                return [];
        }
    }
}