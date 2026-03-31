<?php

declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Model;

class Pegawai_model extends Model
{
    protected $table      = 'pegawai';
    protected $primaryKey = 'id_peg';
    protected $returnType = 'object';
    protected $allowedFields = ['nip', 'nama', 'jabatan', 'golru', 'unor_id'];

    // === PAGINATION ===
    public function get_all_paginated($search = null, $limit = 25, $offset = 0)
    {
        $builder = $this->builder();
        if (!empty($search)) {
            $builder->groupStart()
                ->like('nama', $search, 'both')
                ->orLike('nip', $search, 'both')
                ->orLike('jabatan', $search, 'both')
            ->groupEnd();
        }
        return $builder->orderBy('nama', 'ASC')
                       ->get($limit, $offset)
                       ->getResult();
    }

    public function get_by_unor_ids_paginated($unor_ids, $search = null, $limit = 25, $offset = 0)
    {
        if (empty($unor_ids)) {
            return [];
        }
        $builder = $this->builder();
        $builder->whereIn('unor_id', $unor_ids);
        if (!empty($search)) {
            $builder->groupStart()
                ->like('nama', $search, 'both')
                ->orLike('nip', $search, 'both')
                ->orLike('jabatan', $search, 'both')
            ->groupEnd();
        }
        return $builder->orderBy('nama', 'ASC')
                       ->get($limit, $offset)
                       ->getResult();
    }

    // === COUNT ===
    public function count_by_unor_induk($unor_induk_id)
    {
        // ambil semua child unor
        $unor_ids = $this->get_all_child_unor_ids($unor_induk_id);

        if (empty($unor_ids)) {
            return 0;
        }

        return $this->builder()->whereIn('unor_id', $unor_ids)->countAllResults();
    }

    public function count_by_unor_ids($unor_ids, $search = null)
    {
        if (empty($unor_ids)) {
            return 0;
        }
        $builder = $this->builder();
        $builder->whereIn('unor_id', $unor_ids);
        if (!empty($search)) {
            $builder->groupStart()
                ->like('nama', $search, 'both')
                ->orLike('nip', $search, 'both')
                ->orLike('jabatan', $search, 'both')
            ->groupEnd();
        }
        return $builder->countAllResults();
    }

    // === UPDATE (Already handled by Model::update but keeping for compatibility) ===
    public function update_pegawai($id_peg, $data)
    {
        return $this->update($id_peg, $data);
    }

    // === FUNGSI LAINNYA ===
    public function get_all($search = null)
    {
        $builder = $this->builder();
        if (!empty($search)) {
            $builder->groupStart()
                ->like('nama', $search, 'both')
                ->orLike('nip', $search, 'both')
                ->orLike('jabatan', $search, 'both')
            ->groupEnd();
        }
        return $builder->orderBy('nama', 'ASC')->get()->getResult();
    }

    public function get_by_unor_ids($unor_ids)
    {
        if (empty($unor_ids)) {
            return [];
        }
        return $this->builder()->whereIn('unor_id', $unor_ids)->orderBy('nama', 'ASC')->get()->getResult();
    }

    public function count_all_pegawai($search = null)
    {
        $builder = $this->builder();
        if (!empty($search)) {
            $builder->groupStart()
                ->like('nama', $search, 'both')
                ->orLike('nip', $search, 'both')
                ->orLike('jabatan', $search, 'both')
            ->groupEnd();
        }
        return $builder->countAllResults();
    }

    public function get_all_child_unor_ids($parent_id)
    {
        if (empty($parent_id)) {
            return [];
        }
        $ids = [$parent_id];
        $db = \Config\Database::connect();
        $builder = $db->table('unor');
        $children = $builder->select('unor_id')
                             ->where('unor_atasan_id', $parent_id)
                             ->get()
                             ->getResult();
        foreach ($children as $child) {
            $child_ids = $this->get_all_child_unor_ids($child->unor_id);
            $ids = array_merge($ids, $child_ids);
        }
        return array_unique($ids);
    }

    public function get_unor_id_by_name($nama_unor)
    {
        if (empty($nama_unor)) {
            return null;
        }
        $db = \Config\Database::connect();
        $row = $db->table('unor')
                  ->select('unor_id')
                  ->where('nama', $nama_unor)
                  ->get()
                  ->getRow();
        return $row ? $row->unor_id : null;
    }

    public function get_unor_list()
    {
        $db = \Config\Database::connect();
        return $db->table('unor')
                  ->select('unor_id, nama')
                  ->where('nama IS NOT NULL')
                  ->distinct()
                  ->orderBy('nama', 'ASC')
                  ->get()
                  ->getResult();
    }

    public function get_by_id_peg($id_peg)
    {
        if (empty($id_peg)) {
            return null;
        }
        return $this->where('id_peg', $id_peg)->first();
    }

    public function get_by_nip($nip)
    {
        if (empty($nip)) {
            return null;
        }
        return $this->where('nip', $nip)->first();
    }
}

