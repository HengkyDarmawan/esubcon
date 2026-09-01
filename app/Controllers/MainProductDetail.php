<?php

namespace App\Controllers;

use App\Models\MainProductModel;
use App\Models\MainProductDetailModel;
use App\Models\SubconModel;
use App\Controllers\BaseController;
use CodeIgniter\HTTP\ResponseInterface;

class MainProductDetail extends BaseController
{
    protected $mainProductModel;
    protected $mainProductDetailModel;
    protected $subconModel;
    
    public function __construct()
    {
        $this->mainProductModel = new MainProductModel();
        $this->mainProductDetailModel = new MainProductDetailModel();
        $this->subconModel = new SubconModel();
    }
    
    public function create()
    {
        $validationRules = [
            'main_product_id' => 'required',
            'subcon_id' => 'required',
        ];
        
        if (!$this->validate($validationRules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        
        $data = [
            'main_product_id'         => $this->request->getPost('main_product_id'),
            'subcon_id'         => $this->request->getPost('subcon_id'),
            'created_by'      => session()->get('user_id'),
        ];
        
        if ($this->mainProductDetailModel->insert($data)) {
            addLogHistory(session()->get('user_id'), 'CREATE', 'main_product_detail');
            return redirect()->back()->with('success', 'Main product detail created successfully!');
        } else {
            return redirect()->back()->withInput()->with('error', 'Failed to create main product detail!');
        }
    }
    
    public function update($id)
    {
        $product = $this->mainProductDetailModel->find($id);
        if (!$product) {
            return redirect()->back()->with('error', 'Main product detail not found!');
        }
        
        $validationRules = [
            'main_product_id' => 'required',
            'subcon_id' => 'required',
        ];
        
        if (!$this->validate($validationRules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $data = [
            'main_product_id'         => $this->request->getPost('main_product_id'),
            'subcon_id'         => $this->request->getPost('subcon_id'),
            'updated_by'      => session()->get('user_id'),
        ];
        
        if ($this->mainProductDetailModel->update($id, $data)) {
            addLogHistory(session()->get('user_id'), 'UPDATE', 'main_product_detail');
            return redirect()->back()->with('success', 'Main product detail updated successfully!');
        } else {
            return redirect()->back()->withInput()->with('error', 'Failed to update main product detail!');
        }
    }
    
    public function delete($id)
    {
        $product = $this->mainProductDetailModel->find($id);
        if (!$product) {
            return redirect()->back()->with('error', 'Main product detail not found!');
        }
        // $product_delete = $this->mainProductDetailModel->update($id, [
        //     'status'=>'0'
        // ]);
        $product_delete = $this->mainProductDetailModel->delete($id);

        
        if ($product_delete) {
            addLogHistory(session()->get('user_id'), 'DELETE', 'main_product_detail');
            return redirect()->back()->with('success', 'Main product detail deleted successfully!');
        } else {
            return redirect()->back()->with('error', 'Failed to delete main product detail!');
        }
    }

}