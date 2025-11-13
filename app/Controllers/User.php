<?php

namespace App\Controllers;

use App\Models\RoleModel;
use App\Models\UserModel;
use App\Models\LogHistoryModel;
use App\Controllers\BaseController;
use CodeIgniter\HTTP\ResponseInterface;

class User extends BaseController
{
    protected $userModel;
    protected $roleModel;
    protected $logHistoryModel;
    
    public function __construct()
    {
        $this->userModel = new UserModel();
        $this->roleModel = new RoleModel();
        $this->logHistoryModel = new LogHistoryModel();
    }
    
    public function create()
    {
        $validationRules = [
            'username' => 'required|min_length[3]|max_length[50]|is_unique[users.username]',
            'email'    => 'required|valid_email|is_unique[users.email]',
            'password' => 'required|min_length[6]',
            'confirm_password' => 'required|matches[password]',
            'role_id'  => 'required|numeric',
            'telp'     => 'required|numeric'
        ];
        
        if (!$this->validate($validationRules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        
        $data = [
            'username' => $this->request->getPost('username'),
            'email'    => $this->request->getPost('email'),
            'password' => password_hash($this->request->getPost('password'), PASSWORD_DEFAULT),
            'role_id'  => $this->request->getPost('role_id'),
            'telp'     => $this->request->getPost('telp')
        ];
        
        if ($this->userModel->insert($data)) {
            addLogHistory(session()->get('user_id'), 'CREATE', 'users');
            return redirect()->to('/dashboard/users')->with('success', 'User created successfully!');
        } else {
            return redirect()->back()->withInput()->with('error', 'Failed to create user!');
        }
    }
    
    public function update($id)
    {
        $user = $this->userModel->find($id);
        if (!$user) {
            return redirect()->to('/dashboard/users')->with('error', 'User not found!');
        }
        
        $validationRules = [
            'username' => "required|min_length[3]|max_length[50]|is_unique[users.username,id,$id]",
            'email'    => "required|valid_email|is_unique[users.email,id,$id]",
            'role_id'  => 'required|numeric',
            'telp'     => 'required|numeric'
        ];
        
        $password = $this->request->getPost('password');
        if (!empty($password)) {
            $validationRules['password'] = 'min_length[6]';
            $validationRules['confirm_password'] = 'matches[password]';
        }
        
        if (!$this->validate($validationRules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        
        $data = [
            'username' => $this->request->getPost('username'),
            'email'    => $this->request->getPost('email'),
            'role_id'  => $this->request->getPost('role_id'),
            'telp'     => $this->request->getPost('telp')
        ];
        
        if (!empty($password)) {
            $data['password'] = password_hash($password, PASSWORD_DEFAULT);
        }
        
        if ($this->userModel->update($id, $data)) {
            addLogHistory(session()->get('user_id'), 'UPDATE', 'users');
            return redirect()->to('/dashboard/users')->with('success', 'User updated successfully!');
        } else {
            return redirect()->back()->withInput()->with('error', 'Failed to update user!');
        }
    }
    
    public function delete($id)
    {
        $user = $this->userModel->find($id);
        if (!$user) {
            $data_del1 = $this->logHistoryModel->where('user_id',$id)->get()->getRowArray();getRowArray();

            if ($data_del1) {
                return redirect()->back()->with('error', 'Data in Use');
            }
            return redirect()->to('/dashboard/users')->with('error', 'User not found!');
        }
        
        if ($this->userModel->delete($id)) {
            addLogHistory(session()->get('user_id'), 'DELETE', 'users');
            return redirect()->to('/dashboard/users')->with('success', 'User deleted successfully!');
        } else {
            return redirect()->to('/dashboard/users')->with('error', 'Failed to delete user!');
        }
    }
}
