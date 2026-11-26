<?php

namespace Database\Seeders;

use App\Models\Designation;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DesignationSeeder extends Seeder
{
    public function run(): void
    {
        $designations = [
            ['name' => 'AdministrationHead',         'requires_ceo_final' => true],
            ['name' => 'BDERealEstateSales',         'requires_ceo_final' => false],
            ['name' => 'BusinessHead',               'requires_ceo_final' => true],
            ['name' => 'CRMSpecialist',              'requires_ceo_final' => false],
            ['name' => 'CreativeHead',               'requires_ceo_final' => true],
            ['name' => 'DigitalMarketingSpecialist', 'requires_ceo_final' => false],
            ['name' => 'GroupCFO',                   'requires_ceo_final' => true],
            ['name' => 'GroupHRHead',                'requires_ceo_final' => true],
            ['name' => 'HeadOfLegalA',               'requires_ceo_final' => true],
            ['name' => 'HeadOfLegalB',               'requires_ceo_final' => true],
            ['name' => 'ITHead',                     'requires_ceo_final' => true],
            ['name' => 'OperationsHead',             'requires_ceo_final' => true],
            ['name' => 'ProjectHead',                'requires_ceo_final' => true],
            ['name' => 'SalesHead',                  'requires_ceo_final' => true],
            ['name' => 'TeleCaller',                 'requires_ceo_final' => false],
            ['name' => 'UIUXDesigner',               'requires_ceo_final' => false],
        ];

        foreach ($designations as $item) {
            Designation::query()->updateOrCreate(
                ['name' => $item['name']],
                [
                    'slug' => Str::slug(preg_replace('/([a-z])([A-Z])/', '$1-$2', $item['name'])),
                    'requires_ceo_final' => $item['requires_ceo_final'],
                    'is_active' => true,
                ]
            );
        }
    }
}
