<?php

declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Model;

class User_model extends Model
{
    protected $table = 'users';
    protected $returnType = 'object';

    public function get_total_users()
    {
        return $this->builder()->countAllResults();
    }

    public function get_total_opd()
    {
        return $this->builder()
                    ->select('skpd')
                    ->where('skpd IS NOT NULL')
                    ->where('skpd !=', '')
                    ->groupBy('skpd')
                    ->countAllResults();
    }

    public function get_total_jabatan()
    {
        return $this->builder()
                    ->select('jabatan')
                    ->where('jabatan IS NOT NULL')
                    ->where('jabatan !=', '')
                    ->groupBy('jabatan')
                    ->countAllResults();
    }

    public function get_ketua_tim()
    {
        return $this->builder()->like('tugas_tambahan', 'Ketua Tim Kerja')->countAllResults();
    }

    public function get_by_eselon($eselon)
    {
        $builder = $this->builder();
        if (is_array($eselon)) {
            $builder->whereIn('eselon', $eselon);
        } else {
            $builder->where('eselon', $eselon);
        }
        return $builder->countAllResults();
    }
}

