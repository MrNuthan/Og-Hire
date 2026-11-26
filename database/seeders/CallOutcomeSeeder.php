<?php

namespace Database\Seeders;

use App\Models\CallOutcome;
use Illuminate\Database\Seeder;

class CallOutcomeSeeder extends Seeder
{
    public function run(): void
    {
        $outcomes = [
            ['code' => 'CONNECTED',      'label' => 'Connected — interested',   'is_connected' => true,  'requires_followup_date' => false, 'stage_action' => 'advance'],
            ['code' => 'CALLBACK',       'label' => 'Callback requested',       'is_connected' => true,  'requires_followup_date' => true,  'stage_action' => 'callback'],
            ['code' => 'NO_ANSWER',      'label' => 'No answer',                'is_connected' => false, 'requires_followup_date' => true,  'stage_action' => 'hold'],
            ['code' => 'BUSY',           'label' => 'Busy',                     'is_connected' => false, 'requires_followup_date' => true,  'stage_action' => 'hold'],
            ['code' => 'SWITCHED_OFF',   'label' => 'Switched off',             'is_connected' => false, 'requires_followup_date' => true,  'stage_action' => 'hold'],
            ['code' => 'INVALID_NUMBER', 'label' => 'Invalid / wrong number',   'is_connected' => false, 'requires_followup_date' => false, 'stage_action' => 'unreachable'],
            ['code' => 'NOT_INTERESTED', 'label' => 'Not interested',           'is_connected' => true,  'requires_followup_date' => false, 'stage_action' => 'reject'],
            ['code' => 'CTC_MISMATCH',   'label' => 'CTC expectation mismatch', 'is_connected' => true,  'requires_followup_date' => false, 'stage_action' => 'reject'],
        ];

        foreach ($outcomes as $item) {
            CallOutcome::query()->updateOrCreate(
                ['code' => $item['code']],
                array_merge($item, ['is_active' => true])
            );
        }
    }
}
