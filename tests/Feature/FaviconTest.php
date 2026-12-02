<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use App\Support\Branding;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FaviconTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('branding');
    }

    private function admin(array $permissions = ['dashboard.view', 'settings.view', 'settings.update']): User
    {
        $role = Role::query()->create(['slug' => 'fav-'.uniqid(), 'name' => 'Fav', 'permissions' => $permissions]);

        return User::factory()->forRole($role)->create();
    }

    private function save(User $admin, array $data)
    {
        return $this->actingAs($admin)->put(route('admin.settings.branding'), ['app_name' => 'Sistem Uji'] + $data);
    }

    public function test_favicon_is_stored_as_a_square_png_and_used_in_the_page_head(): void
    {
        $this->assertNull(Branding::faviconUrl());

        $this->save($this->admin(), ['favicon' => UploadedFile::fake()->image('ikon.png', 300, 200)])
            ->assertSessionHasNoErrors();

        $path = Setting::get('branding.favicon_path');
        $this->assertStringStartsWith('favicons/', $path);
        $this->assertStringEndsWith('.png', $path);

        [$width, $height, $type] = getimagesizefromstring(Storage::disk('branding')->get($path));
        $this->assertSame([128, 128, IMAGETYPE_PNG], [$width, $height, $type]);

        $this->assertSame(asset('branding/'.$path), Branding::faviconUrl());
        auth()->logout();
        $this->get('/login')->assertSee('rel="icon" type="image/png" href="'.asset('branding/'.$path).'"', false);
        $this->assertDatabaseHas('activity_log', ['description' => 'settings.branding.updated']);
    }

    public function test_head_uses_the_default_icon_until_one_is_uploaded(): void
    {
        $this->get('/login')->assertSee('rel="icon" type="image/png" href="'.asset('pwa/icon-192.png').'"', false);
    }

    public function test_replacing_and_removing_the_favicon_deletes_the_old_file(): void
    {
        $admin = $this->admin();

        $this->save($admin, ['favicon' => UploadedFile::fake()->image('a.png', 64, 64)]);
        $first = Setting::get('branding.favicon_path');

        $this->save($admin, ['favicon' => UploadedFile::fake()->image('b.png', 64, 64)]);
        $second = Setting::get('branding.favicon_path');

        $this->assertNotSame($first, $second);
        Storage::disk('branding')->assertMissing($first);
        Storage::disk('branding')->assertExists($second);

        $this->save($admin, ['remove_favicon' => '1']);

        Storage::disk('branding')->assertMissing($second);
        $this->assertNull(Branding::faviconUrl());
    }

    public function test_only_small_raster_images_are_accepted(): void
    {
        $admin = $this->admin();

        $this->save($admin, ['favicon' => UploadedFile::fake()->create('ikon.svg', 2, 'image/svg+xml')])->assertSessionHasErrors('favicon');
        $this->save($admin, ['favicon' => UploadedFile::fake()->create('dokumen.pdf', 10, 'application/pdf')])->assertSessionHasErrors('favicon');
        $this->save($admin, ['favicon' => UploadedFile::fake()->image('besar.png', 300, 300)->size(600)])->assertSessionHasErrors('favicon');

        $this->assertNull(Setting::get('branding.favicon_path'));
    }

    public function test_only_users_who_may_update_settings_can_change_it(): void
    {
        $viewer = $this->admin(['dashboard.view', 'settings.view']);

        $this->save($viewer, ['favicon' => UploadedFile::fake()->image('a.png', 64, 64)])->assertForbidden();

        $this->actingAs($viewer)->get(route('admin.settings.index'))->assertOk()->assertSee('name="favicon"', false);
        $this->assertNull(Setting::get('branding.favicon_path'));
    }
}
