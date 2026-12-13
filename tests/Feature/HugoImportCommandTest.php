<?php

namespace Tests\Feature;

use AdminFlow\Core\Enums\Role;
use AdminFlow\Core\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

final class HugoImportCommandTest extends TestCase
{
    use RefreshDatabase;

    private string $fixtureRoot;

    protected function setUp(): void
    {
        parent::setUp();
        $this->fixtureRoot = storage_path('framework/testing/hugo-command-' . uniqid());
        File::ensureDirectoryExists($this->fixtureRoot . '/content/posts');
        File::put(
            $this->fixtureRoot . '/content/posts/one.md',
            "---\ntitle: 第一篇\ndate: 2024-01-01T00:00:00+08:00\nslug: first\n---\n正文一",
        );
        File::put(
            $this->fixtureRoot . '/content/posts/two.md',
            "---\ntitle: 第二篇\ndate: 2024-01-02T00:00:00+08:00\nslug: second\n---\n正文二",
        );
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->fixtureRoot);
        parent::tearDown();
    }

    public function test_command_runs_dry_run_then_apply(): void
    {
        $author = $this->admin();
        $this->artisan('cms:import-hugo', ['path' => $this->fixtureRoot])->assertExitCode(0);
        $this->assertDatabaseHas('cms_import_batches', ['mode' => 'dry_run', 'status' => 'completed']);
        $this->assertDatabaseCount('cms_posts', 0);

        $this->artisan('cms:import-hugo', [
            'path' => $this->fixtureRoot,
            '--apply' => true,
            '--author' => $author->email,
        ])->assertExitCode(0);
        $this->assertDatabaseCount('cms_posts', 2);
    }

    public function test_apply_without_admin_fails(): void
    {
        $this->artisan('cms:import-hugo', [
            'path' => $this->fixtureRoot,
            '--apply' => true,
        ])->assertExitCode(1);
    }

    private function admin(): User
    {
        return User::query()->create([
            'name' => 'Importer',
            'email' => 'command-import@example.com',
            'password' => 'SecretPass2026',
            'role' => Role::SUPER_ADMIN,
            'is_admin' => true,
            'is_active' => true,
        ]);
    }
}
