<?php

namespace App\Controllers;

use App\Models\MaterialModel;
use App\Models\UnitModel;
use App\Models\SubconModel;
use App\Models\MaterialOrderDetailModel;
use App\Models\PricelistModel;
use App\Models\MaterialTransactionModel;
use App\Controllers\BaseController;
use CodeIgniter\HTTP\ResponseInterface;

class Material extends BaseController
{
    protected $materialModel;
    protected $unitModel;
    protected $subconModel;
    protected $materialOrderDetailModel;
    protected $pricelistModel;
    protected $materialTransactionModel;
    
    public function __construct()
    {
        $this->materialModel = new MaterialModel();
        $this->unitModel = new UnitModel();
        $this->subconModel = new SubconModel();
        $this->materialOrderDetailModel = new MaterialOrderDetailModel();
        $this->pricelistModel = new PricelistModel();
        $this->materialTransactionModel = new MaterialTransactionModel();
    }
    
    public function create()
    {
        $validationRules = [
            'code' => 'required|max_length[50]|is_unique[materials.code]',
            'name' => 'required|max_length[50]',
            'unit_id' => 'required|integer|is_not_unique[units.id]',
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
            'code' => $this->request->getPost('code'),
            'name' => $this->request->getPost('name'),
            'unit_id' => $this->request->getPost('unit_id'),
            'subcon_id' => $subconId,
            'qty_temporary' => 0,
        ];
        
        if ($this->materialModel->insert($data)) {
            addLogHistory(session()->get('user_id'), 'CREATE', 'materials');
            return redirect()->to('/dashboard/materials')->with('success', 'Material created successfully!');
        } else {
            return redirect()->back()->withInput()->with('error', 'Failed to create material!');
        }
    }
    
    public function update($id)
    {
        $material = $this->materialModel->find($id);
        if (!$material) {
            return redirect()->to('/dashboard/materials')->with('error', 'Material not found!');
        }
        
        $validationRules = [
            'name' => "required|max_length[50]",
            'code' => "required|max_length[50]|is_unique[materials.code,id,$id]",
            'unit_id' => 'required|integer|is_not_unique[units.id]',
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
            'code' => $this->request->getPost('code'),
            'name' => $this->request->getPost('name'),
            'unit_id' => $this->request->getPost('unit_id'),
            'subcon_id' => $subconId,
        ];
        
        if ($this->materialModel->update($id, $data)) {
        // echo json_encode($this->materialModel->update($id, $data));die;
            addLogHistory(session()->get('user_id'), 'UPDATE', 'materials');
            return redirect()->to('/dashboard/materials')->with('success', 'Material updated successfully!');
        } else {
            return redirect()->back()->withInput()->with('error', 'Failed to update material!');
        }
    }
    
    public function delete($id)
    {
        $material = $this->materialModel->find($id);
        if (!$material) {
            $data_del1 = $this->materialOrderDetailModel->where('material_id',$id)->get()->getRowArray();
            $data_del2 = $this->pricelistModel->where('material_id',$id)->get()->getRowArray();
            $data_del3 = $this->materialTransactionModel->where('material_id',$id)->get()->getRowArray();

            if ($data_del1 || $data_del2 || $data_del3) {
                return redirect()->back()->with('error', 'Data in Use');
            }
            
            return redirect()->to('/dashboard/materials')->with('error', 'Material not found!');
        }
        
        if ($this->materialModel->delete($id)) {
            addLogHistory(session()->get('user_id'), 'DELETE', 'materials');
            return redirect()->to('/dashboard/materials')->with('success', 'Material deleted successfully!');
        } else {
            return redirect()->to('/dashboard/materials')->with('error', 'Failed to delete material!');
        }
    }
}