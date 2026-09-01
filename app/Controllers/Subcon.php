<?php
namespace App\Controllers;
use App\Models\SubconModel;
use App\Models\UserModel;
use App\Models\SubconUserModel;
use App\Models\RoleModel;
use App\Models\ProductModel;
use App\Models\PricelistModel;
use App\Models\ServiceModel;
use App\Controllers\BaseController;
use CodeIgniter\HTTP\ResponseInterface;

class Subcon extends BaseController
{
    protected $subconModel;
    protected $userModel;
    protected $subconUserModel;
    protected $roleModel;
    protected $productModel;
    protected $pricelistModel;
    protected $serviceModel;
   
    public function __construct()
    {
        $this->subconModel = new SubconModel();
        $this->userModel = new UserModel();
        $this->subconUserModel = new SubconUserModel();
        $this->roleModel = new RoleModel();
        $this->productModel = new ProductModel();
        $this->pricelistModel = new PricelistModel();
        $this->serviceModel = new ServiceModel();
    }

    public function createUser($subconId)
    {
        $subcon = $this->subconModel->find($subconId);
        if (!$subcon) {
            return redirect()->to('/dashboard/subcons')->with('error', 'Subcon not found!');
        }

        $validationRules = [
            'user_id' => 'required|numeric|is_not_unique[users.id]',
            'status' => 'required|in_list[active,inactive]',
        ];

        if (!$this->validate($validationRules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $existingAssignment = $this->subconUserModel
            ->where('user_id', $this->request->getPost('user_id'))
            ->where('subcon_id', $subconId)
            ->first();

        if ($existingAssignment) {
            return redirect()->back()->withInput()->with('error', 'User is already assigned to this subcon!');
        }

        $data = [
            'user_id' => $this->request->getPost('user_id'),
            'subcon_id' => $subconId,
            'status' => $this->request->getPost('status'),
            'created_by'      => session()->get('user_id'),
        ];

        if ($this->subconUserModel->insert($data)) {
            addLogHistory(session()->get('user_id'), 'CREATE', 'subcon_users');
            return redirect()->to("/dashboard/subcon/{$subcon['code']}/users")->with('success', 'User added to subcon successfully!');
        } else {
            return redirect()->back()->withInput()->with('error', 'Failed to add user to subcon!');
        }
    }

    public function updateUser($subconId, $subconUserId)
    {
        $subcon = $this->subconModel->find($subconId);
        if (!$subcon) {
            return redirect()->to('/dashboard/subcons')->with('error', 'Subcon not found!');
        }

        $subconUser = $this->subconUserModel->find($subconUserId);
        if (!$subconUser || $subconUser['subcon_id'] != $subconId) {
            return redirect()->to("/dashboard/subcon/{$subcon['code']}/users")->with('error', 'Subcon user not found!');
        }

        $validationRules = [
            'user_id' => 'required|numeric|is_not_unique[users.id]',
            'status' => 'required|in_list[active,inactive]',
        ];

        if (!$this->validate($validationRules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $existingAssignment = $this->subconUserModel
            ->where('user_id', $this->request->getPost('user_id'))
            ->where('subcon_id', $subconId)
            ->where('id !=', $subconUserId)
            ->first();

        if ($existingAssignment) {
            return redirect()->back()->withInput()->with('error', 'User is already assigned to this subcon!');
        }

        $data = [
            'user_id' => $this->request->getPost('user_id'),
            'status' => $this->request->getPost('status'),
            'updated_by'      => session()->get('user_id'),
        ];

        if ($this->subconUserModel->update($subconUserId, $data)) {
            addLogHistory(session()->get('user_id'), 'UPDATE', 'subcon_users');
            return redirect()->to("/dashboard/subcon/{$subcon['code']}/users")->with('success', 'Subcon user updated successfully!');
        } else {
            return redirect()->back()->withInput()->with('error', 'Failed to update subcon user!');
        }
    }

    public function deleteUser($subconId, $subconUserId)
    {
        $subcon = $this->subconModel->find($subconId);
        if (!$subcon) {
            return redirect()->to('/dashboard/subcons')->with('error', 'Subcon not found!');
        }

        $subconUser = $this->subconUserModel->find($subconUserId);
        if (!$subconUser || $subconUser['subcon_id'] != $subconId) {
            return redirect()->to("/dashboard/subcon/{$subcon['code']}/users")->with('error', 'Subcon user not found!');
        }

        if ($this->subconUserModel->delete($subconUserId)) {
            addLogHistory(session()->get('user_id'), 'DELETE', 'subcon_users');
            return redirect()->to("/dashboard/subcon/{$subcon['code']}/users")->with('success', 'User removed from subcon successfully!');
        } else {
            return redirect()->to("/dashboard/subcon/{$subcon['code']}/users")->with('error', 'Failed to remove user from subcon!');
        }
    }

    public function create()
    {
        $validationRules = [
            'code' => 'required',
            'name' => 'required|min_length[3]|max_length[100]',
            'email' => 'required|valid_email',
            'phone' => 'required',
            'address' => 'required',
        ];
       
        if (!$this->validate($validationRules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
       
        $main = $this->request->getPost('main') ? 1 : 0;

        $data = [
            'code' => $this->request->getPost('code'),
            'name' => $this->request->getPost('name'),
            'email' => $this->request->getPost('email'),
            'phone' => $this->request->getPost('phone'),
            'address' => $this->request->getPost('address'),
            'npwp' => $this->request->getPost('npwp'),
            'fax' => $this->request->getPost('fax'),
            'sk_pengukuhan' => $this->request->getPost('sk_pengukuhan'),
            'main' => $main,
        ];

        $newId = $this->subconModel->insert($data);
        if ($newId) {
            // Hanya boleh ada 1 subcon utama — nonaktifkan yang lain
            if ($main == 1) {
                $this->deactivateOtherMains($newId);
            }
            addLogHistory(session()->get('user_id'), 'CREATE', 'subcons');
            return redirect()->to('/dashboard/subcons')->with('success', 'Subcon created successfully!');
        } else {
            return redirect()->back()->withInput()->with('error', 'Failed to create subcontractor!');
        }
    }

    /**
     * Pastikan hanya ada 1 subcon utama: set main=0 untuk semua kecuali $exceptId.
     */
    private function deactivateOtherMains($exceptId): void
    {
        $this->subconModel->builder()
            ->where('id !=', $exceptId)
            ->update(['main' => 0]);
    }
   
    public function update($id)
    {
        $subcon = $this->subconModel->find($id);
        if (!$subcon) {
            return redirect()->to('/dashboard/subcons')->with('error', 'Subcon not found!');
        }
       
        $validationRules = [
            'code' => 'required',
            'name' => 'required|min_length[3]|max_length[100]',
            'email' => "required|valid_email",
            'phone' => 'required',
            'address' => 'required',
        ];
       
        if (!$this->validate($validationRules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
       
        $data = [
            'code' => $this->request->getPost('code'),
            'name' => $this->request->getPost('name'),
            'email' => $this->request->getPost('email'),
            'phone' => $this->request->getPost('phone'),
            'address' => $this->request->getPost('address'),
            'npwp' => $this->request->getPost('npwp'),
            'fax' => $this->request->getPost('fax'),
            'sk_pengukuhan' => $this->request->getPost('sk_pengukuhan'),
        ];

        // Jika ditandai sebagai utama, jadikan subcon ini satu-satunya yang utama.
        // Jika tidak dicentang, status utama dibiarkan apa adanya (cegah kondisi 0 utama).
        if ($this->request->getPost('main')) {
            $data['main'] = 1;
        }

        if ($this->subconModel->update($id, $data)) {
            if (!empty($data['main'])) {
                $this->deactivateOtherMains($id);
            }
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

        if ((int) ($subcon['main'] ?? 0) === 1) {
            return redirect()->back()->with('error', 'Subcon ini adalah Subcon Utama. Pindahkan status utama ke subcon lain dulu sebelum menonaktifkan.');
        }

        if ($this->subconModel->delete($id)) {
            addLogHistory(session()->get('user_id'), 'SOFT_DELETE', 'subcons');
            return redirect()->to('/dashboard/subcons')->with('success', 'Company berhasil dinonaktifkan!');
        } else {
            return redirect()->to('/dashboard/subcons')->with('error', 'Gagal menonaktifkan company!');
        }
    }

    public function destroy($id)
    {
        $subcon = $this->subconModel->withDeleted()->find($id);
        if (!$subcon) {
            return redirect()->to('/dashboard/subcons')->with('error', 'Subcon not found!');
        }

        if ((int) ($subcon['main'] ?? 0) === 1) {
            return redirect()->back()->with('error', 'Subcon ini adalah Subcon Utama. Pindahkan status utama ke subcon lain dulu sebelum menghapus permanen.');
        }

        $data_del1 = $this->productModel->where('subcon_id', $id)->get()->getRowArray();
        $data_del2 = $this->pricelistModel->where('subcon_id', $id)->get()->getRowArray();
        $data_del3 = $this->serviceModel->where('subcon_id', $id)->get()->getRowArray();
        if ($data_del1 || $data_del2 || $data_del3) {
            return redirect()->back()->with('error', 'Tidak bisa hapus permanen! Company masih memiliki data produk, pricelist, atau service!');
        }

        if ($this->subconModel->delete($id, true)) {
            addLogHistory(session()->get('user_id'), 'HARD_DELETE', 'subcons');
            return redirect()->to('/dashboard/subcons')->with('success', 'Company berhasil dihapus permanen!');
        } else {
            return redirect()->to('/dashboard/subcons')->with('error', 'Gagal menghapus company!');
        }
    }

    public function restore($id)
    {
        $subcon = $this->subconModel->withDeleted()->find($id);
        if (!$subcon) {
            return redirect()->to('/dashboard/subcons')->with('error', 'Subcon not found!');
        }

        $this->subconModel->update($id, ['deleted_at' => null]);
        addLogHistory(session()->get('user_id'), 'RESTORE', 'subcons');
        return redirect()->to('/dashboard/subcons')->with('success', 'Company berhasil dipulihkan!');
    }
}