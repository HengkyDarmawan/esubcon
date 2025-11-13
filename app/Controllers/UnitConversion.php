<?php

namespace App\Controllers;

use App\Models\UnitModel;
use App\Models\UnitConversionModel;
use App\Models\ProductModel;
use App\Models\MaterialModel;
use App\Controllers\BaseController;
use CodeIgniter\HTTP\ResponseInterface;

class UnitConversion extends BaseController
{
    protected $unitConversionModel;
    protected $unitModel;
    protected $productModel;
    protected $materialModel;
    
    public function __construct()
    {
        $this->unitConversionModel = new UnitConversionModel();
        $this->unitModel = new UnitModel();
        $this->productModel = new ProductModel();
        $this->materialModel = new MaterialModel();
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
            return redirect()->back()->withInput()->with('success', 'Unit conversion created successfully!');
        } else {
            return redirect()->back()->withInput()->with('error', 'Failed to create unit conversion!');
        }
    }
    
    public function update($id)
    {   
        $validationRules = [
            'unit_id' => 'required|is_natural_no_zero',
            'unit_id2' => 'required|is_natural_no_zero',
            'ratio' => 'required|decimal',
            'ratio2' => 'required|decimal'
        ];
        
        if (!$this->validate($validationRules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        // $existingConversion = $this->unitConversionModel
        //     ->where('unit_id', $this->request->getPost('unit_id'))
        //     ->where('unit_id2', $this->request->getPost('unit_id2'))
        //     ->where('id !=', $id)
        //     ->first();
            
        // if ($existingConversion) {
        //     return redirect()->back()->withInput()->with('error', 'Unit conversion already exists!');
        // }
        
        $data = [
            'unit_id' => $this->request->getPost('unit_id'),
            'unit_id2' => $this->request->getPost('unit_id2'),
            'ratio' => $this->request->getPost('ratio'),
            'ratio2' => $this->request->getPost('ratio2')
        ];
        
        if ($this->unitConversionModel->update($id, $data)) {
            addLogHistory(session()->get('user_id'), 'UPDATE', 'unit_conversions');
            return redirect()->back()->withInput()->with('success', 'Unit conversion updated successfully!');
        } else {
            return redirect()->back()->withInput()->with('error', 'Failed to update unit conversion!');
        }
    }
    
    public function delete($id)
    {
        $unitConversion = $this->unitConversionModel->find($id);
        if (!$unitConversion) {
            $data_del1 = $this->productModel->where('unit_id',$unitConversion['unit_id'])->get()->getRowArray();
            $data_del2 = $this->materialModel->where('unit_id',$unitConversion['unit_id'])->get()->getRowArray();
            $data_del3 = $this->productModel->where('unit_id',$unitConversion['unit_id2'])->get()->getRowArray();
            $data_del4 = $this->materialModel->where('unit_id',$unitConversion['unit_id2'])->get()->getRowArray();

            if ($data_del1 || $data_del2 || $data_del3 || $data_del4) {
                return redirect()->back()->with('error', 'Data in Use');
            }
            return redirect()->back()->withInput()->with('error', 'Unit conversion not found!');
        }
        
        if ($this->unitConversionModel->delete($id)) {
            addLogHistory(session()->get('user_id'), 'DELETE', 'unit_conversions');
            return redirect()->back()->withInput()->with('success', 'Unit conversion deleted successfully!');
        } else {
            return redirect()->back()->withInput()->with('error', 'Failed to delete unit conversion!');
        }
    }
}