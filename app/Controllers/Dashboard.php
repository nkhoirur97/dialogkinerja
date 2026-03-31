<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Controllers\BaseController;

class Dashboard extends BaseController
{
    public function __construct()
    {
        if (!session()->get('logged_in')) {
            throw new \CodeIgniter\Router\Exceptions\RedirectException('/');
        }
    }

    public function index()
    {
        $role = session()->get('role');
        $dashboardModel = model('Dashboard_model');

        if ($role === 'superadmin') {
            $data['stats'] = $dashboardModel->get_superadmin_stats();
            return view('templates/header')
                 . view('templates/sidebar')
                 . view('dashboard/superadmin', $data)
                 . view('templates/footer');

        } elseif ($role === 'admin_opd') {
            $unor_id = session()->get('unor_id');
            if (empty($unor_id)) {
                session()->setFlashdata('error', 'Data OPD tidak ditemukan.');
                return redirect()->to('auth/logout');
            }
            $data['stats'] = $dashboardModel->get_admin_opd_stats($unor_id);
            return view('templates/header')
                 . view('templates/sidebar')
                 . view('dashboard/admin_opd', $data)
                 . view('templates/footer');

        } else { // role == 'user'
            $pegawai_id = session()->get('pegawai_id');
            if (empty($pegawai_id)) {
                session()->setFlashdata('error', 'Sesi tidak valid.');
                return redirect()->to('auth/logout');
            }

            // === PERSIAPKAN DATA UNTUK VIEW ===
            $db = \Config\Database::connect();
            $data['profil'] = $db->table('pegawai')->where('id_peg', $pegawai_id)->get()->getRow();
            $data['is_pimpinan'] = $dashboardModel->is_pimpinan($pegawai_id);
            $data['level'] = $data['is_pimpinan'] ? $dashboardModel->get_pimpinan_level($pegawai_id) : null;
            $data['daftar_bawahan'] = $data['is_pimpinan'] ? $dashboardModel->get_daftar_bawahan($pegawai_id) : [];
            $data['bawahan_list'] = $data['is_pimpinan'] ? $dashboardModel->get_bawahan_for_select($pegawai_id) : [];
            $data['role'] = 'user';
            $data['request'] = $this->request;

            return view('templates/header')
                 . view('templates/sidebar')
                 . view('dashboard/user_asn', $data)
                 . view('templates/footer');
        }
    }

    public function klaim_pimpinan()
    {
        $pegawai_id = session()->get('pegawai_id');
        $level = $this->request->getPost('level');
        $dashboardModel = model('Dashboard_model');

        if (in_array($level, ['top_leader', 'middle_leader', 'low_leader'])) {
            if ($dashboardModel->claim_as_pimpinan_with_level($pegawai_id, $level)) {
                session()->setFlashdata('success', 'Berhasil klaim sebagai ' . ucfirst(str_replace('_', ' ', $level)));
            } else {
                session()->setFlashdata('error', 'Gagal menyimpan level kepemimpinan.');
            }
        } else {
            session()->setFlashdata('error', 'Level kepemimpinan tidak valid.');
        }
        return redirect()->to('dashboard');
    }

    public function batalkan_klaim()
    {
        $pegawai_id = session()->get('pegawai_id');
        $dashboardModel = model('Dashboard_model');
        $dashboardModel->unclaim_pimpinan($pegawai_id);
        session()->setFlashdata('success', 'Klaim sebagai pimpinan dibatalkan.');
        return redirect()->to('dashboard');
    }

    public function user_asn_actions()
    {
        $pegawai_id = session()->get('pegawai_id');
        $action = $this->request->getPost('action');
        $dashboardModel = model('Dashboard_model');

        if ($action === 'tambah_bawahan') {
            $nip = $this->request->getPost('nip_bawahan');
            if ($nip && $dashboardModel->tambah_bawahan($pegawai_id, $nip)) {
                session()->setFlashdata('success', 'Bawahan berhasil ditambahkan.');
            } else {
                session()->setFlashdata('error', 'NIP tidak valid atau sudah ada.');
            }
        } elseif ($action === 'hapus_bawahan') {
            $bawahan_id = $this->request->getPost('bawahan_id');
            if ($bawahan_id) {
                $dashboardModel->hapus_bawahan($pegawai_id, $bawahan_id);
                session()->setFlashdata('success', 'Bawahan berhasil dihapus.');
            }
        }
        return redirect()->to('dashboard');
    }
}

