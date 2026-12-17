<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

/**
 * Recovery for a forgotten password (e.g. the Director's), run on the server:
 *   docker exec -it school-laravel-container php artisan app:reset-password admin
 * The new password is typed twice without being shown. All sessions of the account are signed out.
 */
class ResetPasswordCommand extends Command
{
    protected $signature = 'app:reset-password
        {username : Sign-in username of the account}
        {--password= : New password (prompted, hidden, when omitted)}';

    protected $description = 'Set a new password for a user account and sign out its sessions';

    public function handle(): int
    {
        $user = User::where('username', $this->argument('username'))->first();
        if (!$user) {
            $this->error("User {$this->argument('username')} does not exist.");
            return self::FAILURE;
        }

        $password = $this->option('password');
        if ($password === null) {
            $password = (string) $this->secret('New password (at least 8 characters, letters and numbers)');
            if ($password !== (string) $this->secret('Repeat the new password')) {
                $this->error('The two passwords do not match. Nothing was changed.');
                return self::FAILURE;
            }
        }

        $validator = Validator::make(['password' => $password], [
            'password' => ['required', 'string', Password::min(8)->letters()->numbers(), 'max:72'],
        ]);
        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }
            return self::FAILURE;
        }

        DB::transaction(function () use ($user, $password) {
            $user->password = $password;
            $user->save();
            $user->tokens()->delete();
        });
        AuditLogger::log('password_reset', $user, "Password of {$user->username} reset from the command line");

        $this->info("Password of {$user->username} changed. All sessions of this account were signed out.");
        return self::SUCCESS;
    }
}
