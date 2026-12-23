<?php

namespace Database\Seeders;

use App\Models\AiModel;
use Illuminate\Database\Seeder;

class AiModelSeeder extends Seeder
{
    public function run(): void
    {
        $models = [
            // ── Texto ────────────────────────────────────────────────────────
            // Modelo de razonamiento: soporta reasoning_effort + max_completion_tokens, NO temperature
            [
                'provider' => 'openai',
                'model_id' => 'gpt-6.2-sol',
                'name' => 'Premium',
                'type' => 'text',
                'is_active' => true,
                'is_default' => false,
                'config' => [
                    'params' => [
                        'max_completion_tokens' => [
                            'default' => 2000,
                            'options' => [
                                ['value' => 500,  'label' => 'Corta (375 palabras)'],
                                ['value' => 1000, 'label' => 'Normal (750 palabras)'],
                                ['value' => 2000, 'label' => 'Larga (1,500 palabras)'],
                                ['value' => 4000, 'label' => 'Muy larga (3,000 palabras)'],
                            ],
                            'label' => 'Extensión de respuesta',
                        ],
                        'reasoning_effort' => [
                            'default' => 'medium',
                            'options' => [
                                ['value' => 'low',    'label' => 'Bajo'],
                                ['value' => 'medium', 'label' => 'Medio'],
                                ['value' => 'high',   'label' => 'Alto'],
                            ],
                            'label' => 'Nivel de razonamiento',
                        ],
                    ],
                ],
            ],
            [
                'provider' => 'openai',
                'model_id' => 'gpt-6.1-terra',
                'name' => 'Estándar',
                'type' => 'text',
                'is_active' => true,
                'is_default' => true,
                'config' => [
                    'params' => [
                        'max_completion_tokens' => [
                            'default' => 2000,
                            'options' => [
                                ['value' => 500,  'label' => 'Corta (375 palabras)'],
                                ['value' => 1000, 'label' => 'Normal (750 palabras)'],
                                ['value' => 2000, 'label' => 'Larga (1,500 palabras)'],
                                ['value' => 4000, 'label' => 'Muy larga (3,000 palabras)'],
                            ],
                            'label' => 'Extensión de respuesta',
                        ],
                        'reasoning_effort' => [
                            'default' => 'medium',
                            'options' => [
                                ['value' => 'low',    'label' => 'Bajo'],
                                ['value' => 'medium', 'label' => 'Medio'],
                                ['value' => 'high',   'label' => 'Alto'],
                            ],
                            'label' => 'Nivel de razonamiento',
                        ],
                    ],
                ],
            ],
            [
                'provider' => 'openai',
                'model_id' => 'gpt-6-luna',
                'name' => 'Económico',
                'type' => 'text',
                'is_active' => true,
                'is_default' => false,
                'config' => [
                    'params' => [
                        'max_completion_tokens' => [
                            'default' => 1000,
                            'options' => [
                                ['value' => 500,  'label' => 'Corta (375 palabras)'],
                                ['value' => 1000, 'label' => 'Normal (750 palabras)'],
                                ['value' => 2000, 'label' => 'Larga (1,500 palabras)'],
                                ['value' => 4000, 'label' => 'Muy larga (3,000 palabras)'],
                            ],
                            'label' => 'Extensión de respuesta',
                        ],
                        'reasoning_effort' => [
                            'default' => 'medium',
                            'options' => [
                                ['value' => 'low',    'label' => 'Bajo'],
                                ['value' => 'medium', 'label' => 'Medio'],
                                ['value' => 'high',   'label' => 'Alto'],
                            ],
                            'label' => 'Nivel de razonamiento',
                        ],
                    ],
                ],
            ],

            // ── Imagen ───────────────────────────────────────────────────────
            [
                'provider' => 'openai',
                'model_id' => 'gpt-image-2.6-sunburst',
                'name' => 'Premium',
                'type' => 'image',
                'is_active' => true,
                'is_default' => false,
                'config' => [
                    'params' => [
                        'size' => [
                            'default' => '1024x1024',
                            'options' => [
                                ['value' => '256x256',   'label' => 'Miniatura (256×256)'],
                                ['value' => '512x512',   'label' => 'Pequeña (512×512)'],
                                ['value' => '1024x1024', 'label' => 'Cuadrada (1024×1024)'],
                                ['value' => '1792x1024', 'label' => 'Horizontal (1792×1024)'],
                                ['value' => '1024x1792', 'label' => 'Vertical (1024×1792)'],
                            ],
                            'label' => 'Tamaño',
                        ],
                        'quality' => [
                            'default' => 'medium',
                            'options' => [
                                ['value' => 'low',    'label' => 'Baja'],
                                ['value' => 'medium', 'label' => 'Media'],
                                ['value' => 'high',   'label' => 'Alta'],
                                ['value' => 'xhigh',  'label' => 'Muy alta'],
                                ['value' => 'max',    'label' => 'Máxima'],
                            ],
                            'label' => 'Calidad',
                        ],
                    ],
                ],
            ],
            [
                'provider' => 'openai',
                'model_id' => 'gpt-image-2.6-flare',
                'name' => 'Estándar',
                'type' => 'image',
                'is_active' => true,
                'is_default' => true,
                'config' => [
                    'params' => [
                        'size' => [
                            'default' => '1024x1024',
                            'options' => [
                                ['value' => '256x256',   'label' => 'Miniatura (256×256)'],
                                ['value' => '512x512',   'label' => 'Pequeña (512×512)'],
                                ['value' => '1024x1024', 'label' => 'Cuadrada (1024×1024)'],
                                ['value' => '1792x1024', 'label' => 'Horizontal (1792×1024)'],
                                ['value' => '1024x1792', 'label' => 'Vertical (1024×1792)'],
                            ],
                            'label' => 'Tamaño',
                        ],
                        'quality' => [
                            'default' => 'medium',
                            'options' => [
                                ['value' => 'low',    'label' => 'Baja'],
                                ['value' => 'medium', 'label' => 'Media'],
                                ['value' => 'high',   'label' => 'Alta'],
                                ['value' => 'xhigh',  'label' => 'Muy alta'],
                                ['value' => 'max',    'label' => 'Máxima'],
                            ],
                            'label' => 'Calidad',
                        ],
                    ],
                ],
            ],
            [
                'provider' => 'openai',
                'model_id' => 'gpt-image-2.5-flare-2026-09-08',
                'name' => 'Económico',
                'type' => 'image',
                'is_active' => true,
                'is_default' => false,
                'config' => [
                    'params' => [
                        'size' => [
                            'default' => '1024x1024',
                            'options' => [
                                ['value' => '256x256',   'label' => 'Miniatura (256×256)'],
                                ['value' => '512x512',   'label' => 'Pequeña (512×512)'],
                                ['value' => '1024x1024', 'label' => 'Cuadrada (1024×1024)'],
                            ],
                            'label' => 'Tamaño',
                        ],
                        'quality' => [
                            'default' => 'medium',
                            'options' => [
                                ['value' => 'low',    'label' => 'Baja'],
                                ['value' => 'medium', 'label' => 'Media'],
                                ['value' => 'high',   'label' => 'Alta'],
                                ['value' => 'xhigh',  'label' => 'Muy alta'],
                                ['value' => 'max',    'label' => 'Máxima'],
                            ],
                            'label' => 'Calidad',
                        ],
                    ],
                ],
            ],

            // ── Embedding ────────────────────────────────────────────────────
            [
                'provider' => 'openai',
                'model_id' => 'text-embedding-3-small',
                'name' => 'Text Embedding 3 Small',
                'type' => 'embedding',
                'is_active' => true,
                'is_default' => true,
                'config' => null,
            ],

            // ── Moderación ───────────────────────────────────────────────────
            [
                'provider' => 'openai',
                'model_id' => 'omni-moderation-latest',
                'name' => 'Omni Moderation',
                'type' => 'moderation',
                'is_active' => true,
                'is_default' => true,
                'config' => null,
            ],
        ];

        foreach ($models as $model) {
            AiModel::updateOrCreate(
                ['provider' => $model['provider'], 'model_id' => $model['model_id']],
                $model
            );
        }
    }
}
