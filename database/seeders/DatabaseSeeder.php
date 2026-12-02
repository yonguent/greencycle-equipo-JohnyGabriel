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

        // Cuenta demo para evaluar la aplicación.
        // updateOrCreate evita duplicados si el seeder se ejecuta más de una vez.
        User::updateOrCreate(
            ['email' => 'demo@greencycle.test'],
            [
                'name' => 'Cuenta Demo',
                'password' => 'Demo12345!',
            ]
        );

    }
}
