<?php

declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Model;

class Auth_model extends Model
{
    protected $table = 'admin_groups';
    protected $returnType = 'object';

    public function login_admin($username, $password)
    {
        $admin = $this->where('username', $username)->first();
        if ($admin) {
            if (password_verify($password, $admin->password)) {
                return $admin;
            }
        }
        return false;
    }

    public function login_user($nip, $password)
    {
        $db = \Config\Database::connect();
        
        // 1. Cek di tabel user untuk autentikasi
        $userAccount = $db->table('user')->where('nip', $nip)->get()->getRow();
        
        if (!$userAccount || !password_verify($password, $userAccount->password)) {
            return false;
        }

        // 2. Ambil data profil dari tabel pegawai
        $pegawaiModel = model('Pegawai_model');
        $pegawai = $pegawaiModel->get_by_nip($nip);

        return $pegawai;
    }
}

