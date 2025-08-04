<?php

use Mgx\Slimdb\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        echo "Kullanıcılar ekleniyor...\n";
        
        // Kullanıcı verilerini hazırla
        $users = [
            [
                'username' => 'microman',
                'email' => 'microman@example.com',
                'first_name' => 'Micro',
                'last_name' => 'Man',
                'role' => 'admin',
                'password' => password_hash('123456', PASSWORD_DEFAULT),
                'is_active' => 1,
                'is_admin' => 1,
                'is_verified' => 1,
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s')
            ],
            [
                'username' => 'admin',
                'email' => 'admin@example.com',
                'first_name' => 'Admin',
                'last_name' => 'User',
                'password' => password_hash('admin123', PASSWORD_DEFAULT),
                'is_active' => 1,
                'is_admin' => 1,
                'role' => 'admin',
                'is_verified' => 1,
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s')
            ],
            [
                'username' => 'testuser',
                'email' => 'test@example.com',
                'first_name' => 'Test',
                'role' => 'user',
                'last_name' => 'User',
                'password' => password_hash('test123', PASSWORD_DEFAULT),
                'is_active' => 1,
                'is_admin' => 0,
                'is_verified' => 1,
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s')
            ],
             [
                'username' => 'customer',
                'email' => 'customer@example.com',
                'first_name' => 'Customer',
                'role' => 'customer',
                'last_name' => 'User',
                'password' => password_hash('customer123', PASSWORD_DEFAULT),
                'is_active' => 1,
                'is_admin' => 0,
                'is_verified' => 1,
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s')
            ]
        ];

        // Mevcut kullanıcıları kontrol et ve ekle
        foreach ($users as $userData) {
            // Email kontrolü
            $existingUser = $this->queryBuilder->table('users')
                ->where('email', '=', $userData['email'])
                ->first();
                
            if (!$existingUser) {
                $this->queryBuilder->table('users')->insert($userData);
                echo "✓ Kullanıcı eklendi: {$userData['username']} ({$userData['email']})\n";
            } else {
                echo "○ Kullanıcı zaten mevcut: {$userData['username']} ({$userData['email']})\n";
            }
        }
        
        echo "Kullanıcı seed'i tamamlandı!\n";
    }
}
