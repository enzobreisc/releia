<?php

namespace Database\Seeders;

use App\Services\SampleLibrary;
use Illuminate\Database\Seeder;

class DemoSeeder extends Seeder
{
    public function run(SampleLibrary $sample): void
    {
        $sample->load();
    }
}
