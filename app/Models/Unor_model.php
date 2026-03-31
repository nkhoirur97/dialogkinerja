<?php

declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Model;

class Unor_model extends Model
{
    protected $table = 'unor';
    protected $primaryKey = 'unor_id';
    protected $returnType = 'object';
    protected $allowedFields = ['nama', 'unor_atasan_id', 'unor_atasan_nama', 'unor_induk_id', 'unor_induk_nama', 'unor_mandiri'];

    // ✅ Ambil semua data UNOR
    public function get_all_unor($search = null, $unor_induk_id = null, $unor_mandiri = null)
    {
        $builder = $this->builder();
        if ($search) {
            $builder->groupStart()
                ->like('nama', $search)
                ->orLike('unor_induk_nama', $search)
                ->orLike('unor_atasan_nama', $search)
            ->groupEnd();
        }

        if ($unor_induk_id) {
            $builder->where('unor_induk_id', $unor_induk_id);
        }

        if ($unor_mandiri !== null) {
            $builder->where('unor_mandiri', $unor_mandiri);
        }

        return $builder->orderBy('nama', 'ASC')->get()->getResult();
    }

    // ✅ Perbaiki: gunakan distinct()
    public function get_unor_induk_list()
    {
        return $this->builder()
                    ->select('unor_induk_id, unor_induk_nama')
                    ->distinct()
                    ->where('unor_induk_id IS NOT NULL')
                    ->orderBy('unor_induk_nama', 'ASC')
                    ->get()
                    ->getResult();
    }
}

