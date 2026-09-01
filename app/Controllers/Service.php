<?php

namespace App\Controllers;

use App\Models\ServiceModel;
use App\Models\PricelistModel;
use App\Models\SubconModel;
use App\Models\ProductModel;
use App\Controllers\BaseController;
use CodeIgniter\HTTP\ResponseInterface;

class Service extends BaseController
{
    protected $serviceModel;
    protected $pricelistModel;
    protected $subconModel;
    protected $productModel;
    
    public function __construct()
    {
        $this->serviceModel = new ServiceModel();
        $this->pricelistModel = new PricelistModel();
        $this->subconModel = new SubconModel();
        $this->productModel = new ProductModel();
    }
    
    public function create()
    {
        $validationRules = [
            'name' => 'required|min_length[3]|max_length[100]',
            'code' => 'required|max_length[50]',
        ];
        
        if (!$this->validate($validationRules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        if (! $this->scope()->canSeeAllSubcons()) {
            $subconId = $this->scope()->subconId();
        }else{
            $subconId = $this->request->getPost('subcon_id');
        }
        
        $data = [
            'name' => $this->request->getPost('name'),
            'code' => $this->request->getPost('code'),
            'subcon_id' => $subconId,
            'created_by'      => session()->get('user_id'),
        ];
        
        if ($this->serviceModel->insert($data)) {
            addLogHistory(session()->get('user_id'), 'CREATE', 'services');
            return redirect()->to('/dashboard/services')->with('success', 'Service created successfully!');
        } else {
            return redirect()->back()->withInput()->with('error', 'Failed to create service!');
        }
    }
    
    public function update($id)
    {
        $service = $this->serviceModel->find($id);
        if (!$service) {
            return redirect()->to('/dashboard/services')->with('error', 'Service not found!');
        }
        
        $validationRules = [
            'name' => "required|min_length[3]|max_length[100]",
            'code' => "required|max_length[50]",
            'subcon_id'     => 'required|numeric',
        ];
        
        if (!$this->validate($validationRules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        if (! $this->scope()->canSeeAllSubcons()) {
            $subconId = $this->scope()->subconId();
        }else{
            $subconId = $this->request->getPost('subcon_id');
        }
        
        $data = [
            'name' => $this->request->getPost('name'),
            'code' => $this->request->getPost('code'),
            'subcon_id' => $subconId,
            'updated_by'      => session()->get('user_id'),
        ];
        
        if ($this->serviceModel->update($id, $data)) {
            addLogHistory(session()->get('user_id'), 'UPDATE', 'services');
            return redirect()->to('/dashboard/services')->with('success', 'Service updated successfully!');
        } else {
            return redirect()->back()->withInput()->with('error', 'Failed to update service!');
        }
    }
    
    public function delete($id)
    {
        $service = $this->serviceModel->find($id);
        if (!$service) {
            return redirect()->to('/dashboard/services')->with('error', 'Service not found!');
        }
        
        $data_del1 = $this->productModel->where('service_id',$id)->get()->getRowArray();
        $data_del2 = $this->pricelistModel->where('service_id',$id)->get()->getRowArray();
        if ($data_del1 || $data_del2) {
            return redirect()->back()->with('error', 'Data in Use');
        }
        
        if ($this->serviceModel->delete($id)) {
            addLogHistory(session()->get('user_id'), 'DELETE', 'services');
            return redirect()->to('/dashboard/services')->with('success', 'Service deleted successfully!');
        } else {
            return redirect()->to('/dashboard/services')->with('error', 'Failed to delete service!');
        }
    }
}