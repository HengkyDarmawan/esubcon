<?php
namespace App\Controllers;
use App\Models\EmployeeModel;
use App\Models\CheckupModel;
use App\Controllers\BaseController;
use CodeIgniter\HTTP\ResponseInterface;

class Employees extends BaseController
{
    protected $employeeModel;
    protected $checkupModel;
   
    public function __construct()
    {
        $this->employeeModel = new EmployeeModel();
        $this->checkupModel = new CheckupModel();
    }

    public function create()
    {
        $validationRules = [
            'code' => 'required|max_length[100]|is_unique[employees.code]',
            'name' => 'required|max_length[100]',
            'position' => 'required|max_length[100]',
            'notes' => 'required',
        ];
       
        if (!$this->validate($validationRules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
       
        $data = [
            'code' => $this->request->getPost('code'),
            'name' => $this->request->getPost('name'),
            'position' => $this->request->getPost('position'),
            'notes' => $this->request->getPost('notes'),
            'created_by'     => (int) session()->get('user_id'),
            'updated_by'     => (int) session()->get('user_id'),
        ];
       
        if ($this->employeeModel->insert($data)) {
            addLogHistory(session()->get('user_id'), 'CREATE', 'employees');
            return redirect()->to('/dashboard/employee')->with('success', 'Employee created successfully!');
        } else {
            return redirect()->back()->withInput()->with('error', 'Failed to create employee!');
        }
    }
   
    public function update($id)
    {
        $subcon = $this->employeeModel->find($id);
        if (!$subcon) {
            return redirect()->to('/dashboard/employee')->with('error', 'Employee not found!');
        }
       
        $validationRules = [
            'code' => "required|max_length[100]|is_unique[employees.code,id,$id]",
            'name' => 'required|max_length[100]',
            'position' => 'required|max_length[100]',
            'notes' => 'required',
        ];
       
        if (!$this->validate($validationRules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
       
        $data = [
            'code' => $this->request->getPost('code'),
            'name' => $this->request->getPost('name'),
            'position' => $this->request->getPost('position'),
            'notes' => $this->request->getPost('notes'),
        ];
       
        if ($this->employeeModel->update($id, $data)) {
            addLogHistory(session()->get('user_id'), 'UPDATE', 'employees');
            return redirect()->to('/dashboard/employee')->with('success', 'Employee updated successfully!');
        } else {
            return redirect()->back()->withInput()->with('error', 'Failed to update employee!');
        }
    }
   
    public function delete($id)
    {
        $subcon = $this->employeeModel->find($id);
        if (!$subcon) {
            $data_del1 = $this->checkupModel->where('employee_id',$id)->get()->getRowArray();

            if ($data_del1) {
                return redirect()->back()->with('error', 'Data in Use');
            }
            
            return redirect()->to('/dashboard/employee')->with('error', 'Employee not found!');
        }
       
        if ($this->employeeModel->delete($id)) {
            addLogHistory(session()->get('user_id'), 'DELETE', 'employees');
            return redirect()->to('/dashboard/employee')->with('success', 'Employee deleted successfully!');
        } else {
            return redirect()->to('/dashboard/employee')->with('error', 'Failed to delete employee!');
        }
    }
}