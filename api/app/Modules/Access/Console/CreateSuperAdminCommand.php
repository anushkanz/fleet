<?php

namespace App\Modules\Access\Console;

use App\Modules\Access\Actions\CreateSuperAdmin;
use App\Modules\Access\Enums\StaffRole;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Spatie\Permission\Models\Role;

class CreateSuperAdminCommand extends Command
{
    protected $signature = 'fleet:create-super-admin
                            {email : The super admin email address}
                            {--name= : Full name (asked for when left out)}
                            {--generate : Make a strong password and show it once, instead of asking for one}';

    protected $description = 'Create a super admin from the command line. Can be run again for another one.';

    public function handle(CreateSuperAdmin $create): int
    {
        if (! Role::query()->where('name', StaffRole::SuperAdmin->value)->exists()) {
            $this->error('The staff roles are not in the database yet. Run: php artisan db:seed');

            return self::FAILURE;
        }

        $email = Str::lower(trim((string) $this->argument('email')));
        $emailCheck = Validator::make(
            ['email' => $email],
            ['email' => ['required', 'email:rfc', 'unique:users,email']],
        );

        if ($emailCheck->fails()) {
            $this->error((string) $emailCheck->errors()->first('email'));

            return self::FAILURE;
        }

        $name = trim((string) ($this->option('name') ?: $this->ask('Full name')));

        if ($name === '') {
            $this->error('A name is needed.');

            return self::FAILURE;
        }

        $generated = (bool) $this->option('generate');
        $password = $generated ? Str::password(24, symbols: false) : $this->askForPassword();

        if ($password === null) {
            return self::FAILURE;
        }

        $user = $create->handle($name, $email, $password);

        $this->info("Super admin created: {$user->email}");

        if ($generated) {
            $this->warn('Password (shown once, store it in your password manager): '.$password);
        }

        return self::SUCCESS;
    }

    private function askForPassword(): ?string
    {
        if (! $this->input->isInteractive()) {
            $this->error('A password cannot be asked for here. Run it in a terminal, or use --generate.');

            return null;
        }

        $password = (string) $this->secret('Password');

        if ($password !== (string) $this->secret('Repeat the password')) {
            $this->error('The two passwords are not the same.');

            return null;
        }

        $check = Validator::make(
            ['password' => $password],
            ['password' => ['required', 'string', Password::defaults()]],
        );

        if ($check->fails()) {
            $this->error((string) $check->errors()->first('password'));

            return null;
        }

        return $password;
    }
}
