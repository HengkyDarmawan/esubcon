<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Models\ReportModel;
use App\Models\EmployeeModel;
use App\Models\ProductModel;
use CodeIgniter\HTTP\ResponseInterface;

class Report extends BaseController
{
    protected $reportModel;
    protected $employeeModel;
    protected $productModel;

    public function __construct()
    {
        $this->reportModel = new ReportModel();
        $this->employeeModel = new EmployeeModel();
        $this->productModel = new ProductModel();
    }

    public function index()
    {
        $filters = [
            'date_from' => $this->request->getGet('date_from'),
            'date_to' => $this->request->getGet('date_to'),
            'employee_id' => $this->request->getGet('employee_id'),
            'machine_id' => $this->request->getGet('machine_id'),
            'product_id' => $this->request->getGet('product_id'),
            'transaction_id' => $this->request->getGet('transaction_id'),
            'status' => $this->request->getGet('status'),
        ];

        $filters = array_filter($filters, function($value) {
            return !empty($value);
        });

        $data = [
            'title' => 'Report NG3',
            'reports' => $this->reportModel->getNG3Reports($filters),
            'stats' => $this->reportModel->getNG3Stats($filters),
            'employees' => $this->employeeModel->findAll(),
            'products' => $this->productModel->findAll(),
            'filters' => $filters,
        ];

        return view('report/index', $data);
    }
    
    public function detail($id)
    {
        $report = $this->reportModel->getReportDetail($id);

        if (!$report) {
            return redirect()->to(route_to('reports.index'))
                ->with('error', 'Data report tidak ditemukan');
        }

        if ($report['total_ng3'] <= 0) {
            return redirect()->to(route_to('reports.index'))
                ->with('error', 'Data ini tidak termasuk dalam report NG3');
        }

        $data = [
            'title' => 'Detail Report NG3',
            'report' => $report,
        ];

        return view('report/detail', $data);
    }

    public function getReportData()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Invalid request'
            ]);
        }

        $filters = [
            'date_from' => $this->request->getGet('date_from'),
            'date_to' => $this->request->getGet('date_to'),
            'employee_id' => $this->request->getGet('employee_id'),
            'machine_id' => $this->request->getGet('machine_id'),
            'product_id' => $this->request->getGet('product_id'),
            'transaction_id' => $this->request->getGet('transaction_id'),
            'status' => $this->request->getGet('status'),
        ];

        $filters = array_filter($filters, function($value) {
            return !empty($value);
        });

        $reports = $this->reportModel->getNG3Reports($filters);

        return $this->response->setJSON([
            'success' => true,
            'data' => $reports
        ]);
    }

    public function getStatsByEmployee()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Invalid request'
            ]);
        }

        $filters = [
            'date_from' => $this->request->getGet('date_from'),
            'date_to' => $this->request->getGet('date_to'),
        ];

        $filters = array_filter($filters);

        $stats = $this->reportModel->getNG3ByEmployee($filters);

        return $this->response->setJSON([
            'success' => true,
            'data' => $stats
        ]);
    }

    public function getStatsByProduct()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Invalid request'
            ]);
        }

        $filters = [
            'date_from' => $this->request->getGet('date_from'),
            'date_to' => $this->request->getGet('date_to'),
        ];

        $filters = array_filter($filters);

        $stats = $this->reportModel->getNG3ByProduct($filters);

        return $this->response->setJSON([
            'success' => true,
            'data' => $stats
        ]);
    }
    
    public function getStatsByMachine()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Invalid request'
            ]);
        }

        $filters = [
            'date_from' => $this->request->getGet('date_from'),
            'date_to' => $this->request->getGet('date_to'),
        ];

        $filters = array_filter($filters);

        $stats = $this->reportModel->getNG3ByMachine($filters);

        return $this->response->setJSON([
            'success' => true,
            'data' => $stats
        ]);
    }

    public function export()
    {
        $filters = [
            'date_from' => $this->request->getGet('date_from'),
            'date_to' => $this->request->getGet('date_to'),
            'employee_id' => $this->request->getGet('employee_id'),
            'machine_id' => $this->request->getGet('machine_id'),
            'product_id' => $this->request->getGet('product_id'),
            'transaction_id' => $this->request->getGet('transaction_id'),
            'status' => $this->request->getGet('status'),
        ];

        $filters = array_filter($filters, function($value) {
            return !empty($value);
        });

        $reports = $this->reportModel->getNG3Reports($filters);
        $stats = $this->reportModel->getNG3Stats($filters);

        $data = [
            'reports' => $reports,
            'stats' => $stats,
            'filters' => $filters,
            'export_date' => date('Y-m-d H:i:s'),
        ];

        return view('report/export', $data);
    }

    public function print($id = null)
    {
        if ($id) {
            $report = $this->reportModel->getReportDetail($id);

            if (!$report || $report['total_ng3'] <= 0) {
                return redirect()->to(route_to('reports.index'))
                    ->with('error', 'Data report tidak ditemukan');
            }

            $data = [
                'title' => 'Print Report NG3',
                'report' => $report,
            ];

            return view('report/print_detail', $data);
        } else {
            $filters = [
                'date_from' => $this->request->getGet('date_from'),
                'date_to' => $this->request->getGet('date_to'),
                'employee_id' => $this->request->getGet('employee_id'),
                'machine_id' => $this->request->getGet('machine_id'),
                'product_id' => $this->request->getGet('product_id'),
                'transaction_id' => $this->request->getGet('transaction_id'),
                'status' => $this->request->getGet('status'),
            ];

            $filters = array_filter($filters, function($value) {
                return !empty($value);
            });

            $data = [
                'title' => 'Print Report NG3',
                'reports' => $this->reportModel->getNG3Reports($filters),
                'stats' => $this->reportModel->getNG3Stats($filters),
                'filters' => $filters,
            ];

            return view('report/print_list', $data);
        }
    }
}