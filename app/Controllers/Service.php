<?php

namespace App\Controllers;

use App\Models\ServiceModel;
use App\Models\PricelistModel;
use App\Models\SubconModel;
use App\Controllers\BaseController;
use CodeIgniter\HTTP\ResponseInterface;

class Service extends BaseController
{
    protected $serviceModel;
    protected $pricelistModel;
    protected $subconModel;
    
    public function __construct()
    {
        $this->serviceModel = new ServiceModel();
        $this->pricelistModel = new PricelistModel();
        $this->subconModel = new SubconModel();
    }
    
    public function create()
    {
        $validationRules = [
            'name' => 'required|min_length[3]|max_length[100]|is_unique[services.name]',
            'pricelist_id' => 'required|numeric',
            'subcon_id'   => 'required|numeric',
        ];
        
        if (!$this->validate($validationRules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        
        $data = [
            'name' => $this->request->getPost('name'),
            'pricelist_id' => $this->request->getPost('pricelist_id'),
            'subcon_id' => $this->request->getPost('subcon_id'),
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
            'name' => "required|min_length[3]|max_length[100]|is_unique[services.name,id,$id]",
            'pricelist_id' => 'required|numeric',
            'subcon_id'     => 'required|numeric',
        ];
        
        if (!$this->validate($validationRules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        
        $data = [
            'name' => $this->request->getPost('name'),
            'pricelist_id' => $this->request->getPost('pricelist_id'),
            'subcon_id' => $this->request->getPost('subcon_id'),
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
        
        if ($this->serviceModel->delete($id)) {
            addLogHistory(session()->get('user_id'), 'DELETE', 'services');
            return redirect()->to('/dashboard/services')->with('success', 'Service deleted successfully!');
        } else {
            return redirect()->to('/dashboard/services')->with('error', 'Failed to delete service!');
        }
    }
}