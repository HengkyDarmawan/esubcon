<?php

namespace App\Controllers;

use App\Models\RoleModel;
use App\Models\UserModel;
use App\Controllers\BaseController;
use CodeIgniter\HTTP\ResponseInterface;

class Role extends BaseController
{
    protected $roleModel;
    protected $userModel;
    
    public function __construct()
    {
        $this->roleModel = new RoleModel();
        $this->userModel = new UserModel();
    }
    
    public function create()
    {
        $validationRules = [
            'name' => 'required|min_length[3]|max_length[50]|is_unique[roles.name]'
        ];
        
        if (!$this->validate($validationRules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        
        $data = [
            'name' => $this->request->getPost('name')
        ];
        
        if ($this->roleModel->insert($data)) {
            addLogHistory(session()->get('user_id'), 'CREATE', 'roles');
            return redirect()->to('/dashboard/roles')->with('success', 'Role created successfully!');
        } else {
            return redirect()->back()->withInput()->with('error', 'Failed to create role!');
        }
    }
    
    public function update($id)
    {
        $role = $this->roleModel->find($id);
        if (!$role) {
            return redirect()->to('/dashboard/roles')->with('error', 'Role not found!');
        }
        
        $validationRules = [
            'name' => "required|min_length[3]|max_length[50]|is_unique[roles.name,id,$id]"
        ];
        
        if (!$this->validate($validationRules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        
        $data = [
            'name' => $this->request->getPost('name')
        ];
        
        if ($this->roleModel->update($id, $data)) {
            addLogHistory(session()->get('user_id'), 'UPDATE', 'roles');
            return redirect()->to('/dashboard/roles')->with('success', 'Role updated successfully!');
        } else {
            return redirect()->back()->withInput()->with('error', 'Failed to update role!');
        }
    }
    
    public function delete($id)
    {
        $role = $this->roleModel->find($id);
        if (!$role) {
            $data_del1 = $this->userModel->where('role_id',$id)->get()->getRowArray();

            if ($data_del1) {
                return redirect()->back()->with('error', 'Data in Use');
            }
            return redirect()->to('/dashboard/roles')->with('error', 'Role not found!');
        }
        
        // Check if role is being used by any users
        $userModel = new \App\Models\UserModel();
        $usersWithRole = $userModel->where('role_id', $id)->countAllResults();
        
        if ($usersWithRole > 0) {
            return redirect()->to('/dashboard/roles')->with('error', 'Cannot delete role! It is currently assigned to ' . $usersWithRole . ' user(s).');
        }
        
        if ($this->roleModel->delete($id)) {
            addLogHistory(session()->get('user_id'), 'DELETE', 'roles');
            return redirect()->to('/dashboard/roles')->with('success', 'Role deleted successfully!');
        } else {
            return redirect()->to('/dashboard/roles')->with('error', 'Failed to delete role!');
        }
    }
}