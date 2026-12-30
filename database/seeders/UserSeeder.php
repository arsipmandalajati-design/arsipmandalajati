<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $users = [
            [
                'id' => 5,
                'unit_kerja_id' => 1,
                'role_id' => 1,
                'name' => 'Admin IT',
                'email' => 'adminarsip@mandja.com',
                'email_verified_at' => null,
                'password' => Hash::make('Mandjaunik123'),
                'remember_token' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 6,
                'unit_kerja_id' => 2,
                'role_id' => 2,
                'name' => 'Evy',
                'email' => 'camat.evy@mandja.com',
                'email_verified_at' => null,
                'password' => Hash::make('Mandjaunik123'),
                'remember_token' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 7,
                'unit_kerja_id' => 3,
                'role_id' => 3,
                'name' => 'Adang',
                'email' => 'umpeg.adang@mandja.com',
                'email_verified_at' => null,
                'password' => Hash::make('Mandjaunik123'),
                'remember_token' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 8,
                'unit_kerja_id' => 4,
                'role_id' => 4,
                'name' => 'Lina',
                'email' => 'kesos.lina@mandja.com',
                'email_verified_at' => null,
                'password' => Hash::make('Mandjaunik123'),
                'remember_token' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ];

        DB::table('users')->insert($users);
    }
}
