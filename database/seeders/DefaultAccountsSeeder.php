<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Hub;
use Illuminate\Database\Seeder;

class DefaultAccountsSeeder extends Seeder
{
    public function run(): void
    {
        $defaultHubId = Hub::query()->orderBy('id')->value('id');

        foreach ([
            ['name' => 'SaigonBite Admin', 'username' => 'admin', 'email' => 'admin@saigonbite.local', 'role' => 'admin'],
            ['name' => 'SaigonBite Customer', 'username' => 'customer', 'email' => 'customer@saigonbite.local', 'role' => 'customer'],
            ['name' => 'SaigonBite Manager', 'username' => 'manager', 'email' => 'manager@saigonbite.local', 'role' => 'manager'],
            ['name' => 'SaigonBite Kitchen', 'username' => 'kitchen', 'email' => 'kitchen@saigonbite.local', 'role' => 'kitchen'],
            ['name' => 'SaigonBite Delivery', 'username' => 'delivery', 'email' => 'delivery@saigonbite.local', 'role' => 'delivery'],
        ] as $account) {
            if ($account['role'] === 'kitchen') {
                $account['hub_id'] = $defaultHubId;
            }

            User::updateOrCreate(
                ['username' => $account['username']],
                [...$account, 'password' => '123456']
            );
        }
    }
}
