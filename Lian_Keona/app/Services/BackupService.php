<?php

namespace App\Services;

use Illuminate\Contracts\Process\ProcessResult;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Symfony\Component\Process\ExecutableFinder;

/**
 * Saves the MySQL database as an SQL file that MySQL Workbench can also import.
 *
 * The first line holds the database version and a signature made with APP_KEY. A restore runs the file
 * as SQL, so only an unchanged file that this system created is accepted.
 */
class BackupService
{
    private const DIRECTORY = 'backups';

    private const HEADER = '/^-- lian-keona-backup schema=([a-f0-9]{64}) signature=([a-f0-9]{64})\n$/';

    private const DAILY_BACKUPS_KEPT = 30;

    private const TIMEOUT_SECONDS = 600;

    /** Sign-ins and pending work belong to the present, so a restore must not bring old ones back. */
    private const SKIPPED_TABLES = ['sessions', 'personal_access_tokens', 'cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs'];

    /**
     * @return Collection<int, array{name: string, size: int, created_at: int}>
     */
    public function all(): Collection
    {
        $disk = Storage::disk('local');

        return collect($disk->files(self::DIRECTORY))->filter(fn (string $path): bool => str_ends_with($path, '.sql'))
            ->map(fn (string $path): array => ['name' => basename($path), 'size' => $disk->size($path), 'created_at' => $disk->lastModified($path)])
            ->sortByDesc('created_at')->values();
    }

    public function path(string $name): string
    {
        abort_unless(preg_match('/^[\w-]+\.sql$/', $name) && Storage::disk('local')->exists(self::DIRECTORY."/{$name}"), 404);

        return Storage::disk('local')->path(self::DIRECTORY."/{$name}");
    }

    public function create(string $kind = 'manual'): string
    {
        return $this->exclusively(fn (): string => $this->dump($kind));
    }

    /**
     * Saves the current data first. Returns the name of that backup.
     */
    public function restore(string $path): string
    {
        return $this->exclusively(function () use ($path): string {
            $this->verify($path);
            $safetyBackup = $this->dump('before-restore');
            $file = fopen($path, 'rb');

            try {
                $result = $this->run('mysql', ['--binary-mode'], $file);
            } finally {
                fclose($file);
            }

            if ($result->failed()) {
                report(new RuntimeException('Restore failed: '.$result->errorOutput()));

                throw ValidationException::withMessages(['backup' => "The restore did not finish, so the data may be incomplete. Restore {$safetyBackup} to return to the data from before."]);
            }

            return $safetyBackup;
        });
    }

    public function deleteOldDailyBackups(): void
    {
        $this->all()->filter(fn (array $backup): bool => str_starts_with($backup['name'], 'lian_keona_daily_'))
            ->skip(self::DAILY_BACKUPS_KEPT)
            ->each(fn (array $backup) => Storage::disk('local')->delete(self::DIRECTORY.'/'.$backup['name']));
    }

    private function exclusively(callable $work): string
    {
        $lock = Cache::lock('database-backup', self::TIMEOUT_SECONDS * 3);

        if (! $lock->get()) {
            throw ValidationException::withMessages(['backup' => 'Another backup or restore is still running. Please try again later.']);
        }

        set_time_limit(0);

        try {
            return $work();
        } finally {
            $lock->release();
        }
    }

    private function dump(string $kind): string
    {
        Storage::disk('local')->makeDirectory(self::DIRECTORY);
        $name = "lian_keona_{$kind}_".now()->format('Y-m-d_His_v').'.sql';
        $path = Storage::disk('local')->path(self::DIRECTORY."/{$name}");
        $dump = "{$path}.dump";
        $partial = "{$path}.part";

        try {
            $result = $this->run('mysqldump', [
                '--single-transaction', '--no-tablespaces', '--set-gtid-purged=OFF', '--skip-add-locks', "--result-file={$dump}",
                ...array_map(fn (string $table): string => '--ignore-table='.$this->connection('database').".{$table}", self::SKIPPED_TABLES),
            ]);

            if ($result->failed() || ! File::exists($dump)) {
                report(new RuntimeException('Backup failed: '.$result->errorOutput()));

                throw ValidationException::withMessages(['backup' => 'The backup could not be created. The details are in the application log.']);
            }

            $schema = $this->schema();
            $this->sign($dump, $partial, $schema);
            File::move($partial, $path);
        } finally {
            File::delete([$dump, $partial]);
        }

        return $name;
    }

    private function sign(string $dump, string $target, string $schema): void
    {
        $body = fopen($dump, 'rb');
        $file = fopen($target, 'wb');

        try {
            fwrite($file, "-- lian-keona-backup schema={$schema} signature={$this->signature($schema, $body)}\n");
            rewind($body);

            if (stream_copy_to_stream($body, $file) !== File::size($dump)) {
                throw new RuntimeException('The backup file could not be written completely.');
            }
        } finally {
            fclose($body);
            fclose($file);
        }
    }

    private function verify(string $path): void
    {
        $file = fopen($path, 'rb');

        try {
            $isSigned = preg_match(self::HEADER, (string) fgets($file, 200), $header) === 1
                && hash_equals($this->signature($header[1], $file), $header[2]);
        } finally {
            fclose($file);
        }

        if (! $isSigned) {
            throw ValidationException::withMessages(['backup' => 'This is not an unchanged backup file of this system. Nothing was restored.']);
        }

        if ($header[1] !== $this->schema()) {
            throw ValidationException::withMessages(['backup' => 'This backup was made with another version of the database tables. Nothing was restored.']);
        }
    }

    /**
     * Signs the rest of the file from its current position.
     *
     * @param  resource  $file
     */
    private function signature(string $schema, $file): string
    {
        $hash = hash_init('sha256', HASH_HMAC, config('app.key'));
        hash_update($hash, $schema);
        hash_update_stream($hash, $file);

        return hash_final($hash);
    }

    private function schema(): string
    {
        return hash('sha256', DB::table('migrations')->orderBy('migration')->pluck('migration')->implode('|'));
    }

    /**
     * The password is passed in the environment, because a command line is visible to other programs.
     *
     * @param  list<string>  $options
     * @param  resource|null  $input
     */
    private function run(string $program, array $options, $input = null): ProcessResult
    {
        return Process::timeout(self::TIMEOUT_SECONDS)->env(['MYSQL_PWD' => (string) $this->connection('password')])->input($input)->run([
            $this->executable($program),
            '--no-defaults',
            '--host='.$this->connection('host'),
            '--port='.$this->connection('port'),
            '--user='.$this->connection('username'),
            '--default-character-set=utf8mb4',
            ...$options,
            $this->connection('database'),
        ]);
    }

    private function connection(string $key): mixed
    {
        return config("database.connections.mysql.{$key}");
    }

    private function executable(string $program): string
    {
        $folder = config('database.mysql_bin');
        $folders = $folder ? [$folder] : array_reverse(glob('C:/Program Files/MySQL/MySQL Server */bin') ?: []);

        return (new ExecutableFinder)->find($program, $program, $folders);
    }
}
