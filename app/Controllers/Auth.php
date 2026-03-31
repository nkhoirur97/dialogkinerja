<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Controllers\BaseController;

class Auth extends BaseController
{
    public function index()
    {
        if (session()->get('logged_in')) {
            return redirect()->to('dashboard');
        }
        return view('auth/login');
    }

    public function login()
    {
        $username = $this->request->getPost('username');
        $password = $this->request->getPost('password');

        $authModel = model('Auth_model');

        // Saat login admin OPD
        $admin = $authModel->login_admin($username, $password);
        if ($admin) {
            session()->set([
                'logged_in'    => true,
                'user_id'      => $admin->id,
                'nama_pegawai' => $admin->nama_lengkap,
                'role'         => $admin->role ?? 'admin',
                'unor_id'      => $admin->unor_id
            ]);
            return redirect()->to('dashboard');
        }

        // Saat login user ASN
        $user = $authModel->login_user($username, $password);
        if ($user) {
            // ✅ Pastikan kolom wajib ada
            if (empty($user->id_peg) || empty($user->unor_id)) {
                session()->setFlashdata('error', 'Data pegawai tidak lengkap.');
                return redirect()->to('auth');
            }

            session()->set([
                'logged_in'    => true,
                'role'         => 'user',
                'pegawai_id'   => $user->id_peg,      // ← WAJIB
                'nama_pegawai' => $user->nama,        // ← pastikan kolom 'nama' ada
                'unor_id'      => $user->unor_id      // ← WAJIB
            ]);
            return redirect()->to('dashboard');
        }

        session()->setFlashdata('error', 'NIP atau password salah.');
        return redirect()->to('/');
    }

    public function logout()
    {
        session()->destroy();
        return redirect()->to('/');
    }
}

