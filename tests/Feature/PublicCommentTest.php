<?php

namespace Tests\Feature;

use AdminFlow\CMS\Enums\CommentStatus;
use AdminFlow\CMS\Models\Comment;
use AdminFlow\CMS\Models\Post;
use AdminFlow\CMS\Models\SiteSettings;
use AdminFlow\Core\Enums\Role;
use AdminFlow\Core\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

final class PublicCommentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        RateLimiter::clear('cms-comments:127.0.0.1');
    }

    public function test_guest_comment_is_pending_and_not_public_before_approval(): void
    {
        $post = $this->makePost();

        $this->post(route('cms.comments.store', $post->slug), [
            'nickname' => '路过访客',
            'email' => 'guest@example.test',
            'body' => '这是一条待审核评论。',
        ])->assertRedirect();

        $comment = Comment::query()->sole();
        $this->assertSame(CommentStatus::PENDING, $comment->status);
        $this->assertSame('guest@example.test', $comment->email);
        $this->assertNull($comment->user_id);
        $this->assertFalse($comment->is_admin);
    }

    public function test_auto_approve_setting_publishes_new_guest_comment_immediately(): void
    {
        $post = $this->makePost(['slug' => 'auto-approved-comment-post']);
        SiteSettings::current()->update(['comments_auto_approve' => true]);

        $this->post(route('cms.comments.store', $post->slug), [
            'nickname' => '自动通过访客',
            'email' => 'auto-approved@example.test',
            'body' => '自动通过评论正文',
        ])->assertRedirect();

        $comment = Comment::query()->sole();
        $this->assertSame(CommentStatus::APPROVED, $comment->status);
        $this->assertNotNull($comment->approved_at);

        $this->get(route('cms.comments.index', $post->slug))->assertOk()->assertSee('自动通过评论正文');
    }

    public function test_htmx_submission_returns_frontend_comment_section_and_toast(): void
    {
        $post = $this->makePost(['slug' => 'htmx-comment-post']);
        SiteSettings::current()->update(['comments_auto_approve' => true]);

        $response = $this->withHeader('HX-Request', 'true')->post(route('cms.comments.store', $post->slug), [
            'nickname' => 'HTMX 访客',
            'body' => '前台 HTMX 评论正文',
        ]);

        $response->assertOk()->assertHeader('HX-Trigger');
        $response->assertSee('id="comments-section"', false)->assertSee('前台 HTMX 评论正文');
        $this->assertStringContainsString('commentsSaved', (string) $response->headers->get('HX-Trigger'));
    }

    public function test_draft_closed_and_invalid_parent_submissions_are_rejected(): void
    {
        $draft = $this->makePost(['status' => 'draft', 'published_at' => null]);
        $this->post(route('cms.comments.store', $draft->slug), [
            'nickname' => '访客',
            'body' => '草稿评论',
        ])->assertNotFound();

        $closed = $this->makePost(['allow_comments' => false]);
        $this->post(route('cms.comments.store', $closed->slug), [
            'nickname' => '访客',
            'body' => '关闭评论',
        ])->assertSessionHasErrors('body');

        $other = $this->makePost(['slug' => 'other-comment-post']);
        $parent = Comment::query()->create([
            'post_id' => $closed->id,
            'nickname' => '另一篇的访客',
            'body' => '另一篇父评论',
            'status' => CommentStatus::APPROVED,
        ]);
        $this->post(route('cms.comments.store', $other->slug), [
            'nickname' => '访客',
            'body' => '跨文章回复',
            'parent_id' => $parent->id,
        ])->assertSessionHasErrors('parent_id');

        $pendingPost = $this->makePost(['slug' => 'pending-parent-post']);
        $pendingParent = Comment::query()->create([
            'post_id' => $pendingPost->id,
            'nickname' => '待审父评论',
            'body' => '待审父评论正文',
            'status' => CommentStatus::PENDING,
        ]);
        $this->post(route('cms.comments.store', $pendingParent->post->slug), [
            'nickname' => '访客',
            'body' => '回复待审评论',
            'parent_id' => $pendingParent->id,
        ])->assertSessionHasErrors('parent_id');

        $this->assertSame(2, Comment::query()->count());
    }

    public function test_duplicate_body_is_rejected_within_ten_minutes(): void
    {
        $post = $this->makePost();
        $payload = ['nickname' => '访客', 'body' => '重复评论正文'];
        $this->post(route('cms.comments.store', $post->slug), $payload)->assertRedirect();
        $this->post(route('cms.comments.store', $post->slug), $payload)->assertSessionHasErrors('body');
        $this->assertSame(1, Comment::query()->count());
    }

    public function test_rate_limiter_blocks_sixth_comment(): void
    {
        $post = $this->makePost();
        for ($i = 1; $i <= 5; $i++) {
            $this->post(route('cms.comments.store', $post->slug), [
                'nickname' => '访客',
                'body' => '第 ' . $i . ' 条不同评论',
            ])->assertRedirect();
        }

        $this->post(route('cms.comments.store', $post->slug), [
            'nickname' => '访客',
            'body' => '第六条评论',
        ])->assertSessionHasErrors('body');
        $this->assertSame(5, Comment::query()->count());
    }

    public function test_public_thread_only_shows_approved_or_deleted_placeholder_and_hides_private_fields(): void
    {
        $post = $this->makePost(['slug' => 'thread-visibility-post']);
        Comment::query()->create([
            'post_id' => $post->id,
            'nickname' => '公开访客',
            'email' => 'private@example.test',
            'body' => '公开评论正文',
            'status' => CommentStatus::APPROVED,
        ]);
        Comment::query()->create([
            'post_id' => $post->id,
            'nickname' => '待审访客',
            'body' => '待审隐藏正文',
            'status' => CommentStatus::PENDING,
        ]);
        Comment::query()->create([
            'post_id' => $post->id,
            'nickname' => '垃圾访客',
            'body' => '垃圾隐藏正文',
            'status' => CommentStatus::SPAM,
        ]);
        $deleted = Comment::query()->create([
            'post_id' => $post->id,
            'nickname' => '',
            'email' => null,
            'body' => '',
            'status' => CommentStatus::DELETED,
        ]);
        Comment::query()->create([
            'post_id' => $post->id,
            'parent_id' => $deleted->id,
            'root_id' => $deleted->id,
            'nickname' => '子回复访客',
            'body' => '删除占位下仍公开的子回复',
            'status' => CommentStatus::APPROVED,
        ]);

        $response = $this->get(route('cms.comments.index', $post->slug));

        $response->assertOk();
        $response->assertSee('公开评论正文');
        $response->assertSee('子回复访客');
        $response->assertSee('删除占位下仍公开的子回复');
        $response->assertSee('该评论已删除');
        $response->assertDontSee('待审隐藏正文');
        $response->assertDontSee('垃圾隐藏正文');
        $response->assertDontSee('private@example.test');
        $response->assertDontSee('<script>', false);
    }

    public function test_deep_reply_is_clamped_and_marked_with_reply_target(): void
    {
        $post = $this->makePost(['slug' => 'deep-thread-post']);
        $parent = null;
        $bodies = ['第一层', '第二层', '第三层', '第四层'];
        foreach ($bodies as $index => $body) {
            $parent = Comment::query()->create([
                'post_id' => $post->id,
                'parent_id' => $parent?->id,
                'root_id' => $index === 0 ? null : $parent->root_id ?? $parent?->id,
                'nickname' => '层访客' . $index,
                'body' => $body,
                'status' => CommentStatus::APPROVED,
            ]);
        }

        $this->get(route('cms.comments.index', $post->slug))->assertOk()->assertSee('回复 @层访客2');
    }

    public function test_replies_are_bounded_paginated_and_checked_against_current_moderation(): void
    {
        $post = $this->makePost();
        $base = ['post_id' => $post->id, 'nickname' => '读者', 'status' => CommentStatus::APPROVED];
        $root = Comment::query()->create($base + ['body' => '根评论']);
        for ($i = 1; $i <= 23; ++$i) {
            Comment::query()->create(
                $base
                + [
                    'parent_id' => $root->id,
                    'root_id' => $root->id,
                    'body' => "回复第{$i}条",
                ],
            );
        }
        $initial = $this
            ->get(route('cms.comments.index', $post->slug))
            ->assertOk()
            ->assertSee('回复第2条')
            ->assertDontSee('回复第3条')
            ->assertSee('查看更多回复');
        $url = $initial->viewData('tree')[0]['next'];
        $more = $this
            ->get($url)
            ->assertOk()
            ->assertDontSee('回复第2条')
            ->assertSee('回复第3条')
            ->assertSee('回复第22条')
            ->assertDontSee('回复第23条');
        $this->get($more->viewData('next'))->assertOk()->assertSee('回复第23条')->assertDontSee('查看更多回复');

        $root->update(['status' => CommentStatus::SPAM]);
        $this->get($url)->assertNotFound();
    }

    public function test_reply_expansion_blocks_hidden_ancestors_and_other_posts(): void
    {
        $post = $this->makePost(['slug' => 'reply-source']);
        $other = $this->makePost(['slug' => 'reply-other']);
        $fields = ['post_id' => $post->id, 'nickname' => '读者', 'status' => CommentStatus::APPROVED];
        $root = Comment::query()->create($fields + ['body' => '根评论']);
        $child = Comment::query()->create(
            $fields + ['parent_id' => $root->id, 'root_id' => $root->id, 'body' => '回复'],
        );
        $url = route('cms.comments.replies', [$post->slug, $child->id]);
        $this->get($url)->assertOk();
        $this->get(route('cms.comments.replies', [$other->slug, $child->id]))->assertNotFound();
        $root->update(['status' => CommentStatus::SPAM]);
        $this->get($url)->assertNotFound();
    }

    public function test_top_level_comments_are_paginated(): void
    {
        $post = $this->makePost(['slug' => 'paginated-thread-post']);
        for ($i = 1; $i <= 21; $i++) {
            Comment::query()->create([
                'post_id' => $post->id,
                'nickname' => '访客' . $i,
                'body' => '顶层评论 ' . $i,
                'status' => CommentStatus::APPROVED,
            ]);
        }

        $first = $this->get(route('cms.comments.index', $post->slug));
        $first->assertOk();
        $first->assertSee('aria-current="page"', false)->assertSee('?page=2', false);
        $this->assertSame(20, $first->viewData('roots')->count());
        $this->assertSame(21, $first->viewData('roots')->total());

        $second = $this->get(route('cms.comments.index', ['post' => $post->slug, 'page' => 2]));
        $second->assertOk();
        $second->assertSee('?page=1', false);
        $this->assertSame(1, $second->viewData('roots')->count());
    }

    private function user(Role $role): User
    {
        return User::query()->create([
            'name' => $role->value,
            'email' => $role->value . '@public-comment.test',
            'password' => 'PublicComment2026',
            'role' => $role,
            'is_admin' => $role === Role::SUPER_ADMIN,
            'is_active' => true,
        ]);
    }

    private function makePost(array $overrides = []): Post
    {
        $admin = User::query()->firstOrCreate(['email' => 'public-comment-owner@example.test'], [
            'name' => '公开评论站长',
            'password' => 'PublicComment2026',
            'role' => Role::SUPER_ADMIN,
            'is_admin' => true,
            'is_active' => true,
        ]);

        return Post::query()->create(array_merge([
            'user_id' => $admin->id,
            'title' => '公开评论文章',
            'slug' => 'public-comment-post-' . \Illuminate\Support\Str::lower(\Illuminate\Support\Str::random(8)),
            'body_markdown' => '正文',
            'type' => 'post',
            'status' => 'published',
            'published_at' => now(),
            'allow_comments' => true,
        ], $overrides));
    }
}
