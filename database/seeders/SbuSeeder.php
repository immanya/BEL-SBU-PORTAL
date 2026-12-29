<?php

namespace Database\Seeders;

use App\Models\Sbu;
use Illuminate\Database\Seeder;

class SbuSeeder extends Seeder
{
    public function run(): void
    {
        $defaults = [
            ['code' => 'RADAR', 'name' => 'Radar', 'description' => 'Radar systems engineering, integration, and lifecycle tracking.', 'is_name_editable' => false],
            ['code' => 'ANTENNA', 'name' => 'Antenna', 'description' => 'Antenna arrays, RF sub-assemblies, and validation milestones.', 'is_name_editable' => false],
            ['code' => 'TRAIN_METRO', 'name' => 'Train & Metro', 'description' => 'Signalling, onboard electronics, and transit project delivery.', 'is_name_editable' => false],
            ['code' => 'SBU_3', 'name' => 'SBU-3', 'description' => 'Configurable Strategic Business Unit (editable by Super Admin).', 'is_name_editable' => true],
            ['code' => 'SBU_4', 'name' => 'SBU-4', 'description' => 'Configurable Strategic Business Unit (editable by Super Admin).', 'is_name_editable' => true],
            ['code' => 'SBU_5', 'name' => 'SBU-5', 'description' => 'Configurable Strategic Business Unit (editable by Super Admin).', 'is_name_editable' => true],
        ];

        foreach ($defaults as $sbu) {
            Sbu::updateOrCreate(['code' => $sbu['code']], $sbu);
        }
    }
}
