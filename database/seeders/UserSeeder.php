<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Seed the application's demo user.
     */
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'juandelacruz@gmail.com'],
            [
                'first_name' => 'Juan',
                'middle_name' => 'A',
                'last_name' => 'Dela Cruz',
                'age' => 25,
                'sex' => 'male',
                'occupation' => 'Software Engineer',
                'email' => 'juandelacruz@gmail.com',
                'password' => Hash::make('Juan@123'),
            ],
        );
    }
}
