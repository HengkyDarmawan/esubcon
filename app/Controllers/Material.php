<?php

namespace App\Controllers;

use App\Models\MaterialModel;
use App\Models\UnitModel;
use App\Controllers\BaseController;
use CodeIgniter\HTTP\ResponseInterface;

class Material extends BaseController
{
    protected $materialModel;
    protected $unitModel;
    
    public function __construct()
    {
        $this->materialModel = new MaterialModel();
        $this->unitModel = new UnitModel();
    }
    
    public function create()
    {
        $validationRules = [
            'name' => 'required|max_length[50]',
            'unit_id' => 'required|integer|is_not_unique[units.id]'
        ];
        
        if (!$this->validate($validationRules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        
        $data = [
            'name' => $this->request->getPost('name'),
            'unit_id' => $this->request->getPost('unit_id')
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
            'unit_id' => 'required|integer|is_not_unique[units.id]'
        ];
        
        if (!$this->validate($validationRules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        
        $data = [
            'name' => $this->request->getPost('name'),
            'unit_id' => $this->request->getPost('unit_id')
        ];
        
        if ($this->materialModel->update($id, $data)) {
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