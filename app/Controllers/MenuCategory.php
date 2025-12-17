<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Models\MenuModel;
use App\Models\MenuCategoryModel;
use App\Models\MenuCategoryDetailModel;

class MenuCategory extends BaseController
{
    protected $menuModel;
    protected $menuCategoryModel;
    protected $menuCategoryDetailModel;

    public function __construct()
    {
        $this->menuModel = new MenuModel();
        $this->menuCategoryModel = new MenuCategoryModel();
        $this->menuCategoryDetailModel = new MenuCategoryDetailModel();
    }

    public function create()
    {
        $rules = [
            'name' => 'required|min_length[3]|max_length[100]',
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $data = [
            'name' => $this->request->getPost('name'),
            'order' => $this->menuCategoryDetailModel->countAll()+1
        ];

        try {
            $this->menuCategoryModel->insert($data);
            addLogHistory(session()->get('user_id'), 'CREATE', 'Menu Category');
            return redirect()->to(route('dashboard.menucategories'))->with('success', 'Menu category created successfully.');
        } catch (\Exception $e) {
            return redirect()->back()->withInput()->with('error', 'Failed to create menu category: ' . $e->getMessage());
        }
    }

    public function update($id)
    {
        $category = $this->menuCategoryModel->find($id);
        if (!$category) {
            return redirect()->to(route('dashboard.menucategories'))->with('error', 'Menu category not found.');
        }

        $rules = [
            'name' => 'required|min_length[3]|max_length[100]',
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $data = [
            'name' => $this->request->getPost('name'),
        ];

        try {
            $this->menuCategoryModel->update($id, $data);
            addLogHistory(session()->get('user_id'), 'UPDATE', 'Menu Category');
            return redirect()->to(route('dashboard.menucategories'))->with('success', 'Menu category updated successfully.');
        } catch (\Exception $e) {
            return redirect()->back()->withInput()->with('error', 'Failed to update menu category: ' . $e->getMessage());
        }
    }

    public function delete($id)
    {
        $category = $this->menuCategoryModel->find($id);
        if (!$category) {
            $data_del1 = $this->menuCategoryDetailModel->where('menu_category_id',$id)->get()->getRowArray();

            if ($data_del1) {
                return redirect()->back()->with('error', 'Data in Use');
            }
            return redirect()->to(route('dashboard.menucategories'))->with('error', 'Menu category not found.');
        }

        try {
            $details = $this->menuCategoryDetailModel->where('menu_category_id', $id)->findAll();
            if (!empty($details)) {
                return redirect()->to(route('dashboard.menucategories'))->with('error', 'Cannot delete category with existing menu details. Please remove all menus first.');
            }

            $this->menuCategoryModel->delete($id);
            addLogHistory(session()->get('user_id'), 'DELETE', 'Menu Category');
            return redirect()->to(route('dashboard.menucategories'))->with('success', 'Menu category deleted successfully.');
        } catch (\Exception $e) {
            return redirect()->to(route('dashboard.menucategories'))->with('error', 'Failed to delete menu category: ' . $e->getMessage());
        }
    }

    public function createDetails($categoryId)
    {
        $category = $this->menuCategoryModel->find($categoryId);
        if (!$category) {
            return redirect()->to(route('dashboard.menucategories'))->with('error', 'Menu category not found.');
        }

        $rules = [
            'menu_id' => 'required|integer|is_not_unique[menus.id]',
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $existingDetail = $this->menuCategoryDetailModel
            ->where('menu_category_id', $categoryId)
            ->where('menu_id', $this->request->getPost('menu_id'))
            ->first();

        if ($existingDetail) {
            return redirect()->back()->withInput()->with('error', 'Menu is already assigned to this category.');
        }

        $data = [
            'menu_category_id' => $categoryId,
            'menu_id' => $this->request->getPost('menu_id'),
            'order' => $this->menuCategoryDetailModel->countAll()+1
        ];

        try {
            $this->menuCategoryDetailModel->insert($data);
            addLogHistory(session()->get('user_id'), 'CREATE', 'Menu Detail');
            return redirect()->to(route('dashoard.menucategories.details', $categoryId))->with('success', 'Menu added to category successfully.');
        } catch (\Exception $e) {
            return redirect()->back()->withInput()->with('error', 'Failed to add menu to category: ' . $e->getMessage());
        }
    }

    public function updateDetails($categoryId, $detailId)
    {
        $category = $this->menuCategoryModel->find($categoryId);
        if (!$category) {
            return redirect()->to(route('dashboard.menucategories'))->with('error', 'Menu category not found.');
        }

        $detail = $this->menuCategoryDetailModel->find($detailId);
        if (!$detail || $detail['menu_category_id'] != $categoryId) {
            return redirect()->to(route('dashoard.menucategories.details', $categoryId))->with('error', 'Menu detail not found.');
        }

        $rules = [
            'menu_id' => 'required|integer|is_not_unique[menus.id]',
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $existingDetail = $this->menuCategoryDetailModel
            ->where('menu_category_id', $categoryId)
            ->where('menu_id', $this->request->getPost('menu_id'))
            ->where('id !=', $detailId)
            ->first();

        if ($existingDetail) {
            return redirect()->back()->withInput()->with('error', 'Menu is already assigned to this category.');
        }

        $data = [
            'menu_id' => $this->request->getPost('menu_id'),
        ];

        try {
            $this->menuCategoryDetailModel->update($detailId, $data);
            addLogHistory(session()->get('user_id'), 'UPDATE', 'Menu Detail');
            return redirect()->to(route('dashoard.menucategories.details', $categoryId))->with('success', 'Menu detail updated successfully.');
        } catch (\Exception $e) {
            return redirect()->back()->withInput()->with('error', 'Failed to update menu detail: ' . $e->getMessage());
        }
    }

    public function deleteDetails($categoryId, $detailId)
    {
        $category = $this->menuCategoryModel->find($categoryId);
        if (!$category) {
            return redirect()->to(route('dashboard.menucategories'))->with('error', 'Menu category not found.');
        }

        $detail = $this->menuCategoryDetailModel->find($detailId);
        if (!$detail || $detail['menu_category_id'] != $categoryId) {
            return redirect()->to(route('dashoard.menucategories.details', $categoryId))->with('error', 'Menu detail not found.');
        }

        try {
            $this->menuCategoryDetailModel->delete($detailId);
            addLogHistory(session()->get('user_id'), 'DELETE', 'Menu Detail');
            return redirect()->to(route('dashoard.menucategories.details', $categoryId))->with('success', 'Menu removed from category successfully.');
        } catch (\Exception $e) {
            return redirect()->to(route('dashoard.menucategories.details', $categoryId))->with('error', 'Failed to remove menu from category: ' . $e->getMessage());
        }
    }

    public function manage()
    {
        if (!$this->request->isAJAX()) {
            return redirect()->to(route('dashboard.menucategories'))->with('error', 'Invalid request method.');
        }

        $orderData = $this->request->getPost('orderData');
        if (!$orderData) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'No order data provided.'
            ])->setStatusCode(400);
        }

        $orderData = json_decode($orderData, true);
        if (!$orderData) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Invalid order data format.'
            ])->setStatusCode(400);
        }

        $db = \Config\Database::connect();
        $db->transStart();

        try {
            if (isset($orderData['categories']) && is_array($orderData['categories'])) {
                foreach ($orderData['categories'] as $categoryOrder) {
                    if (isset($categoryOrder['id']) && isset($categoryOrder['order'])) {
                        $this->menuCategoryModel->update($categoryOrder['id'], [
                            'order' => $categoryOrder['order']
                        ]);
                    }
                }
            }

            if (isset($orderData['menus']) && is_array($orderData['menus'])) {
                foreach ($orderData['menus'] as $categoryId => $menuOrders) {
                    if (is_array($menuOrders)) {
                        foreach ($menuOrders as $menuOrder) {
                            if (isset($menuOrder['id']) && isset($menuOrder['order'])) {
                                $this->menuCategoryDetailModel->update($menuOrder['id'], [
                                    'order' => $menuOrder['order']
                                ]);
                            }
                        }
                    }
                }
            }

            $db->transComplete();

            if ($db->transStatus() === false) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Failed to update order. Database transaction failed.'
                ])->setStatusCode(500);
            }

            return $this->response->setJSON([
                'success' => true,
                'message' => 'Order updated successfully.'
            ]);

        } catch (\Exception $e) {
            $db->transRollback();
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Failed to update order: ' . $e->getMessage()
            ])->setStatusCode(500);
        }
    }
}