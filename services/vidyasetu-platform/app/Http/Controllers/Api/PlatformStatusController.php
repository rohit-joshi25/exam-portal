<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class PlatformStatusController extends Controller
{
    public function status(): JsonResponse
    {
        $services = $this->probeServices();
        $hostMetrics = $this->hostMetrics($services);

        $criticalServices = collect($services)->where('state', 'critical')->count();
        $overall = $criticalServices > 0 ? 'degraded' : 'ok';

        return response()->json([
            'success' => true,
            'status' => $overall,
            'service' => (string) config('platform.service_name', 'platform-service'),
            'version' => (string) config('platform.service_version', '1.0.0'),
            'metrics' => $hostMetrics,
            'services' => $services,
            'summary' => [
                'total' => count($services),
                'healthy' => collect($services)->where('state', 'healthy')->count(),
                'critical' => $criticalServices,
            ],
        ]);
    }

    public function services(): JsonResponse
    {
        $services = $this->probeServices();

        return response()->json([
            'success' => true,
            'services' => $services,
            'summary' => [
                'total' => count($services),
                'healthy' => collect($services)->where('state', 'healthy')->count(),
                'critical' => collect($services)->where('state', 'critical')->count(),
            ],
        ]);
    }

    /**
     * @param  list<array{name:string,url:string,status:string,state:string,latency_ms:int|null,http_status:int|null}>  $services
     * @return list<array{label:string,value:string,percentage:int,color:string,state:string}>
     */
    private function hostMetrics(array $services): array
    {
        return [
            $this->serverLoadMetric(),
            $this->redisStatusMetric(),
            $this->storageUsageMetric(),
            $this->serviceCatalogMetric($services),
        ];
    }

    /**
     * @return list<array{name:string,url:string,status:string,state:string,latency_ms:int|null,http_status:int|null}>
     */
    private function probeServices(): array
    {
        $timeout = max(0.5, (float) config('platform.probe_timeout', 2));
        $entries = $this->monitoredServiceMap();
        $results = [];

        foreach ($entries as $name => $baseUrl) {
            $healthUrl = rtrim($baseUrl, '/').'/health';
            $started = microtime(true);

            try {
                $response = Http::timeout($timeout)
                    ->acceptJson()
                    ->get($healthUrl);

                $latencyMs = (int) round((microtime(true) - $started) * 1000);
                $ok = $response->successful();
                $bodyStatus = strtolower((string) ($response->json('status') ?? ''));
                $healthy = $ok && ($bodyStatus === '' || in_array($bodyStatus, ['ok', 'healthy', 'up'], true));

                $results[] = [
                    'name' => $name,
                    'url' => $healthUrl,
                    'status' => $healthy ? 'up' : 'down',
                    'state' => $healthy ? 'healthy' : 'critical',
                    'latency_ms' => $latencyMs,
                    'http_status' => $response->status(),
                ];
            } catch (\Throwable) {
                $results[] = [
                    'name' => $name,
                    'url' => $healthUrl,
                    'status' => 'down',
                    'state' => 'critical',
                    'latency_ms' => null,
                    'http_status' => null,
                ];
            }
        }

        return $results;
    }

    /**
     * @return array<string, string>
     */
    private function monitoredServiceMap(): array
    {
        $raw = trim((string) config('platform.monitored_services', ''));
        if ($raw === '') {
            return [];
        }

        $map = [];
        foreach (explode(',', $raw) as $pair) {
            $pair = trim($pair);
            if ($pair === '' || ! str_contains($pair, '=')) {
                continue;
            }
            [$name, $url] = array_map('trim', explode('=', $pair, 2));
            if ($name !== '' && $url !== '') {
                $map[$name] = $url;
            }
        }

        return $map;
    }

    /**
     * @return array{label:string,value:string,percentage:int,color:string,state:string}
     */
    private function serverLoadMetric(): array
    {
        $load = null;
        if (function_exists('sys_getloadavg')) {
            $averages = sys_getloadavg();
            $load = is_array($averages) ? ($averages[0] ?? null) : null;
        }

        $percentage = $load === null ? null : max(0, min(100, (int) round($load * 100)));

        return $this->makeMetric(
            label: 'Server Load',
            percentage: $percentage,
            fallbackLabel: $load === null ? 'Unavailable' : number_format((float) $load, 2),
            thresholds: ['healthy' => 40, 'warning' => 75]
        );
    }

    /**
     * @return array{label:string,value:string,percentage:int,color:string,state:string}
     */
    private function redisStatusMetric(): array
    {
        if (config('cache.default') !== 'redis') {
            return [
                'label' => 'Redis Status',
                'value' => 'Not configured',
                'percentage' => 0,
                'color' => 'gray',
                'state' => 'healthy',
            ];
        }

        try {
            Cache::store('redis')->put('platform_health_check', 'ok', 10);
            $ok = Cache::store('redis')->get('platform_health_check') === 'ok';

            return [
                'label' => 'Redis Status',
                'value' => $ok ? 'Connected' : 'Error',
                'percentage' => $ok ? 10 : 100,
                'color' => $ok ? 'green' : 'red',
                'state' => $ok ? 'healthy' : 'critical',
            ];
        } catch (\Throwable) {
            return [
                'label' => 'Redis Status',
                'value' => 'Down',
                'percentage' => 100,
                'color' => 'red',
                'state' => 'critical',
            ];
        }
    }

    /**
     * @return array{label:string,value:string,percentage:int,color:string,state:string}
     */
    private function storageUsageMetric(): array
    {
        $storagePath = storage_path();
        $total = @disk_total_space($storagePath);
        $free = @disk_free_space($storagePath);

        if (! $total || $free === false) {
            return $this->makeMetric(
                label: 'Storage Usage',
                percentage: null,
                fallbackLabel: 'Unavailable',
                thresholds: ['healthy' => 70, 'warning' => 90]
            );
        }

        $usedPercentage = (int) round((($total - $free) / $total) * 100);

        return $this->makeMetric(
            label: 'Storage Usage',
            percentage: $usedPercentage,
            fallbackLabel: $usedPercentage.'%',
            thresholds: ['healthy' => 70, 'warning' => 90]
        );
    }

    /**
     * @param  list<array{name:string,url:string,status:string,state:string,latency_ms:int|null,http_status:int|null}>  $services
     * @return array{label:string,value:string,percentage:int,color:string,state:string}
     */
    private function serviceCatalogMetric(array $services): array
    {
        $total = max(1, count($services));
        $down = collect($services)->where('state', 'critical')->count();
        $percentage = (int) round(($down / $total) * 100);

        return $this->makeMetric(
            label: 'Microservice Failures',
            percentage: $percentage,
            fallbackLabel: "{$down}/{$total} down",
            thresholds: ['healthy' => 1, 'warning' => 25]
        );
    }

    /**
     * @param  array{healthy:int,warning:int}  $thresholds
     * @return array{label:string,value:string,percentage:int,color:string,state:string}
     */
    private function makeMetric(string $label, ?int $percentage, string $fallbackLabel, array $thresholds): array
    {
        $value = $percentage === null ? $fallbackLabel : $percentage.'%';
        $state = 'healthy';
        $color = 'green';

        if ($percentage !== null) {
            if ($percentage >= $thresholds['warning']) {
                $state = 'critical';
                $color = 'red';
            } elseif ($percentage >= $thresholds['healthy']) {
                $state = 'warning';
                $color = 'yellow';
            } else {
                $color = match ($label) {
                    'Storage Usage' => 'cyan',
                    'Microservice Failures' => 'violet',
                    default => 'green',
                };
            }
        } else {
            $color = 'gray';
        }

        return [
            'label' => $label,
            'value' => $value,
            'percentage' => $percentage ?? 0,
            'color' => $color,
            'state' => $state,
        ];
    }
}
