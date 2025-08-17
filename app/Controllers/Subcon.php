<?php

namespace App\Controllers;

use App\Models\SubconModel;
use App\Models\UserModel;
use App\Controllers\BaseController;
use CodeIgniter\HTTP\ResponseInterface;

class Subcon extends BaseController
{
    protected $subconModel;
    protected $userModel;
    
    public function __construct()
    {
        $this->subconModel = new SubconModel();
        $this->userModel = new UserModel();
    }
    
    public function create()
    {
        $validationRules = [
            'name' => 'required|min_length[3]|max_length[100]',
            'email' => 'required|valid_email|is_unique[subcons.email]',
            'phone' => 'required|numeric',
            'address' => 'required',
            'user_id' => 'required|numeric|is_not_unique[users.id]'
        ];
        
        if (!$this->validate($validationRules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        
        $data = [
            'name' => $this->request->getPost('name'),
            'email' => $this->request->getPost('email'),
            'phone' => $this->request->getPost('phone'),
            'address' => $this->request->getPost('address'),
            'user_id' => $this->request->getPost('user_id')
        ];
        
        if ($this->subconModel->insert($data)) {
            addLogHistory(session()->get('user_id'), 'CREATE', 'subcons');
            return redirect()->to('/dashboard/subcons')->with('success', 'Subcon created successfully!');
        } else {
            return redirect()->back()->withInput()->with('error', 'Failed to create subcontractor!');
        }
    }
    
    public function update($id)
    {
        $subcon = $this->subconModel->find($id);
        if (!$subcon) {
            return redirect()->to('/dashboard/subcons')->with('error', 'Subcon not found!');
        }
        
        $validationRules = [
            'name' => 'required|min_length[3]|max_length[100]',
            'email' => "required|valid_email|is_unique[subcons.email,id,$id]",
            'phone' => 'required|min_length[10]|max_length[15]',
            'address' => 'required|min_length[10]',
            'user_id' => 'required|numeric|is_not_unique[users.id]'
        ];
        
        if (!$this->validate($validationRules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        
        $data = [
            'name' => $this->request->getPost('name'),
            'email' => $this->request->getPost('email'),
            'phone' => $this->request->getPost('phone'),
            'address' => $this->request->getPost('address'),
            'user_id' => $this->request->getPost('user_id')
        ];
        
        if ($this->subconModel->update($id, $data)) {
            addLogHistory(session()->get('user_id'), 'UPDATE', 'subcons');
            return redirect()->to('/dashboard/subcons')->with('success', 'Subcon updated successfully!');
        } else {
            return redirect()->back()->withInput()->with('error', 'Failed to update subcontractor!');
        }
    }
    
    public function delete($id)
    {
        $subcon = $this->subconModel->find($id);
        if (!$subcon) {
            return redirect()->to('/dashboard/subcons')->with('error', 'Subcon not found!');
        }
        
        if ($this->subconModel->delete($id)) {
            addLogHistory(session()->get('user_id'), 'DELETE', 'subcons');
            return redirect()->to('/dashboard/subcons')->with('success', 'Subcon deleted successfully!');
        } else {
            return redirect()->to('/dashboard/subcons')->with('error', 'Failed to delete subcontractor!');
        }
    }
}