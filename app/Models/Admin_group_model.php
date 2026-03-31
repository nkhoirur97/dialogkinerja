<?php

declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Model;

class Admin_group_model extends Model
{
    protected $table      = 'admin_groups';
    protected $primaryKey = 'id';
    protected $returnType = 'object';
    protected $allowedFields = ['username', 'password', 'nama_lengkap', 'role', 'unor_id'];

    public function get_all_admin()
    {
        return $this->orderBy('nama_lengkap', 'ASC')->get()->getResult();
    }

    public function get_by_id($id)
    {
        return $this->builder()
                    ->select('admin_groups.*, unor.nama as unor_nama')
                    ->join('unor', 'admin_groups.unor_id = unor.unor_id', 'left')
                    ->where('admin_groups.id', $id)
                    ->get()
                    ->getRow();
    }

    public function get_unor_list()
    {
        $db = \Config\Database::connect();
        return $db->table('unor')
                  ->select('unor_id, nama as unor_nama')
                  ->where('unor_id IS NOT NULL')
                  ->where('nama IS NOT NULL')
                  ->distinct()
                  ->orderBy('nama', 'ASC')
                  ->get()
                  ->getResult();
    }

    public function username_exists($username, $id = null)
    {
        $builder = $this->builder();
        $builder->where('username', $username);
        if ($id) {
            $builder->where('id !=', $id);
        }
        return $builder->countAllResults() > 0;
    }
}

