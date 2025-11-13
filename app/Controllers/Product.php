<?php

namespace App\Controllers;

use App\Models\BomModel;
use App\Models\UnitModel;
use App\Models\ProductModel;
use App\Models\MaterialModel;
use App\Models\SubconModel;
use App\Models\PricelistModel;
use App\Models\TransactionDetailModel;
use App\Controllers\BaseController;
use CodeIgniter\HTTP\ResponseInterface;

class Product extends BaseController
{
    protected $productModel;
    protected $unitModel;
    protected $bomModel;
    protected $materialModel;
    protected $subconModel;
    protected $pricelistModel;
    protected $transactionDetailModel;
    
    public function __construct()
    {
        $this->productModel = new ProductModel();
        $this->unitModel = new UnitModel();
        $this->bomModel = new BomModel();
        $this->materialModel = new MaterialModel();
        $this->subconModel = new SubconModel();
        $this->pricelistModel = new PricelistModel();
        $this->transactionDetailModel = new TransactionDetailModel();
    }
    
    public function create()
    {
        $validationRules = [
            'name'          => 'required|min_length[3]|max_length[100]',
            'code'          => 'required|max_length[50]|is_unique[products.code]',
            'unit_id'       => 'required',
            'service_id'       => 'required',
            'parent_id'     => 'permit_empty',
            'is_active'     => 'required|in_list[0,1]',
        ];
        
        if (!$this->validate($validationRules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        
        $get_check = $this->productModel
            ->getWhere([
                'name' => $this->request->getPost('name'),
                'subcon_id' => $this->request->getPost('subcon_id'),
            ])
            ->getRowArray();
        if ($get_check) {
            return redirect()->back()->withInput()->with('errors', ['Nama Produk tidak boleh sama per subcon']);
        }

        if (session()->get('main') == 0) {
            $subconId = session()->get('subcon_id');
        }else{
            $subconId = $this->request->getPost('subcon_id');
        }
        
        $data = [
            'name'         => $this->request->getPost('name'),
            'unit_id'      => $this->request->getPost('unit_id'),
            'service_id'      => $this->request->getPost('service_id'),
            'parent_id'    => $this->request->getPost('parent_id') ?: null,
            'is_active'    => $this->request->getPost('is_active'),
            'subcon_id'    => $subconId,
            'code'    => $this->request->getPost('code'),
            'qty_temporary'    => 0,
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
            'name'          => 'required|min_length[3]|max_length[100]',
            'code'          => "required|max_length[50]|is_unique[products.code,id,$id]",
            'unit_id'       => 'required',
            'service_id'       => 'required',
            'parent_id'     => 'permit_empty',
            'is_active'     => 'required|in_list[0,1]',
        ];
        
        if (!$this->validate($validationRules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        if (session()->get('main') == 0) {
            $subconId = session()->get('subcon_id');
        }else{
            $subconId = $this->request->getPost('subcon_id');
        }
        
        $data = [
            'code'         => $this->request->getPost('code'),
            'name'         => $this->request->getPost('name'),
            'unit_id'      => $this->request->getPost('unit_id'),
            'service_id'      => $this->request->getPost('service_id'),
            'parent_id'    => $this->request->getPost('parent_id') ?: null,
            'is_active'    => $this->request->getPost('is_active'),
            'subcon_id'    => $subconId,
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
            $data_del1 = $this->pricelistModel->where('product_id',$id)->get()->getRowArray();
            $data_del2 = $this->transactionDetailModel->where('product_id',$id)->get()->getRowArray();

            if ($data_del1 || $data_del2) {
                return redirect()->back()->with('error', 'Data in Use');
            }
            return redirect()->to('/dashboard/products')->with('error', 'Product not found!');
        }
        
        if ($this->productModel->delete($id)) {
            addLogHistory(session()->get('user_id'), 'DELETE', 'products');
            return redirect()->to('/dashboard/products')->with('success', 'Product deleted successfully!');
        } else {
            return redirect()->to('/dashboard/products')->with('error', 'Failed to delete product!');
        }
    }

    public function createBom($productCode)
    {
        $validationRules = [
            'material_id'       => 'required|numeric',
            'material_quantity' => 'required|numeric|greater_than[0]',
        ];

        if (!$this->validate($validationRules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $product = $this->productModel->where('code', $productCode)->first();
        if (!$product) {
            return redirect()->back()->with('error', 'Product not found!');
        }

        $existingBom = $this->bomModel->where([
            'product_id'  => $product['id'],
            'material_id' => $this->request->getPost('material_id')
        ])->first();

        if ($existingBom) {
            return redirect()->back()->with('error', 'BOM for this material already exists!');
        }

        $data = [
            'product_id'        => $product['id'],
            'material_id'       => $this->request->getPost('material_id'),
            'material_quantity' => $this->request->getPost('material_quantity')
        ];

        if ($this->bomModel->insert($data)) {
            addLogHistory(session()->get('user_id'), 'CREATE', 'boms');
            return redirect()->back()->with('success', 'BOM created successfully!');
        }

        return redirect()->back()->withInput()->with('error', 'Failed to create BOM!');
    }

    public function updateBom($productCode, $bomId)
    {
        $product = $this->productModel->where('code', $productCode)->first();
        if (!$product) {
            return redirect()->back()->with('error', 'Product not found!');
        }

        $bom = $this->bomModel->where([
            'id'         => $bomId,
            'product_id' => $product['id']
        ])->first();

        if (!$bom) {
            return redirect()->back()->with('error', 'BOM not found!');
        }

        $validationRules = [
            'material_id'       => 'required|numeric',
            'material_quantity' => 'required|numeric|greater_than[0]',
        ];

        if (!$this->validate($validationRules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $existingBom = $this->bomModel->where([
            'product_id'  => $product['id'],
            'material_id' => $this->request->getPost('material_id'),
        ])->where('id !=', $bomId)->first();

        if ($existingBom) {
            return redirect()->back()->with('error', 'BOM for this material already exists!');
        }

        $data = [
            'material_id'       => $this->request->getPost('material_id'),
            'material_quantity' => $this->request->getPost('material_quantity')
        ];

        if ($this->bomModel->update($bomId, $data)) {
            addLogHistory(session()->get('user_id'), 'UPDATE', 'boms');
            return redirect()->to(route_to('dashboard.product.boms', $productCode))
                            ->with('success', 'BOM updated successfully!');
        }

        return redirect()->back()->withInput()->with('error', 'Failed to update BOM!');
    }

    public function deleteBom($productCode, $bomId)
    {
        $product = $this->productModel->where('code', $productCode)->first();
        if (!$product) {
            return redirect()->back()->with('error', 'Product not found!');
        }

        $bom = $this->bomModel->where([
            'id'         => $bomId,
            'product_id' => $product['id']
        ])->first();

        if (!$bom) {
            return redirect()->back()->with('error', 'BOM not found!');
        }

        if ($this->bomModel->delete($bomId)) {
            addLogHistory(session()->get('user_id'), 'DELETE', 'boms');
            return redirect()->to(route_to('dashboard.product.boms', $productCode))
                            ->with('success', 'BOM deleted successfully!');
        }

        return redirect()->back()->with('error', 'Failed to delete BOM!');
    }
}