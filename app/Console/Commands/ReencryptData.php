<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Encryption\Encrypter;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Moves every value encrypted at rest from a retired APP_KEY to the current one.
 *
 * Run it in maintenance mode, right after APP_KEY was replaced. The retired key
 * is read from a file so it never has to live in .env (APP_PREVIOUS_KEYS would
 * keep it accepted on every request).
 */
class ReencryptData extends Command
{
    /** Columns holding Crypt::encryptString() payloads. */
    private const COLUMNS = [
        'users'           => ['personal_code'],
        'beneficiaries'   => ['medical_notes', 'financial_notes', 'doctor_name', 'hospital_name'],
        'medications'     => ['notes'],
        'prayer_requests' => ['body'],
        'push_devices'    => ['token'],
    ];

    protected $signature = 'security:reencrypt
        {--old-key-file= : File containing only the retired APP_KEY value}
        {--dry-run : Check that everything can be read, without writing}';

    protected $description = 'Re-encrypt stored data with the current APP_KEY after a key change';

    private Encrypter $old;

    public function handle(): int
    {
        $file = (string) $this->option('old-key-file');

        if ($file === '' || ! is_readable($file)) {
            $this->error('Pass --old-key-file= pointing at a readable file.');

            return self::FAILURE;
        }

        $oldKey = trim((string) file_get_contents($file));

        if (Str::startsWith($oldKey, 'base64:')) {
            $oldKey = (string) base64_decode(Str::after($oldKey, 'base64:'), true);
        }

        $cipher = (string) config('app.cipher');

        if (! Encrypter::supported($oldKey, $cipher)) {
            $this->error('The retired key is not a valid key for ' . $cipher . '.');

            return self::FAILURE;
        }

        $this->old = new Encrypter($oldKey, $cipher);
        $dryRun    = (bool) $this->option('dry-run');

        try {
            $count = DB::transaction(function () use ($dryRun): int {
                $count = 0;

                foreach (self::COLUMNS as $table => $columns) {
                    $count += $this->reencryptTable($table, $columns, $dryRun);
                }

                if (! $dryRun) {
                    $this->endEverySignIn();
                }

                return $count;
            });
        } catch (RuntimeException $e) {
            $this->error($e->getMessage() . ' Nothing was changed.');

            return self::FAILURE;
        }

        $this->info($dryRun ? "Dry run: {$count} values are readable." : "Re-encrypted {$count} values.");

        return self::SUCCESS;
    }

    private function reencryptTable(string $table, array $columns, bool $dryRun): int
    {
        $count = 0;

        DB::table($table)->select(['id', ...$columns])->orderBy('id')->chunkById(200, function ($rows) use ($table, $columns, $dryRun, &$count): void {
            foreach ($rows as $row) {
                $updates = [];

                foreach ($columns as $column) {
                    $value = $row->{$column};

                    if ($value === null || $value === '') {
                        continue;
                    }

                    $plain            = $this->read((string) $value, "{$table}.{$column} #{$row->id}");
                    $updates[$column] = Crypt::encryptString($plain);

                    if ($column === 'personal_code') {
                        // The login blind index is an HMAC keyed by APP_KEY.
                        $updates['personal_code_hash'] = User::hashPersonalCode($plain);
                    }

                    $count++;
                }

                if (! $dryRun && $updates !== []) {
                    DB::table($table)->where('id', $row->id)->update($updates);
                }
            }
        });

        return $count;
    }

    private function read(string $value, string $where): string
    {
        foreach ([Crypt::getFacadeRoot(), $this->old] as $encrypter) {
            try {
                return $encrypter->decryptString($value);
            } catch (DecryptException) {
                // Try the next key.
            }
        }

        // A value shaped like an encrypted payload that neither key opens must
        // not be wrapped a second time. Anything else is legacy plain text.
        $payload = json_decode((string) base64_decode($value, true), true);

        if (is_array($payload) && isset($payload['iv'], $payload['value'])) {
            throw new RuntimeException("Cannot decrypt {$where} with either key.");
        }

        return $value;
    }

    private function endEverySignIn(): void
    {
        DB::table('users')->whereNotNull('remember_token')->update(['remember_token' => null]);

        foreach (['sessions', 'password_reset_tokens'] as $table) {
            if (Schema::hasTable($table)) {
                DB::table($table)->delete();
            }
        }
    }
}
