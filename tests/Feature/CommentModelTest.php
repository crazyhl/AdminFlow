<?php

namespace Tests\Feature;

use AdminFlow\CMS\Enums\CommentStatus;
use AdminFlow\CMS\Models\Comment;
use AdminFlow\CMS\Models\Post;
use AdminFlow\Core\Enums\Role;
use AdminFlow\Core\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class CommentModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_comment_relationships_casts_and_post_cascade(): void
    {
        $admin = User::query()->create([
            'name' => '站长',
            'email' => 'owner@comment-model.test',
            'password' => 'CommentPass2026',
            'role' => Role::SUPER_ADMIN,
            'is_admin' => true,
            'is_active' => true,
        ]);
        $post = Post::query()->create([
            'user_id' => $admin->id,
            'title' => '评论模型文章',
            'slug' => 'comment-model-post',
            'body_markdown' => '正文',
            'type' => 'post',
            'status' => 'published',
            'published_at' => now(),
        ]);
        $parent = Comment::query()->create([
            'post_id' => $post->id,
            'nickname' => '访客甲',
            'body' => '父评论',
            'status' => CommentStatus::APPROVED,
        ]);
        $child = Comment::query()->create([
            'post_id' => $post->id,
            'parent_id' => $parent->id,
            'root_id' => $parent->id,
            'nickname' => '访客乙',
            'body' => '子评论',
            'status' => CommentStatus::PENDING,
        ]);

        $this->assertSame(CommentStatus::APPROVED, $parent->status);
        $this->assertSame(CommentStatus::PENDING, $child->status);
        $this->assertTrue($child->parent->is($parent));
        $this->assertTrue($child->root->is($parent));
        $this->assertTrue($post->comments->contains($parent));
        $this->assertSame('访客乙', $child->displayName());
        $this->assertFalse($child->isAdminReply());

        $this->assertSame(1, Comment::query()->approved()->count());

        $post->delete();
        $this->assertDatabaseCount('cms_comments', 0);
    }
}
