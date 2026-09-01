<?php
namespace App\Controllers;
use App\Models\MasterCheckupModel;
use App\Models\NgCheckupModel;
use App\Controllers\BaseController;
use CodeIgniter\HTTP\ResponseInterface;

class MasterCheckup extends BaseController
{
    protected $masterCheckupModel;
    protected $ngCheckupModel;
   
    public function __construct()
    {
        $this->masterCheckupModel = new MasterCheckupModel();
        $this->ngCheckupModel = new NgCheckupModel();
    }

    public function create()
    {
        $validationRules = [
            'name' => 'required|max_length[100]',
        ];
       
        if (!$this->validate($validationRules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
       
        $data = [
            'name' => $this->request->getPost('name'),
            'created_by'     => (int) session()->get('user_id'),
            'updated_by'     => (int) session()->get('user_id'),
        ];
       
        if ($this->masterCheckupModel->insert($data)) {
            addLogHistory(session()->get('user_id'), 'CREATE', 'master_checkups');
            return redirect()->to('/dashboard/master_checkups')->with('success', 'Data created successfully!');
        } else {
            return redirect()->back()->withInput()->with('error', 'Failed to create master checkups!');
        }
    }
   
    public function update($id)
    {
        $subcon = $this->masterCheckupModel->find($id);
        if (!$subcon) {
            return redirect()->to('/dashboard/master_checkups')->with('error', 'Data not found!');
        }
       
        $validationRules = [
            'name' => 'required|max_length[100]',
        ];
       
        if (!$this->validate($validationRules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
       
        $data = [
            'name' => $this->request->getPost('name'),
        ];
       
        if ($this->masterCheckupModel->update($id, $data)) {
            addLogHistory(session()->get('user_id'), 'UPDATE', 'master_checkups');
            return redirect()->to('/dashboard/master_checkups')->with('success', 'Data updated successfully!');
        } else {
            return redirect()->back()->withInput()->with('error', 'Failed to update master_checkups!');
        }
    }
   
    public function delete($id)
    {
        $subcon = $this->masterCheckupModel->find($id);
        if (!$subcon) {
            return redirect()->to('/dashboard/master_checkups')->with('error', 'Data not found!');
        }
        
        $data_del1 = $this->ngCheckupModel->where('master_checkup_id',$id)->get()->getRowArray();
        if ($data_del1) {
            return redirect()->back()->with('error', 'Data in Use');
        }
       
        if ($this->masterCheckupModel->delete($id)) {
            addLogHistory(session()->get('user_id'), 'DELETE', 'master_checkups');
            return redirect()->to('/dashboard/master_checkups')->with('success', 'Data deleted successfully!');
        } else {
            return redirect()->to('/dashboard/master_checkups')->with('error', 'Failed to delete master checkups!');
        }
    }
}