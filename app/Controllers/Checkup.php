<?php

namespace App\Controllers;

use App\Models\CheckupModel;
use App\Models\EmployeeModel;
use App\Models\MachineModel;
use App\Models\Transactions;
use App\Models\MainProductModel;
use App\Models\MainProductDetailModel;
use App\Models\MainBomModel;
use App\Models\MainBomDetailModel;
use App\Controllers\BaseController;
use CodeIgniter\HTTP\ResponseInterface;

class Checkup extends BaseController
{
    protected $checkupModel;
    protected $employeeModel;
    protected $machineModel;
    protected $transactionModel;
    protected $mainProductModel;
    protected $mainBomModel;
    protected $mainBomDetailModel;
    
    public function __construct()
    {
        $this->checkupModel = new CheckupModel();
        $this->employeeModel = new EmployeeModel();
        $this->machineModel = new MachineModel();
        $this->transactionModel = new Transactions();
        $this->mainProductModel = new MainProductModel();
        $this->mainProductDetailModel = new MainProductDetailModel();
        $this->mainBomModel = new MainBomModel();
        $this->mainBomDetailModel = new MainBomDetailModel();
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


        $boms = $this->mainBomModel
            ->join('main_bom_details', 'main_boms.id = main_bom_details.main_bom_id','left')
            ->where('main_boms.main_product_id', $this->request->getPost('product_id'))
            ->get()->getResultArray();

        foreach ($boms as $value) {
            $material_quantity = $this->mainProductModel->where('id',$value['main_product_id'])->get()->getRowArray()['quantity'] - ($value['quantity'] * $this->request->getPost('total_production'));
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
            'note1' => $this->request->getPost('note1'),
            'confirm1_by' => $this->request->getPost('confirm1_by'),
            'confirm1_at' => $this->request->getPost('confirm1_at').date(" H:i:s"),
            'status' => 1,
        ];
        
        if ($this->checkupModel->insert($data)) {
            foreach ($boms as $value) {
                $material_quantity = $this->mainProductDetailModel
                    ->where('main_product_id',$value['main_product_id'])
                    ->where('subcon_id',$value['subcon_id'])
                    ->get()->getRowArray()['quantity'] - ($value['quantity'] * $this->request->getPost('total_production'));
                if ($material_quantity >= 0) {
                    $this->mainProductDetailModel->update($value['main_product_id'], [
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
        $data_transaction = $this->transactionModel->where('id', $data_get->transaction_id)->get()->getFirstRow();

        if ($this->request->getPost('status') == 1) {
            $data = array_merge($data, [
                'total_ok2' => $this->request->getPost('total_ok2'),
                'total_ng2' => $this->request->getPost('total_ng2'),
                'note2' => $this->request->getPost('note2'),
                'confirm2_by' => $this->request->getPost('confirm2_by'),
                'confirm2_at' => $this->request->getPost('confirm2_at').date(" H:i:s"),
                'status' => 2,
            ]);
        }elseif ($this->request->getPost('status') == 2) {
            $data = array_merge($data, [
                'total_ok3' => $this->request->getPost('total_ok3'),
                'total_ng3' => $this->request->getPost('total_ng3'),
                'note3' => $this->request->getPost('note3'),
                'confirm3_by' => $this->request->getPost('confirm3_by'),
                'confirm3_at' => $this->request->getPost('confirm3_at').date(" H:i:s"),
                'status' => 3,
            ]);

            $product_qty = $this->mainProductDetailModel
                ->where('id', $this->request->getPost('product_id'))
                ->where('subcon_id', $data_transaction->subcon_id)
                ->get()->getFirstRow()->quantity+$this->request->getPost('total_ok3');
            $this->mainProductDetailModel
                ->where('id', $this->request->getPost('product_id'))
                ->where('subcon_id', $data_transaction->subcon_id)
                ->update(null,[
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
        $data_transaction = $this->transactionModel->where('id', $checkup->transaction_id)->get()->getFirstRow();
        
        $product_id = $checkup->product_id;
        $total_production = $checkup->total_production;

        if (!$checkup) {
            return redirect()->to('/dashboard/checkups')->with('error', 'Product not found!');
        }
        
        if ($this->checkupModel->delete($id)) {
            $boms = $this->mainBomModel
                ->join('main_bom_details', 'main_boms.id = main_bom_details.main_bom_id','left')
                ->where('main_product_id', $product_id)
                ->get()->getResultArray();

            foreach ($boms as $value) {
                $material_quantity = $this->mainProductDetailModel
                    ->where('main_product_id', $value['main_product_id'])
                    ->where('subcon_id', $data_transaction['subcon_id'])
                    ->get()->getRowArray()['quantity'] + ($value['quantity'] * $total_production);

                $this->mainProductDetailModel
                    ->where('main_product_id', $value['main_product_id'])
                    ->where('subcon_id', $data_transaction['subcon_id'])
                    ->update(null,[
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