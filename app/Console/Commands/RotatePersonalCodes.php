<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Console\Command;

class RotatePersonalCodes extends Command
{
    protected $signature = 'codes:rotate {--force : Do not ask for confirmation}';

    protected $description = 'Replace every old-format servant code with a new 8-character code';

    public function handle(): int
    {
        $old = User::query()
            ->where('role', UserRole::Servant->value)
            ->whereNotNull('personal_code_hash')
            ->get()
            ->filter(fn (User $user) => strlen((string) $user->personal_code) !== User::PERSONAL_CODE_LENGTH);

        if ($old->isEmpty()) {
            $this->info('No old-format codes left.');

            return self::SUCCESS;
        }

        if (! $this->option('force') && ! $this->confirm("Replace {$old->count()} codes? The old ones stop working immediately.")) {
            return self::FAILURE;
        }

        // Codes are never printed: each admin reads them on the users page.
        $old->each(fn (User $user) => $user->update(['personal_code' => User::generateUniquePersonalCode()]));

        $this->info("Replaced {$old->count()} codes. Hand them out from the users page in /admin.");

        return self::SUCCESS;
    }
}
