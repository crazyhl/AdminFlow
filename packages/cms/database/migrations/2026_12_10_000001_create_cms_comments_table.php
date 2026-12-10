<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('cms_comments', static function (Blueprint $table): void {
            $table->id();
            $table->foreignId('post_id')->constrained('cms_posts')->cascadeOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('cms_comments')->cascadeOnDelete();
            $table->foreignId('root_id')->nullable()->constrained('cms_comments')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('adminflow_users')->nullOnDelete();
            $table->boolean('is_admin')->default(false);
            $table->string('nickname', 60);
            $table->string('email')->nullable();
            $table->text('body');
            $table->string('status', 20)->default('pending');
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();

            $table->index([
                'post_id',
                'status',
                'parent_id',
                'created_at',
            ], 'cms_comments_post_status_parent_created_index');
            $table->index(['root_id', 'status', 'created_at'], 'cms_comments_root_status_created_index');
            $table->index(['status', 'created_at'], 'cms_comments_status_created_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cms_comments');
    }
};
