<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Controllers\BaseController;
use PhpOffice\PhpSpreadsheet\IOFactory;

class Import_pegawai extends BaseController
{
    public function index()
    {
        return view('templates/header')
             . view('templates/sidebar')
             . view('import_pegawai_form')
             . view('templates/footer');
    }

    public function process()
    {
        $file = $this->request->getFile('file_excel');

        if (!$file->isValid()) {
            session()->setFlashdata('error', $file->getErrorString());
            return redirect()->to('import_pegawai');
        }

        $uploadPath = ROOTPATH . 'public/assets/uploads/';
        if (!is_dir($uploadPath)) {
            mkdir($uploadPath, 0777, true);
        }

        $newName = 'referensi_pegawai_' . time() . '.xlsx';
        $file->move($uploadPath, $newName);
        $file_path = $uploadPath . $newName;

        try {
            $spreadsheet = IOFactory::load($file_path);
            $sheet = $spreadsheet->getActiveSheet();
            $highestRow = $sheet->getHighestRow();

            $db = \Config\Database::connect();
            $db->transStart();
            
            $db->table('pegawai')->truncate();

            $inserted = 0;
            for ($row = 2; $row <= $highestRow; $row++) {
                $id_peg = $sheet->getCell("A{$row}")->getValue();
                if (is_null($id_peg) || $id_peg === '') {
                    continue;
                }

                $data = [
                    'id_peg'        => $id_peg,
                    'nip'           => $sheet->getCell("B{$row}")->getValue(),
                    'nama'          => $sheet->getCell("C{$row}")->getValue(),
                    'jabatan'       => $sheet->getCell("D{$row}")->getValue(),
                    'jenis_jabatan' => $sheet->getCell("E{$row}")->getValue(),
                    'golru'         => $sheet->getCell("F{$row}")->getValue(),
                    'unor_id'       => $sheet->getCell("G{$row}")->getValue(),
                    'unor_nama'     => $sheet->getCell("H{$row}")->getValue()
                ];

                if (!empty($data['nip'])) {
                    $db->table('pegawai')->insert($data);
                    $inserted++;
                }
            }

            $db->transComplete();
            unlink($file_path);

            if ($db->transStatus() === false) {
                throw new \Exception("Transaksi database gagal.");
            }

            session()->setFlashdata('success', "Berhasil mengimpor {$inserted} data pegawai.");
            return redirect()->to('pegawai');

        } catch (\Exception $e) {
            if (file_exists($file_path)) unlink($file_path);
            session()->setFlashdata('error', 'Error: ' . $e->getMessage());
            return redirect()->to('import_pegawai');
        }
    }
}

