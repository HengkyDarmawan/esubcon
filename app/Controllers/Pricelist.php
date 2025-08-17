<?php

namespace App\Controllers;

use App\Models\PricelistModel;
use App\Models\SubconModel;
use App\Controllers\BaseController;
use CodeIgniter\HTTP\ResponseInterface;

class Pricelist extends BaseController
{
    protected $pricelistModel;
    protected $subconModel;
    
    public function __construct()
    {
        $this->pricelistModel = new PricelistModel();
        $this->subconModel = new SubconModel();
    }
    
    public function create()
    {
        $validationRules = [
            'subcon_id'   => 'required|numeric',
            'price'       => 'required|decimal',
            'start_date'  => 'required|valid_date[Y-m-d]',
            'end_date'    => 'required|valid_date[Y-m-d]'
        ];
        
        if (!$this->validate($validationRules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        
        $subconId = $this->request->getPost('subcon_id');
        $startDate = $this->request->getPost('start_date');
        $endDate = $this->request->getPost('end_date');
        
        if ($endDate <= $startDate) {
            return redirect()->back()->withInput()->with('error', 'End date must be greater than start date!');
        }
        
        if ($this->checkDateOverlap($subconId, $startDate, $endDate)) {
            return redirect()->back()->withInput()->with('error', 'Date range conflicts with existing pricelist! Please choose different dates.');
        }
        
        $data = [
            'subcon_id'  => $subconId,
            'price'      => $this->request->getPost('price'),
            'start_date' => $startDate,
            'end_date'   => $endDate
        ];
        
        if ($this->pricelistModel->insert($data)) {
            addLogHistory(session()->get('user_id'), 'CREATE', 'pricelists');
            return redirect()->to('/dashboard/pricelists')->with('success', 'Pricelist created successfully!');
        } else {
            return redirect()->back()->withInput()->with('error', 'Failed to create pricelist!');
        }
    }
    
    public function update($id)
    {
        $pricelist = $this->pricelistModel->find($id);
        if (!$pricelist) {
            return redirect()->to('/dashboard/pricelists')->with('error', 'Pricelist not found!');
        }
        
        $validationRules = [
            'subcon_id'   => 'required|numeric',
            'price'       => 'required|decimal',
            'start_date'  => 'required|valid_date[Y-m-d]',
            'end_date'    => 'required|valid_date[Y-m-d]'
        ];
        
        if (!$this->validate($validationRules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        
        $subconId = $this->request->getPost('subcon_id');
        $startDate = $this->request->getPost('start_date');
        $endDate = $this->request->getPost('end_date');
        
        if ($endDate <= $startDate) {
            return redirect()->back()->withInput()->with('error', 'End date must be greater than start date!');
        }
        
        if ($this->checkDateOverlap($subconId, $startDate, $endDate, $id)) {
            return redirect()->back()->withInput()->with('error', 'Date range conflicts with existing pricelist! Please choose different dates.');
        }
        
        $data = [
            'subcon_id'  => $subconId,
            'price'      => $this->request->getPost('price'),
            'start_date' => $startDate,
            'end_date'   => $endDate
        ];
        
        if ($this->pricelistModel->update($id, $data)) {
            addLogHistory(session()->get('user_id'), 'UPDATE', 'pricelists');
            return redirect()->to('/dashboard/pricelists')->with('success', 'Pricelist updated successfully!');
        } else {
            return redirect()->back()->withInput()->with('error', 'Failed to update pricelist!');
        }
    }
    
    public function delete($id)
    {
        $pricelist = $this->pricelistModel->find($id);
        if (!$pricelist) {
            return redirect()->to('/dashboard/pricelists')->with('error', 'Pricelist not found!');
        }
        
        if ($this->pricelistModel->delete($id)) {
            addLogHistory(session()->get('user_id'), 'DELETE', 'pricelists');
            return redirect()->to('/dashboard/pricelists')->with('success', 'Pricelist deleted successfully!');
        } else {
            return redirect()->to('/dashboard/pricelists')->with('error', 'Failed to delete pricelist!');
        }
    }
    
    private function checkDateOverlap($subconId, $startDate, $endDate, $excludeId = null)
    {
        $builder = $this->pricelistModel->where('subcon_id', $subconId);
        
        if ($excludeId) {
            $builder->where('id !=', $excludeId);
        }
        
        $builder->groupStart()
                    ->where("'$startDate' BETWEEN start_date AND end_date")
                    ->orWhere("'$endDate' BETWEEN start_date AND end_date")
                    ->orWhere("start_date BETWEEN '$startDate' AND '$endDate'")
                    ->orWhere("end_date BETWEEN '$startDate' AND '$endDate'")
                ->groupEnd();
        
        return $builder->countAllResults() > 0;
    }
}