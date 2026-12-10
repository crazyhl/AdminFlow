<?php

namespace Tests\Feature;

use AdminFlow\CMS\Enums\CommentStatus;
use AdminFlow\CMS\Models\Comment;
use AdminFlow\CMS\Models\Post;
use AdminFlow\Core\Enums\Role;
use AdminFlow\Core\Models\AuditLog;
use AdminFlow\Core\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class CommentModerationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_and_viewer_is_forbidden(): void
    {
        $this->get(route('admin.cms.comments.index'))->assertRedirect(route('admin.login'));
        $this->actingAs($this->user(Role::VIEWER), 'admin');
        $this->get(route('admin.cms.comments.index'))->assertForbidden();
    }

    public function test_editor_can_see_pending_queue_and_filter_status(): void
    {
        $post = $this->makePost();
        $pending = $this->comment($post, [
            'nickname' => '待审访客',
            'body' => '待审正文',
            'status' => CommentStatus::PENDING,
        ]);
        $approved = $this->comment($post, [
            'nickname' => '已通过访客',
            'body' => '已通过正文',
            'status' => CommentStatus::APPROVED,
        ]);

        $this->actingAs($this->user(Role::EDITOR), 'admin');
        $this
            ->get(route('admin.cms.comments.index'))
            ->assertOk()
            ->assertSee('评论审核')
            ->assertSee('待审正文')
            ->assertSee('value="all"', false)
            ->assertDontSee('选择状态')
            ->assertDontSee('已通过正文');

        $this
            ->get(route('admin.cms.comments.index', ['status' => 'approved']))
            ->assertOk()
            ->assertSee('已通过正文')
            ->assertDontSee('待审正文');

        $this
            ->withHeader('HX-Request', 'true')
            ->get(route('admin.cms.comments.index', ['status' => 'all']))
            ->assertOk()
            ->assertSee('待审正文')
            ->assertSee('已通过正文')
            ->assertDontSee('<html', false);
    }

    public function test_approve_and_spam_actions_update_status_and_write_safe_audit(): void
    {
        $post = $this->makePost();
        $pending = $this->comment($post, ['status' => CommentStatus::PENDING]);
        $approved = $this->comment($post, ['status' => CommentStatus::APPROVED]);
        $this->actingAs($this->user(Role::EDITOR), 'admin');

        $this->withHeader('HX-Request', 'true')->patch(route('admin.cms.comments.status', $pending), [
            'status' => 'approved',
        ])->assertOk()->assertHeader('HX-Reswap', 'none')->assertHeader('HX-Trigger');
        $this->assertSame(CommentStatus::APPROVED, $pending->fresh()->status);

        $this->withoutHeader('HX-Request');
        $this->patch(route('admin.cms.comments.status', $approved), ['status' => 'spam'])->assertRedirect();
        $this->assertSame(CommentStatus::SPAM, $approved->fresh()->status);

        $approveLog = AuditLog::query()->where('action', 'cms.comments.approve')->sole();
        $this->assertEquals(['post_id' => $post->id, 'from' => 'pending', 'to' => 'approved'], $approveLog->details);
        $this->assertArrayNotHasKey('body', $approveLog->details);
        $this->assertArrayNotHasKey('email', $approveLog->details);
    }

    public function test_delete_creates_tombstone_and_keeps_public_child(): void
    {
        $post = $this->makePost();
        $parent = $this->comment($post, [
            'nickname' => '父评论访客',
            'email' => 'parent@example.test',
            'body' => '父评论正文',
            'status' => CommentStatus::APPROVED,
        ]);
        $child = $this->comment($post, [
            'parent_id' => $parent->id,
            'root_id' => $parent->id,
            'nickname' => '子评论访客',
            'body' => '子评论正文',
            'status' => CommentStatus::APPROVED,
        ]);

        $this->actingAs($this->user(Role::EDITOR), 'admin');
        $this->delete(route('admin.cms.comments.destroy', $parent))->assertRedirect();

        $this->assertSame(CommentStatus::DELETED, $parent->fresh()->status);
        $this->assertSame('', $parent->fresh()->body);
        $this->assertSame('', $parent->fresh()->nickname);
        $this->assertNull($parent->fresh()->email);
        $this->assertSame(CommentStatus::APPROVED, $child->fresh()->status);

        $this
            ->get(route('cms.comments.index', $post->slug))
            ->assertOk()
            ->assertSee('该评论已删除')
            ->assertSee('子评论正文')
            ->assertDontSee('parent@example.test');

        $log = AuditLog::query()->where('action', 'cms.comments.delete')->sole();
        $this->assertEquals(['post_id' => $post->id, 'parent_id' => null, 'children' => 1], $log->details);
    }

    public function test_admin_reply_is_public_immediately_and_child_of_parent_thread(): void
    {
        $post = $this->makePost();
        $parent = $this->comment($post, ['status' => CommentStatus::APPROVED]);
        $this->actingAs($this->user(Role::EDITOR), 'admin');

        $this->withHeader('HX-Request', 'true')->post(route('admin.cms.comments.reply', $parent), [
            'body' => '博主公开回复正文',
        ])->assertOk()->assertHeader('HX-Reswap', 'none')->assertHeader('HX-Trigger');

        $reply = Comment::query()->where('parent_id', $parent->id)->sole();
        $this->assertSame(CommentStatus::APPROVED, $reply->status);
        $this->assertTrue($reply->is_admin);
        $this->assertNotNull($reply->user_id);
        $this->assertSame($parent->id, $reply->root_id);
        $this->assertSame('博主公开回复正文', $reply->body);

        $this
            ->get(route('cms.comments.index', $post->slug))
            ->assertOk()
            ->assertSee('博主公开回复正文')
            ->assertSee('博主');

        $log = AuditLog::query()->where('action', 'cms.comments.reply')->sole();
        $this->assertEquals(['post_id' => $post->id, 'parent_id' => $parent->id, 'is_admin' => true], $log->details);
        $this->assertArrayNotHasKey('body', $log->details);
    }

    public function test_reply_to_pending_comment_is_rejected_and_htmx_returns_form_error(): void
    {
        $post = $this->makePost();
        $pending = $this->comment($post, ['status' => CommentStatus::PENDING]);
        $this->actingAs($this->user(Role::EDITOR), 'admin');

        $this->withHeader('HX-Request', 'true')->post(route('admin.cms.comments.reply', $pending), [
            'body' => '回复待审评论',
        ])->assertUnprocessable()->assertSee('只能回复已公开的评论');
        $this->assertSame(0, Comment::query()->where('parent_id', $pending->id)->count());
    }

    public function test_editor_sees_comment_navigation_and_dashboard_pending_count(): void
    {
        $post = $this->makePost();
        $this->comment($post, ['status' => CommentStatus::PENDING]);
        $this->comment($post, ['status' => CommentStatus::PENDING]);
        $editor = $this->user(Role::EDITOR);

        $response = $this->actingAs($editor, 'admin')->get(route('admin.dashboard'));
        $response->assertOk();
        $response->assertSee('评论审核');
        $response->assertSee(route('admin.cms.comments.index'));
        $response->assertViewHas('cmsCommentStats', static fn(array $stats): bool => $stats['pending'] === 2);
    }

    public function test_comment_audit_actions_have_chinese_dictionary_labels(): void
    {
        $this->assertSame('通过评论', AuditLog::actionDictionary()['cms.comments.approve']['label']);
        $this->assertSame('标记垃圾评论', AuditLog::actionDictionary()['cms.comments.spam']['label']);
        $this->assertSame('删除评论', AuditLog::actionDictionary()['cms.comments.delete']['label']);
        $this->assertSame('博主回复评论', AuditLog::actionDictionary()['cms.comments.reply']['label']);
    }

    private function user(Role $role): User
    {
        return User::query()->create([
            'name' => $role->value,
            'email' => $role->value . '@comment-moderation.test',
            'password' => 'ModerationPass2026',
            'role' => $role,
            'is_admin' => $role === Role::SUPER_ADMIN,
            'is_active' => true,
        ]);
    }

    private function makePost(): Post
    {
        $admin = $this->user(Role::SUPER_ADMIN);

        return Post::query()->create([
            'user_id' => $admin->id,
            'title' => '审核文章',
            'slug' => 'moderation-post-' . $admin->id,
            'body_markdown' => '正文',
            'type' => 'post',
            'status' => 'published',
            'published_at' => now(),
        ]);
    }

    /** @param array<string, mixed> $overrides */
    private function comment(Post $post, array $overrides = []): Comment
    {
        return Comment::query()->create(array_merge([
            'post_id' => $post->id,
            'nickname' => '访客',
            'email' => 'visitor@example.test',
            'body' => '评论正文',
            'status' => CommentStatus::PENDING,
        ], $overrides));
    }
}
