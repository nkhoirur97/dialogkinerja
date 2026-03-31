<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Controllers\BaseController;

class Unor extends BaseController
{
    public function initController(\CodeIgniter\HTTP\RequestInterface $request, \CodeIgniter\HTTP\ResponseInterface $response, \Psr\Log\LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);

        if (!session()->get('logged_in')) {
            throw new \CodeIgniter\Router\Exceptions\RedirectException('/');
        }
    }

    public function index()
    {
        $unorModel = model('Unor_model');
        
        $search = $this->request->getGet('search');
        $unor_induk_id = $this->request->getGet('unor_induk_id');
        $unor_mandiri = $this->request->getGet('unor_mandiri');

        $data['unor'] = $unorModel->get_all_unor($search, $unor_induk_id, $unor_mandiri);
        $data['unor_induk_list'] = $unorModel->get_unor_induk_list();
        $data['request'] = $this->request;

        return view('templates/header')
             . view('templates/sidebar')
             . view('unor/index', $data)
             . view('templates/footer');
    }

    public function export_excel()
    {
        $unorModel = model('Unor_model');
        $search = $this->request->getGet('search');
        $unor_induk_id = $this->request->getGet('unor_induk_id');
        $unor_mandiri = $this->request->getGet('unor_mandiri');

        $data = $unorModel->get_all_unor($search, $unor_induk_id, $unor_mandiri);

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        $sheet->setCellValue('A1', 'No');
        $sheet->setCellValue('B1', 'UNOR ID');
        $sheet->setCellValue('C1', 'Jenis');
        $sheet->setCellValue('D1', 'Nama UNOR');
        $sheet->setCellValue('E1', 'Mandiri');
        $sheet->setCellValue('F1', 'UNOR Atasan');
        $sheet->setCellValue('G1', 'UNOR Induk');

        $row = 2;
        $no = 1;
        foreach ($data as $u) {
            $sheet->setCellValue('A' . $row, $no++);
            $sheet->setCellValue('B' . $row, $u->unor_id);
            $sheet->setCellValue('C' . $row, $u->jenis);
            $sheet->setCellValue('D' . $row, $u->nama);
            $sheet->setCellValue('E' . $row, $u->unor_mandiri ? 'Ya' : 'Tidak');
            $sheet->setCellValue('F' . $row, $u->unor_atasan_nama ?? '-');
            $sheet->setCellValue('G' . $row, $u->unor_induk_nama ?? '-');
            $row++;
        }

        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        $filename = 'daftar_unor_' . date('Y-m-d') . '.xlsx';

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="' . $filename . '"');
        header('Cache-Control: max-age=0');

        $writer->save('php://output');
        exit;
    }
}

