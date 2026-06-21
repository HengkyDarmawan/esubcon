<?php
namespace App\Controllers;
use App\Models\MachineModel;
use App\Models\CheckupModel;
use App\Controllers\BaseController;
use CodeIgniter\HTTP\ResponseInterface;

class Machines extends BaseController
{
    protected $machineModel;
    protected $checkupModel;
   
    public function __construct()
    {
        $this->machineModel = new MachineModel();
        $this->checkupModel = new CheckupModel();
    }

    public function create()
    {
        $validationRules = [
            'code' => 'required|max_length[100]',
            'name' => 'required|max_length[100]',
            'capacity' => 'required',
            'notes' => 'required',
        ];
       
        if (!$this->validate($validationRules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
       
        $data = [
            'code' => $this->request->getPost('code'),
            'name' => $this->request->getPost('name'),
            'capacity' => $this->request->getPost('capacity'),
            'notes' => $this->request->getPost('notes'),
            'created_by'     => (int) session()->get('user_id'),
            'updated_by'     => (int) session()->get('user_id'),
        ];
       
        if ($this->machineModel->insert($data)) {
            addLogHistory(session()->get('user_id'), 'CREATE', 'machines');
            return redirect()->to('/dashboard/machine')->with('success', 'Machine created successfully!');
        } else {
            return redirect()->back()->withInput()->with('error', 'Failed to create machine!');
        }
    }
   
    public function update($id)
    {
        $subcon = $this->machineModel->find($id);
        if (!$subcon) {
            return redirect()->to('/dashboard/machine')->with('error', 'Machine not found!');
        }
       
        $validationRules = [
            'code' => "required|max_length[100]",
            'name' => 'required|max_length[100]',
            'capacity' => 'required',
            'notes' => 'required',
        ];
       
        if (!$this->validate($validationRules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
       
        $data = [
            'code' => $this->request->getPost('code'),
            'name' => $this->request->getPost('name'),
            'capacity' => $this->request->getPost('capacity'),
            'notes' => $this->request->getPost('notes'),
        ];
       
        if ($this->machineModel->update($id, $data)) {
            addLogHistory(session()->get('user_id'), 'UPDATE', 'machines');
            return redirect()->to('/dashboard/machine')->with('success', 'Machine updated successfully!');
        } else {
            return redirect()->back()->withInput()->with('error', 'Failed to update machine!');
        }
    }
   
    public function delete($id)
    {
        $machine = $this->machineModel->find($id);
        if (!$machine) {
            return redirect()->to('/dashboard/machine')->with('error', 'Machine not found!');
        }

        if ($this->machineModel->delete($id)) {
            addLogHistory(session()->get('user_id'), 'SOFT_DELETE', 'machines');
            return redirect()->to('/dashboard/machine')->with('success', 'Machine berhasil dinonaktifkan!');
        } else {
            return redirect()->to('/dashboard/machine')->with('error', 'Gagal menonaktifkan machine!');
        }
    }

    public function destroy($id)
    {
        $machine = $this->machineModel->withDeleted()->find($id);
        if (!$machine) {
            return redirect()->to('/dashboard/machine')->with('error', 'Machine not found!');
        }

        $data_del1 = $this->checkupModel->where('machine_id', $id)->get()->getRowArray();
        if ($data_del1) {
            return redirect()->back()->with('error', 'Tidak bisa hapus permanen! Machine masih dipakai di data checkup!');
        }

        if ($this->machineModel->delete($id, true)) {
            addLogHistory(session()->get('user_id'), 'HARD_DELETE', 'machines');
            return redirect()->to('/dashboard/machine')->with('success', 'Machine berhasil dihapus permanen!');
        } else {
            return redirect()->to('/dashboard/machine')->with('error', 'Gagal menghapus machine!');
        }
    }

    public function restore($id)
    {
        $machine = $this->machineModel->withDeleted()->find($id);
        if (!$machine) {
            return redirect()->to('/dashboard/machine')->with('error', 'Machine not found!');
        }

        $this->machineModel->update($id, ['deleted_at' => null]);
        addLogHistory(session()->get('user_id'), 'RESTORE', 'machines');
        return redirect()->to('/dashboard/machine')->with('success', 'Machine berhasil dipulihkan!');
    }
}