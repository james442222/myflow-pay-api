<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ShwaryService;
use App\Support\Uploads;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

/**
 * Read-only health view. It reports whether an integration is configured, and
 * never returns the credentials themselves.
 */
class SystemController extends Controller
{
    public function health(ShwaryService $shwary): JsonResponse
    {
        return response()->json([
            'app' => [
                'environment' => app()->environment(),
                'version' => app()->version(),
            ],
            'database' => ['connected' => $this->databaseIsReachable()],
            'integrations' => [
                'shwary' => [
                    'configured' => $shwary->isConfigured(),
                    'sandbox' => (bool) config('services.shwary.sandbox'),
                    'webhook_secret_set' => (bool) config('services.shwary.webhook_secret'),
                ],
                'mail' => ['mailer' => config('mail.default')],
                'storage' => ['public_disk' => Uploads::publicDisk()],
            ],
        ]);
    }

    private function databaseIsReachable(): bool
    {
        try {
            DB::connection()->getPdo();

            return true;
        } catch (\Throwable) {
            return false;
        }
    }
}
