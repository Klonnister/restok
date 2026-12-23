<?php

namespace App\Http\Controllers\AI;

use App\Http\Controllers\Controller;
use App\Http\Requests\AI\TemplateRequest;
use App\Models\AiModel;
use App\Models\AiTemplate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class TemplateController extends Controller
{
    public function index(): Response
    {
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

        return Inertia::render('ai/Templates', [
            'templates' => $templates,
            'textModels' => $textModels,
        ]);
    }

    public function store(TemplateRequest $request): RedirectResponse
    {
        AiTemplate::create([
            'user_id' => Auth::id(),
            'ai_model_id' => $request->ai_model_id,
            'name' => $request->name,
            'params' => $request->params ?? [],
            'prompt' => $request->prompt,
        ]);

        return back()->with('success', 'Template creado exitosamente.');
    }

    public function update(TemplateRequest $request, AiTemplate $template): RedirectResponse
    {
        $template->update([
            'ai_model_id' => $request->ai_model_id,
            'name' => $request->name,
            'params' => $request->params ?? [],
            'prompt' => $request->prompt,
        ]);

        return back()->with('success', 'Template actualizado exitosamente.');
    }

    public function destroy(AiTemplate $template): RedirectResponse
    {
        $template->delete();

        return back()->with('success', 'Template eliminado.');
    }
}
