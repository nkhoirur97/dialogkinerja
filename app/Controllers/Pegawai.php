<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Controllers\BaseController;

class Pegawai extends BaseController
{
    public function initController(\CodeIgniter\HTTP\RequestInterface $request, \CodeIgniter\HTTP\ResponseInterface $response, \Psr\Log\LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);

        if (!in_array(session()->get('role'), ['superadmin', 'admin_opd'])) {
            throw new \CodeIgniter\Router\Exceptions\RedirectException('/');
        }
    }

    public function index()
    {
        $pegawaiModel = model('Pegawai_model');
        
        $search = $this->request->getGet('search');
        $unor_filter_name = $this->request->getGet('unor_id');
        $per_page = $this->request->getGet('per_page') ?: 25;
        
        $allowed_per_page = [25, 50, 100, 500];
        if (!in_array($per_page, $allowed_per_page)) {
            $per_page = 25;
        }

        $data['unor_list'] = $pegawaiModel->get_unor_list();
        $data['per_page'] = $per_page;
        $data['allowed_per_page'] = $allowed_per_page;

        $role = session()->get('role');
        $query = $pegawaiModel;

        if ($role === 'superadmin') {
            if (!empty($unor_filter_name)) {
                $unor_id = $pegawaiModel->get_unor_id_by_name($unor_filter_name);
                if ($unor_id) {
                    $unor_ids = $pegawaiModel->get_all_child_unor_ids($unor_id);
                    $query = $query->whereIn('unor_id', $unor_ids);
                } else {
                    $query = $query->where('1', '0'); // Force empty
                }
            }
        } elseif ($role === 'admin_opd') {
            $unor_id = session()->get('unor_id');
            if (empty($unor_id)) {
                session()->setFlashdata('error', 'Data OPD tidak ditemukan.');
                return redirect()->to('auth/logout');
            }
            $unor_ids = $pegawaiModel->get_all_child_unor_ids($unor_id);
            $query = $query->whereIn('unor_id', $unor_ids);
        }

        if (!empty($search)) {
            $query = $query->groupStart()
                           ->like('nama', $search)
                           ->orLike('nip', $search)
                           ->orLike('jabatan', $search)
                           ->groupEnd();
        }

        $data['pegawai'] = $query->orderBy('nama', 'ASC')->paginate($per_page, 'default');
        $data['pager'] = $pegawaiModel->pager;
        $data['total_data'] = $data['pager']->getTotal('default');
        $data['total_all'] = $pegawaiModel->countAllResults();

        return view('templates/header')
             . view('templates/sidebar')
             . view('pegawai/index', $data)
             . view('templates/footer');
    }

    public function edit($id_peg)
    {
        $pegawaiModel = model('Pegawai_model');
        $pegawai = $pegawaiModel->get_by_id_peg($id_peg);
        
        if (!$pegawai) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        if (session()->get('role') === 'admin_opd') {
            $unor_id = session()->get('unor_id');
            $unor_ids = $pegawaiModel->get_all_child_unor_ids($unor_id);
            if (!in_array($pegawai->unor_id, $unor_ids)) {
                throw new \CodeIgniter\Router\Exceptions\RedirectException('pegawai');
            }
        }

        if ($this->request->getMethod() === 'post') {
            $rules = [
                'nama'    => 'required',
                'nip'     => "required|is_unique[pegawai.nip,id_peg,{$id_peg}]",
                'jabatan' => 'required'
            ];

            if (!$this->validate($rules)) {
                return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
            }

            $updateData = [
                'nama'    => $this->request->getPost('nama'),
                'nip'     => $this->request->getPost('nip'),
                'jabatan' => $this->request->getPost('jabatan'),
                'golru'   => $this->request->getPost('golru'),
                'unor_id' => $this->request->getPost('unor_id')
            ];

            $pegawaiModel->update($id_peg, $updateData);
            session()->setFlashdata('success', 'Profil pegawai berhasil diupdate.');
            return redirect()->to('pegawai');
        }

        $data['pegawai'] = $pegawai;
        $data['unor_list'] = $pegawaiModel->get_unor_list();

        return view('templates/header')
             . view('templates/sidebar')
             . view('pegawai/edit', $data)
             . view('templates/footer');
    }
}

