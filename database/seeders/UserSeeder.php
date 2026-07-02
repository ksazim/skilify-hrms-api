<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Ensure roles exist
        $adminRole = Role::firstOrCreate(['name' => 'admin']);
        $userRole  = Role::firstOrCreate(['name' => 'user']);

        // Create Admin User
        $admin = User::updateOrCreate(
            ['email' => 'admin@example.com'],
            [
                'name'     => 'Super Admin',
                'phone'     => '01781410322',
                'password' => Hash::make('12345678'),
            ]
        );

        $admin->assignRole($adminRole);

        // Optional: create normal user
        $user = User::updateOrCreate(
            ['email' => 'user@example.com'],
            [
                'name'     => 'Test User',
                'phone'     => '01781410322',
                'password' => Hash::make('12345678'),
            ]
        );

        $user->assignRole($userRole);
    }
}
