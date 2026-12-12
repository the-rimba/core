<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        User::factory()->create([
            'name' => 'Test User',
            'password' => 'temp1234',
            'email' => 'test@example.com',
        ]);
        // $this->call(\Rimba\Operation\Database\Seeders\OperationsStarterSeeder::class);
        // $this->call(\Rimba\Operation\Database\Seeders\OperationsPermissionSeeder::class);
        // $this->call(\Rimba\Operation\Database\Seeders\OperationsJobRoleSeeder::class);
        $this->call(RimbaOperationsJsonSeeder::class);
        $this->call(PanelRoleSeeder::class);

        }
}
