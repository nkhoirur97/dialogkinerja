<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Controllers\BaseController;
use PhpOffice\PhpSpreadsheet\IOFactory;

class Import_unor extends BaseController
{
    public function index()
    {
        return view('templates/header')
             . view('templates/sidebar')
             . view('import_unor_form')
             . view('templates/footer');
    }

    public function process()
    {
        $file = $this->request->getFile('file_excel');

        if (!$file->isValid()) {
            session()->setFlashdata('error', $file->getErrorString());
            return redirect()->to('import_unor');
        }

        $uploadPath = ROOTPATH . 'public/assets/uploads/';
        if (!is_dir($uploadPath)) {
            mkdir($uploadPath, 0777, true);
        }

        $newName = 'referensi_unor_' . time() . '.xlsx';
        $file->move($uploadPath, $newName);
        $file_path = $uploadPath . $newName;

        try {
            $spreadsheet = IOFactory::load($file_path);
            $sheet = $spreadsheet->getActiveSheet();
            $highestRow = $sheet->getHighestRow();

            $db = \Config\Database::connect();
            $db->transStart();
            
            $db->table('unor')->truncate();

            $inserted = 0;
            for ($row = 2; $row <= $highestRow; $row++) {
                $unor_id = $sheet->getCell("A{$row}")->getValue();
                if (is_null($unor_id) || trim((string)$unor_id) === '') {
                    continue;
                }

                $data = [
                    'unor_id'          => $unor_id,
                    'jenis'            => $sheet->getCell("B{$row}")->getValue(),
                    'nama'             => $sheet->getCell("C{$row}")->getValue(),
                    'unor_mandiri'     => (int) ($sheet->getCell("D{$row}")->getValue() == 1 ? 1 : 0),
                    'unor_atasan_id'   => $sheet->getCell("E{$row}")->getValue(),
                    'unor_atasan_nama' => $sheet->getCell("F{$row}")->getValue(),
                    'unor_induk_id'    => $sheet->getCell("G{$row}")->getValue(),
                    'unor_induk_nama'  => $sheet->getCell("H{$row}")->getValue()
                ];

                if (!empty($data['unor_id']) && !empty($data['nama'])) {
                    $db->table('unor')->insert($data);
                    $inserted++;
                }
            }

            $db->transComplete();
            unlink($file_path);

            if ($db->transStatus() === false) {
                throw new \Exception("Transaksi database gagal.");
            }

            session()->setFlashdata('success', "Berhasil mengimpor {$inserted} data UNOR.");
            return redirect()->to('unor');

        } catch (\Exception $e) {
            if (file_exists($file_path)) unlink($file_path);
            session()->setFlashdata('error', 'Error: ' . $e->getMessage());
            return redirect()->to('import_unor');
        }
    }
}

