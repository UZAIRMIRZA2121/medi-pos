<?php

namespace Tests\Feature;

use App\Http\Middleware\CheckActiveSubscription;
use App\Models\User;
use App\Services\Backup\AutoBackup;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * Desktop app: automatic .sqlite backups every N hours (Store Settings -> Backup).
 * DatabaseMigrations (not RefreshDatabase): VACUUM INTO cannot run inside a transaction.
 */
class AutoBackupTest extends TestCase
{
    use DatabaseMigrations;

    private string $dir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->dir = storage_path('framework/testing/auto-backup-' . bin2hex(random_bytes(4)));
        File::ensureDirectoryExists($this->dir);
        @unlink(storage_path('app/auto-backup.json'));
        app(AutoBackup::class)->save(['folder' => $this->dir . DIRECTORY_SEPARATOR . 'out', 'interval' => 120]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        File::deleteDirectory($this->dir);
        @unlink(storage_path('app/auto-backup.json'));
        parent::tearDown();
    }

    private function files(): array
    {
        return glob($this->dir . '/out/MediPOS-backup-*.sqlite') ?: [];
    }

    private function store(): User
    {
        $user = User::factory()->create();
        $user->forceFill(['type' => 'store'])->save();
        $this->withoutMiddleware(CheckActiveSubscription::class);

        return $user;
    }

    public function test_first_backup_is_taken_and_the_next_one_waits_for_the_interval(): void
    {
        DB::table('categories')->insert(['id' => 7, 'name' => 'Tablets', 'user_id' => 1]);

        $this->artisan('medipos:auto-backup')->assertSuccessful();
        $files = $this->files();
        $this->assertCount(1, $files);
        $this->assertSame("SQLite format 3\0", file_get_contents($files[0], false, null, 0, 16));
        $copy = new \PDO('sqlite:' . $files[0]);
        $this->assertSame('Tablets', $copy->query('select name from categories where id = 7')->fetchColumn());

        // Not due yet (2 hours).
        $this->artisan('medipos:auto-backup')->assertSuccessful();
        $this->assertCount(1, $this->files());

        $backup = app(AutoBackup::class);
        $backup->save(['last_backup_at' => time() - 121 * 60]);
        $this->assertTrue($backup->due());
    }

    public function test_switched_off_means_no_backups(): void
    {
        app(AutoBackup::class)->save(['enabled' => false]);
        $this->artisan('medipos:auto-backup')->assertSuccessful();
        $this->assertSame([], $this->files());
        $this->assertNull(app(AutoBackup::class)->nextAt());
    }

    public function test_only_the_newest_backups_are_kept_and_other_files_are_left_alone(): void
    {
        $backup = app(AutoBackup::class);
        $backup->save(['keep' => 2]);
        File::ensureDirectoryExists($this->dir . '/out');
        file_put_contents($this->dir . '/out/my-notes.txt', 'keep me');
        foreach (['2026-01-01_10-00-00', '2026-01-02_10-00-00', '2026-01-03_10-00-00'] as $stamp) {
            file_put_contents($this->dir . "/out/MediPOS-backup-{$stamp}.sqlite", 'old');
        }

        $new = $backup->run();

        $kept = array_map('basename', $this->files());
        sort($kept);
        $this->assertSame(['MediPOS-backup-2026-01-03_10-00-00.sqlite', basename($new)], $kept);
        $this->assertFileExists($this->dir . '/out/my-notes.txt');
    }

    public function test_a_failing_folder_is_reported_and_not_retried_every_minute(): void
    {
        $backup = app(AutoBackup::class);
        file_put_contents($this->dir . '/blocker', 'x');
        $backup->save(['folder' => $this->dir . DIRECTORY_SEPARATOR . 'blocker' . DIRECTORY_SEPARATOR . 'sub']);

        $this->artisan('medipos:auto-backup')->assertFailed();
        $this->assertNotNull($backup->settings()['last_error']);
        $this->assertFalse($backup->due(), 'waits 15 minutes before trying again');
    }

    public function test_store_settings_saves_the_interval_and_folder(): void
    {
        $this->actingAs($this->store());
        $this->get(route('settings.store'))->assertOk()->assertSee('Automatic Backup')->assertSee('24 hours (1 day)');

        $folder = $this->dir . DIRECTORY_SEPARATOR . 'usb';
        $this->post(route('settings.backup.auto'), ['enabled' => '1', 'interval' => 7200, 'folder' => $folder, 'keep' => 10])
            ->assertSessionHas('success');
        $s = app(AutoBackup::class)->settings();
        $this->assertSame([true, 7200, $folder, 10], [$s['enabled'], $s['interval'], $s['folder'], $s['keep']]);

        // Less than 1 hour, or not a full path, is refused.
        $this->post(route('settings.backup.auto'), ['enabled' => '1', 'interval' => 15, 'folder' => $folder, 'keep' => 10])
            ->assertSessionHasErrors('interval');
        $this->post(route('settings.backup.auto'), ['enabled' => '1', 'interval' => 60, 'folder' => 'backups', 'keep' => 10])
            ->assertSessionHas('error');

        $this->post(route('settings.backup.now'))->assertSessionHas('success');
        $this->assertCount(1, glob($folder . '/MediPOS-backup-*.sqlite'));
    }

    public function test_a_folder_chosen_with_browse_is_saved_and_backed_up_at_once(): void
    {
        $this->actingAs($this->store());
        $folder = $this->dir . DIRECTORY_SEPARATOR . 'picked';

        $this->post(route('settings.backup.auto'), ['enabled' => '1', 'interval' => 120, 'folder' => $folder, 'keep' => 30, 'backup_now' => '1'])
            ->assertSessionHas('success', fn ($m) => str_contains($m, 'First backup saved'));
        $this->assertCount(1, glob($folder . '/MediPOS-backup-*.sqlite'));
        $this->assertSame($folder, app(AutoBackup::class)->settings()['folder']);

        if (AutoBackup::canPickFolder()) {
            $this->get(route('settings.store'))->assertSee('Browse…');
        }
    }

    public function test_the_live_server_has_no_automatic_backup_settings(): void
    {
        $this->actingAs($this->store());
        $default = config('database.default');
        config(['database.default' => 'mysql']);
        try {
            $this->assertFalse(app(AutoBackup::class)->supported());
            $this->post(route('settings.backup.now'))->assertNotFound();
            $this->post(route('settings.backup.pick-folder'))->assertNotFound();
        } finally {
            config(['database.default' => $default]);
        }
    }
}
