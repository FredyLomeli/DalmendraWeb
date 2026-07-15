<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class ClienteUserSeeder extends Seeder
{
    /**
     * Crea el único usuario que tendrá acceso al panel web.
     *
     * ⚠️ Cambia el email y password antes de correr esto,
     * o edítalo directamente después desde phpMyAdmin.
     */
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@dalmendra.com'],
            [
                'name' => 'Administrador Dalmendra',
                'password' => Hash::make('password'),
            ]
        );
    }
}
