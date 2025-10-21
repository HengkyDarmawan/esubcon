<?php

namespace App\Controllers;

use App\Models\CheckupModel;
use App\Models\EmployeeModel;
use App\Models\MachineModel;
use App\Models\Transactions;
use App\Models\ProductModel;
use App\Models\MaterialModel;
use App\Models\BomModel;
use App\Controllers\BaseController;
use CodeIgniter\HTTP\ResponseInterface;

class Checkup extends BaseController
{
    protected $checkupModel;
    protected $employeeModel;
    protected $machineModel;
    protected $transactionModel;
    protected $productModel;
    protected $materialModel;
    protected $bomModel;
    
    public function __construct()
    {
        $this->checkupModel = new CheckupModel();
        $this->employeeModel = new EmployeeModel();
        $this->machineModel = new MachineModel();
        $this->transactionModel = new Transactions();
        $this->productModel = new ProductModel();
        $this->materialModel = new MaterialModel();
        $this->bomModel = new BomModel();
    }
    
    public function create()
    {
        $validationRules = [
            'date_use'   => 'required',
            'employee_id'   => 'required',
            'machine_id'   => 'required',
            'transaction_id'   => 'required',
            'product_id'   => 'required',
            'total_production'   => 'required',
            'total_ok1'   => 'required',
            'total_ng1'   => 'required',
        ];
        
        if (!$this->validate($validationRules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }


        $boms = $this->bomModel->where('product_id', $this->request->getPost('product_id'))->get()->getResultArray();
        foreach ($boms as $value) {
            $material_quantity = $this->materialModel->where('id',$value['material_id'])->get()->getRowArray()['quantity'] - ($value['material_quantity'] * $this->request->getPost('total_production'));
            if ($material_quantity < 0) {
                return redirect()->back()->withInput()->with('error', 'The required quantity materials do not meet the requirements');
            }
        }
        
        $data = [
            'date_fix' => date("Y-m-d"),
            'date_use' => $this->request->getPost('date_use'),
            'employee_id' => $this->request->getPost('employee_id'),
            'machine_id' => $this->request->getPost('machine_id'),
            'transaction_id' => $this->request->getPost('transaction_id'),
            'product_id' => $this->request->getPost('product_id'),
            'total_production' => $this->request->getPost('total_production'),
            'total_ok1' => $this->request->getPost('total_ok1'),
            'total_ng1' => $this->request->getPost('total_ng1'),
            'confirm1_by' => $this->request->getPost('confirm1_by'),
            'confirm1_at' => $this->request->getPost('confirm1_at'),
            'status' => 1,
        ];
        
        if ($this->checkupModel->insert($data)) {
            foreach ($boms as $value) {
                $material_quantity = $this->materialModel->where('id',$value['material_id'])->get()->getRowArray()['quantity'] - ($value['material_quantity'] * $this->request->getPost('total_production'));
                if ($material_quantity >= 0) {
                    $this->materialModel->update($value['material_id'], [
                        'quantity' => $material_quantity
                    ]);
                }
            }

            addLogHistory(session()->get('user_id'), 'CREATE', 'checkups');
            return redirect()->to('/dashboard/checkups')->with('success', 'Product created successfully!');
        } else {
            return redirect()->back()->withInput()->with('error', 'Failed to create product!');
        }
    }
    
    public function update($id)
    {   
        $data = [
            'date_use' => $this->request->getPost('date_use'),
            'employee_id' => $this->request->getPost('employee_id'),
            'machine_id' => $this->request->getPost('machine_id'),
            'transaction_id' => $this->request->getPost('transaction_id'),
            'product_id' => $this->request->getPost('product_id'),
            'total_production' => $this->request->getPost('total_production'),
        ];
        $data_get = $this->checkupModel->where('id', $id)->get()->getFirstRow();
        
        if($data_get->total_ok1 != 0 || $data_get->total_ng1 != 0){
            $data = array_merge($data, [
                'total_ng1' => $this->request->getPost('total_production') - $data_get->total_ok1
            ]);
        }
        if($data_get->total_ok2 != 0 || $data_get->total_ng2 != 0){
            $data = array_merge($data, [
                'total_ng2' => $this->request->getPost('total_production') - $data_get->total_ok2
            ]);
        }
        if($data_get->total_ok3 != 0 || $data_get->total_ng3 != 0){
            $data = array_merge($data, [
                'total_ng3' => $this->request->getPost('total_production') - $data_get->total_ok3
            ]);
        }


        if ($this->request->getPost('status') == 1) {
            $data = array_merge($data, [
                'total_ok2' => $this->request->getPost('total_ok2'),
                'total_ng2' => $this->request->getPost('total_ng2'),
                'confirm2_by' => $this->request->getPost('confirm2_by'),
                'confirm2_at' => $this->request->getPost('confirm2_at'),
                'status' => 2,
            ]);
        }elseif ($this->request->getPost('status') == 2) {
            $data = array_merge($data, [
                'total_ok3' => $this->request->getPost('total_ok3'),
                'total_ng3' => $this->request->getPost('total_ng3'),
                'confirm3_by' => $this->request->getPost('confirm3_by'),
                'confirm3_at' => $this->request->getPost('confirm3_at'),
                'status' => 3,
            ]);

            $product_qty = $this->productModel->where('id', $this->request->getPost('product_id'))->get()->getFirstRow()->quantity+$this->request->getPost('total_ok3');
            $this->productModel->update($this->request->getPost('product_id'), [
                'quantity' => $product_qty
            ]);
        }
        
        // elseif ($this->request->getPost('status') == 3) {
        //     $data = array_merge($data, [
        //         'status' => 4,
        //     ]);
        // }
        
        if ($this->checkupModel->update($id, $data)) {
            addLogHistory(session()->get('user_id'), 'UPDATE', 'checkups');
            return redirect()->to('/dashboard/checkups')->with('success', 'Product updated successfully!');
        } else {
            return redirect()->back()->withInput()->with('error', 'Failed to update product!');
        }
    }
    
    public function delete($id)
    {
        $checkup = $this->checkupModel->where('id',$id)->get()->getFirstRow();
        $product_id = $checkup->product_id;
        $total_production = $checkup->total_production;

        if (!$checkup) {
            return redirect()->to('/dashboard/checkups')->with('error', 'Product not found!');
        }
        
        if ($this->checkupModel->delete($id)) {
            $boms = $this->bomModel->where('product_id', $product_id)->get()->getResultArray();
            foreach ($boms as $value) {
                $material_quantity = $this->materialModel->where('id',$value['material_id'])->get()->getRowArray()['quantity'] + ($value['material_quantity'] * $total_production);
                $this->materialModel->update($value['material_id'], [
                    'quantity' => $material_quantity
                ]);
            }

            addLogHistory(session()->get('user_id'), 'DELETE', 'checkups');
            return redirect()->to('/dashboard/checkups')->with('success', 'Product deleted successfully!');
        } else {
            return redirect()->to('/dashboard/checkups')->with('error', 'Failed to delete product!');
        }
    }
}