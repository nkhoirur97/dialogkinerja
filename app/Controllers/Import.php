<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Controllers\BaseController;
use PhpOffice\PhpSpreadsheet\IOFactory;

class Import extends BaseController
{
    public function index()
    {
        return view('import_form');
    }

    public function process()
    {
        $file = $this->request->getFile('file_excel');

        if (!$file->isValid()) {
            $error = $file->getErrorString();
            return "<script>alert('Gagal upload: $error'); window.history.back();</script>";
        }

        $newName = $file->getRandomName();
        $uploadPath = ROOTPATH . 'public/assets/uploads/';
        
        if (!is_dir($uploadPath)) {
            mkdir($uploadPath, 0777, true);
        }

        $file->move($uploadPath, $newName);
        $file_path = $uploadPath . $newName;

        try {
            $spreadsheet = IOFactory::load($file_path);
            $sheet = $spreadsheet->getActiveSheet();
            $highestRow = $sheet->getHighestRow();

            $db = \Config\Database::connect();
            $builder = $db->table('users');

            // Mulai dari baris ke-5 (data pertama ada di baris 5)
            for ($row = 5; $row <= $highestRow; $row++) {
                $nip = trim((string)$sheet->getCell("C$row")->getValue());
                if (empty($nip)) continue;

                $data = [
                    'nip' => $nip,
                    'nama_pegawai' => trim((string)$sheet->getCell("B$row")->getValue()),
                    'eselon' => trim((string)$sheet->getCell("X$row")->getValue()) ?: 'Non Eselon',
                    'jabatan' => trim((string)$sheet->getCell("N$row")->getValue()),
                    'skpd' => trim((string)$sheet->getCell("P$row")->getValue()),
                    'unitkerja' => trim((string)$sheet->getCell("Q$row")->getValue()),
                    'gender' => substr(trim((string)$sheet->getCell("R$row")->getValue()), 0, 1),
                    'role' => 'user',
                    'password' => password_hash($nip, PASSWORD_DEFAULT),
                    'tugas_tambahan' => trim((string)$sheet->getCell("Y$row")->getValue())
                ];

                // Hindari duplikat
                $check = $builder->where('nip', $nip)->countAllResults();
                if ($check == 0) {
                    $builder->insert($data);
                }
            }

            unlink($file_path); // Hapus file setelah sukses
            return "<script>alert('Import sukses!'); window.location='" . base_url('dashboard') . "';</script>";

        } catch (\Exception $e) {
            if (file_exists($file_path)) unlink($file_path);
            return "<script>alert('Error: " . $e->getMessage() . "'); window.history.back();</script>";
        }
    }
}

