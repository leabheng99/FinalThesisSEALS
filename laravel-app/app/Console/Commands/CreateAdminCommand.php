<?php

namespace App\Console\Commands;

use App\Models\Role;
use App\Models\User;
use App\Support\Permissions;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class CreateAdminCommand extends Command
{
    protected $signature = 'app:create-admin
        {--name= : Administrator name}
        {--username= : Sign-in username}
        {--password= : Administrator password (prompted when omitted)}
        {--from-env : Read ADMIN_NAME / ADMIN_USERNAME / ADMIN_PASSWORD from the environment; skip silently when not configured}';

    protected $description = 'Create the initial Super Admin account (never overwrites an existing user)';

    public function handle(): int
    {
        $fromEnv = (bool) $this->option('from-env');

        if ($fromEnv) {
            $name = env('ADMIN_NAME') ?: 'Administrator';
            $username = env('ADMIN_USERNAME') ?: 'admin';
            $password = env('ADMIN_PASSWORD');

            if (!$password) {
                $this->line('ADMIN_PASSWORD not set; skipping initial administrator setup.');
                return self::SUCCESS;
            }
        } else {
            $name = $this->option('name') ?: $this->ask('Name', 'Administrator');
            $username = $this->option('username') ?: $this->ask('Username', 'admin');
            $password = $this->option('password') ?: $this->secret('Password');
        }

        if (User::where('username', $username)->exists()) {
            $this->line("User {$username} already exists; nothing to do.");
            return self::SUCCESS;
        }

        $validator = Validator::make(
            ['name' => $name, 'username' => $username, 'password' => $password],
            [
                'name' => 'required|string|max:100',
                'username' => ['required', 'string', 'min:3', 'max:50', 'regex:/^[A-Za-z0-9._-]+$/'],
                'password' => ['required', 'string', Password::min(8)->letters()->numbers()],
            ]
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }
            // Do not block container startup on a bad env value; just report it
            return $fromEnv ? self::SUCCESS : self::FAILURE;
        }

        (new User)->forceFill([
            'name' => $name,
            'username' => $username,
            'password' => $password,
            'role_id' => Role::where('slug', Permissions::SUPER_ADMIN)->value('id'),
            'status' => 'ENABLED',
        ])->save();

        $this->info("Administrator {$username} created.");
        return self::SUCCESS;
    }
}
