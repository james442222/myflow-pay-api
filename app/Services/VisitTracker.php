<?php

namespace App\Services;

use App\Models\PaymentLink;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Records an anonymous visit on a hosted payment link. Geolocation is best
 * effort: a slow or failing lookup must never delay the checkout page.
 */
class VisitTracker
{
    public function record(PaymentLink $link, Request $request): void
    {
        try {
            [$countryCode, $countryName] = $this->locate($request->ip());

            $link->visits()->create([
                'ip_address' => $request->ip(),
                'country_code' => $countryCode,
                'country_name' => $countryName,
                'device_type' => $this->deviceType((string) $request->userAgent()),
            ]);
        } catch (\Throwable $e) {
            Log::warning('Visit tracking failed', ['link_id' => $link->id, 'error' => $e->getMessage()]);
        }
    }

    private function deviceType(string $userAgent): string
    {
        return match (true) {
            (bool) preg_match('/(tablet|ipad|playbook|silk)|(android(?!.*mobi))/i', $userAgent) => 'Tablet',
            (bool) preg_match('/(mobile|android|iphone|ipod|blackberry|iemobile|opera mini)/i', $userAgent) => 'Mobile',
            default => 'Desktop',
        };
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function locate(?string $ip): array
    {
        if (! $ip || ! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            return ['XX', 'Inconnu'];
        }

        $response = Http::timeout(4)
            ->get("https://ipapi.co/{$ip}/json/")
            ->json();

        return [
            $response['country_code'] ?? 'XX',
            $response['country_name'] ?? 'Inconnu',
        ];
    }
}
