<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class CreateDeploymentAdministrator extends Command
{
    protected $signature = 'cargotrace:create-admin {--email=} {--name=} {--password-env=}';

    protected $description = 'Create the first deployment administrator without default credentials';

    public function handle(): int
    {
        $email = strtolower(trim((string) ($this->option('email') ?: $this->ask('Administrator email'))));
        $name = trim((string) ($this->option('name') ?: $this->ask('Administrator name', 'CargoTrace Administrator')));
        $passwordEnv = (string) $this->option('password-env');
        if ($passwordEnv !== '') {
            $password = (string) getenv($passwordEnv);
            $confirmation = $password;
        } else {
            $password = (string) $this->secret('Password (at least 12 characters)');
            $confirmation = (string) $this->secret('Confirm password');
        }
        $validator = Validator::make(compact('email', 'name', 'password') + ['password_confirmation' => $confirmation], [
            'email' => ['required', 'email', 'max:255'],
            'name' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', 'min:12', 'confirmed'],
        ]);
        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }
            return self::FAILURE;
        }
        if (User::where('email', $email)->exists()) {
            $this->error('That email already exists. No account was changed.');
            return self::FAILURE;
        }
        $administrator = new User(['name' => $name, 'email' => $email, 'password' => Hash::make($password),
            'role' => UserRole::ADMINISTRATOR, 'is_active' => true]);
        $administrator->email_verified_at = now();
        $administrator->save();
        $this->info('Administrator created. No default credentials were generated.');
        return self::SUCCESS;
    }
}
