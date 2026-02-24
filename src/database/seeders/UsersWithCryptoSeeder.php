<?php

namespace Database\Seeders;

use App\Models\CryptoWallet;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UsersWithCryptoSeeder extends Seeder
{
    public function run(): void
    {
        $user1 = User::create([
            'name' => 'User1',
            'email' => 'User1@example.com',
            'password' => Hash::make('User1@example.com'),
        ]);

        CryptoWallet::create([
            'user_id' => $user1->id,
            'asset' => 'BTC',
            'available_balance' => '0.05', 
            'locked_balance' => '0',
        ]);

        // Пользователь 2
        $user2 = User::create([
            'name' => 'User2',
            'email' => 'User2@example.com',
            'password' => Hash::make('User2@example.com'),
        ]);

        CryptoWallet::create([
            'user_id' => $user2->id,
            'asset' => 'BTC',
            'available_balance' => '0.05', 
            'locked_balance' => '0',
        ]);
    }
}