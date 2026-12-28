<?php

namespace App\Listeners;

use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\Conversions\ConversionCollection;
use Spatie\MediaLibrary\Conversions\Events\ConversionHasBeenCompletedEvent;

class DeleteOriginalAfterConversionsListener
{
    public function handle(ConversionHasBeenCompletedEvent $event): void
    {
        $media = $event->media;

        $expected = ConversionCollection::createForMedia($media)
            ->filter(fn ($c) => $c->shouldBePerformedOn($media->collection_name))
            ->map(fn ($c) => $c->getName());

        if ($expected->isEmpty()) {
            return;
        }

        $allGenerated = $expected->every(fn ($name) => $media->hasGeneratedConversion($name));

        if ($allGenerated) {
            Storage::disk($media->disk)->delete($media->getPathRelativeToRoot());
        }
    }
}
