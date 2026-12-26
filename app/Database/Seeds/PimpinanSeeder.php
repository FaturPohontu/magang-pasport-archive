<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class PimpinanSeeder extends Seeder
{
    public function run()
    {
        // Periksa apakah akun Pimpinan sudah tersedia
        $pimpinan = $this->db->table('users')
            ->where('role', 'pimpinan')
            ->countAllResults();

        if ($pimpinan > 0) {
            echo "Akun Pimpinan sudah tersedia.\n";
            return;
        }

        // Ambil password dari file .env
        $password = env('PIMPINAN_INITIAL_PASSWORD');

        if (! is_string($password) || strlen($password) < 12) {
            throw new \RuntimeException(
                'PIMPINAN_INITIAL_PASSWORD belum diatur atau kurang dari 12 karakter.'
            );
        }

        // Pastikan username belum digunakan
        $usernameSudahAda = $this->db->table('users')
            ->where('username', 'pimpinan')
            ->countAllResults();

        if ($usernameSudahAda > 0) {
            throw new \RuntimeException(
                'Username pimpinan sudah digunakan oleh akun lain.'
            );
        }

        // Buat akun Pimpinan
        $this->db->table('users')->insert([
            'username'      => 'pimpinan',
            'nama'          => 'Pimpinan',
            'password_hash' => password_hash(
                $password,
                PASSWORD_DEFAULT
            ),
            'role'          => 'pimpinan',
            'is_active'     => 1,
            'created_at'    => date('Y-m-d H:i:s'),
            'updated_at'    => date('Y-m-d H:i:s'),
        ]);

        echo "Akun Pimpinan berhasil dibuat.\n";
    }
}
