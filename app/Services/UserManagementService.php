<?php

namespace App\Services;

use App\Models\Role;
use App\Models\RoleCapability;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class UserManagementService
{
    public const CAPABILITY_GROUPS = [
        'User & Master Data' => [
            'can_manage_users',
            'can_manage_masters',
        ],
        'Candidates & Calling' => [
            'can_view_all_candidates',
            'can_import_candidates',
            'can_assign_candidates',
            'can_log_calls',
            'can_upload_resume',
        ],
        'Interviews & Offers' => [
            'can_schedule_interviews',
            'can_submit_feedback',
            'can_propose_offer',
            'can_approve_offer',
        ],
        'Reporting' => [
            'can_view_reports',
        ],
    ];

    public const ALL_CAPABILITIES = [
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

    public function __construct(private readonly AuditService $audit)
    {
    }

    public function findUser(string|int $identifier): User
    {
        return User::query()
            ->where('public_id', (string) $identifier)
            ->when(is_numeric($identifier), fn ($q) => $q->orWhere('id', (int) $identifier))
            ->firstOrFail();
    }

    public function findRole(string|int $identifier): Role
    {
        return Role::query()
            ->where('slug', (string) $identifier)
            ->orWhere('name', (string) $identifier)
            ->when(is_numeric($identifier), fn ($q) => $q->orWhere('id', (int) $identifier))
            ->firstOrFail();
    }

    public function listUsers(array $filters = []): array
    {
        $query = User::query()
            ->with('role.capabilities')
            ->withCount(['assignedCandidates' => fn ($q) => $q->where('is_active', true)])
            ->orderBy('name');

        if (!empty($filters['q'])) {
            $term = '%' . trim((string) $filters['q']) . '%';
            $query->where(function ($q) use ($term): void {
                $q->where('name', 'like', $term)
                    ->orWhere('username', 'like', $term)
                    ->orWhere('public_id', 'like', $term)
                    ->orWhere('email', 'like', $term);
            });
        }

        if (!empty($filters['role'])) {
            $role = (string) $filters['role'];
            $query->whereHas('role', fn ($q) => $q->where('slug', $role)->orWhere('name', $role));
        }

        if (isset($filters['is_active']) && $filters['is_active'] !== '' && $filters['is_active'] !== 'all') {
            $query->where('is_active', filter_var($filters['is_active'], FILTER_VALIDATE_BOOLEAN));
        }

        $pageSize = max(1, min(100, (int) ($filters['page_size'] ?? 50)));
        $page = max(1, (int) ($filters['page'] ?? 1));
        $paginator = $query->paginate($pageSize, ['*'], 'page', $page);

        return [
            'count' => $paginator->total(),
            'page' => $paginator->currentPage(),
            'page_size' => $paginator->perPage(),
            'num_pages' => max(1, $paginator->lastPage()),
            'results' => $paginator->getCollection()->map(fn (User $u) => $this->formatUser($u))->values(),
            'roles' => $this->listRoles(),
            'capability_groups' => self::CAPABILITY_GROUPS,
        ];
    }

    public function listRoles(): array
    {
        return Role::query()
            ->with('capabilities')
            ->orderBy('id')
            ->get()
            ->map(fn (Role $r) => [
                'id' => $r->id,
                'name' => $r->name,
                'slug' => $r->slug,
                'is_system' => (bool) $r->is_system,
                'capabilities' => $r->capabilities->pluck('capability')->values()->all(),
            ])
            ->values()
            ->all();
    }

    public function createUser(User $actor, array $data): User
    {
        $role = $this->findRole($data['role_id'] ?? $data['role']);
        $rawPassword = (string) $data['password'];

        $user = DB::transaction(function () use ($actor, $data, $role, $rawPassword): User {
            $created = User::query()->create([
                'username' => trim((string) $data['username']),
                'name' => trim((string) $data['name']),
                'email' => isset($data['email']) && trim((string) $data['email']) !== '' ? trim((string) $data['email']) : null,
                'password' => Hash::make($rawPassword),
                'role_id' => $role->id,
                'is_active' => true,
                'force_password_change' => true,
            ]);

            $this->audit->record($actor, 'USER_CREATED', 'User', $created->public_id, null, [
                'username' => $created->username,
                'name' => $created->name,
                'role' => $role->name,
                'is_active' => true,
            ]);

            return $created->load('role.capabilities');
        });

        return $user;
    }

    public function updateUser(User $actor, User $target, array $data): User
    {
        $target->loadMissing('role');
        $newRole = (isset($data['role_id']) || isset($data['role']))
            ? $this->findRole($data['role_id'] ?? $data['role'])
            : $target->role;

        if ($newRole->id !== $target->role_id) {
            $newRoleHasAdmin = $newRole->capabilities()->where('capability', 'can_manage_users')->exists();

            if ($actor->id === $target->id && !$newRoleHasAdmin) {
                throw ValidationException::withMessages([
                    'role' => ['You cannot remove your own user-management access.'],
                ]);
            }

            if ($target->is_active && $target->hasCapability('can_manage_users') && !$newRoleHasAdmin) {
                $this->assertAnotherActiveAdminExists($target->id);
            }
        }

        return DB::transaction(function () use ($actor, $target, $data, $newRole): User {
            $before = [
                'username' => $target->username,
                'name' => $target->name,
                'email' => $target->email,
                'role' => $target->role?->name,
            ];

            $target->fill([
                'username' => array_key_exists('username', $data) ? trim((string) $data['username']) : $target->username,
                'name' => array_key_exists('name', $data) ? trim((string) $data['name']) : $target->name,
                'email' => array_key_exists('email', $data)
                    ? (trim((string) $data['email']) !== '' ? trim((string) $data['email']) : null)
                    : $target->email,
                'role_id' => $newRole->id,
            ]);
            $target->save();

            $after = [
                'username' => $target->username,
                'name' => $target->name,
                'email' => $target->email,
                'role' => $newRole->name,
            ];

            $this->audit->record($actor, 'USER_UPDATED', 'User', $target->public_id, $before, $after);

            return $target->load('role.capabilities');
        });
    }

    public function toggleActive(User $actor, User $target): User
    {
        if ($actor->id === $target->id) {
            throw ValidationException::withMessages([
                'user' => ['You cannot deactivate your own account.'],
            ]);
        }

        if ($target->is_active && $target->hasCapability('can_manage_users')) {
            $this->assertAnotherActiveAdminExists($target->id);
        }

        return DB::transaction(function () use ($actor, $target): User {
            $before = ['is_active' => (bool) $target->is_active];
            $target->is_active = !$target->is_active;
            $target->save();

            if (!$target->is_active) {
                DB::table('sessions')->where('user_id', $target->id)->delete();
            }

            $this->audit->record($actor, 'USER_TOGGLED_ACTIVE', 'User', $target->public_id, $before, [
                'is_active' => (bool) $target->is_active,
            ]);

            return $target->load('role.capabilities');
        });
    }

    public function resetPassword(User $actor, User $target): User
    {
        $tempPassword = Str::random(16) . '#9';

        return DB::transaction(function () use ($actor, $target, $tempPassword): User {
            $target->password = $tempPassword;
            $target->force_password_change = true;
            $target->failed_login_attempts = 0;
            $target->locked_until = null;
            $target->save();

            DB::table('sessions')->where('user_id', $target->id)->delete();

            $this->audit->record(
                $actor,
                'USER_PASSWORD_RESET',
                'User',
                $target->public_id,
                ['force_password_change' => false],
                ['force_password_change' => true]
            );

            return $target->load('role.capabilities');
        });
    }

    public function updateRoleCapabilities(User $actor, Role $role, array $capabilities): Role
    {
        $uniqueCaps = array_values(array_unique(array_map('strval', $capabilities)));

        foreach ($uniqueCaps as $cap) {
            if (!in_array($cap, self::ALL_CAPABILITIES, true)) {
                throw ValidationException::withMessages([
                    'capabilities' => ["Unknown capability '{$cap}'."],
                ]);
            }
        }

        $hadAdmin = $role->capabilities()->where('capability', 'can_manage_users')->exists();
        $keepsAdmin = in_array('can_manage_users', $uniqueCaps, true);

        if ($hadAdmin && !$keepsAdmin) {
            if ($actor->role_id === $role->id) {
                throw ValidationException::withMessages([
                    'capabilities' => ['You cannot remove can_manage_users from your own role.'],
                ]);
            }

            $otherAdmins = User::query()
                ->where('is_active', true)
                ->where('role_id', '!=', $role->id)
                ->whereHas('role.capabilities', fn ($q) => $q->where('capability', 'can_manage_users'))
                ->exists();

            if (!$otherAdmins) {
                throw ValidationException::withMessages([
                    'capabilities' => ['Cannot remove can_manage_users from the last active administrator role.'],
                ]);
            }
        }

        return DB::transaction(function () use ($actor, $role, $uniqueCaps): Role {
            $beforeCaps = $role->capabilities()->pluck('capability')->values()->all();

            RoleCapability::query()
                ->where('role_id', $role->id)
                ->whereNotIn('capability', $uniqueCaps ?: ['__none__'])
                ->delete();

            foreach ($uniqueCaps as $cap) {
                RoleCapability::query()->firstOrCreate([
                    'role_id' => $role->id,
                    'capability' => $cap,
                ]);
            }

            $this->audit->record(
                $actor,
                'ROLE_CAPABILITIES_UPDATED',
                'Role',
                $role->slug,
                ['capabilities' => $beforeCaps],
                ['capabilities' => $uniqueCaps]
            );

            return $role->load('capabilities');
        });
    }

    public function formatUser(User $u): array
    {
        return [
            'id' => $u->public_id,
            'username' => $u->username,
            'name' => $u->name,
            'email' => $u->email,
            'role' => $u->role?->name,
            'role_slug' => $u->role?->slug,
            'capabilities' => $u->capabilities(),
            'assigned_count' => (int) ($u->assigned_candidates_count ?? 0),
            'is_active' => (bool) $u->is_active,
            'force_password_change' => (bool) $u->force_password_change,
            'last_login_at' => $u->last_login_at?->toIso8601String(),
        ];
    }

    private function assertAnotherActiveAdminExists(int $excludeUserId): void
    {
        $exists = User::query()
            ->where('is_active', true)
            ->where('id', '!=', $excludeUserId)
            ->whereHas('role.capabilities', fn ($q) => $q->where('capability', 'can_manage_users'))
            ->exists();

        if (!$exists) {
            throw ValidationException::withMessages([
                'user' => ['Cannot deactivate or demote the last active administrator.'],
            ]);
        }
    }
}
