<?php

namespace AdminFlow\CMS\Http\Controllers;

use AdminFlow\CMS\Models\MediaImage;
use AdminFlow\CMS\Services\MediaReferences;
use AdminFlow\CMS\Services\MediaService;
use AdminFlow\Core\Http\Responses\HtmxResponse;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class MediaController
{
    public function index(Request $request, MediaReferences $references): View|Response
    {
        Gate::authorize('cms.media.view');
        $search = $this->search($request);
        $mode = $request->query('view') === 'grid' ? 'grid' : 'workbench';
        $query = array_filter(['view' => $mode, 'search' => $search], static fn($value) => $value !== '');
        $images = $this->images($search, $query);
        $pageAdjusted = $images->currentPage() > $images->lastPage();
        if ($pageAdjusted) {
            $images = $this->images($search, $query, $images->lastPage());
        }

        $selection = $request->query('selected');
        $selected = (Str::isUuid($selection) ? $images->firstWhere('id', $selection) : null) ?? $images->first();
        $query['page'] = $images->currentPage() > 1 ? $images->currentPage() : null;
        $isPartial = $request->isHtmxPartial();
        $data = [
            'images' => $images,
            'counts' => $references->referenceCounts($images),
            'selected' => $selected,
            'mode' => $mode,
            'search' => $search,
            'query' => $query,
            'refreshUrl' => route(
                'admin.cms.media.index',
                $query + ['selected' => $mode === 'grid' ? $selected?->id : null],
            ),
        ];

        if ($isPartial && $pageAdjusted) {
            return response()
                ->view('adminflow-cms::media.panel', $data)
                ->header('HX-Replace-Url', route('admin.cms.media.index', $query));
        }

        return view($isPartial ? 'adminflow-cms::media.panel' : 'adminflow-cms::media.index', $data);
    }

    public function picker(Request $request): View
    {
        Gate::authorize('cms.media.view');
        $search = $this->search($request);

        return view('adminflow-cms::media.picker', [
            'images' => $this->images($search, ['search' => $search]),
            'search' => $search,
            'mode' => $request->query('mode') === 'cover' ? 'cover' : 'insert',
        ]);
    }

    public function show(Request $request, string $image, MediaReferences $references): View
    {
        Gate::authorize('cms.media.view');
        $file = MediaImage::query()->findOrFail($image);
        $partial = $request->isHtmxPartial();

        return view($partial ? 'adminflow-cms::media.details' : 'adminflow-cms::media.show', [
            'image' => $file,
            'count' => $references->referenceCounts([$file])[$image] ?? 0,
            'insideModal' => $partial,
        ]);
    }

    public function store(Request $request, MediaService $media): Response|RedirectResponse|JsonResponse
    {
        Gate::authorize('cms.media.upload');

        try {
            $request->validate([
                'image' => ['required', 'file', 'max:' . config('adminflow-cms.media.max_kilobytes')],
            ], [
                'image.required' => '请选择一张图片。',
                'image.file' => '图片上传失败，请检查文件和大小。',
                'image.uploaded' => '图片上传失败，请检查文件和大小。',
                'image.max' => '图片超出文件大小上限。',
            ]);
            ['image' => $image, 'reused' => $reused] = $media->upload($request->file('image'));
        } catch (ValidationException $exception) {
            if (!$request->expectsJson() && $request->isHtmx()) {
                return response()->view(
                    'adminflow-cms::media.upload-error',
                    [
                        'message' => $exception->errors()['image'][0] ?? '图片上传失败。',
                    ],
                    422,
                );
            }

            throw $exception;
        }

        $message = $reused ? '已复用媒体库中的图片' : '图片已上传';
        if ($request->expectsJson()) {
            return response()->json(
                [
                    'url' => $image->url(),
                    'markdown' => $image->markdown(),
                    'reused' => $reused,
                ],
                $reused ? 200 : 201,
            );
        }
        if ($request->isHtmx()) {
            return HtmxResponse::toast($message, additionalEvents: ['mediaSaved' => [
                'overlay' => $request->input('source') === 'grid' ? 'media-upload-modal' : null,
            ]])->header('HX-Reswap', 'none');
        }

        return redirect()->route('admin.cms.media.index')->with('success', $message);
    }

    public function destroy(Request $request, string $image, MediaService $media): Response|RedirectResponse
    {
        Gate::authorize('cms.media.upload');
        $cleaned = $media->delete($image);
        $message = $cleaned ? '图片已删除' : '公开链接已停用，清理存储文件失败，请检查系统日志。';

        if ($request->isHtmx()) {
            return HtmxResponse::toast($message, $cleaned ? 'success' : 'error', ['mediaSaved' => [
                'overlay' => 'media-delete-' . $image,
            ]])->header('HX-Reswap', 'none');
        }

        return redirect()->route('admin.cms.media.index')->with($cleaned ? 'success' : 'error', $message);
    }

    public function original(string $image, string $extension, MediaService $media): StreamedResponse
    {
        $file = MediaImage::query()->findOrFail($image);

        return $this->streamFile($media->disk($file), $file->originalPath(), $file->mime_type);
    }

    public function thumbnail(string $image, string $extension, MediaService $media): StreamedResponse
    {
        $file = MediaImage::query()->findOrFail($image);

        return $this->streamFile($media->disk($file), $file->thumbnailPath(), 'image/webp');
    }

    public function legacyOriginal(string $image): RedirectResponse
    {
        $file = MediaImage::query()->findOrFail($image);

        return redirect()->to($file->url(), 301);
    }

    public function legacyThumbnail(string $image): RedirectResponse
    {
        $file = MediaImage::query()->findOrFail($image);

        return redirect()->to($file->thumbnailUrl(), 301);
    }

    private function streamFile(Filesystem $disk, string $path, string $mime): StreamedResponse
    {
        $stream = $disk->readStream($path);
        abort_unless(is_resource($stream), 404);

        return response()->stream(static function () use ($stream): void {
            try {
                fpassthru($stream);
            } finally {
                fclose($stream);
            }
        }, headers: [
            'Content-Type' => $mime,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'public, max-age=0, must-revalidate',
        ]);
    }

    private function search(Request $request): string
    {
        $value = $request->query('search');

        return is_string($value) ? trim(mb_substr($value, 0, 100)) : '';
    }

    /**
     * @param array<string, string> $query
     * @return LengthAwarePaginator<int, MediaImage>
     */
    private function images(string $search, array $query, ?int $page = null): LengthAwarePaginator
    {
        return MediaImage::query()
            ->when($search !== '', static fn($builder) => $builder->whereLike('original_name', '%' . $search . '%'))
            ->latest()
            ->orderByDesc('id')
            ->paginate(12, page: $page)
            ->appends($query);
    }
}
