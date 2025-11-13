<?php

namespace App\Controllers;

use App\Models\UnitModel;
use App\Models\ProductModel;
use App\Models\MaterialModel;
use App\Controllers\BaseController;
use CodeIgniter\HTTP\ResponseInterface;

class Unit extends BaseController
{
    protected $unitModel;
    protected $productModel;
    protected $materialModel;
    
    public function __construct()
    {
        $this->unitModel = new UnitModel();
        $this->productModel = new ProductModel();
        $this->materialModel = new MaterialModel();
    }
    
    public function create()
    {
        $validationRules = [
            'name' => 'required|max_length[50]|is_unique[units.name]'
        ];
        
        if (!$this->validate($validationRules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        
        $data = [
            'name' => $this->request->getPost('name')
        ];
        
        if ($this->unitModel->insert($data)) {
            addLogHistory(session()->get('user_id'), 'CREATE', 'units');
            return redirect()->to('/dashboard/units')->with('success', 'Unit created successfully!');
        } else {
            return redirect()->back()->withInput()->with('error', 'Failed to create unit!');
        }
    }
    
    public function update($id)
    {
        $unit = $this->unitModel->find($id);
        if (!$unit) {
            return redirect()->to('/dashboard/units')->with('error', 'Unit not found!');
        }
        
        $validationRules = [
            'name' => "required|max_length[50]|is_unique[units.name,id,$id]"
        ];
        
        if (!$this->validate($validationRules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        
        $data = [
            'name' => $this->request->getPost('name')
        ];
        
        if ($this->unitModel->update($id, $data)) {
            addLogHistory(session()->get('user_id'), 'UPDATE', 'units');
            return redirect()->to('/dashboard/units')->with('success', 'Unit updated successfully!');
        } else {
            return redirect()->back()->withInput()->with('error', 'Failed to update unit!');
        }
    }
    
    public function delete($id)
    {
        $unit = $this->unitModel->find($id);
        if (!$unit) {
            $data_del1 = $this->productModel->where('unit_id',$id)->get()->getRowArray();
            $data_del2 = $this->materialModel->where('unit_id',$id)->get()->getRowArray();

            if ($data_del1 || $data_del2) {
                return redirect()->back()->with('error', 'Data in Use');
            }
            return redirect()->to('/dashboard/units')->with('error', 'Unit not found!');
        }
        
        if ($this->unitModel->delete($id)) {
            addLogHistory(session()->get('user_id'), 'DELETE', 'units');
            return redirect()->to('/dashboard/units')->with('success', 'Unit deleted successfully!');
        } else {
            return redirect()->to('/dashboard/units')->with('error', 'Failed to delete unit!');
        }
    }
}