<?php

declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Model;

class Dashboard_model extends Model
{
    protected $db;

    public function __construct()
    {
        parent::__construct();
        $this->db = \Config\Database::connect();
    }

    // === SUPERADMIN ===
    public function get_superadmin_stats()
    {
        $stats = [];

        $stats['total_unor'] = (int) $this->db->table('unor')->countAllResults();
        
        $stats['unor_mandiri'] = (int) $this->db->table('unor')->where('unor_mandiri', 1)->countAllResults();

        $stats['unor_non_mandiri'] = (int) $this->db->table('unor')->where('unor_mandiri', 0)->countAllResults();

        $stats['total_pegawai'] = (int) $this->db->table('pegawai')->countAllResults();

        $stats['jabatan_struktural'] = (int) $this->db->table('pegawai')->where('jenis_jabatan', '1')->where('jenis_jabatan IS NOT NULL')->countAllResults();

        $stats['jabatan_fungsional'] = (int) $this->db->table('pegawai')->where('jenis_jabatan', '2')->where('jenis_jabatan IS NOT NULL')->countAllResults();

        $stats['pegawai_per_unor_induk'] = $this->db->table('pegawai p')
            ->select('u.unor_induk_nama, COUNT(p.id_peg) as total')
            ->join('unor u', 'p.unor_id = u.unor_id', 'left')
            ->where('u.unor_induk_nama IS NOT NULL')
            ->groupBy('u.unor_induk_nama')
            ->orderBy('total', 'DESC')
            ->get()
            ->getResult();

        $sql = "
            SELECT 
                u.unor_induk_nama,
                dk.template,
                dk.status,
                COUNT(*) as total
            FROM dialog_kinerja dk
            JOIN pegawai p ON dk.pegawai_id = p.id_peg
            JOIN unor u ON p.unor_id = u.unor_id
            WHERE u.unor_induk_nama IS NOT NULL
            GROUP BY u.unor_induk_nama, dk.template, dk.status
            ORDER BY u.unor_induk_nama, dk.template, dk.status
        ";
        $stats['dialog_per_unor_induk'] = $this->db->query($sql)->getResult();

        return $stats;
    }
    
    // === ADMIN OPD ===
    public function get_admin_opd_stats($unor_induk_id)
    {
        $stats = [];

        $pegawaiModel = model('Pegawai_model');

        $unor_ids = $pegawaiModel->get_all_child_unor_ids($unor_induk_id);

        if (empty($unor_ids)) {
            $stats['total_pegawai'] = 0;
            $stats['jabatan_struktural'] = 0;
            $stats['jabatan_fungsional'] = 0;
            $stats['dialog_per_tahapan'] = [];
            return $stats;
        }

        $stats['total_pegawai'] = $pegawaiModel->count_by_unor_induk($unor_induk_id);

        $stats['jabatan_struktural'] = $this->db->table('pegawai')->whereIn('unor_id', $unor_ids)->where('jenis_jabatan', '1')->countAllResults();

        $stats['jabatan_fungsional'] = $this->db->table('pegawai')->whereIn('unor_id', $unor_ids)->where('jenis_jabatan', '2')->countAllResults();

        $unor_ids_str = "'" . implode("','", $unor_ids) . "'";
        $sql = "
            SELECT 
                dk.template,
                dk.status,
                COUNT(*) as total
            FROM dialog_kinerja dk
            JOIN pegawai p ON dk.pegawai_id = p.id_peg
            WHERE p.unor_id IN ($unor_ids_str)
            GROUP BY dk.template, dk.status
            ORDER BY dk.template, FIELD(dk.status, 'draft', 'on_proses', 'selesai')
        ";
        $stats['dialog_per_tahapan'] = $this->db->query($sql)->getResult();

        return $stats;
    }

    // Cek apakah user ASN adalah pimpinan
    public function is_pimpinan($pegawai_id)
    {
        return $this->db->table('pimpinan_bawahan')->where('pimpinan_id', $pegawai_id)->countAllResults() > 0;
    }

    // Klaim sebagai pimpinan (cukup simpan entri diri sendiri sebagai penanda)
    public function claim_as_pimpinan($pegawai_id)
    {
        if ($this->db->table('pimpinan_bawahan')->where('pimpinan_id', $pegawai_id)->countAllResults() == 0) {
            $this->db->table('pimpinan_bawahan')->insert([
                'pimpinan_id' => $pegawai_id,
                'bawahan_id' => $pegawai_id
            ]);
        }
    }

    // Batalkan klaim: hapus SEMUA relasi
    public function unclaim_pimpinan($pegawai_id)
    {
        $this->db->table('pimpinan_bawahan')->where('pimpinan_id', $pegawai_id)->delete();
    }

    // Tambah bawahan (berdasarkan NIP)
    public function tambah_bawahan($pimpinan_id, $nip_bawahan)
    {
        $bawahan = $this->db->table('pegawai')->select('id_peg')->where('nip', $nip_bawahan)->get()->getRow();
        if (!$bawahan || $bawahan->id_peg == $pimpinan_id) return false;

        $check = $this->db->table('pimpinan_bawahan')
                          ->where('pimpinan_id', $pimpinan_id)
                          ->where('bawahan_id', $bawahan->id_peg)
                          ->countAllResults();
        if ($check > 0) return false;

        $this->db->table('pimpinan_bawahan')->insert([
            'pimpinan_id' => $pimpinan_id,
            'bawahan_id' => $bawahan->id_peg
        ]);
        return true;
    }

    // Hapus bawahan
    public function hapus_bawahan($pimpinan_id, $bawahan_id)
    {
        return $this->db->table('pimpinan_bawahan')
                        ->where('pimpinan_id', $pimpinan_id)
                        ->where('bawahan_id', $bawahan_id)
                        ->delete();
    }

    // Simpan level kepemimpinan
    public function claim_as_pimpinan_with_level($pegawai_id, $level)
    {
        if (!in_array($level, ['top_leader', 'middle_leader', 'low_leader'])) {
            return false;
        }

        $exists = $this->db->table('pimpinan_bawahan')->where('pimpinan_id', $pegawai_id)->get()->getRow();
        if ($exists) {
            return $this->db->table('pimpinan_bawahan')->where('pimpinan_id', $pegawai_id)
                            ->update(['level' => $level]);
        } else {
            return $this->db->table('pimpinan_bawahan')->insert([
                'pimpinan_id' => $pegawai_id,
                'bawahan_id' => $pegawai_id,
                'level' => $level
            ]);
        }
    }

    // Ambil level kepemimpinan
    public function get_pimpinan_level($pegawai_id)
    {
        $row = $this->db->table('pimpinan_bawahan')->select('level')
                        ->where('pimpinan_id', $pegawai_id)
                        ->get()
                        ->getRow();
        return $row ? $row->level : null;
    }

    // Ambil daftar bawahan untuk dropdown
    public function get_bawahan_for_select($pimpinan_id)
    {
        $sql = "
            SELECT p.id_peg, p.nama, p.nip
            FROM pimpinan_bawahan pb
            JOIN pegawai p ON pb.bawahan_id = p.id_peg
            WHERE pb.pimpinan_id = ?
            AND p.id_peg != ?
            ORDER BY p.nama
        ";
        return $this->db->query($sql, [$pimpinan_id, $pimpinan_id])->getResult();
    }

    // Ambil daftar bawahan untuk ditampilkan di dashboard
    public function get_daftar_bawahan($pimpinan_id)
    {
        $sql = "
            SELECT 
                p.id_peg,
                p.nip,
                p.nama,
                p.jabatan,
                COALESCE(dk.status, 'belum_mulai') as status_dialog
            FROM pimpinan_bawahan pb
            JOIN pegawai p ON pb.bawahan_id = p.id_peg
            LEFT JOIN (
                SELECT pegawai_id, status 
                FROM dialog_kinerja 
                WHERE template = 5
            ) dk ON p.id_peg = dk.pegawai_id
            WHERE pb.pimpinan_id = ?
            AND p.id_peg != ?
            ORDER BY p.nama
        ";
        return $this->db->query($sql, [$pimpinan_id, $pimpinan_id])->getResult();
    }
}

