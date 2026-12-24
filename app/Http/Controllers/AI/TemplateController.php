<?php

namespace App\Http\Controllers\AI;

use App\Http\Controllers\Controller;
use App\Http\Requests\AI\TemplateRequest;
use App\Models\AiTemplate;
use Illuminate\Http\JsonResponse;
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
            'ai_model' => [
                'name' => $t->aiModel->name,
                'type' => $t->aiModel->type,
            ],
            'prompt' => $t->prompt,
            'created_at' => $t->created_at,
        ]);

        return Inertia::render('ai/Templates', [
            'templates' => $templates,
        ]);
    }

    public function store(TemplateRequest $request): JsonResponse|RedirectResponse
    {
        $template = AiTemplate::create([
            'user_id' => Auth::id(),
            'ai_model_id' => $request->ai_model_id,
            'name' => $request->name,
            'params' => $request->params ?? [],
            'prompt' => $request->prompt,
        ]);

        if ($request->expectsJson()) {
            return response()->json(['id' => $template->id, 'name' => $template->name], 201);
        }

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
