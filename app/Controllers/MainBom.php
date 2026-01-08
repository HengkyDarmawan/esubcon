<?php

namespace App\Controllers;

use App\Models\MainProductModel;
use App\Models\MainBomModel;
use App\Models\MainBomDetailModel;
use App\Models\SubconModel;
use App\Controllers\BaseController;
use CodeIgniter\HTTP\ResponseInterface;

class MainBom extends BaseController
{
    protected $mainProductModel;
    protected $mainBomModel;
    protected $mainBomDetailModel;
    protected $subconModel;
    
    public function __construct()
    {
        $this->mainProductModel = new MainProductModel();
        $this->mainBomModel = new MainBomModel();
        $this->mainBomDetailModel = new MainBomDetailModel();
        $this->subconModel = new SubconModel();
    }
    
    public function create()
    {
        $validationRules = [
            'main_product_id' => 'required',
            'code' => 'required',
            'date' => 'required',
            'subcon_id' => 'required',
            'expired_date' => 'required',
            'status' => 'required',
        ];
        
        if (!$this->validate($validationRules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        
        // $get_check = $this->mainBomModel->getWhere([
        //         'code' => $this->request->getPost('code'),
        //         'subcon_id' => $this->request->getPost('subcon_id'),
        //     ])
        //     ->getRowArray();
        // if ($get_check) {
        //     return redirect()->back()->withInput()->with('errors', ['Code Bom tidak boleh sama per subcon']);
        // }
        
        $data = [
            'main_product_id'         => $this->request->getPost('main_product_id'),
            'code'         => $this->request->getPost('code'),
            'date'         => $this->request->getPost('date'),
            'subcon_id'         => $this->request->getPost('subcon_id'),
            'price'         => 0,
            'note '         => $this->request->getPost('note '),
            'expired_date'         => $this->request->getPost('expired_date'),
            'status'         => $this->request->getPost('status'),
            'created_by'      => session()->get('user_id'),
        ];
        
        $insert = $this->mainBomModel->insert($data);
        if ($insert) {
            $id_bom = $this->mainBomModel->where('id',$insert)->first()['id'];
            foreach ($this->request->getPost('main_material_id') as $key => $value) {
                if ($this->request->getPost('name')[$key] != null) {
                    $data_detail = [
                        'main_bom_id' => $id_bom,
                        'main_product_id' => $this->request->getPost('main_material_id')[$key] ,
                        'name' => $this->request->getPost('name')[$key] ,
                        'quantity' => $this->request->getPost('quantity')[$key] ,
                        'unit_id' => $this->request->getPost('unit_id')[$key] ,
                    ];
                    $this->mainBomDetailModel->insert($data_detail);
                }
            }

            addLogHistory(session()->get('user_id'), 'CREATE', 'main_bom');
            return redirect()->to('/dashboard/main_bom')->with('success', 'Main bom created successfully!');
        } else {
            return redirect()->back()->withInput()->with('error', 'Failed to create main bom!');
        }
    }
    
    public function update($id)
    {
        $product = $this->mainBomModel->find($id);
        if (!$product) {
            return redirect()->to('/dashboard/main_bom')->with('error', 'Main bom not found!');
        }
        
        $validationRules = [
            'main_product_id' => 'required',
            'code' => 'required',
            'date' => 'required',
            'subcon_id' => 'required',
            'expired_date' => 'required',
        ];
        
        if (!$this->validate($validationRules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $data = [
            'main_product_id'         => $this->request->getPost('main_product_id'),
            'code'         => $this->request->getPost('code'),
            'date'         => $this->request->getPost('date'),
            'subcon_id'         => $this->request->getPost('subcon_id'),
            'price'         => 0,
            'note '         => $this->request->getPost('note '),
            'status'         => $this->request->getPost('status'),
            'expired_date'         => $this->request->getPost('expired_date'),
            'updated_by'      => session()->get('user_id'),
        ];
        
        if ($this->mainBomModel->update($id, $data)) {
            addLogHistory(session()->get('user_id'), 'UPDATE', 'main_bom');
            return redirect()->to('/dashboard/main_bom')->with('success', 'Main bom updated successfully!');
        } else {
            return redirect()->back()->withInput()->with('error', 'Failed to update main bom!');
        }
    }
    
    public function delete($id)
    {
        $product = $this->mainBomModel->find($id);
        if (!$product) {
            return redirect()->to('/dashboard/main_bom')->with('error', 'Main bom not found!');
        }
        $data_del1 = $this->mainBomDetailModel->where('main_bom_id',$id)->get()->getRowArray();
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
        
        if ($this->mainBomModel->delete($id)) {
            addLogHistory(session()->get('user_id'), 'DELETE', 'main_product');
            return redirect()->to('/dashboard/main_bom')->with('success', 'Main bom deleted successfully!');
        } else {
            return redirect()->to('/dashboard/main_bom')->with('error', 'Failed to delete main bom!');
        }
    }
}