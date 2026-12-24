<?php

namespace App\Services\AI;

use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Http;
use Throwable;

class OpenAICostService
{
    /**
     * Fetch the total real cost from the OpenAI Organization Costs API for the given period.
     * Returns null if the API call fails or the key lacks admin permissions.
     */
    public function fetchCost(CarbonInterface $startDate, CarbonInterface $endDate): ?float
    {
        $adminKey = config('services.openai.admin_key');

        if (! $adminKey) {
            return null;
        }

        try {
            $response = Http::withToken($adminKey)
                ->timeout(10)
                ->get('https://api.openai.com/v1/organization/costs', [
                    'start_time' => $startDate->startOfDay()->timestamp,
                    'end_time' => $endDate->endOfDay()->timestamp,
                    'bucket_width' => '1d',
                    'limit' => 31,
                ]);

            if (! $response->successful()) {
                return null;
            }

            $total = 0.0;
            foreach ($response->json('data', []) as $bucket) {
                foreach ($bucket['results'] ?? [] as $result) {
                    $total += (float) ($result['amount']['value'] ?? 0);
                }
            }

            return round($total, 6);
        } catch (Throwable) {
            return null;
        }
    }
}
