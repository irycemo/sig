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
        $this->call(InegiMichoacanSeeder::class);

        User::query()->firstOrCreate(
            ['email' => 'admin@sig.local'],
            [
                'name' => 'Administrador SIG',
                'password' => 'password',
                'es_admin' => true,
                'email_verified_at' => now(),
            ],
        );
    }
}
