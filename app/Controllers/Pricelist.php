<?php

namespace App\Controllers;

use App\Models\PricelistModel;
use App\Controllers\BaseController;
use CodeIgniter\HTTP\ResponseInterface;

class Pricelist extends BaseController
{
    protected $pricelistModel;
    
    public function __construct()
    {
        $this->pricelistModel = new PricelistModel();
    }
    
    public function create()
    {
        $validationRules = [
            'price'       => 'required|decimal',
            'code'       => 'required',
            'subcon_id'       => 'required',
            'start_date'  => 'required|valid_date[Y-m-d]',
            'end_date'    => 'required|valid_date[Y-m-d]',
            'berat_bahan_pcs'       => 'required|decimal',
            'harga_proses_pcs'       => 'required|decimal',
            'harga_check'       => 'required|decimal',
            'harga_pack'       => 'required|decimal',
            'harga_reject'       => 'required|decimal',
            'oh_cost'       => 'required|decimal'
        ];
        
        if (!$this->validate($validationRules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        
        $startDate = $this->request->getPost('start_date');
        $endDate = $this->request->getPost('end_date');
        
        // if ($endDate <= $startDate) {
        //     return redirect()->back()->withInput()->with('error', 'End date must be greater than start date!');
        // }
        
        // if ($this->checkDateOverlap($subconId, $startDate, $endDate)) {
        //     return redirect()->back()->withInput()->with('error', 'Date range conflicts with existing pricelist! Please choose different dates.');
        // }
        
        $data = [
            'price'      => $this->request->getPost('price'),
            'code'      => $this->request->getPost('code'),
            'subcon_id'      => $this->request->getPost('subcon_id'),
            'start_date' => $startDate,
            'end_date'   => $endDate,
            'berat_bahan_pcs'      => $this->request->getPost('berat_bahan_pcs'),
            'harga_material_pcs_incld_waste_5'      => $this->request->getPost('harga_material_pcs_incld_waste_5'),
            'harga_proses_pcs'      => $this->request->getPost('harga_proses_pcs'),
            'harga_check'      => $this->request->getPost('harga_check'),
            'harga_pack'      => $this->request->getPost('harga_pack'),
            'harga_reject'      => $this->request->getPost('harga_reject'),
            'oh_cost'      => $this->request->getPost('oh_cost'),
            'total_price_per_pcs'      => $this->request->getPost('total_price_per_pcs'),
            'grand_total_price_per_pcs'      => $this->request->getPost('grand_total_price_per_pcs'),
            'product_id'      => $this->request->getPost('product_id'),
            'material_id'      => $this->request->getPost('material_id'),
        ];
        
        if ($this->pricelistModel->insert($data)) {
            addLogHistory(session()->get('user_id'), 'CREATE', 'pricelists');
            return redirect()->to('/dashboard/pricelists')->with('success', 'Pricelist created successfully!');
        echo json_encode($this->request->getPost());die;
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
            'price'       => 'required|decimal',
            'code'       => 'required',
            'subcon_id'       => 'required',
            'start_date'  => 'required|valid_date[Y-m-d]',
            'end_date'    => 'required|valid_date[Y-m-d]',
            'berat_bahan_pcs'       => 'required|decimal',
            'harga_proses_pcs'       => 'required|decimal',
            'harga_check'       => 'required|decimal',
            'harga_pack'       => 'required|decimal',
            'harga_reject'       => 'required|decimal',
            'oh_cost'       => 'required|decimal',
            'grand_total_price_per_pcs'       => 'required|decimal',
        ];
        
        if (!$this->validate($validationRules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        
        $startDate = $this->request->getPost('start_date');
        $endDate = $this->request->getPost('end_date');
        
        // if ($endDate <= $startDate) {
        //     return redirect()->back()->withInput()->with('error', 'End date must be greater than start date!');
        // }
        
        // if ($this->checkDateOverlap($subconId, $startDate, $endDate, $id)) {
        //     return redirect()->back()->withInput()->with('error', 'Date range conflicts with existing pricelist! Please choose different dates.');
        // }
        
        $data = [
            'price'      => $this->request->getPost('price'),
            'code'      => $this->request->getPost('code'),
            'subcon_id'      => $this->request->getPost('subcon_id'),
            'start_date' => $startDate,
            'end_date'   => $endDate,
            'berat_bahan_pcs'      => $this->request->getPost('berat_bahan_pcs'),
            'harga_material_pcs_incld_waste_5'      => $this->request->getPost('harga_material_pcs_incld_waste_5'),
            'harga_proses_pcs'      => $this->request->getPost('harga_proses_pcs'),
            'harga_check'      => $this->request->getPost('harga_check'),
            'harga_pack'      => $this->request->getPost('harga_pack'),
            'harga_reject'      => $this->request->getPost('harga_reject'),
            'oh_cost'      => $this->request->getPost('oh_cost'),
            'total_price_per_pcs'      => $this->request->getPost('total_price_per_pcs'),
            'grand_total_price_per_pcs'      => $this->request->getPost('grand_total_price_per_pcs'),
            'product_id'      => $this->request->getPost('product_id') ? $this->request->getPost('product_id') : null,
            'material_id'      => $this->request->getPost('material_id') ? $this->request->getPost('material_id') : null,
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