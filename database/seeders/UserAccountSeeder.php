<?php

namespace Database\Seeders;

use App\Models\UserAccount;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserAccountSeeder extends Seeder
{
    /**
     * Seed only the core Admin and OMDD portal accounts.
     */
    public function run(): void
    {
        $password = Hash::make('password');

        $accounts = [
            [
                'username' => 'admin',
                'email' => 'admin@tps.local',
                'role' => UserAccount::ROLE_ADMIN,
            ],
            [
                'username' => 'omdd',
                'email' => 'omdd@tps.local',
                'role' => UserAccount::ROLE_OMDD,
            ],
        ];

        foreach ($accounts as $account) {
            UserAccount::updateOrCreate(
                ['username' => $account['username']],
                [
                    'email' => $account['email'],
                    'password' => $password,
                    'role' => $account['role'],
                    'employee_id' => null,
                ]
            );
        }
    }
}
