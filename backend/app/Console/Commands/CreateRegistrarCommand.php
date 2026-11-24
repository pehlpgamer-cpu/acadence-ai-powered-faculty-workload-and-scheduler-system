<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Const\RoleRecords;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

final class CreateRegistrarCommand extends Command
{
    protected $signature = 'acadence:create-registrar';

    protected $description = 'Create a registrar account with a password entered privately';

    public function handle(): int
    {
        if (! $this->input->isInteractive()) {
            $this->error('Run this command in an interactive terminal.');

            return self::FAILURE;
        }

        $name = trim((string) $this->ask('Registrar name'));
        $email = Str::lower(trim((string) $this->ask('Registrar email')));
        $password = $this->secret('Registrar password', false);

        $validated = Validator::make(compact('name', 'email', 'password'), [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'max:72', Password::min(12)],
        ]);

        if ($validated->fails()) {
            foreach ($validated->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        DB::transaction(function () use ($name, $email, $password): void {
            $user = User::query()->create([
                'name' => $name,
                'email' => $email,
                'password' => $password,
                'approved_at' => now(),
            ]);
            $user->forceFill(['email_verified_at' => now()])->save();
            $user->assignRole(RoleRecords::ROLES['registrar']['name']);
        });

        $this->info('Registrar account created.');

        return self::SUCCESS;
    }
}
