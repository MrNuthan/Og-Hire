<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\RoleCapability;
use Illuminate\Database\Seeder;

class RoleAndCapabilitySeeder extends Seeder
{
    public function run(): void
    {
        $matrix = [
            'Admin / MD' => [
                'slug' => 'admin-md',
                'capabilities' => [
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
                ],
            ],
            'HR Manager' => [
                'slug' => 'hr-manager',
                'capabilities' => [
                    'can_view_all_candidates',
                    'can_import_candidates',
                    'can_assign_candidates',
                    'can_log_calls',
                    'can_schedule_interviews',
                    'can_propose_offer',
                    'can_view_reports',
                    'can_upload_resume',
                ],
            ],
            'Recruiter / Caller' => [
                'slug' => 'recruiter-caller',
                'capabilities' => [
                    'can_log_calls',
                    'can_upload_resume',
                ],
            ],
            'Interviewer (Panel)' => [
                'slug' => 'interviewer-panel',
                'capabilities' => [
                    'can_submit_feedback',
                ],
            ],
            'CEO' => [
                'slug' => 'ceo',
                'capabilities' => [
                    'can_view_all_candidates',
                    'can_submit_feedback',
                    'can_view_reports',
                ],
            ],
        ];

        foreach ($matrix as $name => $config) {
            $role = Role::query()->updateOrCreate(
                ['slug' => $config['slug']],
                ['name' => $name, 'is_system' => true]
            );

            foreach ($config['capabilities'] as $cap) {
                RoleCapability::query()->firstOrCreate([
                    'role_id' => $role->id,
                    'capability' => $cap,
                ]);
            }
        }
    }
}
