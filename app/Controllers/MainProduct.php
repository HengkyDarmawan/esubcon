<?php

namespace App\Controllers;

use App\Models\MainProductModel;
use App\Models\UnitModel;
use App\Models\MainBomModel;
use App\Controllers\BaseController;
use CodeIgniter\HTTP\ResponseInterface;

class MainProduct extends BaseController
{
    protected $mainProductModel;
    protected $mainBomModel;
    protected $unitModel;
    
    public function __construct()
    {
        $this->mainProductModel = new MainProductModel();
        $this->unitModel = new UnitModel();
        $this->mainBomModel = new MainBomModel();
    }
    
    public function create()
    {
        $validationRules = [
            'code' => 'required',
            'name' => 'required',
            'category' => 'required',
            'unit_id' => 'required',
        ];
        
        if (!$this->validate($validationRules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        
        // $get_check = $this->productModel
        //     ->getWhere([
        //         'name' => $this->request->getPost('name'),
        //         'subcon_id' => $this->request->getPost('subcon_id'),
        //     ])
        //     ->getRowArray();
        // if ($get_check) {
        //     return redirect()->back()->withInput()->with('errors', ['Nama Produk tidak boleh sama per subcon']);
        // }
        
        $data = [
            'code'         => $this->request->getPost('code'),
            'name'         => $this->request->getPost('name'),
            'category'         => $this->request->getPost('category'),
            'unit_id'         => $this->request->getPost('unit_id'),
            'quantity'         => 0,
            'status'         => $this->request->getPost('status'),
            'note'         => $this->request->getPost('note'),
            'created_by'      => session()->get('user_id'),
        ];
        
        if ($this->mainProductModel->insert($data)) {
            addLogHistory(session()->get('user_id'), 'CREATE', 'main product');
            return redirect()->to('/dashboard/main_product')->with('success', 'Main Product created successfully!');
        } else {
            return redirect()->back()->withInput()->with('error', 'Failed to create main product!');
        }
    }
    
    public function update($id)
    {
        $product = $this->mainProductModel->find($id);
        if (!$product) {
            return redirect()->to('/dashboard/main_product')->with('error', 'Main Product not found!');
        }
        
        $validationRules = [
            'code'       => 'required',
            'name'       => 'required',
            'category'       => 'required',
            'unit_id'       => 'required',
        ];
        
        if (!$this->validate($validationRules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $data = [
            'code'         => $this->request->getPost('code'),
            'name'         => $this->request->getPost('name'),
            'category'         => $this->request->getPost('category'),
            'unit_id'         => $this->request->getPost('unit_id'),
            'status'         => $this->request->getPost('status'),
            'note'         => $this->request->getPost('note'),
            'updated_by'      => session()->get('user_id'),
        ];
        
        if ($this->mainProductModel->update($id, $data)) {
            addLogHistory(session()->get('user_id'), 'UPDATE', 'main product');
            return redirect()->to('/dashboard/main_product')->with('success', 'Main Product updated successfully!');
        } else {
            return redirect()->back()->withInput()->with('error', 'Failed to update main product!');
        }
    }
    
    public function delete($id)
    {
        $product = $this->mainProductModel->find($id);
        if (!$product) {
            return redirect()->to('/dashboard/main_product')->with('error', 'Main Product not found!');
        }
        $data_del1 = $this->mainBomModel->where('main_product_id',$id)->get()->getRowArray();
    //     $data_del2 = $this->transactionDetailModel->where('product_id',$id)->get()->getRowArray();
    //     $data_del3 = $this->bomModel->where('product_id',$id)->get()->getRowArray();
    //     $data_del4 = $this->checkupModel->where('product_id',$id)->get()->getRowArray();
    //     $data_del5 = $this->deliveryProductDetailModel->where('product_id',$id)->get()->getRowArray();
    //     $data_del6 = $this->materialOrderDetailModel->where('product_id',$id)->get()->getRowArray();
    //     $data_del7 = $this->productTransactionModel->where('product_id',$id)->get()->getRowArray();
    //     $data_del8 = $this->returDetailModel->where('product_id',$id)->get()->getRowArray();

        if ($data_del1) {
            return redirect()->back()->with('error', 'Data in Use');
        }
        
        if ($this->mainProductModel->delete($id)) {
            addLogHistory(session()->get('user_id'), 'DELETE', 'main_product');
            return redirect()->to('/dashboard/main_product')->with('success', 'Main Product deleted successfully!');
        } else {
            return redirect()->to('/dashboard/main_product')->with('error', 'Failed to delete main product!');
        }
    }
}