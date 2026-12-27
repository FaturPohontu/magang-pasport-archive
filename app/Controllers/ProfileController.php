<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Models\UserModel;

class ProfileController extends BaseController
{
    protected $userModel;

    public function __construct()
    {
        $this->userModel = new UserModel();
    }

    // Menampilkan profil pengguna
    public function index()
    {
        $userId = session()->get('user_id');

        $user = $this->userModel->find($userId);

        if (! $user) {
            session()->destroy();

            return redirect()->to('/login')
                ->with('error', 'Data pengguna tidak ditemukan. Silakan login kembali.');
        }

        return view('profile/index', [
            'title' => 'Profil Pengguna - SIPASKANIM',
            'user'  => $user,
        ]);
    }

    // Mengubah nama dan username
    public function update()
    {
        $userId = session()->get('user_id');

        $nama = trim((string) $this->request->getPost('nama'));
        $username = trim((string) $this->request->getPost('username'));

        $rules = [
            'nama' => 'required|max_length[100]',
            'username' => 'required|max_length[100]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()
                ->withInput()
                ->with('errors', $this->validator->getErrors());
        }

        // Periksa apakah username sudah digunakan akun lain
        $usernameExists = $this->userModel
            ->where('username', $username)
            ->where('id !=', $userId)
            ->first();

        if ($usernameExists) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Username sudah digunakan oleh pengguna lain.');
        }

        $updated = $this->userModel->update($userId, [
            'nama'     => $nama,
            'username' => $username,
        ]);

        if (! $updated) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Profil gagal diperbarui.');
        }

        // Perbarui informasi session
        session()->set([
            'nama'     => $nama,
            'username' => $username,
        ]);

        return redirect()->to('/profile')
            ->with('success', 'Profil berhasil diperbarui.');
    }

    // Mengubah password
    public function changePassword()
    {
        $userId = session()->get('user_id');

        $user = $this->userModel->find($userId);

        if (! $user) {
            return redirect()->to('/login')
                ->with('error', 'Data pengguna tidak ditemukan.');
        }

        $passwordLama = (string) $this->request->getPost('password_lama');
        $passwordBaru = (string) $this->request->getPost('password_baru');
        $konfirmasi = (string) $this->request->getPost('konfirmasi_password');

        if ($passwordLama === '' || $passwordBaru === '' || $konfirmasi === '') {
            return redirect()->back()
                ->with('error', 'Semua kolom password wajib diisi.');
        }

        if (! password_verify($passwordLama, $user['password_hash'])) {
            return redirect()->back()
                ->with('error', 'Password lama yang Anda masukkan salah.');
        }

        if (strlen($passwordBaru) < 8) {
            return redirect()->back()
                ->with('error', 'Password baru minimal 8 karakter.');
        }

        if ($passwordBaru !== $konfirmasi) {
            return redirect()->back()
                ->with('error', 'Konfirmasi password baru tidak cocok.');
        }

        if (password_verify($passwordBaru, $user['password_hash'])) {
            return redirect()->back()
                ->with('error', 'Password baru harus berbeda dari password lama.');
        }

        $updated = $this->userModel->update($userId, [
            'password_hash' => password_hash($passwordBaru, PASSWORD_DEFAULT),
        ]);

        if (! $updated) {
            return redirect()->back()
                ->with('error', 'Password gagal diperbarui.');
        }

        return redirect()->to('/profile')
            ->with('success', 'Password berhasil diperbarui.');
    }
}
