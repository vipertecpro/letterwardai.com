<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class HealthController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $checks = [
            'database' => $this->databaseIsAvailable(),
            'cache' => $this->cacheIsAvailable(),
            'storage' => $this->storageIsWritable(),
            'queue' => is_string(config('queue.default')) && config('queue.default') !== '',
        ];

        $healthy = ! in_array(false, $checks, true);

        return response()->json([
            'status' => $healthy ? 'ok' : 'degraded',
            'app' => config('app.name', 'Letterward AI'),
            'checks' => $checks,
        ], $healthy ? 200 : 503);
    }

    private function databaseIsAvailable(): bool
    {
        try {
            DB::select('select 1');

            return true;
        } catch (Throwable) {
            return false;
        }
    }

    private function cacheIsAvailable(): bool
    {
        try {
            $key = 'health:'.bin2hex(random_bytes(8));

            Cache::put($key, 'ok', 10);
            $value = Cache::get($key);
            Cache::forget($key);

            return $value === 'ok';
        } catch (Throwable) {
            return false;
        }
    }

    private function storageIsWritable(): bool
    {
        try {
            $path = 'health/'.bin2hex(random_bytes(8)).'.txt';

            Storage::disk('local')->put($path, 'ok');
            $exists = Storage::disk('local')->exists($path);
            Storage::disk('local')->delete($path);

            return $exists;
        } catch (Throwable) {
            return false;
        }
    }
}
