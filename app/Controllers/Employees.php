<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Exceptions\BusinessRuleException;
use App\Models\CheckupModel;
use App\Models\EmployeeModel;
use App\Support\ServiceFactory;
use CodeIgniter\HTTP\RedirectResponse;

/**
 * Karyawan, beserta akun login-nya (AUDIT_AND_REFACTOR.md §4, §5, §41).
 *
 * ---------------------------------------------------------------------------
 * LAYAR INI YANG MENGGANTIKAN "BOLAK-BALIK KE SUPER ADMIN"
 *
 * Menambah seorang QC dahulu menuntut SUPER_ADMIN dan dua layar: Users untuk
 * membuat akun, lalu Company → Subcon Users untuk menempatkannya. Yang pertama
 * saja bahkan tidak cukup — `User::create()` tidak membuat baris `subcon_users`,
 * dan `Auth::attemptLogin()` menolak pengguna tanpa perusahaan, sehingga akunnya
 * tidak dapat login tanpa satu pun pesan yang menjelaskan.
 *
 * Sekarang PT IRC menambah karyawan, memilih perusahaannya, dan mencentang
 * "beri akun login" — orang itu langsung menjadi pilihan petugas di layar Alur
 * QC.
 * ---------------------------------------------------------------------------
 * DUA HAL YANG DIJAGA DI SISI SERVER
 *
 * 1. **Perusahaan tidak diambil mentah dari permintaan.** Pengguna subcon selalu
 *    perusahaannya sendiri; principal boleh memilih, tetapi hanya di antara yang
 *    boleh dilihatnya (§5). Menerima `subcon_id` apa adanya berarti siapa pun
 *    dapat mendaftarkan karyawan pada perusahaan orang lain.
 * 2. **Peran akun tidak pernah datang dari layar ini** — lihat
 *    `EmployeeAccountService`. Yang memakai layar ini PRINCIPAL, bukan
 *    SUPER_ADMIN.
 * ---------------------------------------------------------------------------
 */
class Employees extends BaseController
{
    private const ROUTE = 'dashboard.employee';

    protected $employeeModel;
    protected $checkupModel;

    public function __construct()
    {
        $this->employeeModel = new EmployeeModel();
        $this->checkupModel  = new CheckupModel();
    }

    public function create(): RedirectResponse
    {
        $rules = [
            'code'     => 'required|max_length[100]',
            'name'     => 'required|max_length[100]',
            'position' => 'required|max_length[100]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        try {
            $subconId = $this->resolveSubconId();
        } catch (BusinessRuleException $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }

        $actorId = (int) session()->get('user_id');

        $data = [
            'subcon_id'  => $subconId,
            'code'       => $this->request->getPost('code'),
            'name'       => $this->request->getPost('name'),
            'position'   => $this->request->getPost('position'),
            'notes'      => $this->request->getPost('notes') ?: null,
            'created_by' => $actorId,
            'updated_by' => $actorId,
        ];

        if (! $this->employeeModel->insert($data)) {
            return redirect()->back()->withInput()->with('error', 'Failed to create employee!');
        }

        $employeeId = (int) $this->employeeModel->getInsertID();

        addLogHistory($actorId, 'CREATE', 'employees');

        // Akun diterbitkan pada tindakan yang sama supaya tidak ada keadaan
        // setengah jadi yang harus diingat orang untuk diselesaikan nanti.
        if ($this->request->getPost('grant_login')) {
            if ($denied = $this->denyUnlessCanManageAccounts()) {
                return $denied->with(
                    'warning',
                    'Karyawan tersimpan, tetapi Anda tidak berhak menerbitkan akun login.',
                );
            }

            try {
                ServiceFactory::employeeAccountService()->grantLogin(
                    employeeId: $employeeId,
                    username: (string) $this->request->getPost('username'),
                    email: (string) $this->request->getPost('email'),
                    password: (string) $this->request->getPost('password'),
                    phone: $this->request->getPost('telp'),
                    actorId: $actorId,
                );
            } catch (BusinessRuleException $e) {
                // Karyawannya sudah tersimpan; yang gagal akunnya. Katakan
                // keadaan sebenarnya (§107) daripada menghapus data yang benar.
                return redirect()->to(route(self::ROUTE))->with(
                    'warning',
                    'Karyawan tersimpan, tetapi akun login belum terbit: ' . $e->getMessage(),
                );
            }
        }

        return redirect()->to(route(self::ROUTE))->with('success', 'Employee created successfully!');
    }

    public function update($id): RedirectResponse
    {
        if ($denied = $this->denyUnlessOwnsEmployee((int) $id)) {
            return $denied;
        }

        $rules = [
            'code'     => 'required|max_length[100]',
            'name'     => 'required|max_length[100]',
            'position' => 'required|max_length[100]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        try {
            $subconId = $this->resolveSubconId();
        } catch (BusinessRuleException $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }

        $data = [
            'subcon_id'  => $subconId,
            'code'       => $this->request->getPost('code'),
            'name'       => $this->request->getPost('name'),
            'position'   => $this->request->getPost('position'),
            'notes'      => $this->request->getPost('notes') ?: null,
            'updated_by' => (int) session()->get('user_id'),
        ];

        if (! $this->employeeModel->update($id, $data)) {
            return redirect()->back()->withInput()->with('error', 'Failed to update employee!');
        }

        addLogHistory(session()->get('user_id'), 'UPDATE', 'employees');

        return redirect()->to(route(self::ROUTE))->with('success', 'Employee updated successfully!');
    }

    /** Terbitkan akun login untuk karyawan yang sudah ada. */
    public function grantLogin($id): RedirectResponse
    {
        if ($denied = $this->denyUnlessOwnsEmployee((int) $id)) {
            return $denied;
        }

        try {
            ServiceFactory::employeeAccountService()->grantLogin(
                employeeId: (int) $id,
                username: (string) $this->request->getPost('username'),
                email: (string) $this->request->getPost('email'),
                password: (string) $this->request->getPost('password'),
                phone: $this->request->getPost('telp'),
                actorId: (int) session()->get('user_id'),
            );
        } catch (BusinessRuleException $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }

        addLogHistory(session()->get('user_id'), 'CREATE', 'users');

        return redirect()->to(route(self::ROUTE))->with(
            'success',
            'Akun login diterbitkan. Karyawan ini kini dapat ditugaskan pada tahap QC di layar Alur QC.',
        );
    }

    /** Cabut akun login seorang karyawan. */
    public function revokeLogin($id): RedirectResponse
    {
        if ($denied = $this->denyUnlessOwnsEmployee((int) $id)) {
            return $denied;
        }

        try {
            $orphaned = ServiceFactory::employeeAccountService()
                ->revokeLogin((int) $id, (int) session()->get('user_id'));
        } catch (BusinessRuleException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        addLogHistory(session()->get('user_id'), 'DELETE', 'users');

        // Tahap yang kehilangan seluruh petugasnya akan menghentikan lot
        // berikutnya. Dikatakan sekarang, bukan ditemukan minggu depan.
        if ($orphaned !== []) {
            return redirect()->to(route(self::ROUTE))->with(
                'warning',
                'Akun dicabut. Tahap berikut kini TANPA petugas dan akan menghentikan lot: '
                . implode('; ', $orphaned) . '. Tetapkan penggantinya di layar Alur QC.',
            );
        }

        return redirect()->to(route(self::ROUTE))->with('success', 'Akun login dicabut.');
    }

    public function delete($id): RedirectResponse
    {
        if ($denied = $this->denyUnlessOwnsEmployee((int) $id)) {
            return $denied;
        }

        $employee = $this->employeeModel->find($id);

        if ($employee === null) {
            return redirect()->to(route(self::ROUTE))->with('error', 'Employee not found!');
        }

        if ($employee['user_id'] !== null) {
            return redirect()->back()->with(
                'error',
                'Cabut akun login karyawan ini lebih dulu sebelum menghapusnya.',
            );
        }

        // Karyawan yang pernah memeriksa lot tidak dihapus: `checkups` dan
        // `checkup_stages` menunjuk barisnya, dan menghilangkannya berarti
        // menghapus keterangan siapa yang memeriksa (§64).
        $used = $this->checkupModel
            ->groupStart()
                ->where('employee_id', $id)
                ->orWhere('employee_id2', $id)
                ->orWhere('employee_id3', $id)
            ->groupEnd()
            ->countAllResults() > 0;

        if ($used) {
            return redirect()->back()->with(
                'error',
                'Karyawan ini tercatat sebagai pemeriksa pada lot produksi, jadi tidak dapat dihapus.',
            );
        }

        if (! $this->employeeModel->delete($id)) {
            return redirect()->to(route(self::ROUTE))->with('error', 'Failed to delete employee!');
        }

        addLogHistory(session()->get('user_id'), 'DELETE', 'employees');

        return redirect()->to(route(self::ROUTE))->with('success', 'Employee deleted successfully!');
    }

    // ---------------------------------------------------------------- privat

    /**
     * Perusahaan karyawan ini — ditentukan server, bukan diterima mentah.
     *
     * @throws BusinessRuleException
     */
    private function resolveSubconId(): int
    {
        // Pengguna subcon tidak pernah memilih: selalu perusahaannya sendiri.
        if (! $this->scope()->canSeeAllSubcons()) {
            $mine = $this->scope()->defaultSubconId();

            if ($mine === null) {
                throw BusinessRuleException::ruleViolation(
                    rule: 'Anda tidak bernaung di perusahaan mana pun, jadi tidak dapat mendata karyawan.',
                    context: [],
                );
            }

            return $mine;
        }

        $posted = $this->request->getPost('subcon_id');

        if ($posted === null || $posted === '') {
            throw BusinessRuleException::ruleViolation(
                rule: 'Pilih perusahaan karyawan ini. Akun login dan penugasan QC menempel padanya.',
                context: [],
            );
        }

        // Melempar bila di luar jangkauan pengguna (§5).
        $this->scope()->assertSubcon((int) $posted);

        return (int) $posted;
    }

    private function denyUnlessOwnsEmployee(int $employeeId): ?RedirectResponse
    {
        $employee = $this->employeeModel->find($employeeId);

        if ($employee === null) {
            return redirect()->to(route(self::ROUTE))->with('error', 'Employee not found!');
        }

        // Karyawan warisan yang belum punya perusahaan hanya boleh disentuh
        // pengguna yang memang melihat lintas perusahaan — menyerahkannya pada
        // subcon mana pun sama saja membiarkan siapa pun mengklaimnya.
        if ($employee['subcon_id'] === null) {
            return $this->scope()->canSeeAllSubcons()
                ? null
                : redirect()->to(route(self::ROUTE))
                    ->with('error', 'Data tidak ditemukan atau Anda tidak memiliki akses.');
        }

        if ($this->scope()->allowsSubcon((int) $employee['subcon_id'])) {
            return null;
        }

        return redirect()->to(route(self::ROUTE))
            ->with('error', 'Data tidak ditemukan atau Anda tidak memiliki akses.');
    }

    private function denyUnlessCanManageAccounts(): ?RedirectResponse
    {
        if (user_permission('employees.manage')) {
            return null;
        }

        return redirect()->to(route(self::ROUTE));
    }
}
