<?php

namespace App\Console\Commands;

use App\Models\AuditLog;
use App\Models\Role;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class CreateSuperAdminCommand extends Command
{
    protected $signature = 'bel:create-super-admin';

    protected $description = 'Interactively create a production Super Admin account with zero hardcoded passwords.';

    public function handle(): int
    {
        $role = Role::where('slug', 'super_admin')->first();
        if (! $role) {
            $this->error('Roles table not seeded yet. Run: php artisan migrate --seed');

            return self::FAILURE;
        }

        $employeeId = strtoupper(trim((string) $this->ask('Employee ID (e.g., BEL-ADM-001)')));
        $name = trim((string) $this->ask('Full Name'));
        $email = trim((string) $this->ask('Internal Email (optional — leave blank to skip)'));
        $password = (string) $this->secret('Password (min 10 chars, upper, lower, number, symbol)');
        $confirm = (string) $this->secret('Confirm Password');

        $validator = Validator::make([
            'employee_id' => $employeeId,
            'name' => $name,
            'email' => $email !== '' ? $email : null,
            'password' => $password,
            'password_confirmation' => $confirm,
        ], [
            'employee_id' => ['required', 'string', 'max:40', 'regex:/^[A-Za-z0-9._-]+$/', 'unique:users,employee_id'],
            'name' => ['required', 'string', 'min:2', 'max:150'],
            'email' => ['nullable', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(10)->mixedCase()->numbers()->symbols()],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $admin = User::create([
            'employee_id' => $employeeId,
            'name' => $name,
            'email' => $email !== '' ? $email : null,
            'designation' => 'Super Administrator',
            'role_id' => $role->id,
            'sbu_id' => null,
            'department_id' => null,
            'password' => Hash::make($password),
            'must_change_password' => false,
            'password_changed_at' => now(),
            'is_active' => true,
        ]);

        AuditLog::create([
            'actor_id' => $admin->id,
            'sbu_id' => null,
            'event_type' => 'super_admin_bootstrapped',
            'auditable_type' => User::class,
            'auditable_id' => $admin->id,
            'description' => "Production Super Admin {$admin->employee_id} created via CLI.",
            'created_at' => now(),
        ]);

        $this->info("Super Admin '{$admin->employee_id}' created successfully.");

        return self::SUCCESS;
    }
}
