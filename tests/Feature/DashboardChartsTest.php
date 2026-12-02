<?php

namespace Tests\Feature;

use App\Enums\Permission;
use App\Models\Activity;
use App\Models\Backup;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DashboardChartsTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  list<Permission>  $permissions
     */
    private function userWith(array $permissions): User
    {
        $role = Role::query()->create([
            'slug' => 'chart-'.uniqid(),
            'name' => 'Chart Tester',
            'permissions' => array_map(fn (Permission $p): string => $p->value, $permissions),
        ]);

        return User::factory()->forRole($role)->create();
    }

    private function logAt(string $description, \DateTimeInterface $at): void
    {
        $activity = activity()->log($description);
        DB::table('activity_log')->where('id', $activity->id)->update(['created_at' => $at]);
    }

    private function backup(int $size, \DateTimeInterface $at, string $status = 'success'): void
    {
        $backup = Backup::query()->create([
            'filename' => 'b-'.uniqid().'.sql.gz.enc', 'disk' => 'backups', 'size' => $size, 'method' => 'php',
            'status' => $status, 'trigger_type' => 'manual', 'database_name' => 'x',
        ]);
        $backup->forceFill(['created_at' => $at])->saveQuietly();
    }

    public function test_login_activity_chart_counts_successes_and_failures_per_day(): void
    {
        $user = $this->userWith([Permission::DashboardView, Permission::ActivityLogView]);
        $this->freezeTime();

        $this->logAt('login.success', now()->subDays(1));
        $this->logAt('login.success', now()->subDays(1));
        $this->logAt('login.failed', now()->subDays(1));
        $this->logAt('login.success', now());
        $this->logAt('login.success', now()->subDays(40)); // di luar rentang 14 hari

        $chart = $this->actingAs($user)->get('/dashboard')->assertOk()->viewData('charts')['login'];
        $series = collect($chart['options']['series'])->keyBy('name');

        $this->assertCount(14, $chart['options']['xaxis']['categories']);
        $this->assertSame(1 + 2 + 0, array_sum($series['Berhasil']['data']));
        $this->assertSame(1, array_sum($series['Gagal']['data']));
        // Hari terakhir (hari ini) = 1 berhasil; kemarin = 2 berhasil, 1 gagal.
        $this->assertSame([2, 1], array_slice($series['Berhasil']['data'], -2));
        $this->assertSame([1, 0], array_slice($series['Gagal']['data'], -2));
    }

    public function test_users_per_role_chart_uses_real_counts(): void
    {
        $viewer = $this->userWith([Permission::DashboardView, Permission::UsersView]);
        $other = Role::query()->create(['slug' => 'operator', 'name' => 'Operator', 'permissions' => []]);
        User::factory()->count(3)->forRole($other)->create();

        $chart = $this->actingAs($viewer)->get('/dashboard')->viewData('charts')['roles'];
        $byLabel = array_combine($chart['options']['labels'], $chart['options']['series']);

        $this->assertSame(3, $byLabel['Operator']);
        $this->assertSame(1, $byLabel['Chart Tester']);
        $this->assertSame(array_sum($chart['options']['series']), User::query()->count());
    }

    public function test_backup_size_chart_lists_the_latest_successful_backups_oldest_first(): void
    {
        $user = $this->userWith([Permission::DashboardView, Permission::BackupsView]);
        $this->freezeTime();

        foreach (range(1, 12) as $i) {
            $this->backup($i * 1024 * 1024, now()->subDays(13 - $i));
        }
        $this->backup(99 * 1024 * 1024, now(), 'failed');

        $chart = $this->actingAs($user)->get('/dashboard')->viewData('charts')['backups'];
        $data = $chart['options']['series'][0]['data'];

        $this->assertCount(10, $data);
        // 10 cadangan sukses terbaru (3..12 MB), urut dari yang terlama; yang gagal diabaikan.
        $this->assertSame([3.0, 4.0, 5.0, 6.0, 7.0, 8.0, 9.0, 10.0, 11.0, 12.0], array_map('floatval', $data));
    }

    public function test_charts_follow_permissions_and_render_containers(): void
    {
        $none = $this->userWith([Permission::DashboardView]);
        $this->actingAs($none)->get('/dashboard')->assertOk()->assertDontSee('data-ui="chart"', false);

        $all = $this->userWith([Permission::DashboardView, Permission::ActivityLogView, Permission::UsersView, Permission::BackupsView]);
        $this->backup(2048, now());

        $html = $this->actingAs($all)->get('/dashboard')->assertOk()->getContent();
        $this->assertSame(3, substr_count($html, 'data-ui="chart"'));
    }

    public function test_empty_data_shows_a_message_instead_of_an_empty_chart(): void
    {
        $user = $this->userWith([Permission::DashboardView, Permission::BackupsView]);

        $this->actingAs($user)->get('/dashboard')
            ->assertOk()
            ->assertSee('Belum ada cadangan berhasil untuk ditampilkan.')
            ->assertDontSee('data-ui="chart"', false);

        $this->assertSame(0, Activity::query()->where('description', 'login.success')->count());
    }
}
