# API de Actividades de Usuario - Documentación Técnica

## Resumen

El sistema de actividades de usuario registra automáticamente todas las interacciones de los usuarios autenticados con la API, proporcionando un historial completo de consultas, estadísticas de uso y trazabilidad de accesos.

## Endpoints Disponibles

### 1. Obtener Actividades del Usuario

**Endpoint:** `GET /api/user-activities`

**Autenticación:** Requerida (JWT Bearer Token)

**Descripción:** Obtiene el historial de actividades del usuario autenticado con opciones de filtrado.

#### Parámetros de Consulta

| Parámetro | Tipo | Requerido | Descripción | Ejemplo |
|-----------|------|-----------|-------------|---------|
| `activity_type` | string | No | Tipo de actividad a filtrar | `earthquake_query` |
| `start_date` | string | No | Fecha de inicio (YYYY-MM-DD) | `2025-01-01` |
| `end_date` | string | No | Fecha de fin (YYYY-MM-DD) | `2025-12-31` |
| `ip_address` | string | No | Filtrar por dirección IP | `192.168.1.1` |
| `recent_days` | integer | No | Filtrar por días recientes (1-365) | `7` |
| `limit` | integer | No | Límite de resultados (1-1000) | `50` |

#### Tipos de Actividad Válidos

- `earthquake_query`: Consultas de sismos
- `department_query`: Consultas de departamentos
- `ip_query`: Consultas de IP
- `login`: Inicio de sesión
- `logout`: Cierre de sesión
- `api_access`: Acceso a API

#### Ejemplo de Respuesta

```json
{
    "success": true,
    "data": [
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
    ],
    "message": "Actividades obtenidas exitosamente"
}
```

### 2. Estadísticas de Actividades

**Endpoint:** `GET /api/user-activities/statistics`

**Autenticación:** Requerida (JWT Bearer Token)

**Descripción:** Obtiene estadísticas detalladas de las actividades del usuario autenticado.

#### Parámetros de Consulta

| Parámetro | Tipo | Requerido | Descripción | Ejemplo |
|-----------|------|-----------|-------------|---------|
| `start_date` | string | No | Fecha de inicio (YYYY-MM-DD) | `2025-01-01` |
| `end_date` | string | No | Fecha de fin (YYYY-MM-DD) | `2025-12-31` |
| `recent_days` | integer | No | Filtrar por días recientes (1-365) | `30` |

#### Ejemplo de Respuesta

```json
{
    "success": true,
    "data": {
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
    },
    "message": "Estadísticas obtenidas exitosamente"
}
```

### 3. Actividades por IP

**Endpoint:** `GET /api/user-activities/by-ip`

**Autenticación:** Requerida (JWT Bearer Token)

**Descripción:** Obtiene actividades filtradas por dirección IP específica.

#### Parámetros de Consulta

| Parámetro | Tipo | Requerido | Descripción | Ejemplo |
|-----------|------|-----------|-------------|---------|
| `ip_address` | string | **Sí** | Dirección IP a consultar | `192.168.1.1` |
| `activity_type` | string | No | Tipo de actividad a filtrar | `earthquake_query` |
| `start_date` | string | No | Fecha de inicio (YYYY-MM-DD) | `2025-01-01` |
| `end_date` | string | No | Fecha de fin (YYYY-MM-DD) | `2025-12-31` |
| `limit` | integer | No | Límite de resultados (1-1000) | `50` |

## Registro Automático de Actividades

### Integración en Controladores

El sistema registra automáticamente las siguientes actividades:

#### Consultas de Sismos
- **Endpoint:** `/api/earthquakes`
- **Datos capturados:**
  - Parámetros de consulta (where, outFields, f, etc.)
  - Número de resultados obtenidos
  - Fuente de datos (IGP)
  - Timestamp de procesamiento

#### Consultas de Departamentos
- **Endpoints:** `/api/departments/all`, `/api/departments/search`
- **Datos capturados:**
  - Acción realizada (index, all, search)
  - Términos de búsqueda
  - Número total de departamentos
  - Parámetros de paginación

#### Consultas de IP
- **Endpoints:** `/api/ip/public`, `/api/ip/local`
- **Datos capturados:**
  - Tipo de IP consultada (pública, local)
  - IP obtenida
  - Método de obtención

### Middleware de Registro Automático

El middleware `LogUserActivity` registra automáticamente todos los accesos a la API para usuarios autenticados, capturando:

- Endpoint consultado
- Método HTTP
- Código de estado de respuesta
- Tiempo de respuesta aproximado
- User agent del cliente
- IP del cliente

## Estructura de Datos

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
| `method` | varchar(10) | Método HTTP |
| `request_params` | json | Parámetros de la consulta |
| `activity_date` | timestamp | Fecha y hora de la actividad |
| `created_at` | timestamp | Fecha de creación del registro |
| `updated_at` | timestamp | Fecha de última actualización |

### Índices de Base de Datos

- `user_activities_user_id_activity_date_index`: Optimiza consultas por usuario y fecha
- `user_activities_activity_type_activity_date_index`: Optimiza consultas por tipo y fecha
- `user_activities_ip_address_index`: Optimiza consultas por IP

## Códigos de Error

| Código | Descripción |
|--------|-------------|
| `401` | Usuario no autenticado |
| `422` | Parámetros de validación fallidos |
| `500` | Error interno del servidor |

## Ejemplos de Uso

### JavaScript (Fetch API)

```javascript
// Obtener actividades del usuario
const response = await fetch('/api/user-activities?recent_days=7&limit=20', {
    headers: {
        'Authorization': 'Bearer ' + token,
        'Accept': 'application/json'
    }
});
const data = await response.json();

// Obtener estadísticas
const statsResponse = await fetch('/api/user-activities/statistics?recent_days=30', {
    headers: {
        'Authorization': 'Bearer ' + token,
        'Accept': 'application/json'
    }
});
const stats = await statsResponse.json();
```

### cURL

```bash
# Obtener actividades del usuario
curl -X GET "https://api.sistema-sismos.com/api/user-activities?activity_type=earthquake_query&limit=10" \
  -H "Authorization: Bearer YOUR_JWT_TOKEN" \
  -H "Accept: application/json"

# Obtener estadísticas
curl -X GET "https://api.sistema-sismos.com/api/user-activities/statistics?recent_days=30" \
  -H "Authorization: Bearer YOUR_JWT_TOKEN" \
  -H "Accept: application/json"

# Actividades por IP
curl -X GET "https://api.sistema-sismos.com/api/user-activities/by-ip?ip_address=192.168.1.1" \
  -H "Authorization: Bearer YOUR_JWT_TOKEN" \
  -H "Accept: application/json"
```

### PHP (Guzzle)

```php
use GuzzleHttp\Client;

$client = new Client([
    'base_uri' => 'https://api.sistema-sismos.com',
    'headers' => [
        'Authorization' => 'Bearer ' . $jwtToken,
        'Accept' => 'application/json'
    ]
]);

// Obtener actividades
$response = $client->get('/api/user-activities', [
    'query' => [
        'activity_type' => 'earthquake_query',
        'recent_days' => 7,
        'limit' => 20
    ]
]);

$activities = json_decode($response->getBody(), true);
```

## Consideraciones de Seguridad

1. **Autenticación Requerida**: Todos los endpoints requieren autenticación JWT
2. **Redacción de Datos Sensibles**: Los parámetros sensibles (passwords, tokens) se redactan automáticamente
3. **Captura Segura de IP**: Se respetan headers de proxy y load balancers
4. **Validación de Parámetros**: Todos los parámetros de entrada se validan
5. **Límites de Consulta**: Se aplican límites para prevenir abuso

## Mantenimiento

### Limpieza de Datos Antiguos

```bash
# Limpiar actividades más antiguas que 90 días (por defecto)
php artisan user-activities:clean

# Limpiar actividades más antiguas que 30 días
php artisan user-activities:clean --days=30
```

### Monitoreo

- Revisar logs de Laravel para errores en el registro de actividades
- Monitorear el tamaño de la tabla `user_activities`
- Ejecutar limpieza periódica de datos antiguos
- Verificar que los índices estén optimizados

## Casos de Uso

1. **Auditoría de Acceso**: Rastrear quién accedió a qué datos y cuándo
2. **Análisis de Uso**: Entender patrones de uso de la API
3. **Detección de Anomalías**: Identificar accesos inusuales o sospechosos
4. **Estadísticas de Usuario**: Proporcionar métricas de uso a los usuarios
5. **Cumplimiento**: Mantener registros para auditorías de seguridad
6. **Optimización**: Identificar endpoints más utilizados para optimización
