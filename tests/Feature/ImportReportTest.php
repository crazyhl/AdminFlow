<?php

namespace Tests\Feature;

use AdminFlow\CMS\Models\ImportBatch;
use AdminFlow\Core\Enums\Role;
use AdminFlow\Core\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class ImportReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_sees_import_batches_but_editor_is_forbidden(): void
    {
        $batch = ImportBatch::query()->create([
            'mode' => 'apply',
            'status' => 'completed',
            'source_path' => '/tmp/hugo',
            'stats' => ['total' => 2, 'created' => 2, 'conflict' => 0],
            'report' => [[
                'source_id' => 'posts/a.md',
                'title' => 'A',
                'action' => 'created',
                'post_id' => 1,
                'slug' => 'a',
                'messages' => [],
            ]],
            'started_at' => now(),
            'finished_at' => now(),
        ]);

        $this
            ->actingAs($this->user(Role::SUPER_ADMIN), 'admin')
            ->get(route('admin.cms.imports.index'))
            ->assertOk()
            ->assertSee('/tmp/hugo')
            ->assertSee('2');

        $this->get(route('admin.cms.imports.show', $batch))->assertOk()->assertSee('posts/a.md')->assertSee('created');

        $this->actingAs($this->user(Role::EDITOR), 'admin')->get(route('admin.cms.imports.index'))->assertForbidden();
    }

    private function user(Role $role): User
    {
        return User::query()->create([
            'name' => $role->value,
            'email' => $role->value . '@import-report.test',
            'password' => 'SampleTestingPassword2026',
            'role' => $role,
            'is_admin' => false,
            'is_active' => true,
        ]);
    }
}
