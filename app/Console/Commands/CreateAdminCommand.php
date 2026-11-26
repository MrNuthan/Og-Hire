<?php

namespace App\Console\Commands;

use App\Models\Role;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Throwable;

class CreateAdminCommand extends Command
{
    protected $signature = 'oghire:create-admin
                            {--username= : Admin username (3-80 chars: letters, numbers, dot, underscore, hyphen)}
                            {--name= : Full name of the administrator}
                            {--password= : Password (minimum 10 characters)}';

    protected $description = 'Securely create the initial OG Hire Administrator account';

    private const REQUIRED_ADMIN_CAPABILITIES = [
        'can_manage_users',
        'can_manage_masters',
        'can_view_all_candidates',
        'can_import_candidates',
        'can_assign_candidates',
        'can_log_calls',
        'can_schedule_interviews',
        'can_submit_feedback',
        'can_propose_offer',
        'can_approve_offer',
        'can_view_reports',
        'can_upload_resume',
    ];

    public function handle(): int
    {
        // ── 1. Verify the admin-md role and its capabilities ──────────────
        $role = Role::query()->where('slug', 'admin-md')->with('capabilities')->first();
        if (! $role) {
            $this->error('Admin / MD role (slug: admin-md) not found. Run: php artisan db:seed --class=RoleAndCapabilitySeeder');

            return self::FAILURE;
        }

        $roleCapabilities = $role->capabilities->pluck('capability')->all();
        $missingCapabilities = array_values(array_diff(self::REQUIRED_ADMIN_CAPABILITIES, $roleCapabilities));
        if ($missingCapabilities !== []) {
            $this->error(
                'Admin / MD role is missing required capabilities (' . implode(', ', $missingCapabilities) . '). '
                . 'Run: php artisan db:seed --class=RoleAndCapabilitySeeder'
            );

            return self::FAILURE;
        }

        // ── 2. Collect inputs (option flags first, then interactive fallback) ──
        $username = $this->resolveUsername();
        if ($username === null) {
            return self::FAILURE;
        }

        $name = $this->resolveName();
        if ($name === null) {
            return self::FAILURE;
        }

        $password = $this->resolvePassword();
        if ($password === null) {
            return self::FAILURE;
        }

        // ── 3. Prevent duplicate active admin ─────────────────────────────
        if (User::query()->where('role_id', $role->id)->where('is_active', true)->exists()) {
            $this->error('An active Admin / MD account already exists. Duplicate initial Admin creation is blocked.');

            return self::FAILURE;
        }

        // ── 4. Create the user inside a transaction ───────────────────────
        try {
            $user = DB::transaction(function () use ($username, $name, $password, $role): User {
                $created = User::query()->create([
                    'username'              => $username,
                    'name'                  => $name,
                    'email'                 => null,
                    'password'              => Hash::make($password),
                    'role_id'               => $role->id,
                    'is_active'             => true,
                    'force_password_change' => false,
                    'failed_login_attempts' => 0,
                ]);

                if (! $created->exists || ! $created->hasCapability('can_manage_users')) {
                    throw new \RuntimeException('Admin user or role capability verification failed inside transaction.');
                }

                return $created->load('role.capabilities');
            });
        } catch (Throwable $e) {
            $this->error('Failed to create Admin user (transaction rolled back): ' . $e->getMessage());

            return self::FAILURE;
        }

        $capCount = count($user->capabilities());
        $this->info("Admin user created: {$user->public_id} ({$user->username}) | Role: {$role->name} | Capabilities: {$capCount}");

        return self::SUCCESS;
    }

    // ── Helpers ──────────────────────────────────────────────────────────────

    private function resolveUsername(): ?string
    {
        /** @var string|null $value */
        $value = $this->option('username') ?? $this->ask('Admin username');
        $value = trim((string) $value);

        if ($value === '' || ! preg_match('/^[A-Za-z0-9._-]{3,80}$/', $value)) {
            $this->error('Username must be 3–80 characters (letters, numbers, dot, underscore, or hyphen).');

            return null;
        }

        if (User::query()->where('username', $value)->exists()) {
            $this->error('A user with that username already exists.');

            return null;
        }

        return $value;
    }

    private function resolveName(): ?string
    {
        /** @var string|null $value */
        $value = $this->option('name') ?? $this->ask('Full name');
        $value = trim((string) $value);

        if ($value === '') {
            $this->error('Full name cannot be empty.');

            return null;
        }

        return $value;
    }

    private function resolvePassword(): ?string
    {
        if ($this->option('password') !== null) {
            // Non-interactive path: validate supplied password, no confirmation prompt
            $password = (string) $this->option('password');

            if (strlen($password) < 10) {
                $this->error('Password must be at least 10 characters.');

                return null;
            }

            return $password;
        }

        // Interactive path: prompt twice and compare
        $password = (string) $this->secret('Password (minimum 10 characters)');
        $confirm  = (string) $this->secret('Confirm password');

        if (strlen($password) < 10) {
            $this->error('Password must be at least 10 characters.');

            return null;
        }

        if (! hash_equals($password, $confirm)) {
            $this->error('Passwords do not match.');

            return null;
        }

        return $password;
    }
}
