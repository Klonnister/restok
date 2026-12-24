<?php

namespace App\Http\Controllers\AI;

use App\Http\Controllers\Controller;
use App\Models\AiModel;
use App\Models\AiTemplate;
use Illuminate\Http\JsonResponse;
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

        $templates = AiTemplate::with('aiModel')->latest()->get()->map(fn ($t) => [
            'id' => $t->id,
            'name' => $t->name,
            'ai_model_id' => $t->ai_model_id,
            'ai_model' => [
                'id' => $t->aiModel->id,
                'name' => $t->aiModel->name,
                'config' => $t->aiModel->config,
            ],
            'params' => $t->params,
            'prompt' => $t->prompt,
        ]);

        return Inertia::render('ai/Index', [
            'textModels' => $textModels,
            'templates' => $templates,
        ]);
    }

    public function config(): JsonResponse
    {
        $textModels = AiModel::active()
            ->ofType('text')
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

        $imageModels = AiModel::active()
            ->ofType('image')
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

        $templates = AiTemplate::with('aiModel')->latest()->get()->map(fn ($t) => [
            'id' => $t->id,
            'name' => $t->name,
            'ai_model_id' => $t->ai_model_id,
            'ai_model' => [
                'id' => $t->aiModel->id,
                'name' => $t->aiModel->name,
                'type' => $t->aiModel->type,
                'config' => $t->aiModel->config,
            ],
            'params' => $t->params,
            'prompt' => $t->prompt,
        ]);

        return response()->json([
            'textModels' => $textModels,
            'imageModels' => $imageModels,
            'templates' => $templates,
        ]);
    }
}
