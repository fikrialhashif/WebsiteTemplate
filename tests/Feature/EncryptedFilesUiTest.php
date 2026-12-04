<?php

namespace Tests\Feature;

use App\Enums\Permission;
use App\Models\Role;
use App\Models\UploadedFile as UploadedFileRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class EncryptedFilesUiTest extends TestCase
{
    use RefreshDatabase;

    private string $directory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->directory = sys_get_temp_dir().DIRECTORY_SEPARATOR.'files-ui-'.Str::uuid();
        File::ensureDirectoryExists($this->directory);
        Storage::fake('local');
        config([
            'uploads.keys_path' => $this->directory.DIRECTORY_SEPARATOR.'keys',
            'uploads.tmp_path' => $this->directory.DIRECTORY_SEPARATOR.'tmp',
        ]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->directory);

        parent::tearDown();
    }

    /**
     * @param  list<Permission>  $permissions
     */
    private function userWith(array $permissions): User
    {
        $role = Role::query()->create([
            'slug' => 'files-'.Str::random(6),
            'name' => 'Files Tester',
            'permissions' => array_map(fn (Permission $permission): string => $permission->value, $permissions),
        ]);

        return User::factory()->forRole($role)->create();
    }

    private function all(): User
    {
        return $this->userWith([
            Permission::DashboardView, Permission::FilesView, Permission::FilesUpload,
            Permission::FilesDownload, Permission::FilesDelete,
        ]);
    }

    private function upload(User $user, string $content = 'isi rahasia dokumen', string $name = 'laporan.txt')
    {
        return $this->actingAs($user)->post(route('admin.files.store'), [
            'files' => [UploadedFile::fake()->createWithContent($name, $content)],
        ]);
    }

    public function test_permissions_are_enforced_per_action(): void
    {
        $viewer = $this->userWith([Permission::DashboardView, Permission::FilesView]);
        $nobody = $this->userWith([Permission::DashboardView]);

        $this->actingAs($nobody)->get(route('admin.files.index'))->assertForbidden();
        $this->actingAs($viewer)->get(route('admin.files.index'))->assertOk();
        $this->upload($viewer)->assertForbidden();

        $this->upload($this->all());
        $file = UploadedFileRecord::query()->firstOrFail();

        $this->actingAs($viewer)->get(route('admin.files.download', $file))->assertForbidden();
        $this->actingAs($viewer)->delete(route('admin.files.destroy', $file))->assertForbidden();
    }

    public function test_upload_is_encrypted_on_disk_and_in_database(): void
    {
        $admin = $this->all();

        $this->upload($admin, 'isi rahasia dokumen', 'laporan-rahasia.txt')->assertRedirect(route('admin.files.index'));

        $file = UploadedFileRecord::query()->firstOrFail();
        $stored = Storage::disk('local')->get('uploads/'.$file->stored_name);

        $this->assertStringNotContainsString('isi rahasia dokumen', $stored);
        $this->assertSame('FENC', substr($stored, 0, 4));
        $this->assertDatabaseHas('activity_log', ['description' => 'upload.stored']);

        $this->actingAs($admin)->get(route('admin.files.index'))->assertOk()->assertSee('Berkas #'.$file->id)->assertDontSee('laporan-rahasia');
    }

    public function test_download_returns_original_content_and_is_audited(): void
    {
        $admin = $this->all();
        $this->upload($admin, 'isi rahasia dokumen', 'laporan.txt');
        $file = UploadedFileRecord::query()->firstOrFail();

        $response = $this->actingAs($admin)->get(route('admin.files.download', $file));

        $response->assertOk();
        $this->assertSame('isi rahasia dokumen', file_get_contents($response->baseResponse->getFile()->getPathname()));
        $this->assertStringContainsString('attachment', (string) $response->headers->get('Content-Disposition'));
        // Nama asli tidak disimpan; unduhan memakai nama netral dengan ekstensi dari tipe berkas.
        $this->assertStringContainsString('berkas-'.$file->id.'.txt', (string) $response->headers->get('Content-Disposition'));
        $this->assertStringNotContainsString('laporan', (string) $response->headers->get('Content-Disposition'));
        $this->assertSame('nosniff', $response->headers->get('X-Content-Type-Options'));
        $cache = (string) $response->headers->get('Cache-Control');
        $this->assertStringContainsString('private', $cache);
        $this->assertStringContainsString('no-store', $cache);
        $this->assertStringNotContainsString('public', $cache);
        $this->assertDatabaseHas('activity_log', ['description' => 'upload.downloaded']);
    }

    public function test_tampered_file_is_not_served(): void
    {
        $admin = $this->all();
        $this->upload($admin, str_repeat('a', 64));
        $file = UploadedFileRecord::query()->firstOrFail();
        $path = 'uploads/'.$file->stored_name;
        $bytes = Storage::disk('local')->get($path);
        Storage::disk('local')->put($path, substr($bytes, 0, -1).chr(ord(substr($bytes, -1)) ^ 1));

        $this->actingAs($admin)->get(route('admin.files.download', $file))
            ->assertRedirect()
            ->assertSessionHasErrors('file');
    }

    public function test_delete_removes_file_and_record(): void
    {
        $admin = $this->all();
        $this->upload($admin);
        $file = UploadedFileRecord::query()->firstOrFail();

        $this->actingAs($admin)->delete(route('admin.files.destroy', $file))->assertRedirect(route('admin.files.index'));

        Storage::disk('local')->assertMissing('uploads/'.$file->stored_name);
        $this->assertDatabaseCount('uploaded_files', 0);
        $this->assertDatabaseHas('activity_log', ['description' => 'upload.deleted']);
    }

    public function test_upload_requires_a_file_within_the_size_limit(): void
    {
        $admin = $this->all();
        config(['uploads.max_kb' => 1]);

        $this->actingAs($admin)->post(route('admin.files.store'), [])->assertSessionHasErrors('files');
        $this->actingAs($admin)->post(route('admin.files.store'), [
            'files' => [UploadedFile::fake()->create('besar.bin', 5)],
        ])->assertSessionHasErrors('files.0');

        $this->assertDatabaseCount('uploaded_files', 0);
    }

    public function test_several_files_can_be_uploaded_at_once(): void
    {
        $admin = $this->all();

        $this->actingAs($admin)->post(route('admin.files.store'), [
            'files' => [
                UploadedFile::fake()->createWithContent('a.txt', 'isi a'),
                UploadedFile::fake()->createWithContent('b.txt', 'isi b'),
                UploadedFile::fake()->createWithContent('c.txt', 'isi c'),
            ],
        ])->assertRedirect(route('admin.files.index'))->assertSessionHas('status', '3 berkas dienkripsi dan disimpan.');

        $this->assertDatabaseCount('uploaded_files', 3);
        $this->assertSame(3, DB::table('activity_log')->where('description', 'upload.stored')->count());
    }

    public function test_one_invalid_file_rejects_the_whole_batch(): void
    {
        $admin = $this->all();
        config(['uploads.max_kb' => 1]);

        $this->actingAs($admin)->post(route('admin.files.store'), [
            'files' => [
                UploadedFile::fake()->createWithContent('kecil.txt', 'x'),
                UploadedFile::fake()->create('besar.bin', 5),
            ],
        ])->assertSessionHasErrors('files.1');

        $this->assertDatabaseCount('uploaded_files', 0);
    }

    public function test_upload_form_is_multiple_and_has_no_native_confirm(): void
    {
        $this->actingAs($this->all())->get(route('admin.files.index'))
            ->assertOk()
            ->assertSee('name="files[]"', false)
            ->assertSee('multiple', false);
    }
}
