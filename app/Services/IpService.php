<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class IpService
{
    /**
     * Obtiene la IP pública de la máquina
     * Intenta primero métodos locales, luego servicios externos como fallback
     *
     * @return string|null
     */
    public function getPublicIp(): ?string
    {
        try {
            // 1. Intentar obtener desde caché primero
            $cachedIp = $this->getCachedPublicIp();
            if ($cachedIp) {
                Log::info("IP pública obtenida desde caché", ['ip' => $cachedIp]);
                return $cachedIp;
            }

            // 2. Intentar métodos locales sin servicios externos
            $localMethods = [
                'getPublicIpFromServerHeaders',
                'getPublicIpFromNetworkConfig',
                'getPublicIpFromDnsLookup'
            ];

            foreach ($localMethods as $method) {
                $ip = $this->$method();
                if ($ip && $this->isValidPublicIp($ip)) {
                    $this->cachePublicIp($ip);
                    Log::info("IP pública obtenida usando método local: {$method}", ['ip' => $ip]);
                    return $ip;
                }
            }

            // 3. Fallback a servicios externos (solo si es necesario)
            $ip = $this->getPublicIpFromExternalServices();
            if ($ip) {
                $this->cachePublicIp($ip);
                return $ip;
            }

            Log::warning('No se pudo obtener la IP pública usando ningún método');
            return null;
        } catch (\Exception $e) {
            Log::error('Error al obtener IP pública: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Obtiene la IP local de la máquina
     *
     * @return string|null
     */
    public function getLocalIp(): ?string
    {
        try {
            // Obtener todas las interfaces de red
            $interfaces = $this->getNetworkInterfaces();
            
            foreach ($interfaces as $interface) {
                if ($this->isValidLocalIp($interface)) {
                    Log::info("IP local obtenida: {$interface}");
                    return $interface;
                }
            }

            Log::warning('No se pudo obtener la IP local');
            return null;
        } catch (\Exception $e) {
            Log::error('Error al obtener IP local: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Obtiene la IP del cliente desde la request
     *
     * @param Request $request
     * @return string|null
     */
    public function getClientIp(Request $request): ?string
    {
        try {
            // Verificar headers de proxy primero
            $headers = [
                'HTTP_CF_CONNECTING_IP',     // Cloudflare
                'HTTP_CLIENT_IP',            // Proxy
                'HTTP_X_FORWARDED_FOR',      // Load balancer/proxy
                'HTTP_X_FORWARDED',          // Proxy
                'HTTP_X_CLUSTER_CLIENT_IP',  // Cluster
                'HTTP_FORWARDED_FOR',        // Proxy
                'HTTP_FORWARDED',            // Proxy
                'REMOTE_ADDR'                // IP directa
            ];

            foreach ($headers as $header) {
                $ip = $request->server($header);
                if ($ip && $this->isValidIp($ip)) {
                    // Si hay múltiples IPs (separadas por coma), tomar la primera
                    $ip = explode(',', $ip)[0];
                    $ip = trim($ip);
                    
                    if ($this->isValidIp($ip)) {
                        Log::info("IP del cliente obtenida desde header: {$header}", ['ip' => $ip]);
                        return $ip;
                    }
                }
            }

            // Fallback a la IP remota directa
            $ip = $request->ip();
            if ($ip && $this->isValidIp($ip)) {
                Log::info("IP del cliente obtenida desde request->ip()", ['ip' => $ip]);
                return $ip;
            }

            Log::warning('No se pudo obtener la IP del cliente');
            return null;
        } catch (\Exception $e) {
            Log::error('Error al obtener IP del cliente: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Obtiene información completa de IPs
     *
     * @param Request|null $request
     * @return array
     */
    public function getAllIps(?Request $request = null): array
    {
        $result = [
            'public_ip' => $this->getPublicIp(),
            'local_ip' => $this->getLocalIp(),
            'client_ip' => $request ? $this->getClientIp($request) : null,
            'timestamp' => now()->toISOString(),
            'server_info' => [
                'server_ip' => $_SERVER['SERVER_ADDR'] ?? null,
                'server_name' => $_SERVER['SERVER_NAME'] ?? null,
                'http_host' => $_SERVER['HTTP_HOST'] ?? null,
            ]
        ];

        Log::info('Información completa de IPs obtenida', $result);
        return $result;
    }

    /**
     * Obtiene la IP desde un servicio externo
     *
     * @param string $service
     * @return string|null
     */
    private function fetchIpFromService(string $service): ?string
    {
        try {
            $context = stream_context_create([
                'http' => [
                    'timeout' => 5,
                    'user_agent' => 'Laravel IP Service'
                ]
            ]);

            $ip = file_get_contents($service, false, $context);
            return $ip ? trim($ip) : null;
        } catch (\Exception $e) {
            Log::debug("Error al obtener IP desde {$service}: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Obtiene las interfaces de red del sistema
     *
     * @return array
     */
    private function getNetworkInterfaces(): array
    {
        $interfaces = [];

        if (function_exists('gethostbyname')) {
            $hostname = gethostname();
            $ip = gethostbyname($hostname);
            if ($ip !== $hostname) {
                $interfaces[] = $ip;
            }
        }

        // En Windows, intentar obtener IPs adicionales
        if (PHP_OS_FAMILY === 'Windows') {
            $interfaces = array_merge($interfaces, $this->getWindowsNetworkInterfaces());
        }

        return array_unique($interfaces);
    }

    /**
     * Obtiene interfaces de red en Windows
     *
     * @return array
     */
    private function getWindowsNetworkInterfaces(): array
    {
        $interfaces = [];

        try {
            $output = shell_exec('ipconfig');
            if ($output) {
                preg_match_all('/IPv4 Address[^:]*:\s*(\d+\.\d+\.\d+\.\d+)/i', $output, $matches);
                if (!empty($matches[1])) {
                    $interfaces = array_merge($interfaces, $matches[1]);
                }
            }
        } catch (\Exception $e) {
            Log::debug('Error al obtener interfaces de Windows: ' . $e->getMessage());
        }

        return $interfaces;
    }

    /**
     * Valida si una IP es válida
     *
     * @param string $ip
     * @return bool
     */
    private function isValidIp(string $ip): bool
    {
        return filter_var($ip, FILTER_VALIDATE_IP) !== false;
    }

    /**
     * Valida si una IP es una IP local válida
     *
     * @param string $ip
     * @return bool
     */
    private function isValidLocalIp(string $ip): bool
    {
        if (!$this->isValidIp($ip)) {
            return false;
        }

        // Excluir IPs de loopback y reservadas
        $excludedRanges = [
            '127.0.0.1',      // Loopback
            '::1',            // IPv6 loopback
            '0.0.0.0',        // Todas las interfaces
        ];

        if (in_array($ip, $excludedRanges)) {
            return false;
        }

        // Verificar si es una IP privada
        return !filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE);
    }

    /**
     * Obtiene la IP pública desde headers del servidor
     *
     * @return string|null
     */
    private function getPublicIpFromServerHeaders(): ?string
    {
        try {
            // Verificar si estamos detrás de un proxy/load balancer
            $headers = [
                'HTTP_X_FORWARDED_FOR',
                'HTTP_X_REAL_IP',
                'HTTP_CF_CONNECTING_IP', // Cloudflare
                'HTTP_X_CLUSTER_CLIENT_IP',
                'SERVER_ADDR'
            ];

            foreach ($headers as $header) {
                $ip = $_SERVER[$header] ?? null;
                if ($ip && $this->isValidPublicIp($ip)) {
                    // Si hay múltiples IPs, tomar la primera (la original)
                    $ip = explode(',', $ip)[0];
                    $ip = trim($ip);
                    
                    if ($this->isValidPublicIp($ip)) {
                        return $ip;
                    }
                }
            }

            return null;
        } catch (\Exception $e) {
            Log::debug('Error al obtener IP desde headers del servidor: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Obtiene la IP pública desde configuración de red del sistema
     *
     * @return string|null
     */
    private function getPublicIpFromNetworkConfig(): ?string
    {
        try {
            if (PHP_OS_FAMILY === 'Windows') {
                return $this->getWindowsPublicIp();
            } else {
                return $this->getUnixPublicIp();
            }
        } catch (\Exception $e) {
            Log::debug('Error al obtener IP desde configuración de red: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Obtiene IP pública en Windows
     *
     * @return string|null
     */
    private function getWindowsPublicIp(): ?string
    {
        try {
            // Usar nslookup para obtener la IP pública
            $hostname = gethostname();
            $output = shell_exec("nslookup {$hostname} 2>nul");
            
            if ($output) {
                preg_match_all('/Address:\s*(\d+\.\d+\.\d+\.\d+)/i', $output, $matches);
                foreach ($matches[1] ?? [] as $ip) {
                    if ($this->isValidPublicIp($ip)) {
                        return $ip;
                    }
                }
            }

            // Alternativa: usar ipconfig con más detalle
            $output = shell_exec('ipconfig /all 2>nul');
            if ($output) {
                // Buscar IPs que no sean privadas
                preg_match_all('/(\d+\.\d+\.\d+\.\d+)/', $output, $matches);
                foreach ($matches[1] ?? [] as $ip) {
                    if ($this->isValidPublicIp($ip)) {
                        return $ip;
                    }
                }
            }

            return null;
        } catch (\Exception $e) {
            Log::debug('Error al obtener IP pública en Windows: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Obtiene IP pública en sistemas Unix/Linux
     *
     * @return string|null
     */
    private function getUnixPublicIp(): ?string
    {
        try {
            // Usar dig para obtener la IP pública
            $hostname = gethostname();
            $output = shell_exec("dig +short {$hostname} 2>/dev/null");
            
            if ($output) {
                $ips = array_filter(array_map('trim', explode("\n", $output)));
                foreach ($ips as $ip) {
                    if ($this->isValidPublicIp($ip)) {
                        return $ip;
                    }
                }
            }

            // Alternativa: usar host
            $output = shell_exec("host {$hostname} 2>/dev/null");
            if ($output) {
                preg_match_all('/(\d+\.\d+\.\d+\.\d+)/', $output, $matches);
                foreach ($matches[1] ?? [] as $ip) {
                    if ($this->isValidPublicIp($ip)) {
                        return $ip;
                    }
                }
            }

            return null;
        } catch (\Exception $e) {
            Log::debug('Error al obtener IP pública en Unix: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Obtiene la IP pública usando DNS lookup
     *
     * @return string|null
     */
    private function getPublicIpFromDnsLookup(): ?string
    {
        try {
            $hostname = gethostname();
            
            // Intentar resolver el hostname
            $ip = gethostbyname($hostname);
            if ($ip && $ip !== $hostname && $this->isValidPublicIp($ip)) {
                return $ip;
            }

            // Intentar con el dominio completo si es posible
            $fqdn = gethostbyaddr('127.0.0.1');
            if ($fqdn && $fqdn !== '127.0.0.1') {
                $ip = gethostbyname($fqdn);
                if ($ip && $ip !== $fqdn && $this->isValidPublicIp($ip)) {
                    return $ip;
                }
            }

            return null;
        } catch (\Exception $e) {
            Log::debug('Error al obtener IP usando DNS lookup: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Obtiene la IP pública desde servicios externos (fallback)
     *
     * @return string|null
     */
    private function getPublicIpFromExternalServices(): ?string
    {
        try {
            $services = [
                'https://api.ipify.org',
                'https://ipv4.icanhazip.com',
                'https://checkip.amazonaws.com',
                'https://ifconfig.me/ip'
            ];

            foreach ($services as $service) {
                $ip = $this->fetchIpFromService($service);
                if ($ip && $this->isValidPublicIp($ip)) {
                    Log::info("IP pública obtenida desde servicio externo: {$service}", ['ip' => $ip]);
                    return $ip;
                }
            }

            return null;
        } catch (\Exception $e) {
            Log::debug('Error al obtener IP desde servicios externos: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Valida si una IP es una IP pública válida
     *
     * @param string $ip
     * @return bool
     */
    private function isValidPublicIp(string $ip): bool
    {
        if (!$this->isValidIp($ip)) {
            return false;
        }

        // Excluir IPs privadas, loopback y reservadas
        $excludedRanges = [
            '127.0.0.1',      // Loopback
            '::1',            // IPv6 loopback
            '0.0.0.0',        // Todas las interfaces
        ];

        if (in_array($ip, $excludedRanges)) {
            return false;
        }

        // Verificar que NO sea una IP privada
        return filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false;
    }

    /**
     * Obtiene la IP pública desde caché
     *
     * @return string|null
     */
    private function getCachedPublicIp(): ?string
    {
        try {
            $cacheKey = 'public_ip_cache';
            $cached = cache()->get($cacheKey);
            
            if ($cached && isset($cached['ip'], $cached['timestamp'])) {
                // El caché es válido por 1 hora
                $cacheAge = time() - $cached['timestamp'];
                if ($cacheAge < 3600) {
                    return $cached['ip'];
                }
            }

            return null;
        } catch (\Exception $e) {
            Log::debug('Error al obtener IP desde caché: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Guarda la IP pública en caché
     *
     * @param string $ip
     * @return void
     */
    private function cachePublicIp(string $ip): void
    {
        try {
            $cacheKey = 'public_ip_cache';
            $cacheData = [
                'ip' => $ip,
                'timestamp' => time()
            ];
            
            // Guardar en caché por 1 hora
            cache()->put($cacheKey, $cacheData, 3600);
            Log::debug("IP pública guardada en caché: {$ip}");
        } catch (\Exception $e) {
            Log::debug('Error al guardar IP en caché: ' . $e->getMessage());
        }
    }
}
