<?php

declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Model;

class DialogKinerja_model extends Model
{
    protected $table      = 'dialog_kinerja';
    protected $primaryKey = 'id';
    protected $returnType = 'object';
    protected $allowedFields = ['pegawai_id', 'template', 'status'];

    public function get_pegawai_with_unor($pegawai_id)
    {
        $sql = "
            SELECT p.*, u.nama AS unor_nama, u.unor_atasan_id, u.unor_induk_id,
                   u_atasan.nama AS unor_atasan_nama, u_induk.nama AS unor_induk_nama
            FROM pegawai p
            LEFT JOIN unor u ON p.unor_id = u.unor_id
            LEFT JOIN unor u_atasan ON u.unor_atasan_id = u_atasan.unor_id
            LEFT JOIN unor u_induk ON u.unor_induk_id = u_induk.unor_id
            WHERE p.id_peg = ?
        ";
        return $this->db->query($sql, [$pegawai_id])->getRow();
    }

    public function get_template_data($pegawai_id, $template)
    {
        // Ambil data asli milik pegawai yang sedang login
        $builder = $this->db->table('dialog_kinerja_data dkd');
        $builder->select('dkd.field_key, dkd.field_value');
        $builder->join('dialog_kinerja dk', 'dk.id = dkd.dialog_id');
        $builder->where('dk.pegawai_id', $pegawai_id);
        $builder->where('dk.template', $template);
        $query = $builder->get();

        $data = [];
        foreach ($query->getResult() as $row) {
            $data[$row->field_key] = $row->field_value;
        }

        // LOGIKA: Ambil RHK Atasan yang mengintervensi pegawai ini
        if ($template == 1) {
            $atasan = $this->db->table('pimpinan_bawahan')->select('pimpinan_id')->where('bawahan_id', $pegawai_id)->get()->getRow();
            
            if ($atasan) {
                // Query mencari field_key 'rhk_bawahan_X_Y' yang berisi ID pegawai ini
                $sql_intervensi = "
                    SELECT dkd_teks.field_value as teks_rhk, 
                        dkd_bawahan.field_key as key_bawahan
                    FROM dialog_kinerja_data dkd_bawahan
                    JOIN dialog_kinerja dk ON dkd_bawahan.dialog_id = dk.id
                    JOIN dialog_kinerja_data dkd_teks ON dkd_teks.dialog_id = dk.id
                    WHERE dk.pegawai_id = ? 
                    AND dkd_bawahan.field_key LIKE 'rhk_bawahan_%'
                    AND dkd_bawahan.field_value LIKE ? 
                    AND dkd_teks.field_key = CONCAT('rhk_rhk_', SUBSTRING_INDEX(SUBSTRING_INDEX(dkd_bawahan.field_key, '_', 3), '_', -1))
                    ORDER BY dkd_bawahan.id ASC
                ";
                
                $search_id = '%"' . $pegawai_id . '"%';
                $results = $this->db->query($sql_intervensi, [$atasan->pimpinan_id, $search_id])->getResult();
                
                $list_rhk_intervensi = [];
                foreach ($results as $res) {
                    $val = $res->teks_rhk;
                    $decoded = json_decode($val, true);
                    $list_rhk_intervensi[] = is_array($decoded) ? ($decoded[0] ?? '') : $val;
                }

                $data['raw_rhk_intervensi'] = $list_rhk_intervensi;
            }
        }
        
        return $data;
    }

    public function save_template($pegawai_id, $template, $data)
    {
        $form_level = $data['form_level'] ?? null;
        unset($data['form_level']);

        $identity_fields = ['nama', 'nip', 'jabatan', 'unit_kerja', 'opd'];
        foreach ($identity_fields as $f) unset($data[$f]);

        $existing = $this->db->table('dialog_kinerja')->where(['pegawai_id' => $pegawai_id, 'template' => $template])->get()->getRow();
        $dialog_id = $existing ? $existing->id : null;

        if (!$dialog_id) {
            $this->db->table('dialog_kinerja')->insert([
                'pegawai_id' => $pegawai_id,
                'template' => $template,
                'status' => 'completed'
            ]);
            $dialog_id = $this->db->insertID();
        }

        // Hapus data lama agar tidak duplikat
        $old_data_ids = $this->db->table('dialog_kinerja_data')->select('id')->where('dialog_id', $dialog_id)->get()->getResultArray();
        if(!empty($old_data_ids)){
            $ids = array_column($old_data_ids, 'id');
            $this->db->table('rhk_cascade')->whereIn('rhk_atasan_id', $ids)->delete();
        }
        $this->db->table('dialog_kinerja_data')->where('dialog_id', $dialog_id)->delete();

        foreach ($data as $key => $value) {
            if ($value === '' || $value === null) continue;
            
            $raw_value = $value;
            if (is_array($value)) $value = json_encode($value);

            $rhk_id = null;
            $rhk_atasan_id = null;

            if (preg_match('/^rhk_rhk_(\d+)$/', $key, $matches)) {
                $rhk_id = (int) $matches[1];
            } 
            elseif (preg_match('/^rhk_atasan_id_(\d+)$/', $key, $matches)) {
                $rhk_id = (int) $matches[1];
                $rhk_atasan_id = (int) $value; 
            }

            $insert_data = [
                'dialog_id'     => $dialog_id,
                'field_key'     => $key,
                'field_value'   => $value,
                'level'         => $form_level,
                'rhk_id'        => $rhk_id,
                'rhk_atasan_id' => $rhk_atasan_id
            ];

            $this->db->table('dialog_kinerja_data')->insert($insert_data);
            $current_dkd_id = $this->db->insertID();

            // LOGIKA: OTOMATIS MASUK KE rhk_cascade
            if (preg_match('/^rhk_bawahan_(\d+)_(\d+)$/', $key, $matches)) {
                $bawahan_ids = is_array($raw_value) ? $raw_value : json_decode($value, true);
                
                if (is_array($bawahan_ids)) {
                    foreach ($bawahan_ids as $bid) {
                        $this->db->table('rhk_cascade')->insert([
                            'rhk_bawahan_id' => $bid, 
                            'rhk_atasan_id'  => $current_dkd_id,
                            'bobot'          => 0,
                            'created_at'     => date('Y-m-d H:i:s')
                        ]);
                    }
                }
            }
        }
    }

    private function process_rhk_cascade($rhk_bawahan_id, $rhk_atasan_id)
    {
        $exists = $this->db->table('rhk_cascade')->where([
            'rhk_bawahan_id' => $rhk_bawahan_id,
            'rhk_atasan_id'  => $rhk_atasan_id
        ])->get()->getRow();

        if (!$exists) {
            $this->db->table('rhk_cascade')->insert([
                'rhk_bawahan_id' => $rhk_bawahan_id,
                'rhk_atasan_id'  => $rhk_atasan_id,
                'bobot'          => 0,
                'created_at'     => date('Y-m-d H:i:s')
            ]);
        }
    }

    public function get_rhk_from_atasan($pegawai_id)
    {
        $sql = "
            SELECT p.nama AS atasan_nama, p.nip AS atasan_nip, dkd.field_value AS rhk_data
            FROM dialog_kinerja_data dkd
            JOIN dialog_kinerja dk ON dkd.dialog_id = dk.id
            JOIN pegawai p ON dk.pegawai_id = p.id_peg
            WHERE dk.template = 1
            AND JSON_CONTAINS(dkd.field_value, '\"{$pegawai_id}\"', '$.intervensi_rhk')
            AND dkd.field_key = 'intervensi_rhk'
        ";
        return $this->db->query($sql)->getResult();
    }

    public function get_akhlak_from_atasan($pegawai_id)
    {
        $sql = "
            SELECT p.nama AS atasan_nama, p.nip AS atasan_nip, dkd.field_value AS akhlak_data
            FROM dialog_kinerja_data dkd
            JOIN dialog_kinerja dk ON dkd.dialog_id = dk.id
            JOIN pegawai p ON dk.pegawai_id = p.id_peg
            WHERE dk.template = 1
            AND JSON_CONTAINS(dkd.field_value, '\"{$pegawai_id}\"', '$.intervensi_akhlak')
            AND dkd.field_key = 'intervensi_akhlak'
        ";
        return $this->db->query($sql)->getResult();
    }
    
    public function get_matriks_pembagian_peran($pegawai_id)
    {
        $builder = $this->db->table('dialog_kinerja_data dkd');
        $builder->select('dkd.field_key, dkd.field_value');
        $builder->join('dialog_kinerja dk', 'dk.id = dkd.dialog_id');
        $builder->where('dk.pegawai_id', $pegawai_id);
        $builder->where('dk.template', 2);
        $query = $builder->get();

        $raw_data = [];
        foreach ($query->getResult() as $row) {
            $raw_data[$row->field_key] = $row->field_value;
        }

        $max_no = 0;
        foreach ($raw_data as $key => $value) {
            if (preg_match('/^nama_(\d+)$/', $key, $matches)) {
                $no = (int)$matches[1];
                if ($no > $max_no) $max_no = $no;
            }
        }

        if ($max_no == 0) {
            return [
                [
                    'no' => 1,
                    'nama' => '',
                    'nip' => '',
                    'jabatan' => '',
                ]
            ];
        }

        $result = [];
        for ($i = 1; $i <= $max_no; $i++) {
            $result[] = [
                'no' => $i,
                'nama' => $raw_data["nama_{$i}"] ?? '',
                'nip' => $raw_data["nip_{$i}"] ?? '',
                'jabatan' => $raw_data["jabatan_{$i}"] ?? '',
            ];
        }

        return $result;
    }

    public function get_intervened_subordinates($pegawai_id)
    {
        $builder = $this->db->table('dialog_kinerja_data dkd');
        $builder->select('dkd.id as dkd_id');
        $builder->join('dialog_kinerja dk', 'dk.id = dkd.dialog_id');
        $builder->where('dk.pegawai_id', $pegawai_id);
        $atasan_dkd_ids = $builder->get()->getResultArray();

        if (empty($atasan_dkd_ids)) {
            return [];
        }

        $dkd_ids = array_column($atasan_dkd_ids, 'dkd_id');

        $builder = $this->db->table('rhk_cascade rc');
        $builder->select('rc.rhk_bawahan_id as id_peg');
        $builder->whereIn('rc.rhk_atasan_id', $dkd_ids);
        $bawahan_ids = $builder->get()->getResultArray();

        if (empty($bawahan_ids)) {
            return [];
        }

        $pegawai_ids = array_unique(array_column($bawahan_ids, 'id_peg'));

        return $this->db->table('pegawai')
                        ->select('id_peg, nama, nip, jabatan')
                        ->whereIn('id_peg', $pegawai_ids)
                        ->get()->getResultArray();
    }
}

