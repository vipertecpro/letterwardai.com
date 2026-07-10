<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

class CreateSuperAdmin extends Command
{
    protected $signature = 'letterward:create-super-admin';

    protected $description = 'Create or update the first Letterward AI super admin user';

    public function handle(): int
    {
        $name = text(label: 'Name', required: true);
        $email = text(label: 'Email', required: true);
        $password = password(label: 'Password', required: true);

        Validator::make([
            'name' => $name,
            'email' => $email,
            'password' => $password,
        ], [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'password' => Password::defaults(),
        ])->validate();

        $user = User::updateOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'password' => $password,
                'role' => User::ROLE_SUPER_ADMIN,
                'status' => User::STATUS_ACTIVE,
                'email_verified_at' => now(),
            ],
        );

        $this->components->info("Super admin ready: {$user->email}");

        return self::SUCCESS;
    }
}
