<?php

namespace Tests\Feature;

use App\Enums\Permission;
use App\Models\EnvBackup;
use App\Models\Role;
use App\Models\User;
use App\Services\EnvBackupService;
use App\Services\EnvFileService;
use App\Services\EnvPendingManager;
use Database\Seeders\MenuSeeder;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Tests\TestCase;

class EnvEditorUiTest extends TestCase
{
    use RefreshDatabase;

    private string $directory;

    private string $envPath;

    protected function setUp(): void
    {
        parent::setUp();

        $this->directory = sys_get_temp_dir().DIRECTORY_SEPARATOR.'env-ui-'.Str::uuid();
        $this->envPath = $this->directory.DIRECTORY_SEPARATOR.'.env';

        File::ensureDirectoryExists($this->directory);
        $this->writeEnv($this->envContent());

        config([
            'env_editor.enabled' => true,
            'env_editor.path' => $this->envPath,
            'env_editor.key_path' => $this->directory.DIRECTORY_SEPARATOR.'envbackup.key',
            'env_editor.backup_path' => $this->directory.DIRECTORY_SEPARATOR.'backups',
            'env_editor.pending_path' => $this->directory.DIRECTORY_SEPARATOR.'pending',
            'env_editor.log_path' => $this->directory.DIRECTORY_SEPARATOR.'env-editor.log',
            'env_editor.config_cache_path' => $this->directory.DIRECTORY_SEPARATOR.'config.php',
            'env_editor.php_path' => $this->directory.DIRECTORY_SEPARATOR.'php-tidak-ada',
            'env_editor.db_test_timeout' => 1,
        ]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->directory);

        parent::tearDown();
    }

    public function test_disabled_editor_shows_activation_instructions_and_rejects_every_write(): void
    {
        $user = $this->userWith([Permission::EnvView->value, Permission::EnvUpdate->value, Permission::EnvRestore->value]);

        config(['env_editor.enabled' => false]);

        $this->actingAs($user)->get(route('admin.env.index'))
            ->assertOk()
            ->assertSee('Editor .env belum diaktifkan')
            ->assertSee('ENV_EDITOR_ENABLED=true')
            ->assertDontSee('name="expected_hash"', false);

        $this->actingAs($user)->post(route('admin.env.update'), ['expected_hash' => str_repeat('a', 64)])->assertNotFound();
        $this->actingAs($user)->post(route('admin.env.confirm'))->assertNotFound();
        $this->actingAs($user)->post(route('admin.env.rollback'))->assertNotFound();
        $this->actingAs($user)->post(route('admin.env.restore'), ['filename' => 'x'])->assertNotFound();

        $nobody = $this->userWith([]);
        $this->actingAs($nobody)->get(route('admin.env.index'))->assertForbidden();
    }

    public function test_menu_lists_the_editor_even_while_it_is_disabled(): void
    {
        $this->seed(MenuSeeder::class);
        $user = $this->userWith([Permission::DashboardView->value, Permission::EnvView->value]);
        config(['env_editor.enabled' => false]);

        $this->actingAs($user)->get(route('dashboard'))->assertSee('data-menu-slug="env-editor"', false);
    }

    public function test_editor_enforces_permissions_when_enabled(): void
    {
        config(['env_editor.enabled' => true]);

        $viewer = $this->userWith([Permission::EnvView->value]);

        $this->actingAs($viewer)->get(route('admin.env.index'))->assertOk();
        $this->actingAs($viewer)->post(route('admin.env.update'), [])->assertForbidden();
        $this->actingAs($viewer)->post(route('admin.env.restore'), [])->assertForbidden();
    }

    public function test_each_card_has_its_own_form_and_save_button(): void
    {
        $user = $this->userWith([Permission::EnvView->value, Permission::EnvUpdate->value]);

        $html = $this->actingAs($user)->get(route('admin.env.index'))->assertOk()->getContent();

        preg_match_all('#(<form[^>]*action="[^"]*/env"[^>]*>.*?</form>)#s', $html, $forms);

        $this->assertGreaterThanOrEqual(3, count($forms[1]), 'Setiap kartu harus punya form sendiri.');

        $byGroup = [];
        foreach ($forms[1] as $form) {
            preg_match('/data-env-group="([^"]+)"/', $form, $group);
            $byGroup[$group[1] ?? '?'] = $form;
        }

        $this->assertArrayHasKey('Aplikasi', $byGroup);
        $this->assertArrayHasKey('Database', $byGroup);
        $this->assertArrayHasKey('Email', $byGroup);

        // Form sebuah kartu hanya memuat isian kartunya sendiri dan tombol simpannya sendiri.
        $this->assertStringContainsString('name="values[DB_HOST]"', $byGroup['Database']);
        $this->assertStringNotContainsString('name="values[APP_URL]"', $byGroup['Database']);
        $this->assertStringContainsString('name="values[APP_URL]"', $byGroup['Aplikasi']);
        $this->assertStringNotContainsString('name="values[DB_HOST]"', $byGroup['Aplikasi']);
        $this->assertStringContainsString('Simpan Database', $byGroup['Database']);
        $this->assertStringContainsString('name="expected_hash"', $byGroup['Email']);
        $this->assertStringNotContainsString('Simpan dan uji', $html);
    }

    public function test_saving_one_card_changes_only_its_keys(): void
    {
        $user = $this->userWith([Permission::EnvView->value, Permission::EnvUpdate->value]);

        $this->actingAs($user)->post(route('admin.env.update'), [
            'expected_hash' => app(EnvFileService::class)->hash(),
            'values' => ['APP_URL' => 'https://satu-kartu.example.test'],
        ])->assertSessionHasNoErrors();

        $env = file_get_contents($this->envPath);
        $this->assertStringContainsString('APP_URL=https://satu-kartu.example.test', $env);
        $this->assertSame(['APP_URL'], session('changed_keys'));
    }

    public function test_editor_renders_masked_secrets_and_saves_pending_configuration(): void
    {
        $user = $this->userWith([
            Permission::EnvView->value,
            Permission::EnvUpdate->value,
            Permission::ChecklistView->value,
        ]);

        $this->actingAs($user)
            ->get(route('admin.env.index'))
            ->assertOk()
            ->assertSee('Editor .env')
            ->assertSee('DB_HOST')
            ->assertDontSee('current-secret-value');

        $response = $this->actingAs($user)->post(route('admin.env.update'), [
            'expected_hash' => app(EnvFileService::class)->hash(),
            'values' => [
                'APP_URL' => 'https://baru.example.test',
            ],
        ]);

        $response->assertRedirect(route('admin.env.index'));
        $response->assertSessionHas('changed_keys', ['APP_URL']);
        $this->assertStringContainsString('APP_URL=https://baru.example.test', file_get_contents($this->envPath));
        $this->assertTrue(app(EnvPendingManager::class)->exists());

        $this->actingAs($user)
            ->get(route('admin.env.index'))
            ->assertOk()
            ->assertSee('Menunggu konfirmasi')
            ->assertSee('data-expires-at=', false)
            ->assertSee('APP_URL');

        $this->actingAs($user)
            ->post(route('admin.env.update'), [
                'expected_hash' => app(EnvFileService::class)->hash(),
                'values' => ['APP_URL' => 'https://ketiga.example.test'],
            ])
            ->assertSessionHasErrors('env');

        $this->assertStringContainsString('APP_URL=https://baru.example.test', file_get_contents($this->envPath));

        $this->actingAs($user)->post(route('admin.env.confirm'))
            ->assertRedirect(route('admin.env.index'));

        $this->assertFalse(app(EnvPendingManager::class)->exists());
        $this->assertTrue(EnvBackup::query()->where('is_last_known_good', true)->exists());
        $this->assertDatabaseHas('activity_log', ['description' => 'env.confirmed']);
    }

    public function test_rollback_route_restores_pending_change_for_same_user(): void
    {
        $owner = $this->userWith([Permission::EnvView->value, Permission::EnvUpdate->value]);
        $other = $this->userWith([Permission::EnvView->value, Permission::EnvUpdate->value]);

        $this->actingAs($owner)->post(route('admin.env.update'), [
            'expected_hash' => app(EnvFileService::class)->hash(),
            'values' => ['APP_URL' => 'https://rollback.example.test'],
        ])->assertRedirect();

        $this->actingAs($other)->post(route('admin.env.rollback'))->assertSessionHasErrors('env');
        $this->assertStringContainsString('APP_URL=https://rollback.example.test', file_get_contents($this->envPath));

        $this->actingAs($owner)->post(route('admin.env.rollback'))->assertRedirect(route('admin.env.index'));

        $this->assertStringContainsString('APP_URL=https://template.test', file_get_contents($this->envPath));
        $this->assertFalse(app(EnvPendingManager::class)->exists());
    }

    public function test_locked_keys_cannot_be_changed_through_the_editor_request(): void
    {
        $user = $this->userWith([Permission::EnvView->value, Permission::EnvUpdate->value]);
        $before = file_get_contents($this->envPath);

        $this->actingAs($user)->post(route('admin.env.update'), [
            'expected_hash' => app(EnvFileService::class)->hash(),
            'values' => [
                'APP_KEY' => 'base64:diganti',
                'APP_ENV' => 'production',
                'SESSION_DRIVER' => 'array',
                'QUEUE_CONNECTION' => 'database',
                'CACHE_STORE' => 'array',
                'DB_CONNECTION' => 'sqlite',
            ],
        ])->assertSessionHasErrors('env');

        $this->assertSame($before, file_get_contents($this->envPath));
        $this->assertFalse(app(EnvPendingManager::class)->exists());

        $this->actingAs($user)->post(route('admin.env.update'), [
            'expected_hash' => app(EnvFileService::class)->hash(),
            'delete' => ['APP_KEY'],
        ])->assertSessionHasErrors('env');

        $this->assertSame($before, file_get_contents($this->envPath));
    }

    public function test_production_rollback_requires_two_factor(): void
    {
        $user = $this->userWith([Permission::EnvView->value, Permission::EnvUpdate->value]);
        $this->app['env'] = 'production';
        $this->withoutMiddleware(PreventRequestForgery::class);

        $this->actingAs($user)->post(route('admin.env.rollback'))->assertForbidden();

        $user->forceFill(['two_factor_confirmed_at' => now()])->save();

        $this->actingAs($user->fresh())->post(route('admin.env.rollback'))->assertRedirect(route('admin.env.index'));
    }

    public function test_production_restore_requires_two_factor_and_typed_confirmation(): void
    {
        $user = $this->userWith([
            Permission::EnvView->value,
            Permission::EnvUpdate->value,
            Permission::EnvRestore->value,
        ]);
        $user->forceFill(['two_factor_confirmed_at' => now()])->save();

        $backup = app(EnvBackupService::class)->create('manual', $user->id);
        $this->writeEnv(str_replace('https://template.test', 'https://berubah.example.test', $this->envContent()));

        $this->app['env'] = 'production';
        $this->withoutMiddleware(PreventRequestForgery::class);
        $this->actingAs($user);

        $this->post(route('admin.env.restore'), [
            'filename' => $backup['filename'],
        ])->assertSessionHasErrors('env');

        $this->assertStringContainsString('https://berubah.example.test', file_get_contents($this->envPath));

        $this->post(route('admin.env.restore'), [
            'filename' => $backup['filename'],
            'confirm_environment' => 'production',
            'confirm_filename' => $backup['filename'],
        ])
            ->assertRedirect(route('admin.env.index'))
            ->assertSessionHas('env_restore_changed_keys', ['APP_URL']);

        $this->assertStringContainsString('https://template.test', file_get_contents($this->envPath));
        $this->assertDatabaseHas('activity_log', ['description' => 'env.restored']);
        $this->assertStringNotContainsString('current-secret-value', (string) DB::table('activity_log')->latest('id')->value('properties'));
    }

    /**
     * @param  list<string>  $permissions
     */
    private function userWith(array $permissions): User
    {
        $role = Role::query()->create([
            'slug' => 'env-ui-'.Str::random(8),
            'name' => 'Env UI',
            'permissions' => $permissions,
        ]);

        return User::factory()->forRole($role)->create();
    }

    private function envContent(): string
    {
        return implode("\n", [
            'APP_NAME="Template"',
            'APP_ENV=testing',
            'APP_KEY=base64:'.base64_encode(str_repeat('k', 32)),
            'APP_DEBUG=true',
            'APP_URL=https://template.test',
            'LOG_LEVEL=debug',
            'SESSION_LIFETIME=120',
            'DB_CONNECTION=mysql',
            'DB_HOST=127.0.0.1',
            'DB_PORT=3306',
            'DB_DATABASE=template',
            'DB_USERNAME=root',
            'DB_PASSWORD=current-secret-value',
            'SESSION_DRIVER=file',
            'QUEUE_CONNECTION=sync',
            'CACHE_STORE=file',
            'MAIL_MAILER=log',
            '',
        ]);
    }

    private function writeEnv(string $content): void
    {
        File::put($this->envPath, $content);
    }
}
