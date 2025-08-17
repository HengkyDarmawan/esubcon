<?php

namespace App\Controllers;

use App\Models\ProductModel;
use App\Models\UnitModel;
use App\Models\PricelistModel;
use App\Controllers\BaseController;
use CodeIgniter\HTTP\ResponseInterface;

class Product extends BaseController
{
    protected $productModel;
    protected $unitModel;
    protected $pricelistModel;
    
    public function __construct()
    {
        $this->productModel = new ProductModel();
        $this->unitModel = new UnitModel();
        $this->pricelistModel = new PricelistModel();
    }
    
    public function create()
    {
        $validationRules = [
            'name'          => 'required|min_length[3]|max_length[100]',
            'unit_id'       => 'required|numeric',
            'pricelist_id'  => 'required|numeric',
            'parent_id'     => 'permit_empty|numeric',
            'is_active'     => 'required|in_list[0,1]'
        ];
        
        if (!$this->validate($validationRules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        
        $data = [
            'name'         => $this->request->getPost('name'),
            'unit_id'      => $this->request->getPost('unit_id'),
            'pricelist_id' => $this->request->getPost('pricelist_id'),
            'parent_id'    => $this->request->getPost('parent_id') ?: null,
            'is_active'    => $this->request->getPost('is_active')
        ];
        
        if ($this->productModel->insert($data)) {
            addLogHistory(session()->get('user_id'), 'CREATE', 'products');
            return redirect()->to('/dashboard/products')->with('success', 'Product created successfully!');
        } else {
            return redirect()->back()->withInput()->with('error', 'Failed to create product!');
        }
    }
    
    public function update($id)
    {
        $product = $this->productModel->find($id);
        if (!$product) {
            return redirect()->to('/dashboard/products')->with('error', 'Product not found!');
        }
        
        $validationRules = [
            'code'          => 'required|min_length[3]|max_length[20]',
            'name'          => 'required|min_length[3]|max_length[100]',
            'unit_id'       => 'required|numeric',
            'pricelist_id'  => 'required|numeric',
            'parent_id'     => 'permit_empty|numeric',
            'is_active'     => 'required|in_list[0,1]'
        ];
        
        if (!$this->validate($validationRules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        
        $data = [
            'code'         => $this->request->getPost('code'),
            'name'         => $this->request->getPost('name'),
            'unit_id'      => $this->request->getPost('unit_id'),
            'pricelist_id' => $this->request->getPost('pricelist_id'),
            'parent_id'    => $this->request->getPost('parent_id') ?: null,
            'is_active'    => $this->request->getPost('is_active')
        ];
        
        if ($this->productModel->update($id, $data)) {
            addLogHistory(session()->get('user_id'), 'UPDATE', 'products');
            return redirect()->to('/dashboard/products')->with('success', 'Product updated successfully!');
        } else {
            return redirect()->back()->withInput()->with('error', 'Failed to update product!');
        }
    }
    
    public function delete($id)
    {
        $product = $this->productModel->find($id);
        if (!$product) {
            return redirect()->to('/dashboard/products')->with('error', 'Product not found!');
        }
        
        $hasChildren = $this->productModel->where('parent_id', $id)->countAllResults();
        if ($hasChildren > 0) {
            return redirect()->to('/dashboard/products')->with('error', 'Cannot delete product that has child products!');
        }
        
        if ($this->productModel->delete($id)) {
            addLogHistory(session()->get('user_id'), 'DELETE', 'products');
            return redirect()->to('/dashboard/products')->with('success', 'Product deleted successfully!');
        } else {
            return redirect()->to('/dashboard/products')->with('error', 'Failed to delete product!');
        }
    }
}