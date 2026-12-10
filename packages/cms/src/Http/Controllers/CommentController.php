<?php

namespace AdminFlow\CMS\Http\Controllers;

use AdminFlow\CMS\Enums\CommentStatus;
use AdminFlow\CMS\Models\Comment;
use AdminFlow\CMS\Services\CommentService;
use AdminFlow\Core\Http\Responses\HtmxResponse;
use AdminFlow\Core\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

final class CommentController extends Controller
{
    public function index(Request $request, CommentService $comments): View|Response|RedirectResponse
    {
        Gate::authorize('viewAny', Comment::class);

        $searchValue = $request->query('search');
        $search = is_string($searchValue) ? trim(mb_substr($searchValue, 0, 100)) : '';
        $statusValue = $request->query('status');
        $status = $statusValue === null ? CommentStatus::PENDING : null;
        if (is_string($statusValue) && $statusValue !== '') {
            $status = CommentStatus::tryFrom($statusValue);
        }

        $filters = [
            'search' => $search,
            'status' => $status?->value,
        ];
        $items = $comments->paginateForAdmin($filters);
        $data = [
            'comments' => $items,
            'filters' => $filters,
            'statuses' => CommentStatus::cases(),
            'statistics' => $comments->statistics(),
        ];

        $isPartial = $request->hasHeader('HX-Request') && !$request->hasHeader('HX-History-Restore-Request');

        return view($isPartial ? 'adminflow-cms::comments.panel' : 'adminflow-cms::comments.index', $data);
    }

    public function status(Request $request, Comment $comment, CommentService $comments): Response|RedirectResponse
    {
        Gate::authorize('moderate', $comment);

        $validated = $request->validate([
            'status' => ['required', Rule::in(['approved', 'spam'])],
        ], [
            'status.required' => '缺少目标状态。',
            'status.in' => '不支持的审核状态。',
        ]);

        /** @var User $actor */
        $actor = Auth::guard('admin')->user();
        $target = CommentStatus::from($validated['status']);
        $comments->moderate($comment, $target, $actor);
        $message = $target === CommentStatus::APPROVED ? '评论已通过' : '评论已标记为垃圾';

        if ($request->hasHeader('HX-Request')) {
            return HtmxResponse::toast($message, additionalEvents: ['commentsRefresh' => []])->header(
                'HX-Reswap',
                'none',
            );
        }

        return back()->with('success', $message);
    }

    public function reply(Request $request, Comment $comment, CommentService $comments): Response|RedirectResponse
    {
        Gate::authorize('moderate', $comment);

        /** @var User $actor */
        $actor = Auth::guard('admin')->user();

        try {
            $validated = $request->validate([
                'body' => ['required', 'string', 'max:2000'],
            ], [
                'body.required' => '请填写回复正文。',
                'body.max' => '回复正文最多 2000 个字符。',
            ]);

            $comments->replyAsAdmin($comment, $validated['body'], $actor, $request->ip());
        } catch (\Illuminate\Validation\ValidationException $exception) {
            if ($request->hasHeader('HX-Request')) {
                return HtmxResponse::validation(
                    'adminflow-cms::comments.reply-form',
                    ['comment' => $comment],
                    $exception,
                    $request,
                    ['body'],
                );
            }

            return back()->withErrors($exception->errors())->withInput();
        }

        $message = '博主回复已发布';

        if ($request->hasHeader('HX-Request')) {
            return HtmxResponse::toast($message, additionalEvents: [
                'commentsSaved' => ['overlay' => 'comment-reply-' . $comment->id],
            ])->header('HX-Reswap', 'none');
        }

        return back()->with('success', $message);
    }

    public function destroy(Request $request, Comment $comment, CommentService $comments): Response|RedirectResponse
    {
        Gate::authorize('delete', $comment);

        /** @var User $actor */
        $actor = Auth::guard('admin')->user();
        $comments->delete($comment, $actor);
        $message = '评论已删除，已保留占位与子回复';

        if ($request->hasHeader('HX-Request')) {
            return HtmxResponse::toast($message, additionalEvents: ['commentsRefresh' => []])->header(
                'HX-Reswap',
                'none',
            );
        }

        return back()->with('success', $message);
    }
}
