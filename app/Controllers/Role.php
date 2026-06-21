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
            'name' => 'required|min_length[3]|max_length[50]'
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
            'name' => "required|min_length[3]|max_length[50]"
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
            return redirect()->to('/dashboard/roles')->with('error', 'Role not found!');
        }

        if ($this->roleModel->delete($id)) {
            addLogHistory(session()->get('user_id'), 'SOFT_DELETE', 'roles');
            return redirect()->to('/dashboard/roles')->with('success', 'Role berhasil dinonaktifkan!');
        } else {
            return redirect()->to('/dashboard/roles')->with('error', 'Gagal menonaktifkan role!');
        }
    }

    public function destroy($id)
    {
        $role = $this->roleModel->withDeleted()->find($id);
        if (!$role) {
            return redirect()->to('/dashboard/roles')->with('error', 'Role not found!');
        }

        $usersWithRole = $this->userModel->where('role_id', $id)->countAllResults();
        if ($usersWithRole > 0) {
            return redirect()->back()->with('error', 'Tidak bisa hapus permanen! Role masih dipakai oleh ' . $usersWithRole . ' user(s).');
        }

        if ($this->roleModel->delete($id, true)) {
            addLogHistory(session()->get('user_id'), 'HARD_DELETE', 'roles');
            return redirect()->to('/dashboard/roles')->with('success', 'Role berhasil dihapus permanen!');
        } else {
            return redirect()->to('/dashboard/roles')->with('error', 'Gagal menghapus role!');
        }
    }

    public function restore($id)
    {
        $role = $this->roleModel->withDeleted()->find($id);
        if (!$role) {
            return redirect()->to('/dashboard/roles')->with('error', 'Role not found!');
        }

        $this->roleModel->update($id, ['deleted_at' => null]);
        addLogHistory(session()->get('user_id'), 'RESTORE', 'roles');
        return redirect()->to('/dashboard/roles')->with('success', 'Role berhasil dipulihkan!');
    }
}