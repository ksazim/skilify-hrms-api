<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

use Illuminate\Support\Facades\DB;

class SetupSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::table('setups')->updateOrInsert(
            ['id' => 1], // ensure single row
            [
                'organization_name' => 'My Organization Ltd.',
                'organization_logo' => null, // you can put path later
                'favicon'           => null,
                'email'             => 'info@example.com',
                'phone'             => '01234567890',
                'address'           => '123 Main Street',
                'city'              => 'Dhaka',
                'state'             => 'Dhaka',
                'zip_code'          => '1200',
                'country'           => 'Bangladesh',
                'created_at'        => now(),
                'updated_at'        => now(),
            ]
        );
    }
}
