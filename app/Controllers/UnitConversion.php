<?php

namespace App\Controllers;

use App\Models\UnitModel;
use App\Models\UnitConversionModel;
use App\Controllers\BaseController;
use CodeIgniter\HTTP\ResponseInterface;

class UnitConversion extends BaseController
{
    protected $unitConversionModel;
    protected $unitModel;
    
    public function __construct()
    {
        $this->unitConversionModel = new UnitConversionModel();
        $this->unitModel = new UnitModel();
    }
    
    public function create($unitId)
    {
        $unit = $this->unitModel->find($unitId);
        if (!$unit) {
            return redirect()->to('/dashboard/units')->with('error', 'Unit not found!');
        }

        $validationRules = [
            'unit_id2' => 'required|is_natural_no_zero',
            'ratio' => 'required|decimal',
            'ratio2' => 'required|decimal'
        ];
        
        if (!$this->validate($validationRules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        
        $existingConversion = $this->unitConversionModel
            ->where('unit_id', $unitId)
            ->where('unit_id2', $this->request->getPost('unit_id2'))
            ->first();
            
        if ($existingConversion) {
            return redirect()->back()->withInput()->with('error', 'Unit conversion already exists!');
        }
        
        $data = [
            'unit_id' => $unitId,
            'unit_id2' => $this->request->getPost('unit_id2'),
            'ratio' => $this->request->getPost('ratio'),
            'ratio2' => $this->request->getPost('ratio2')
        ];
        
        if ($this->unitConversionModel->insert($data)) {
            addLogHistory(session()->get('user_id'), 'CREATE', 'unit_conversions');
            return redirect()->to('/dashboard/units/' . $unitId . '/conversion')->with('success', 'Unit conversion created successfully!');
        } else {
            return redirect()->back()->withInput()->with('error', 'Failed to create unit conversion!');
        }
    }
    
    public function update($unitId, $id)
    {
        $unit = $this->unitModel->find($unitId);
        if (!$unit) {
            return redirect()->to('/dashboard/units')->with('error', 'Unit not found!');
        }
        
        $unitConversion = $this->unitConversionModel->find($id);
        if (!$unitConversion) {
            return redirect()->to('/dashboard/units/' . $unitId . '/conversion')->with('error', 'Unit conversion not found!');
        }
        
        $validationRules = [
            'unit_id2' => 'required|is_natural_no_zero',
            'ratio' => 'required|decimal',
            'ratio2' => 'required|decimal'
        ];
        
        if (!$this->validate($validationRules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        
        $existingConversion = $this->unitConversionModel
            ->where('unit_id', $unitId)
            ->where('unit_id2', $this->request->getPost('unit_id2'))
            ->where('id !=', $id)
            ->first();
            
        if ($existingConversion) {
            return redirect()->back()->withInput()->with('error', 'Unit conversion already exists!');
        }
        
        $data = [
            'unit_id2' => $this->request->getPost('unit_id2'),
            'ratio' => $this->request->getPost('ratio'),
            'ratio2' => $this->request->getPost('ratio2')
        ];
        
        if ($this->unitConversionModel->update($id, $data)) {
            addLogHistory(session()->get('user_id'), 'UPDATE', 'unit_conversions');
            return redirect()->to('/dashboard/units/' . $unitId . '/conversion')->with('success', 'Unit conversion updated successfully!');
        } else {
            return redirect()->back()->withInput()->with('error', 'Failed to update unit conversion!');
        }
    }
    
    public function delete($unitId, $id)
    {
        $unit = $this->unitModel->find($unitId);
        if (!$unit) {
            return redirect()->to('/dashboard/units')->with('error', 'Unit not found!');
        }
        
        $unitConversion = $this->unitConversionModel->find($id);
        if (!$unitConversion) {
            return redirect()->to('/dashboard/units/' . $unitId . '/conversion')->with('error', 'Unit conversion not found!');
        }
        
        if ($this->unitConversionModel->delete($id)) {
            addLogHistory(session()->get('user_id'), 'DELETE', 'unit_conversions');
            return redirect()->to('/dashboard/units/' . $unitId . '/conversion')->with('success', 'Unit conversion deleted successfully!');
        } else {
            return redirect()->to('/dashboard/units/' . $unitId . '/conversion')->with('error', 'Failed to delete unit conversion!');
        }
    }
}