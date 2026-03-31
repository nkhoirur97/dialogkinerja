<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Controllers\BaseController;

class Admin_group extends BaseController
{
    public function initController(\CodeIgniter\HTTP\RequestInterface $request, \CodeIgniter\HTTP\ResponseInterface $response, \Psr\Log\LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);

        if (session()->get('role') !== 'superadmin') {
            throw new \CodeIgniter\Router\Exceptions\RedirectException('/');
        }
    }

    public function index()
    {
        $adminModel = model('Admin_group_model');
        $data['admins'] = $adminModel->get_all_admin();

        return view('templates/header')
             . view('templates/sidebar')
             . view('admin_group/index', $data)
             . view('templates/footer');
    }

    public function create()
    {
        $adminModel = model('Admin_group_model');
        $data['unor_list'] = $adminModel->get_unor_list();

        return view('templates/header')
             . view('templates/sidebar')
             . view('admin_group/create', $data)
             . view('templates/footer');
    }

    public function save()
    {
        $rules = [
            'username'     => 'required|is_unique[admin_groups.username]',
            'password'     => 'required|min_length[6]',
            'nama_lengkap' => 'required',
            'role'         => 'required',
            'unor_id'      => 'required'
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $adminModel = model('Admin_group_model');
        $data = [
            'username'     => $this->request->getPost('username'),
            'password'     => password_hash($this->request->getPost('password'), PASSWORD_DEFAULT),
            'nama_lengkap' => $this->request->getPost('nama_lengkap'),
            'role'         => $this->request->getPost('role'),
            'unor_id'      => $this->request->getPost('unor_id')
        ];

        $adminModel->insert($data);
        session()->setFlashdata('success', 'Admin berhasil ditambahkan.');
        return redirect()->to('admin_group');
    }

    public function edit($id)
    {
        $adminModel = model('Admin_group_model');
        $admin = $adminModel->get_by_id($id);

        if (!$admin || $admin->role === 'superadmin') {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        if ($this->request->getMethod() === 'post') {
            $rules = [
                'username'     => "required|is_unique[admin_groups.username,id,{$id}]",
                'password'     => 'permit_empty|min_length[6]',
                'nama_lengkap' => 'required',
                'unor_id'      => 'required'
            ];

            if (!$this->validate($rules)) {
                return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
            }

            $updateData = [
                'username'     => $this->request->getPost('username'),
                'nama_lengkap' => $this->request->getPost('nama_lengkap'),
                'unor_id'      => $this->request->getPost('unor_id')
            ];

            $password = $this->request->getPost('password');
            if (!empty($password)) {
                $updateData['password'] = password_hash($password, PASSWORD_DEFAULT);
            }

            $adminModel->update($id, $updateData);
            session()->setFlashdata('success', 'Admin OPD berhasil diupdate.');
            return redirect()->to('admin_group');
        }

        $data['admin'] = $admin;
        $data['unor_list'] = $adminModel->get_unor_list();

        return view('templates/header')
             . view('templates/sidebar')
             . view('admin_group/edit', $data)
             . view('templates/footer');
    }

    public function delete($id)
    {
        $adminModel = model('Admin_group_model');
        $admin = $adminModel->get_by_id($id);

        if ($admin && $admin->role === 'superadmin') {
            session()->setFlashdata('error', 'Tidak bisa menghapus Superadmin.');
            return redirect()->to('admin_group');
        }

        if ($adminModel->delete($id)) {
            session()->setFlashdata('success', 'Admin OPD berhasil dihapus.');
        } else {
            session()->setFlashdata('error', 'Gagal menghapus admin.');
        }
        return redirect()->to('admin_group');
    }

    public function unor_autocomplete()
    {
        $term = $this->request->getGet('term');
        if (!$term) {
            return $this->response->setJSON([]);
        }

        $db = \Config\Database::connect();
        $results = $db->table('unor')
                      ->select('unor_id as id, nama as value')
                      ->like('nama', $term, 'both')
                      ->orderBy('nama', 'ASC')
                      ->limit(10)
                      ->get()
                      ->getResult();

        $data = [];
        foreach ($results as $row) {
            $data[] = [
                'id'    => $row->id,
                'value' => $row->value,
                'label' => $row->value
            ];
        }

        return $this->response->setJSON($data);
    }
}

