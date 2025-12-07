# Introduction

API del Sistema de Sismos - Documentación completa de los endpoints de autenticación, servicios y actividades de usuario.

<aside>
    <strong>Base URL</strong>: <code>http://localhost:8000</code>
</aside>

    Esta documentación proporciona toda la información necesaria para trabajar con nuestra API del Sistema de Sismos.

    ## Autenticación
    La API utiliza autenticación JWT (JSON Web Token). Para acceder a los endpoints protegidos, debes:
    1. Hacer login usando el endpoint `/api/auth/login`
    2. Incluir el token recibido en el header `Authorization: Bearer {token}`

    ## Servicios Disponibles

    ### 🌍 Sismos
    - Consulta de sismos reportados del IGP (Instituto Geofísico del Perú)
    - Filtros por magnitud, fecha, departamento
    - Datos en formato GeoJSON con coordenadas y metadatos

    ### 🏛️ Departamentos
    - Información completa de los 25 departamentos del Perú
    - Búsqueda por nombre, código o región
    - Datos de población, área y coordenadas

    ### 🌐 IP
    - Obtención de IP pública y local del servidor
    - Información de IP del cliente
    - Detección automática de proxies y load balancers

    ### 📊 Actividades de Usuario
    - **Registro automático** de todas las consultas realizadas
    - **Captura de IP** del cliente de forma segura
    - **Datos de sismos consultados** (parámetros, resultados, fuente)
    - **Fecha y hora** de cada actividad
    - **Estadísticas de uso** por usuario, IP y tipo de actividad
    - **Endpoints para consultar** el historial de actividades

    ### 🔍 Características del Sistema de Actividades
    - **Tipos de actividad registrados:**
      - `earthquake_query`: Consultas de sismos
      - `department_query`: Consultas de departamentos  
      - `ip_query`: Consultas de IP
      - `api_access`: Accesos generales a la API
    - **Datos capturados automáticamente:**
      - IP del cliente (IPv4/IPv6)
      - Usuario autenticado (desde JWT)
      - Parámetros de consulta
      - Resultados obtenidos
      - User agent y método HTTP
      - Timestamp preciso
    - **Endpoints de consulta:**
      - `/api/user-activities`: Actividades del usuario autenticado
      - `/api/user-activities/statistics`: Estadísticas de uso
      - `/api/user-activities/by-ip`: Actividades por dirección IP

    <aside>Mientras navegas, verás ejemplos de código para trabajar con la API en diferentes lenguajes de programación en el área oscura de la derecha (o como parte del contenido en móvil).
    Puedes cambiar el lenguaje usado con las pestañas en la parte superior derecha (o desde el menú de navegación en la parte superior izquierda en móvil).</aside>

