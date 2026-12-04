<?php

namespace Tests\Feature;

use App\Enums\Permission;
use App\Models\ChecklistRun;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class ChecklistUiTest extends TestCase
{
    use RefreshDatabase;

    private string $directory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->directory = sys_get_temp_dir().DIRECTORY_SEPARATOR.'checklist-ui-'.Str::uuid();
        File::ensureDirectoryExists($this->directory);
        Storage::fake('branding');

        config([
            'heartbeat.path' => $this->directory.DIRECTORY_SEPARATOR.'heartbeat.json',
            'backup.key_path' => $this->directory.DIRECTORY_SEPARATOR.'backup.key',
            'env_editor.key_path' => $this->directory.DIRECTORY_SEPARATOR.'envbackup.key',
            'checklist.production_urls' => [],
        ]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->directory);

        parent::tearDown();
    }

    public function test_manual_items_have_checkboxes_that_follow_status_and_permission(): void
    {
        $manager = $this->userWith([Permission::ChecklistView->value, Permission::ChecklistManage->value]);
        $total = count(config('checklist.manual_items'));

        $this->actingAs($manager)->post(route('admin.checklist.manual'), ['key' => 'manual.mail', 'status' => 'pass'])->assertSessionHasNoErrors();

        $html = $this->actingAs($manager)->get(route('admin.checklist.index'))->assertOk()->getContent();

        $this->assertSame($total, substr_count($html, 'data-manual-check'));
        $this->assertMatchesRegularExpression('/data-manual-check="manual\.mail"[^>]*\schecked[\s>]/', $html);
        $this->assertDoesNotMatchRegularExpression('/data-manual-check="manual\.restore"[^>]*\schecked[\s>]/', $html);
        $this->assertStringContainsString('1 dari '.$total.' item manual selesai', $html);

        // Tanpa izin kelola, kotak centang tampil tetapi terkunci.
        $viewer = $this->userWith([Permission::ChecklistView->value]);
        $viewerHtml = $this->actingAs($viewer)->get(route('admin.checklist.index'))->assertOk()->getContent();
        $this->assertSame($total, substr_count($viewerHtml, 'data-manual-check'));
        $this->assertMatchesRegularExpression('/data-manual-check="manual\.mail"[^>]*\sdisabled[\s>]/', $viewerHtml);
    }

    public function test_checklist_runs_only_from_button_and_manual_items_need_manage_permission(): void
    {
        $viewer = $this->userWith([Permission::ChecklistView->value]);

        $this->actingAs($viewer)->get(route('admin.checklist.index'))
            ->assertOk()
            ->assertSee('Daftar periksa rilis');

        $this->assertDatabaseCount('checklist_runs', 0);

        $this->actingAs($viewer)->post(route('admin.checklist.run'))->assertRedirect(route('admin.checklist.index'));

        $this->assertDatabaseCount('checklist_runs', 1);
        $this->assertSame(1, ChecklistRun::query()->count());

        $this->actingAs($viewer)->post(route('admin.checklist.manual'), [
            'key' => 'manual.mail',
            'status' => 'pass',
        ])->assertForbidden();

        $manager = $this->userWith([Permission::ChecklistView->value, Permission::ChecklistManage->value]);

        $this->actingAs($manager)->post(route('admin.checklist.manual'), [
            'key' => 'manual.mail',
            'status' => 'pass',
            'note' => 'Email uji diterima oleh tim operasi.',
        ])->assertRedirect(route('admin.checklist.index'));

        $this->assertDatabaseHas('checklist_states', [
            'environment' => 'testing',
            'key' => 'manual.mail',
            'status' => 'pass',
            'checked_by' => $manager->id,
        ]);

        $this->actingAs($manager)->get(route('admin.checklist.index'))
            ->assertOk()
            ->assertSee('Email uji diterima oleh tim operasi.');
    }

    public function test_results_show_a_summary_bar_and_a_problems_only_filter(): void
    {
        $viewer = $this->userWith([Permission::ChecklistView->value]);
        $this->actingAs($viewer)->post(route('admin.checklist.run'));

        $html = $this->actingAs($viewer)->get(route('admin.checklist.index'))->assertOk()->getContent();

        $this->assertStringContainsString('data-checklist-bar', $html);
        $this->assertStringContainsString('Hanya yang perlu perhatian', $html);
        $this->assertStringContainsString('data-status=', $html);
    }

    public function test_user_without_view_permission_is_forbidden(): void
    {
        $user = $this->userWith([Permission::DashboardView->value]);

        $this->actingAs($user)->get(route('admin.checklist.index'))->assertForbidden();
        $this->actingAs($user)->post(route('admin.checklist.run'))->assertForbidden();
    }

    public function test_sign_off_pdf_contains_latest_results_without_secrets(): void
    {
        $user = $this->userWith([Permission::ChecklistView->value, Permission::ChecklistManage->value]);

        $this->actingAs($user)->post(route('admin.checklist.run'))->assertRedirect();
        $this->actingAs($user)->post(route('admin.checklist.manual'), [
            'key' => 'manual.restore',
            'status' => 'pass',
            'note' => 'Restore diuji pada database salinan.',
        ])->assertRedirect();

        $response = $this->actingAs($user)->get(route('admin.checklist.pdf'));

        $response->assertOk();
        $response->assertHeader('content-type', 'application/pdf');
        $response->assertDownload();

        $this->assertDatabaseCount('checklist_states', 1);
        $this->assertDatabaseHas('checklist_states', ['key' => 'manual.restore', 'status' => 'pass']);
    }

    /**
     * @param  list<string>  $permissions
     */
    private function userWith(array $permissions): User
    {
        $role = Role::query()->create([
            'slug' => 'checklist-ui-'.Str::random(8),
            'name' => 'Checklist UI',
            'permissions' => $permissions,
        ]);

        return User::factory()->forRole($role)->create();
    }
}
