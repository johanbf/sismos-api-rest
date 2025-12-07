# Servicio de Actividades de Usuario

Este servicio permite registrar y gestionar las actividades de los usuarios en el sistema de sismos, incluyendo consultas de sismos, departamentos, IPs y accesos a la API.

## Características

- ✅ Registro automático de actividades de usuario
- ✅ Captura de IP del cliente
- ✅ Almacenamiento de datos de sismos consultados
- ✅ Fecha y hora de registro
- ✅ Información del usuario desde token JWT
- ✅ Endpoints para consultar actividades
- ✅ Estadísticas de uso
- ✅ Limpieza automática de datos antiguos

## Estructura de la Base de Datos

### Tabla: `user_activities`

| Campo | Tipo | Descripción |
|-------|------|-------------|
| `id` | bigint | ID único de la actividad |
| `user_id` | bigint | ID del usuario (FK a users) |
| `ip_address` | varchar(45) | Dirección IP del cliente |
| `activity_type` | varchar(50) | Tipo de actividad |
| `activity_data` | json | Datos específicos de la actividad |
| `endpoint` | varchar(255) | Endpoint consultado |
| `user_agent` | varchar(500) | User agent del cliente |
| `method` | varchar(10) | Método HTTP (GET, POST, etc.) |
| `request_params` | json | Parámetros de la consulta |
| `activity_date` | timestamp | Fecha y hora de la actividad |
| `created_at` | timestamp | Fecha de creación del registro |
| `updated_at` | timestamp | Fecha de última actualización |

## Tipos de Actividad

| Tipo | Descripción |
|------|-------------|
| `earthquake_query` | Consulta de sismos |
| `department_query` | Consulta de departamentos |
| `ip_query` | Consulta de IP |
| `login` | Inicio de sesión |
| `logout` | Cierre de sesión |
| `api_access` | Acceso a API |

## Uso del Servicio

### 1. Registro Manual de Actividades

```php
use App\Services\UserActivityService;

$userActivityService = app(UserActivityService::class);

// Registrar consulta de sismo
$userActivityService->logEarthquakeQuery([
    'query_params' => ['where' => 'magnitud >= 4.0'],
    'results_count' => 15,
    'source' => 'IGP'
], $request);

// Registrar consulta de departamento
$userActivityService->logDepartmentQuery([
    'action' => 'search',
    'search_term' => 'Lima',
    'total_departments' => 1
], $request);

// Registrar consulta de IP
$userActivityService->logIpQuery([
    'action' => 'get_public_ip',
    'ip_obtained' => '192.168.1.1',
    'ip_type' => 'public'
], $request);
```

### 2. Obtener Actividades de Usuario

```php
// Obtener todas las actividades del usuario
$activities = $userActivityService->getUserActivities($userId);

// Con filtros
$activities = $userActivityService->getUserActivities($userId, [
    'activity_type' => 'earthquake_query',
    'start_date' => '2025-01-01',
    'end_date' => '2025-12-31',
    'limit' => 50
]);
```

### 3. Estadísticas de Actividades

```php
$statistics = $userActivityService->getActivityStatistics([
    'user_id' => $userId,
    'recent_days' => 30
]);
```

## Endpoints de la API

### Obtener Actividades del Usuario
```
GET /api/user-activities
```

**Parámetros de consulta:**
- `activity_type`: Tipo de actividad a filtrar
- `start_date`: Fecha de inicio (YYYY-MM-DD)
- `end_date`: Fecha de fin (YYYY-MM-DD)
- `ip_address`: Filtrar por dirección IP
- `recent_days`: Filtrar por días recientes
- `limit`: Límite de resultados

### Estadísticas de Actividades
```
GET /api/user-activities/statistics
```

**Parámetros de consulta:**
- `start_date`: Fecha de inicio (YYYY-MM-DD)
- `end_date`: Fecha de fin (YYYY-MM-DD)
- `recent_days`: Filtrar por días recientes

### Actividades por IP
```
GET /api/user-activities/by-ip?ip_address=192.168.1.1
```

**Parámetros de consulta:**
- `ip_address`: Dirección IP (requerido)
- `activity_type`: Tipo de actividad a filtrar
- `start_date`: Fecha de inicio (YYYY-MM-DD)
- `end_date`: Fecha de fin (YYYY-MM-DD)
- `limit`: Límite de resultados

## Comandos Artisan

### Limpiar Actividades Antiguas
```bash
# Limpiar actividades más antiguas que 90 días (por defecto)
php artisan user-activities:clean

# Limpiar actividades más antiguas que 30 días
php artisan user-activities:clean --days=30
```

### Ejecutar Seeders
```bash
# Ejecutar todos los seeders (incluye actividades de ejemplo)
php artisan db:seed

# Ejecutar solo el seeder de actividades
php artisan db:seed --class=UserActivitySeeder
```

## Integración Automática

El servicio se integra automáticamente en los siguientes controladores:

- **EarthquakeController**: Registra consultas de sismos
- **DepartmentController**: Registra consultas de departamentos  
- **IpController**: Registra consultas de IP

## Middleware de Registro Automático

El middleware `LogUserActivity` registra automáticamente todos los accesos a la API para usuarios autenticados.

Para activarlo, agregar a `app/Http/Kernel.php`:

```php
protected $middlewareGroups = [
    'api' => [
        // ... otros middlewares
        \App\Http\Middleware\LogUserActivity::class,
    ],
];
```

## Ejemplos de Respuesta

### Actividad de Consulta de Sismo
```json
{
    "id": 1,
    "user_id": 1,
    "ip_address": "192.168.1.100",
    "activity_type": "earthquake_query",
    "activity_data": {
        "query_params": {
            "where": "magnitud >= 4.0",
            "outFields": "*",
            "f": "geojson"
        },
        "results_count": 15,
        "total_features": 15,
        "source": "IGP",
        "processed_at": "2025-10-18T17:40:53.000000Z"
    },
    "endpoint": "https://api.sistema-sismos.com/earthquakes",
    "user_agent": "Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36",
    "method": "GET",
    "request_params": {
        "outFields": "*",
        "where": "magnitud >= 4.0",
        "f": "geojson",
        "resultRecordCount": 50
    },
    "activity_date": "2025-10-18T17:40:53.000000Z",
    "created_at": "2025-10-18T17:40:53.000000Z",
    "updated_at": "2025-10-18T17:40:53.000000Z",
    "user": {
        "id": 1,
        "name": "Usuario Ejemplo",
        "email": "usuario@ejemplo.com"
    }
}
```

### Estadísticas de Actividades
```json
{
    "total_activities": 150,
    "unique_users": 1,
    "unique_ips": 3,
    "activity_types": {
        "earthquake_query": {
            "count": 100,
            "percentage": 66.67,
            "description": "Consulta de sismos"
        },
        "department_query": {
            "count": 50,
            "percentage": 33.33,
            "description": "Consulta de departamentos"
        }
    },
    "daily_activities": {
        "2025-10-18": 25,
        "2025-10-17": 20,
        "2025-10-16": 15
    },
    "period": {
        "start_date": "2025-10-01",
        "end_date": "2025-10-18"
    },
    "generated_at": "2025-10-18T17:40:53.000000Z"
}
```

## Consideraciones de Rendimiento

- Los índices en la base de datos optimizan las consultas por usuario, fecha y tipo de actividad
- El servicio incluye métodos para limpiar datos antiguos automáticamente
- Las consultas están optimizadas con eager loading de relaciones
- Se recomienda ejecutar la limpieza de datos antiguos periódicamente

## Seguridad

- Los parámetros sensibles (passwords, tokens) se redactan automáticamente
- Solo usuarios autenticados pueden acceder a los endpoints de actividades
- Las IPs se capturan de forma segura respetando headers de proxy
- Los datos se almacenan de forma encriptada en la base de datos
