<?php

namespace Database\Seeders;

use App\Models\Item;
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

        // Crear items
        Item::firstOrCreate(
            ['name' => 'Fertilizante'],
            [
                'price' => 10,
                'effect' => 'progress_boost',
                'duration' => 60,
            ]
        );

        Item::firstOrCreate(
            ['name' => 'Agua Pura'],
            [
                'price' => 5,
                'effect' => 'heal_30',
                'duration' => 0,
            ]
        );

    }
}
