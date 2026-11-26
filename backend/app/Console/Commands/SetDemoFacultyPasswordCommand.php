<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Const\RoleRecords;
use App\Models\User;
use Database\Seeders\WorkloadScheduleSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

final class SetDemoFacultyPasswordCommand extends Command
{
    protected $signature = 'acadence:set-demo-faculty-password {email}';

    protected $description = 'Set the password of a seeded demo faculty account';

    public function handle(): int
    {
        if (! $this->input->isInteractive()) {
            $this->error('Run this command in an interactive terminal.');

            return self::FAILURE;
        }

        $email = strtolower(trim((string) $this->argument('email')));
        $allowed = array_map(fn (string $key): string => "demo.{$key}@example.test", array_keys(WorkloadScheduleSeeder::DEMO_FACULTY_NAMES));
        if (! in_array($email, $allowed, true)) {
            $this->error('Choose one of the nine demo faculty email addresses.');

            return self::FAILURE;
        }

        $professors = User::role(RoleRecords::ROLES['professor']['name'])->where('email', $email);
        if (! $professors->exists()) {
            $this->error('Demo faculty account missing. Run the full demo seed first.');

            return self::FAILURE;
        }

        $password = $this->secret('New password', false);
        $password_confirmation = $this->secret('Confirm new password', false);
        $validator = Validator::make(compact('password', 'password_confirmation'), [
            'password' => ['required', 'string', 'confirmed', 'max:64', Password::min(15)->mixedCase()->numbers()->symbols()],
        ]);

        if ($validator->fails() || strlen((string) $password) > 72) {
            $this->error($validator->errors()->first() ?: 'Passwords must be at most 72 bytes.');

            return self::FAILURE;
        }

        $updated = DB::transaction(function () use ($professors, $password): bool {
            $faculty = $professors->lockForUpdate()->first();
            if ($faculty === null) {
                return false;
            }

            $faculty->password = $password;
            $faculty->save();
            $faculty->tokens()->delete();

            return true;
        });

        if (! $updated) {
            $this->error('Demo faculty account no longer exists.');

            return self::FAILURE;
        }

        $this->info("Password set for {$email}.");

        return self::SUCCESS;
    }
}
