<?php

namespace App\Http\Controllers\AI;

use App\Http\Controllers\Controller;
use App\Models\AiModel;
use Inertia\Inertia;
use Inertia\Response;

class AiController extends Controller
{
    public function index(): Response
    {
        $textModels = AiModel::active()
            ->ofType('text')
            ->forProvider('openai')
            ->orderByDesc('is_default')
            ->orderBy('name')
            ->get()
            ->map(fn ($m) => [
                'id' => $m->id,
                'name' => $m->name,
                'model_id' => $m->model_id,
                'is_default' => $m->is_default,
                'config' => $m->config,
            ]);

        return Inertia::render('ai/Index', [
            'textModels' => $textModels,
        ]);
    }
}
