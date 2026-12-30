<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use App\Services\BackupService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BackupTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('local');
        config(['database.connections.mysql.password' => 'db-secret']);
        Process::preventStrayProcesses();
        Process::fake(function (PendingProcess $process) {
            foreach ($process->command as $argument) {
                if (str_starts_with($argument, '--result-file=')) {
                    file_put_contents(substr($argument, 14), "CREATE TABLE example (id int);\n");
                }
            }

            return Process::result();
        });
        $role = Role::factory()->create(['views' => ['settings']]);
        $this->actingAs(User::factory()->for($role)->create(['password' => 'secret-password']));
    }

    public function test_backup_is_created_listed_and_downloaded(): void
    {
        $this->post('/settings/backups')->assertSessionHasNoErrors();
        $name = app(BackupService::class)->all()->sole()['name'];

        Process::assertRan(fn (PendingProcess $process): bool => $process->environment === ['MYSQL_PWD' => 'db-secret'] && ! str_contains(implode(' ', $process->command), 'db-secret'));
        $this->get('/settings/backup')->assertSee($name);
        $this->get("/settings/backups/{$name}")->assertDownload($name);
        $this->get('/settings/backups/missing.sql')->assertNotFound();
        $this->assertDatabaseHas('tbl_logs', ['action' => 'backup created']);
    }

    public function test_restore_saves_the_current_data_first_and_signs_everyone_out(): void
    {
        $name = app(BackupService::class)->create();
        DB::table('sessions')->insert(['id' => 'other-device', 'payload' => '', 'last_activity' => time()]);

        $this->post("/settings/backups/restore/{$name}", ['password' => 'wrong'])->assertSessionHasErrors('password');
        Process::assertRanTimes(fn (PendingProcess $process): bool => in_array('--binary-mode', $process->command, true), 0);

        $this->post("/settings/backups/restore/{$name}", ['password' => 'secret-password'])->assertRedirect('/login');
        Process::assertRanTimes(fn (PendingProcess $process): bool => in_array('--binary-mode', $process->command, true), 1);
        $this->assertGuest('web');
        $this->assertDatabaseMissing('sessions', ['id' => 'other-device']);
        $this->assertDatabaseHas('tbl_logs', ['action' => 'backup restored']);
        $this->assertCount(2, app(BackupService::class)->all());
    }

    public function test_changed_foreign_and_outdated_files_are_not_restored(): void
    {
        $backup = Storage::disk('local')->get('backups/'.app(BackupService::class)->create());
        $upload = fn (string $content) => $this->post('/settings/backups/restore', ['password' => 'secret-password', 'file' => UploadedFile::fake()->createWithContent('backup.sql', $content)]);

        $upload($backup.'DROP TABLE tbl_loans;')->assertSessionHasErrors('backup');
        $upload('DROP TABLE tbl_loans;')->assertSessionHasErrors('backup');
        DB::table('migrations')->insert(['migration' => 'newer', 'batch' => 9]);
        $upload($backup)->assertSessionHasErrors('backup');
        Process::assertRanTimes(fn (PendingProcess $process): bool => in_array('--binary-mode', $process->command, true), 0);

        DB::table('migrations')->where('migration', 'newer')->delete();
        $upload($backup)->assertSessionHasNoErrors()->assertRedirect('/login');
    }

    public function test_daily_backup_keeps_the_newest_thirty(): void
    {
        foreach (range(1, 32) as $day) {
            Storage::disk('local')->put($path = sprintf('backups/lian_keona_daily_%02d.sql', $day), '');
            touch(Storage::disk('local')->path($path), now()->subDays(40 - $day)->timestamp);
        }
        Storage::disk('local')->put('backups/lian_keona_manual_1.sql', '');
        touch(Storage::disk('local')->path('backups/lian_keona_manual_1.sql'), now()->subYear()->timestamp);

        $this->artisan('db:backup')->assertSuccessful();

        $names = app(BackupService::class)->all()->pluck('name');
        $this->assertCount(31, $names);
        $this->assertContains('lian_keona_manual_1.sql', $names);
        $this->assertNotContains('lian_keona_daily_03.sql', $names);
    }

    public function test_failed_backup_is_reported_and_leaves_no_file(): void
    {
        Process::fake(['*' => Process::result(errorOutput: 'Access denied', exitCode: 2)]);

        $this->post('/settings/backups')->assertSessionHasErrors('backup');
        $this->assertSame([], Storage::disk('local')->files('backups'));
    }
}
