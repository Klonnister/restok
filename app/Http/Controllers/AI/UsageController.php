<?php

namespace App\Http\Controllers\AI;

use App\Http\Controllers\Controller;
use App\Models\AiRequest;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class UsageController extends Controller
{
    public function index(Request $request): Response
    {
        $startDate = Carbon::parse($request->get('start_date', now()->startOfMonth()->toDateString()))->startOfDay();
        $endDate = Carbon::parse($request->get('end_date', now()->toDateString()))->endOfDay();

        if ($startDate->diffInDays($endDate) > 31) {
            $startDate = $endDate->copy()->subDays(31)->startOfDay();
        }

        $requests = AiRequest::with([
            'aiModel:id,name,type',
            'user:id,name',
        ])
            ->whereBetween('created_at', [$startDate, $endDate])
            ->orderByDesc('created_at')
            ->paginate(50)
            ->withQueryString();

        $estimatedCostUsd = (float) AiRequest::whereBetween('created_at', [$startDate, $endDate])->sum('cost_usd');

        return Inertia::render('ai/usage/Index', [
            'requests' => $requests,
            'estimatedCostUsd' => $estimatedCostUsd,
            'filters' => [
                'start_date' => $startDate->toDateString(),
                'end_date' => $endDate->toDateString(),
            ],
        ]);
    }
}
