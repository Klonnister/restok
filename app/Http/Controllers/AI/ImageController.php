<?php

namespace App\Http\Controllers\AI;

use App\Http\Controllers\Controller;
use App\Http\Requests\AI\ImageRequest;
use App\Models\AiErrorLog;
use App\Models\AiModel;
use App\Services\AI\OpenAIService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use OpenAI\Exceptions\ErrorException;
use OpenAI\Exceptions\TransporterException;

class ImageController extends Controller
{
    public function __construct(
        private readonly OpenAIService $openAI,
    ) {}

    public function generate(ImageRequest $request): JsonResponse
    {
        $model = AiModel::findOrFail($request->model_id);

        $flaggedCategories = $this->openAI->moderate($request->prompt);

        if ($flaggedCategories !== null) {
            $this->logError($model, $request, 'moderation_blocked', 'Contenido bloqueado por moderación', [
                'flagged_categories' => $flaggedCategories,
            ]);

            return response()->json([
                'error' => 'El contenido fue bloqueado por las políticas de uso.',
            ], 422);
        }

        try {
            $url = $request->hasFile('reference_image')
                ? $this->openAI->editImage($model, $request->prompt, $request->file('reference_image'), $request->params ?? [], Auth::id())
                : $this->openAI->generateImage($model, $request->prompt, $request->params ?? [], Auth::id());
        } catch (\RuntimeException $e) {
            return response()->json(['error' => $e->getMessage()], 422);
        } catch (ErrorException $e) {
            $this->logError($model, $request, $e->getStatusCode(), $e->getMessage(), [
                'code' => $e->getErrorCode(),
                'type' => $e->getErrorType(),
            ]);

            return response()->json(['error' => 'Error al comunicarse con la IA. Intenta de nuevo.'], 500);
        } catch (TransporterException $e) {
            $this->logError($model, $request, 0, $e->getMessage(), null);

            return response()->json(['error' => 'Error de red al comunicarse con la IA. Intenta de nuevo.'], 500);
        } catch (\Throwable $e) {
            $this->logError($model, $request, $e->getCode(), $e->getMessage(), null);

            return response()->json(['error' => 'Error inesperado. Intenta de nuevo.'], 500);
        }

        return response()->json(['url' => $url]);
    }

    private function logError(AiModel $model, ImageRequest $request, int|string $errorCode, string $errorMessage, ?array $errorBody): void
    {
        AiErrorLog::create([
            'user_id' => Auth::id(),
            'ai_model_id' => $model->id,
            'provider' => $model->provider,
            'model_identifier' => $model->model_id,
            'type' => $model->type,
            'request_payload' => [
                'prompt' => $request->prompt,
                'params' => $request->params ?? [],
            ],
            'error_code' => (string) $errorCode ?: null,
            'error_message' => $errorMessage,
            'error_body' => $errorBody,
        ]);
    }
}
