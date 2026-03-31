<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Controllers\BaseController;

class Dialog_kinerja extends BaseController
{
    public function index()
    {
        if (!in_array(session()->get('role'), ['superadmin', 'admin_opd'])) {
            throw new \CodeIgniter\Router\Exceptions\RedirectException('/');
        }

        $data['role'] = $this->session->get('role');
        $data['skpd'] = $this->session->get('unor_id');

        $pegawaiModel = model('Pegawai_model');
        $db = \Config\Database::connect();

        if ($data['role'] === 'superadmin') {
            $data['pegawai'] = $pegawaiModel->get_all();
        } elseif ($data['role'] === 'admin_opd') {
            $unor_id = $this->session->get('unor_id');
            if (empty($unor_id)) {
                $this->session->setFlashdata('error', 'Data OPD tidak ditemukan.');
                return redirect()->to('auth/logout');
            }
            $unor_ids = $pegawaiModel->get_all_child_unor_ids($unor_id);
            $data['pegawai'] = $pegawaiModel->get_by_unor_ids($unor_ids);
        } else {
            $data['pegawai'] = $pegawaiModel->get_all();
        }

        // LOGIKA DATA DIALOG KINERJA
        $data['all_indikator_data'] = $db->table('dialog_kinerja_data')->get()->getResult();

        $data['daftar_rhk_atasan'] = $db->table('dialog_kinerja_data')
                                        ->select('rhk_id, rhk_atasan_id')
                                        ->groupBy('rhk_id')
                                        ->get()
                                        ->getResult();

        $data['level'] = $this->session->get('level');
        $data['daftar_bawahan'] = $data['pegawai'];

        $uuid = $this->request->getGet('uuid');
        if (!empty($uuid)) {
            $data['matriks'] = $this->get_matriks_data($uuid);
        }

        return view('templates/header')
             . view('templates/sidebar')
             . view('dialog_kinerja/index', $data)
             . view('templates/footer');
    }

    public function pilih($pegawai_id)
    {
        return redirect()->to("dialog_kinerja/template/{$pegawai_id}/1");
    }

    public function template($pegawai_id, $template = 1)
    {
        if ($template < 1 || $template > 5) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $dialogModel = model('DialogKinerja_model');
        $dashboardModel = model('Dashboard_model');
        $db = \Config\Database::connect();

        $data['pegawai'] = $dialogModel->get_pegawai_with_unor($pegawai_id);
        if (!$data['pegawai']) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        
        $pegawaiModel = model('Pegawai_model');
        $unor_ids = $pegawaiModel->get_all_child_unor_ids($this->session->get('unor_id'));
        if (!in_array($data['pegawai']->unor_id, $unor_ids)) {
            throw new \CodeIgniter\Router\Exceptions\RedirectException('pegawai');
        }

        $data['level'] = $dashboardModel->get_pimpinan_level($pegawai_id);
        
        $data['daftar_bawahan'] = [];
        if ($data['level']) {
            $data['daftar_bawahan'] = $dashboardModel->get_bawahan_for_select($pegawai_id);
        }

        $data['pegawai_id'] = $pegawai_id;
        $data['template'] = (int)$template;
        $data['form_data'] = $dialogModel->get_template_data($pegawai_id, $template);

        $data['rhk_dari_atasan'] = [];
        $data['akhlak_dari_atasan'] = [];
        if ($data['template'] == 1) {
            $data['rhk_dari_atasan'] = $dialogModel->get_rhk_from_atasan($pegawai_id);
            $data['akhlak_dari_atasan'] = $dialogModel->get_akhlak_from_atasan($pegawai_id);
        }
        
        if ($data['template'] == 2) {
            $dialog = $db->table('dialog_kinerja')->where('pegawai_id', $pegawai_id)->get()->getRow();
            $dialog_id = $dialog ? $dialog->id : 0;

            $db_values = [];
            if ($dialog_id > 0) {
                $res = $db->table('dialog_kinerja_data')->where('dialog_id', $dialog_id)->get()->getResultArray();
                foreach ($res as $row_db) {
                    $db_values[$row_db['field_key']] = $row_db['field_value'];
                }
            } 

            $pimpinan_kinerja = [];
            for ($i = 1; $i <= 10; $i++) {
                if (isset($db_values["rhk_rhk_$i"])) {
                    $pimpinan_kinerja[$i] = [
                        'rhk' => trim($db_values["rhk_rhk_$i"], '[]"'),
                        'indikator' => isset($db_values["rhk_indikator_$i"]) ? trim($db_values["rhk_indikator_$i"], '[]"') : '-'
                    ];
                }
            }
            $data['pimpinan_kinerja'] = $pimpinan_kinerja;

            $daftar_tampil = [];
            $daftar_tampil[] = [
                'id_peg'  => $pegawai_id,
                'nama'    => $data['pegawai']->nama,
                'nip'     => $data['pegawai']->nip,
                'level'   => 'pimpinan'
            ];

            $bawahan = $db->table('pimpinan_bawahan pb')
                          ->select('p.id_peg, p.nama, p.nip, pb.level')
                          ->join('pegawai p', 'p.id_peg = pb.bawahan_id')
                          ->where('pb.pimpinan_id', $pegawai_id)
                          ->where('pb.bawahan_id !=', $pegawai_id)
                          ->get()
                          ->getResultArray();

            foreach ($bawahan as $b) {
                $daftar_tampil[] = array_merge($b, ['level' => 'bawahan']);
            }

            $matriks_data = [];
            foreach ($daftar_tampil as $peg) {
                $row_data = $peg;
                $detail_kolom = [];
                
                foreach ($pimpinan_kinerja as $no_kolom => $val_pimp) {
                    if ($peg['level'] == 'pimpinan') {
                        $detail_kolom[$no_kolom] = [
                            'indikator' => $val_pimp['indikator'],
                            'target'    => isset($db_values["rhk_target_$no_kolom"]) ? trim($db_values["rhk_target_$no_kolom"], '[]"') : '',
                            'satuan'    => isset($db_values["rhk_satuan_$no_kolom"]) ? trim($db_values["rhk_satuan_$no_kolom"], '[]"') : ''
                        ];
                    } else {
                        $key_check = "rhk_bawahan_" . $no_kolom . "_0"; 
                        $raw_uuids = isset($db_values[$key_check]) ? $db_values[$key_check] : '';
                        
                        if ($raw_uuids !== '' && strpos($raw_uuids, $peg['id_peg']) !== false) {
                            $detail_kolom[$no_kolom] = [
                                'indikator' => isset($db_values["rhk_indikator_$no_kolom"]) ? trim($db_values["rhk_indikator_$no_kolom"], '[]"') : '',
                                'target'    => isset($db_values["rhk_target_$no_kolom"]) ? trim($db_values["rhk_target_$no_kolom"], '[]"') : '',
                                'satuan'    => isset($db_values["rhk_satuan_$no_kolom"]) ? trim($db_values["rhk_satuan_$no_kolom"], '[]"') : ''
                            ];
                        } else {
                            $detail_kolom[$no_kolom] = null;
                        }
                    }
                }
                $row_data['isi_kolom'] = $detail_kolom;
                $matriks_data[] = $row_data;
            }
            $data['matriks_data'] = $matriks_data;
        }

        return view('templates/header')
             . view('templates/sidebar')
             . view("dialog_kinerja/template_{$template}", $data)
             . view('templates/footer');
    }

    public function save($pegawai_id, $template)
    {
        $template = (int)$template;
        if ($template < 1 || $template > 5) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $post_data = $this->request->getPost();
        if (!isset($post_data['form_level'])) {
            $post_data['form_level'] = ''; 
        }

        $dialogModel = model('DialogKinerja_model');
        $dialogModel->save_template($pegawai_id, $template, $post_data);

        if ($template < 5) {
            return redirect()->to("dialog_kinerja/template/{$pegawai_id}/" . ($template + 1));
        } else {
            session()->setFlashdata('success', 'Dialog kinerja berhasil disimpan.');
            return redirect()->to('dialog_kinerja');
        }
    }

    public function data_list()
    {
        $db = \Config\Database::connect();
        $data['all_data'] = $db->table('dialog_kinerja_data')->get()->getResult();
    
        return view('templates/header')
             . view('templates/sidebar')
             . view('dialog_kinerja/data_list', $data)
             . view('templates/footer');
    }

    public function cetak_pdf($uuid)
    {
        $data = $this->get_matriks_data($uuid);
        $pdf = new \App\Libraries\Pdf();
    
        $nama_pegawai = $this->session->get('nama_pegawai') ?: "Pegawai";
    
        $nama_file_safe = str_replace(' ', '_', $nama_pegawai);
        $nama_file_safe = preg_replace('/[^A-Za-z0-9\_]/', '', $nama_file_safe);
        $file_final = "Matriks_Kinerja_" . $nama_file_safe;
    
        $html = view('dialog_kinerja/pdf_template_2', $data);
    
        $paper_size = [0, 0, 609.45, 935.43]; // F4 Custom
        $orientation = 'landscape';
    
        $pdf->generate($html, $file_final, true, $paper_size, $orientation);
    }

    private function get_matriks_data($pegawai_id)
    {
        $db = \Config\Database::connect();
        $dialog = $db->table('dialog_kinerja')->select('id')->where('pegawai_id', $pegawai_id)->get()->getRow();
        $dialog_id = $dialog ? $dialog->id : 0; 

        $db_values = [];
        if ($dialog_id > 0) {
            $res = $db->table('dialog_kinerja_data')->where('dialog_id', $dialog_id)->get()->getResultArray();
            foreach ($res as $row_db) {
                $db_values[$row_db['field_key']] = $row_db['field_value'];
            }
        } 

        $pimpinan_kinerja = [];
        for ($i = 1; $i <= 10; $i++) {
            if (isset($db_values["rhk_rhk_$i"])) {
                $pimpinan_kinerja[$i] = [
                    'rhk' => trim($db_values["rhk_rhk_$i"], '[]"'),
                    'indikator' => isset($db_values["rhk_indikator_$i"]) ? trim($db_values["rhk_indikator_$i"], '[]"') : '-'
                ];
            }
        }

        $pegawai = $db->table('pegawai')->where('id_peg', $pegawai_id)->get()->getRow();

        $daftar_tampil = [];
        $daftar_tampil[] = [
            'id_peg'  => $pegawai_id,
            'nama'    => $pegawai->nama,
            'nip'     => $pegawai->nip,
            'level'   => 'pimpinan'
        ];

        $bawahan = $db->table('pimpinan_bawahan pb')
                      ->select('p.id_peg, p.nama, p.nip, pb.level')
                      ->join('pegawai p', 'p.id_peg = pb.bawahan_id')
                      ->where('pb.pimpinan_id', $pegawai_id)
                      ->where('pb.bawahan_id !=', $pegawai_id)
                      ->get()
                      ->getResultArray();

        foreach ($bawahan as $b) {
            $daftar_tampil[] = array_merge($b, ['level' => 'bawahan']);
        }

        $matriks_data = [];
        foreach ($daftar_tampil as $peg) {
            $row_data = $peg;
            $detail_kolom = [];
            
            foreach ($pimpinan_kinerja as $no => $val_pimp) {
                if ($peg['level'] == 'pimpinan') {
                    $detail_kolom[$no] = [
                        'indikator' => $val_pimp['indikator'],
                        'target'    => isset($db_values["rhk_target_$no"]) ? trim($db_values["rhk_target_$no"], '[]"') : '',
                        'satuan'    => isset($db_values["rhk_satuan_$no"]) ? trim($db_values["rhk_satuan_$no"], '[]"') : ''
                    ];
                } else {
                    $key_check = "rhk_bawahan_" . $no . "_0";
                    $uuid_kolam = isset($db_values[$key_check]) ? $db_values[$key_check] : '';
        
                    if ($uuid_kolam !== '' && strpos($uuid_kolam, $peg['id_peg']) !== false) {
                        $detail_kolom[$no] = [
                            'indikator' => isset($db_values["rhk_indikator_$no"]) ? trim($db_values["rhk_indikator_$no"], '[]"') : '',
                            'target'    => isset($db_values["rhk_target_$no"]) ? trim($db_values["rhk_target_$no"], '[]"') : '',
                            'satuan'    => isset($db_values["rhk_satuan_$no"]) ? trim($db_values["rhk_satuan_$no"], '[]"') : ''
                        ];
                    } else {
                        $detail_kolom[$no] = null;
                    }
                }
            }
            $row_data['isi_kolom'] = $detail_kolom;
            $matriks_data[] = $row_data;
        }

        return [
            'pegawai' => $pegawai,
            'pimpinan_kinerja' => $pimpinan_kinerja,
            'matriks_data' => $matriks_data
        ];
    }
}

