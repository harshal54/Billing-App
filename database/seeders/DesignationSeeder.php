<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;


class DesignationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::table(config('tables.designations'))->insert([
            [
                'id' => 1,
                'designation_name' => 'Obstetrician Gynaecologist',
                'designation_status' => 1,
            ],
            [
                'id' => 2,
                'designation_name' => 'Obstetrician',
                'designation_status' => 1,
            ],
            [
                'id' => 3,
                'designation_name' => 'Gynecologist',
                'designation_status' => 1,
            ],
            [
                'id' => 4,
                'designation_name' => 'Gynaecological Oncologist',
                'designation_status' => 1,
            ],
        ]);
    }
}
