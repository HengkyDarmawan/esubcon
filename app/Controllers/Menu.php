<?php

namespace App\Controllers;

use App\Models\MenuModel;
use App\Models\PermissionModel;
use App\Controllers\BaseController;
use App\Models\RolePermissionModel;
use App\Models\MenuCategoryDetailModel;
use CodeIgniter\HTTP\ResponseInterface;

class Menu extends BaseController
{
    protected $menuModel;
    protected $permissionModel;
    protected $rolePermissionModel;
    protected $menuCategoryDetailModel;
    
    public function __construct()
    {
        $this->menuModel = new MenuModel();
        $this->permissionModel = new PermissionModel();
        $this->rolePermissionModel = new RolePermissionModel();
        $this->menuCategoryDetailModel = new MenuCategoryDetailModel();
    }

    public function create()
    {
        $validation = \Config\Services::validation();
        
        $validation->setRules([
            'name' => 'required|min_length[3]|max_length[255]',
            'route' => 'permit_empty|max_length[255]',
            'icon' => 'permit_empty|max_length[100]',
            'is_active' => 'required|in_list[0,1]'
        ]);

        if (!$validation->withRequest($this->request)->run()) {
            session()->setFlashdata('errors', $validation->getErrors());
            return redirect()->back()->withInput();
        }

        $data = [
            'name' => $this->request->getPost('name'),
            'code' => strtolower(trim(preg_replace('/\s+/', '', $this->request->getPost('name')))) . (count($this->menuModel->where('name', $this->request->getPost('name'))->findAll()) > 0 ? '-' . (count($this->menuModel->where('name', $this->request->getPost('name'))->findAll()) + 1) : ''),
            'route' => $this->request->getPost('route'),
            'icon' => $this->request->getPost('icon'),
            'is_active' => $this->request->getPost('is_active')
        ];

        if ($this->menuModel->insert($data)) {
            addLogHistory(session()->get('user_id'), 'CREATE', 'Menu');
            session()->setFlashdata('success', 'Menu created successfully!');
        } else {
            session()->setFlashdata('error', 'Failed to create menu!');
        }

        return redirect()->to(route('dashboard.menu'));
    }

    public function update($id)
    {
        $menu = $this->menuModel->find($id);
        if (!$menu) {
            session()->setFlashdata('error', 'Menu not found!');
            return redirect()->to(route('dashboard.menu'));
        }

        $validation = \Config\Services::validation();
        
        $validation->setRules([
            'name' => 'required|min_length[3]|max_length[255]',
            'route' => 'permit_empty|max_length[255]',
            'icon' => 'permit_empty|max_length[100]',
            'is_active' => 'required|in_list[0,1]'
        ]);

        if (!$validation->withRequest($this->request)->run()) {
            session()->setFlashdata('errors', $validation->getErrors());
            return redirect()->back()->withInput();
        }

        $data = [
            'name' => $this->request->getPost('name'),
            'route' => $this->request->getPost('route'),
            'icon' => $this->request->getPost('icon'),
            'is_active' => $this->request->getPost('is_active')
        ];

        if ($this->menuModel->update($id, $data)) {
            addLogHistory(session()->get('user_id'), 'UPDATE', 'Menu');
            session()->setFlashdata('success', 'Menu updated successfully!');
        } else {
            session()->setFlashdata('error', 'Failed to update menu!');
        }

        return redirect()->to(route('dashboard.menu'));
    }

    public function delete($id)
    {
        $menu = $this->menuModel->find($id);
        if (!$menu) {
            $data_del1 = $this->menuCategoryDetailModel->where('menu_id',$id)->get()->getRowArray();

            if ($data_del1) {
                return redirect()->back()->with('error', 'Data in Use');
            }
            session()->setFlashdata('error', 'Menu not found!');
            return redirect()->to(route('dashboard.menu'));
        }

        $permissions = $this->permissionModel->where('menu_id', $id)->findAll();
        if (!empty($permissions)) {
            session()->setFlashdata('error', 'Cannot delete menu that has permissions! Please delete all permissions first.');
            return redirect()->to(route('dashboard.menu'));
        }

        if ($this->menuModel->delete($id)) {
            addLogHistory(session()->get('user_id'), 'DELETE', 'Menu');
            session()->setFlashdata('success', 'Menu deleted successfully!');
        } else {
            session()->setFlashdata('error', 'Failed to delete menu!');
        }

        return redirect()->to(route('dashboard.menu'));
    }

    public function createPermission($menuId)
    {
        $menu = $this->menuModel->find($menuId);
        if (!$menu) {
            session()->setFlashdata('error', 'Menu not found!');
            return redirect()->to(route('dashboard.menu'));
        }

        $validation = \Config\Services::validation();
        
        $validation->setRules([
            'name' => 'required|min_length[3]|max_length[255]'
        ]);

        if (!$validation->withRequest($this->request)->run()) {
            session()->setFlashdata('errors', $validation->getErrors());
            return redirect()->back()->withInput();
        }

        $exists = $this->permissionModel
            ->where('menu_id', $menuId)
            ->where('name', $this->request->getPost('name'))
            ->first();

        if ($exists) {
            session()->setFlashdata('errors', ['name' => 'Permission already exists for this menu!']);
            return redirect()->back()->withInput();
        }

        $data = [
            'menu_id' => $menuId,
            'name' => $this->request->getPost('name')
        ];

        if ($this->permissionModel->insert($data)) {
            addLogHistory(session()->get('user_id'), 'CREATE', 'Permission');
            session()->setFlashdata('success', 'Permission created successfully!');
        } else {
            session()->setFlashdata('error', 'Failed to create permission!');
        }

        return redirect()->to(route('menu.permissions', $menuId));
    }

    public function updatePermission($menuId, $permissionId)
    {
        $menu = $this->menuModel->find($menuId);
        if (!$menu) {
            session()->setFlashdata('error', 'Menu not found!');
            return redirect()->to(route('dashboard.menu'));
        }

        $permission = $this->permissionModel->where('id', $permissionId)
                                          ->where('menu_id', $menuId)
                                          ->first();
        if (!$permission) {
            session()->setFlashdata('error', 'Permission not found!');
            return redirect()->to(route('menu.permissions', $menuId));
        }

        $validation = \Config\Services::validation();
        
        $validation->setRules([
            'name' => 'required|min_length[3]|max_length[255]'
        ]);

        if (!$validation->withRequest($this->request)->run()) {
            session()->setFlashdata('errors', $validation->getErrors());
            return redirect()->back()->withInput();
        }

        $exists = $this->permissionModel
            ->where('menu_id', $menuId)
            ->where('name', $this->request->getPost('name'))
            ->where('id !=', $permissionId)
            ->first();

        if ($exists) {
            session()->setFlashdata('errors', ['name' => 'Permission already exists for this menu!']);
            return redirect()->back()->withInput();
        }

        $data = [
            'name' => $this->request->getPost('name')
        ];

        if ($this->permissionModel->update($permissionId, $data)) {
            addLogHistory(session()->get('user_id'), 'UPDATE', 'Permission');
            session()->setFlashdata('success', 'Permission updated successfully!');
        } else {
            session()->setFlashdata('error', 'Failed to update permission!');
        }

        return redirect()->to(route('menu.permissions', $menuId));
    }

    public function deletePermission($menuId, $permissionId)
    {
        $menu = $this->menuModel->find($menuId);
        if (!$menu) {
            session()->setFlashdata('error', 'Menu not found!');
            return redirect()->to(route('dashboard.menu'));
        }

        $permission = $this->permissionModel->where('id', $permissionId)
                                          ->where('menu_id', $menuId)
                                          ->first();
        if (!$permission) {
            session()->setFlashdata('error', 'Permission not found!');
            return redirect()->to(route('menu.permissions', $menuId));
        }

        if ($this->permissionModel->delete($permissionId)) {
            addLogHistory(session()->get('user_id'), 'DELETE', 'Permission');
            session()->setFlashdata('success', 'Permission deleted successfully!');
        } else {
            session()->setFlashdata('error', 'Failed to delete permission!');
        }

        return redirect()->to(route('menu.permissions', $menuId));
    }

    public function settingRolePermission($roleId)
    {
        try {
            $permissions = $this->request->getPost('permissions') ?? [];
            
            $this->rolePermissionModel->transStart();
            
            $this->rolePermissionModel->where('role_id', $roleId)->delete();
            
            if (!empty($permissions)) {
                $insertData = [];
                foreach ($permissions as $permissionId) {
                    $insertData[] = [
                        'role_id' => $roleId,
                        'permission_id' => $permissionId
                    ];
                }
                $this->rolePermissionModel->insertBatch($insertData);
            }
            
            $this->rolePermissionModel->transComplete();
            
            if ($this->rolePermissionModel->transStatus() === FALSE) {
                session()->setFlashdata('error', 'Failed to update role permissions!');
            } else {
                addLogHistory(session()->get('user_id'), 'UPDATE', 'Role Permission');
                session()->setFlashdata('success', 'Role permissions updated successfully!');
            }
            
        } catch (\Exception $e) {
            session()->setFlashdata('error', 'An error occurred: ' . $e->getMessage());
        }
        
        return redirect()->to(route('dashboard.permissions'));
    }
}