<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UploadMediaRequest;
use App\Models\Media;
use App\Services\MediaImageOptimizer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class MediaController extends Controller
{
    public function index(Request $request): View
    {
        $media = Media::query()
            ->when($request->filled('q'), fn (Builder $query) => $query->where('original_name', 'like', '%'.$request->string('q')->toString().'%'))
            ->latest()
            ->paginate(24)
            ->withQueryString();

        return view('admin.media.index', compact('media'));
    }

    public function store(UploadMediaRequest $request, MediaImageOptimizer $optimizer): RedirectResponse
    {
        $files = array_values($request->file('files', []));

        if ($request->hasFile('file')) {
            $files[] = $request->file('file');
        }

        $storedPaths = [];
        $mediaRecords = [];
        $optimizationSkipped = false;

        try {
            $altTexts = $request->validated('alt_texts', []);

            foreach ($files as $index => $file) {
                $dimensions = $file->dimensions();

                if (! is_array($dimensions) || ! isset($dimensions[0], $dimensions[1])) {
                    throw ValidationException::withMessages([
                        'files' => 'An uploaded image does not contain valid dimensions.',
                    ]);
                }

                $optimized = $optimizer->optimize($file);
                $legacyAltTexts = [
                    'fr' => $request->validated('alt_text_fr'),
                    'en' => $request->validated('alt_text_en'),
                ];

                if ($optimized === null) {
                    $path = $file->storePublicly('portfolio', 'public');

                    if (! is_string($path)) {
                        throw new RuntimeException('The uploaded image could not be stored.');
                    }

                    $storedPaths[] = $path;
                    $mimeType = (string) $file->getMimeType();
                    $size = $file->getSize();
                    $width = $dimensions[0];
                    $height = $dimensions[1];
                    $variants = [];
                    $optimizationSkipped = $optimizationSkipped || $mimeType !== 'image/webp';
                } else {
                    $originalPath = $file->storePublicly('portfolio/originals', 'public');

                    if (! is_string($originalPath)) {
                        throw new RuntimeException('The original image could not be stored.');
                    }

                    $storedPaths[] = $originalPath;
                    $path = 'portfolio/'.Str::uuid().'.webp';

                    if (! Storage::disk('public')->put($path, $optimized['image'])) {
                        throw new RuntimeException('The optimized image could not be stored.');
                    }

                    $storedPaths[] = $path;
                    $thumbnailPath = $path;

                    if (max($optimized['width'], $optimized['height']) > 640) {
                        $thumbnailPath = 'portfolio/thumbnails/'.Str::uuid().'.webp';

                        if (! Storage::disk('public')->put($thumbnailPath, $optimized['thumbnail'])) {
                            throw new RuntimeException('The image preview could not be stored.');
                        }

                        $storedPaths[] = $thumbnailPath;
                    }

                    $mimeType = 'image/webp';
                    $size = strlen($optimized['image']);
                    $width = $optimized['width'];
                    $height = $optimized['height'];
                    $variants = [
                        'original' => [
                            'path' => $originalPath,
                            'mime_type' => (string) $file->getMimeType(),
                            'size' => $file->getSize(),
                        ],
                        'thumbnail' => ['path' => $thumbnailPath],
                    ];
                }

                $mediaRecords[] = [
                    'disk' => 'public',
                    'path' => $path,
                    'original_name' => Str::limit(basename($file->getClientOriginalName()), 100, ''),
                    'mime_type' => $mimeType,
                    'size' => $size,
                    'width' => $width,
                    'height' => $height,
                    'variants' => $variants,
                    'alt_texts' => array_filter([
                        'fr' => $altTexts[$index]['fr'] ?? $legacyAltTexts['fr'],
                        'en' => $altTexts[$index]['en'] ?? $legacyAltTexts['en'],
                    ], fn (?string $value): bool => filled($value)),
                ];
            }

            DB::transaction(function () use ($mediaRecords): void {
                foreach ($mediaRecords as $record) {
                    $media = Media::query()->create([
                        'disk' => $record['disk'],
                        'path' => $record['path'],
                        'original_name' => $record['original_name'],
                        'mime_type' => $record['mime_type'],
                        'size' => $record['size'],
                        'width' => $record['width'],
                        'height' => $record['height'],
                        'variants' => $record['variants'],
                    ]);

                    foreach ($record['alt_texts'] as $locale => $value) {
                        $media->translations()->create([
                            'locale' => $locale,
                            'field' => 'alt_text',
                            'value' => trim($value),
                        ]);
                    }
                }
            });
        } catch (Throwable $exception) {
            Storage::disk('public')->delete($storedPaths);

            throw $exception;
        }

        $response = back()->with('success', count($mediaRecords).' image(s) uploaded.');

        if ($optimizationSkipped) {
            return $response->with('warning', 'Certaines images ont été conservées dans leur format d’origine car leur optimisation WebP n’était pas disponible.');
        }

        return $response;
    }

    public function destroy(Media $media): RedirectResponse
    {
        $isReferenced = DB::table('mediaables')->where('media_id', $media->getKey())->exists()
            || DB::table('personal_profiles')->where('photo_media_id', $media->getKey())->orWhere('cv_media_id', $media->getKey())->exists()
            || DB::table('seo_metadata')->where('og_image_media_id', $media->getKey())->exists();

        if ($isReferenced) {
            throw ValidationException::withMessages([
                'media' => 'This media is still referenced by published or profile content.',
            ]);
        }

        $variants = is_array($media->variants) ? $media->variants : [];
        $paths = collect([
            $media->path,
            $variants['thumbnail']['path'] ?? null,
            $variants['original']['path'] ?? null,
        ])->filter()->unique()->values();

        foreach ($paths as $path) {
            if (! Storage::disk($media->disk)->delete($path)) {
                throw new RuntimeException('The media file could not be removed from storage.');
            }
        }

        $media->translations()->delete();
        $media->delete();

        return back()->with('success', 'Media deleted.');
    }
}
