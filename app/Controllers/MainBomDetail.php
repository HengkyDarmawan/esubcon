<?php

namespace App\Controllers;

use App\Models\MainProductModel;
use App\Models\MainBomModel;
use App\Models\MainBomDetailModel;
use App\Models\UnitModel;
use App\Controllers\BaseController;
use CodeIgniter\HTTP\ResponseInterface;

class MainBomDetail extends BaseController
{
    protected $mainProductModel;
    protected $mainBomModel;
    protected $mainBomDetailModel;
    protected $unitModel;
    
    public function __construct()
    {
        $this->mainProductModel = new MainProductModel();
        $this->mainBomModel = new MainBomModel();
        $this->mainBomDetailModel = new MainBomDetailModel();
        $this->unitModel = new UnitModel();
    }
    
    public function create()
    {
        $validationRules = [
            'main_bom_id' => 'required',
            'main_product_id' => 'required',
            'name' => 'required',
            'quantity' => 'required',
            'unit_id' => 'required',
            // 'price' => 'required',
        ];
        
        if (!$this->validate($validationRules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        
        $data = [
            'main_bom_id'         => $this->request->getPost('main_bom_id'),
            'main_product_id'         => $this->request->getPost('main_product_id'),
            'name'         => $this->request->getPost('name'),
            'quantity'         => $this->request->getPost('quantity'),
            'unit_id'         => $this->request->getPost('unit_id'),
            'price'         => 0,
            'status'         => $this->request->getPost('status'),
            'created_by'      => session()->get('user_id'),
        ];
        
        if ($this->mainBomDetailModel->insert($data)) {
            addLogHistory(session()->get('user_id'), 'CREATE', 'main_bom_detail');
            return redirect()->back()->with('success', 'Main bom detail created successfully!');
        } else {
            return redirect()->back()->withInput()->with('error', 'Failed to create main bom detail!');
        }
    }
    
    public function update($id)
    {
        $product = $this->mainBomDetailModel->find($id);
        if (!$product) {
            return redirect()->back()->with('error', 'Main bom detail not found!');
        }
        
        $validationRules = [
            'main_bom_id' => 'required',
            'main_product_id' => 'required',
            'name' => 'required',
            'quantity' => 'required',
            'unit_id' => 'required',
            // 'price' => 'required',
        ];
        
        if (!$this->validate($validationRules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $data = [
            'main_bom_id'         => $this->request->getPost('main_bom_id'),
            'main_product_id'         => $this->request->getPost('main_product_id'),
            'name'         => $this->request->getPost('name'),
            'quantity'         => $this->request->getPost('quantity'),
            'unit_id '         => $this->request->getPost('unit_id '),
            'price'         => 0,
            'status'         => $this->request->getPost('status'),
            'updated_by'      => session()->get('user_id'),
        ];
        
        if ($this->mainBomDetailModel->update($id, $data)) {
            addLogHistory(session()->get('user_id'), 'UPDATE', 'main_bom_detail');
            return redirect()->back()->with('success', 'Main bom detail updated successfully!');
        } else {
            return redirect()->back()->withInput()->with('error', 'Failed to update main bom detail!');
        }
    }
    
    public function delete($id)
    {
        $product = $this->mainBomDetailModel->find($id);
        if (!$product) {
        //     $data_del1 = $this->pricelistModel->where('product_id',$id)->get()->getRowArray();
        //     $data_del2 = $this->transactionDetailModel->where('product_id',$id)->get()->getRowArray();
        //     $data_del3 = $this->bomModel->where('product_id',$id)->get()->getRowArray();
        //     $data_del4 = $this->checkupModel->where('product_id',$id)->get()->getRowArray();
        //     $data_del5 = $this->deliveryProductDetailModel->where('product_id',$id)->get()->getRowArray();
        //     $data_del6 = $this->materialOrderDetailModel->where('product_id',$id)->get()->getRowArray();
        //     $data_del7 = $this->productTransactionModel->where('product_id',$id)->get()->getRowArray();
        //     $data_del8 = $this->returDetailModel->where('product_id',$id)->get()->getRowArray();

        //     if ($data_del1 || $data_del2 || $data_del3 || $data_del4 || $data_del5 || $data_del6 || $data_del7 || $data_del8) {
        //         return redirect()->back()->with('error', 'Data in Use');
        //     }
            return redirect()->back()->with('error', 'Main bom detail not found!');
        }
        
        if ($this->mainBomDetailModel->delete($id)) {
            addLogHistory(session()->get('user_id'), 'DELETE', 'main_product');
            return redirect()->back()->with('success', 'Main bom detail deleted successfully!');
        } else {
            return redirect()->back()->with('error', 'Failed to delete main bom detail!');
        }
    }
}