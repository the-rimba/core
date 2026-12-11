<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('app:grant-panel-access {email} {role : staff, team, or admin}')]
#[Description('Grant an existing user access to a panel')]
class GrantPanelAccess extends Command
{
    public function handle(): int
    {
        $email = $this->argument('email');
        $role = $this->argument('role');

        if (! is_string($email) || ! is_string($role) || ! in_array($role, ['staff', 'team', 'admin'], true)) {
            $this->error('Provide an email and one of the roles: staff, team, admin.');

            return self::INVALID;
        }

        $user = User::where('email', $email)->first();

        if (! $user) {
            $this->error('User not found.');

            return self::FAILURE;
        }

        $user->assignRole($role);
        $this->info("Granted {$role} panel access.");

        return self::SUCCESS;
    }
}
