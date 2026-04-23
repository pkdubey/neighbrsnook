<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Admin;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder {
    public function run() {
        Admin::create([
            'username' => 'admin',
            'email' => 'admin@neighbrsnook.com',
            'password' => Hash::make('password@123#'),
        ]);
    }
}
