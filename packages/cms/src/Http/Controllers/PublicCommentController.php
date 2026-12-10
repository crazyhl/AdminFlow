<?php

namespace AdminFlow\CMS\Http\Controllers;

use AdminFlow\CMS\Enums\CommentStatus;
use AdminFlow\CMS\Models\Post;
use AdminFlow\CMS\Services\CommentService;
use AdminFlow\Core\Http\Responses\HtmxResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

final class PublicCommentController extends Controller
{
    public function __construct(
        private readonly CommentService $commentService,
    ) {}

    /**
     * 展示公开评论区
     */
    public function index(Post $post): View
    {
        abort_unless($post->isPublished(), 404);

        return view('adminflow-cms::themes.shared.comments', $this->threadData($post));
    }

    /**
     * 接收公开评论提交并按需返回 HTMX 局部响应
     */
    public function store(Request $request, Post $post): RedirectResponse|Response
    {
        abort_unless($post->isPublished(), 404);

        $throttleKey = 'cms-comments:' . (string) $request->ip();
        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            return $this->errorResponse($request, $post, 'body', '提交过于频繁，请稍后再试。');
        }
        RateLimiter::hit($throttleKey, 600);

        try {
            $validated = $request->validate([
                'nickname' => ['required', 'string', 'min:1', 'max:40'],
                'email' => ['nullable', 'string', 'email', 'max:120'],
                'body' => ['required', 'string', 'min:2', 'max:2000'],
                'parent_id' => ['nullable', 'integer', 'min:1'],
                'website' => ['nullable', 'string', 'max:0'],
            ]);

            $comment = $this->commentService->submit($post, $validated, $request->ip());
        } catch (ValidationException $exception) {
            return $this->validationResponse($request, $post, $exception);
        }

        $message = $comment->status === CommentStatus::APPROVED ? '评论已发布。' : '评论已提交，审核通过后展示。';

        if ($request->hasHeader('HX-Request')) {
            return HtmxResponse::toast(
                $message,
                'success',
                ['commentsSaved' => ['postId' => $post->id]],
                content: view('adminflow-cms::themes.shared.comments', $this->threadData($post))->render(),
            );
        }

        return redirect()->route('cms.comments.index', $post->slug)->with('success', $message);
    }

    /**
     * @return array<string, mixed>
     */
    private function threadData(Post $post): array
    {
        $thread = $this->commentService->thread($post);

        return [
            'post' => $post,
            'roots' => $thread['roots'],
            'tree' => $thread['tree'],
            'canComment' => $post->allow_comments,
        ];
    }

    private function validationResponse(
        Request $request,
        Post $post,
        ValidationException $exception,
    ): Response|RedirectResponse {
        if ($request->hasHeader('HX-Request')) {
            return HtmxResponse::validation(
                'adminflow-cms::themes.shared.comments',
                $this->threadData($post),
                $exception,
                $request,
                ['nickname', 'email', 'body', 'parent_id'],
            );
        }

        return redirect()->route('cms.comments.index', $post->slug)->withErrors($exception->errors())->withInput();
    }

    private function errorResponse(
        Request $request,
        Post $post,
        string $field,
        string $message,
    ): Response|RedirectResponse {
        if ($request->hasHeader('HX-Request')) {
            return response('', 422)->header(
                'HX-Trigger',
                (string) json_encode([
                    'showToast' => ['message' => $message, 'type' => 'error'],
                ], JSON_THROW_ON_ERROR),
            );
        }

        return redirect()->route('cms.comments.index', $post->slug)->withErrors([$field => $message])->withInput();
    }
}
