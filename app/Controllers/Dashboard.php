<?php

namespace App\Controllers;
use Config\Database;
use App\Models\BomModel;
use App\Models\MenuModel;
use App\Models\RoleModel;
use App\Models\UnitModel;
use App\Models\UserModel;
use App\Models\ReturModel;
use App\Models\SubconModel;
use App\Models\CheckupModel;
use App\Models\MachineModel;
use App\Models\ProductModel;
use App\Models\ServiceModel;
use App\Models\Transactions;
use App\Models\EmployeeModel;
use App\Models\MaterialModel;
use App\Models\PricelistModel;
use App\Models\LogHistoryModel;
use App\Models\PermissionModel;
use App\Models\SubconUserModel;
use App\Models\MenuCategoryModel;
use App\Models\TransactionDetail;
use App\Models\RolePermissionModel;
use App\Models\UnitConversionModel;
use App\Models\DeliveryProductModel;
use App\Models\DeliveryMaterialModel;
use App\Models\MenuCategoryDetailModel;
use App\Models\MainProductModel;
use App\Models\MainProductDetailModel;
use App\Models\MainBomModel;
use App\Models\MainBomDetailModel;
use App\Models\MainPricelistModel;
use App\Models\MainPricelistDetailModel;
use App\Models\MainPricelistServiceModel;
use App\Models\MainPricelistServiceDetailModel;
use App\Controllers\BaseController;
use CodeIgniter\HTTP\ResponseInterface;
use App\Models\DeliveryProductDetailModel;
use App\Models\DeliveryMaterialDetailModel;
use App\Models\MasterCheckupModel;
use App\Models\NgCheckupModel;

class Dashboard extends BaseController
{
    protected $userModel;
    protected $roleModel;
    protected $menuModel;
    protected $permissionModel;
    protected $rolePermissionModel;
    protected $unitModel;
    protected $unitConversionModel;
    protected $subconModel;
    protected $subconUserModel;
    protected $pricelistModel;
    protected $serviceModel;
    protected $productModel;
    protected $materialModel;
    protected $bomModel;
    protected $menuCategoryModel;
    protected $menuCategoryDetailModel;
    protected $transactionModel;
    protected $transactionDetailModel;
    protected $employeeModel;
    protected $machineModel;
    protected $checkupModel;
    protected $deliveryProductModel;
    protected $deliveryProductDetailModel;
    protected $deliveryMaterialModel;
    protected $deliveryMaterialDetailModel;
    protected $returModel;
    protected $mainProductModel;
    protected $mainProductDetailModel;
    protected $mainBomModel;
    protected $mainBomDetailModel;
    protected $mainPricelistModel;
    protected $mainPricelistDetailModel;
    protected $mainPricelistServiceModel;
    protected $mainPricelistServiceDetailModel;
    protected $masterCheckupModel;
    protected $ngCheckupModel;

    public function __construct()
    {
        $this->userModel           = new UserModel();
        $this->roleModel           = new RoleModel();
        $this->menuModel           = new MenuModel();
        $this->permissionModel     = new PermissionModel();
        $this->rolePermissionModel = new RolePermissionModel();
        $this->unitModel           = new UnitModel();
        $this->unitConversionModel = new UnitConversionModel();
        $this->subconModel         = new SubconModel();
        $this->subconUserModel     = new SubconUserModel();
        $this->pricelistModel      = new PricelistModel();
        $this->serviceModel        = new ServiceModel();
        $this->productModel        = new ProductModel();
        $this->materialModel       = new MaterialModel();
        $this->bomModel            = new BomModel();
        $this->menuCategoryModel   = new MenuCategoryModel();
        $this->menuCategoryDetailModel = new MenuCategoryDetailModel();
        $this->transactionModel = new Transactions();
        $this->transactionDetailModel = new TransactionDetail();
        $this->employeeModel = new EmployeeModel();
        $this->machineModel = new MachineModel();
        $this->checkupModel = new CheckupModel();
        $this->deliveryProductModel = new DeliveryProductModel();
        $this->deliveryProductDetailModel = new DeliveryProductDetailModel();
        $this->deliveryMaterialModel = new DeliveryMaterialModel();
        $this->deliveryMaterialDetailModel = new DeliveryMaterialDetailModel();
        $this->returModel = new ReturModel();
        $this->mainProductModel = new MainProductModel();
        $this->mainProductDetailModel = new MainProductDetailModel();
        $this->mainBomModel = new MainBomModel();
        $this->mainBomDetailModel = new MainBomDetailModel();
        $this->mainPricelistModel = new MainPricelistModel();
        $this->mainPricelistDetailModel = new MainPricelistDetailModel();
        $this->mainPricelistServiceModel = new MainPricelistServiceModel();
        $this->mainPricelistServiceDetailModel = new MainPricelistServiceDetailModel();
        $this->masterCheckupModel = new MasterCheckupModel();
        $this->ngCheckupModel = new NgCheckupModel();
        $this->db = \Config\Database::connect();
    }

    public function profile()
    {
        $title = '- Profile';

        $user = $this->userModel->where('email', session()->get('email'))->first();
        
        return view('dashboards/profile', compact('title', 'user'));
    }

    public function profileUpdate()
    {
        $id = session()->get('user_id');
        $user = $this->userModel->find($id);
        
        if (!$user) {
            return redirect()->to(route('dashboard.profile'))->with('error', 'User not found');
        }

        $rules = [
            'username' => [
                'label' => 'Username',
                'rules' => "required|min_length[3]|max_length[50]|is_unique[users.username,id,$id]",
                'errors' => [
                    'required' => 'Username is required',
                    'min_length' => 'Username must be at least 3 characters long',
                    'max_length' => 'Username cannot exceed 50 characters',
                    'is_unique' => 'Username already exists'
                ]
            ],
            'telp' => [
                'label' => 'Phone Number',
                'rules' => 'permit_empty|min_length[10]|max_length[15]|numeric',
                'errors' => [
                    'min_length' => 'Phone number must be at least 10 digits',
                    'max_length' => 'Phone number cannot exceed 15 digits',
                    'numeric' => 'Phone number must contain only numbers'
                ]
            ]
        ];

        if (!empty($this->request->getPost('current_password')) || !empty($this->request->getPost('new_password'))) {
            $rules['current_password'] = [
                'label' => 'Current Password',
                'rules' => 'required',
                'errors' => [
                    'required' => 'Current password is required to change password'
                ]
            ];
            $rules['new_password'] = [
                'label' => 'New Password',
                'rules' => 'required|min_length[8]|regex_match[/^(?=.*[A-Za-z])(?=.*\d)[A-Za-z\d@$!%*?&]{8,}$/]',
                'errors' => [
                    'required' => 'New password is required',
                    'min_length' => 'Password must be at least 8 characters long',
                    'regex_match' => 'Password must contain at least one letter and one number'
                ]
            ];
            $rules['confirm_password'] = [
                'label' => 'Confirm Password',
                'rules' => 'required|matches[new_password]',
                'errors' => [
                    'required' => 'Password confirmation is required',
                    'matches' => 'Password confirmation does not match'
                ]
            ];
        }

        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $updateData = [
            'username' => $this->request->getPost('username'),
            'telp' => $this->request->getPost('telp')
        ];

        if (!empty($this->request->getPost('current_password'))) {
            $currentPassword = $this->request->getPost('current_password');
            $newPassword = $this->request->getPost('new_password');

            if (!password_verify($currentPassword, $user['password'])) {
                return redirect()->back()->withInput()->with('error', 'Current password is incorrect');
            }

            $updateData['password'] = password_hash($newPassword, PASSWORD_DEFAULT);
        }

        try {
            $this->userModel->update($id, $updateData);
            
            if (session()->get('username') !== $updateData['username']) {
                session()->set('username', $updateData['username']);
            }
            
            return redirect()->to(route('dashboard.profile'))->with('success', 'Profile updated successfully');
        } catch (\Exception $e) {
            return redirect()->back()->withInput()->with('error', 'Failed to update profile: ' . $e->getMessage());
        }
    }

    public function index()
    {
        $title = '- Dashboard';
        $year = date("Y");
        
        $dateFrom = $this->request->getGet('date-from') ?: date('Y-m-01');
        $dateTo = $this->request->getGet('date-to') ?: date('Y-m-t');
        $monthYear = $this->request->getGet('month_year') ?: date('Y-m');

        $days           = range(1, (int) date('t'));
        $month_filter   = explode('-', $monthYear)[1];
        $year_filter    = explode('-', $monthYear)[0];
        $mySubconId     = $this->scope()->subconId();

        // §122: keempat grafik di bawah dulu disusun di dalam perulangan —
        // satu query per HARI, lalu satu set query per SUBCON. Pada bulan
        // 31 hari dengan lima subcon itu berarti sekitar 120 query untuk satu
        // pemuatan dashboard, masing-masing memindai tabel penuh karena
        // `EXTRACT()` tidak dapat memakai indeks.
        //
        // Sekarang tiap grafik satu query beragregasi. Semantiknya
        // DIPERTAHANKAN apa adanya, termasuk `COUNT` yang di beberapa tempat
        // mungkin dimaksudkan `SUM` — mengubah arti angka sekaligus dengan
        // mengubah cara menghitungnya akan membuat keduanya tidak dapat
        // dibandingkan (§146).

        $checkupChart  = $this->buildDailyChart($days, $month_filter, $year_filter);
        $penjahitChart = $this->buildDailySubconChart($days, $month_filter, $year_filter, $mySubconId);

        $subcon        = $this->subconModel->get()->getResultArray();
        $checkup2Chart = $this->buildSubconYearChart($subcon, $year);
        $adminChart    = $this->buildSubconMonthChart($subcon, $month_filter, $year_filter, $year);

        $delivery_pending = $this->deliveryProductModel
            ->where('status', 'pending')
            ->where('created_at >=', $dateFrom)
            ->where('created_at <=', $dateTo)
            ->countAllResults();
        $delivery_confirm = $this->deliveryProductModel
            ->where('status', 'confirm')
            ->where('created_at >=', $dateFrom)
            ->where('created_at <=', $dateTo)
            ->countAllResults();
        // Retur memakai kosakata yang sama dengan pengiriman: draft lalu
        // confirm. Nama lamanya ('confirmed'/'approved') menghitung dua keadaan
        // yang tidak pernah ada, sehingga kedua angka ini selalu nol.
        $retur_confirm = $this->returModel
            ->where('status', 'confirm')
            ->where('created_at >=', $dateFrom)
            ->where('created_at <=', $dateTo)
            ->countAllResults();
        $retur_approve = $this->returModel
            ->where('status', 'draft')
            ->where('created_at >=', $dateFrom)
            ->where('created_at <=', $dateTo)
            ->countAllResults();
        $checkup2 = $this->checkupModel
            ->where('status',1)
            ->where('confirm1_at >=', $dateFrom)
            ->where('confirm1_at <=', $dateTo)
            ->countAllResults();
        $checkup3 = $this->checkupModel
            ->where('status',2)
            ->where('confirm2_at >=', $dateFrom)
            ->where('confirm2_at <=', $dateTo)
            ->countAllResults();
        $total_production = $this->checkupModel
            ->join('transactions', 'transactions.id = checkups.transaction_id', 'left')
            ->where('transactions.subcon_id', $this->scope()->subconId())
            ->where('checkups.created_at >=', $dateFrom)
            ->where('checkups.created_at <=', $dateTo)
            ->countAllResults();
        $total_delivery = $this->deliveryProductModel
            ->join('transactions', 'transactions.id = delivery_products.transaction_id', 'left')
            ->where('transactions.subcon_id', $this->scope()->subconId())
            ->where('delivery_products.created_at >=', $dateFrom)
            ->where('delivery_products.created_at <=', $dateTo)
            ->countAllResults();

        $product_qty_delivery = $this->productModel
            ->select("
                products.name,
                products.quantity,
                SUM(delivery_product_details.qty) as quantity_delivery
            ")
            ->join('delivery_product_details', 'products.id = delivery_product_details.product_id', 'left')
            ->where('products.subcon_id', $this->scope()->subconId())
            ->groupBy('products.id')
            ->get()
            ->getResultArray();

        $product_ots = $this->productModel
            ->select("
                products.name,
                products.quantity,
                SUM(checkups.total_production) as total_production,
                SUM(checkups.total_ng1) as total_ng1,
                SUM(checkups.total_ng2) as total_ng2,
                SUM(checkups.total_ng3) as total_ng3
            ")
            ->join('checkups', 'products.id = checkups.product_id', 'left')
            ->where('checkups.created_at >=', $dateFrom)
            ->where('checkups.created_at <=', $dateTo)
            ->groupBy('products.id')
            ->get()
            ->getResultArray();

        $allProducts = $this->productModel
            ->select("
                products.name,
                products.quantity,
                units.name as unit_name
            ")
            ->join('units', 'products.unit_id = units.id', 'left')
            ->where('products.subcon_id', $this->scope()->subconId())
            // ->where("EXTRACT(MONTH FROM products.created_at) = $month_filter", null, false)
            // ->where("EXTRACT(YEAR FROM products.created_at) = $year_filter", null, false)
            ->get()
            ->getResultArray();

        $data = [
            'title' => $title,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'monthYear' => $monthYear,
            'totalPO' => $this->getTotalPO($dateFrom, $dateTo),
            'totalDelivery' => $this->getTotalDelivery($dateFrom, $dateTo),
            'totalDifference' => 0,
            'totalProducts' => $this->productModel->where('is_active', true)->countAllResults(),
            'totalMaterials' => $this->materialModel->countAllResults(),
            'totalSubcons' => $this->subconModel->countAllResults(),
            'totalUsers' => $this->userModel->countAllResults(),
            'totalServices' => $this->serviceModel->countAllResults(),
            'lowStockMaterials' => $this->getLowStockMaterials(),
            'stockByProduct' => $this->getStockByProduct(),
            'materialStockChart' => $this->getMaterialStockChartData(),
            'productionTrend' => $this->getProductionTrendData($dateFrom, $dateTo),
            'topProducts' => $this->getTopProducts(),
            'penjahitChart' => $penjahitChart,
            'checkupChart' => $checkupChart,
            'checkup2Chart' => $checkup2Chart,
            'adminChart' => $adminChart,
            'delivery_pending' => $delivery_pending,
            'delivery_confirm' => $delivery_confirm,
            'retur_confirm' => $retur_confirm,
            'retur_approve' => $retur_approve,
            'total_checkup2' => $checkup2,
            'total_checkup3' => $checkup3,
            'total_production' => $total_production,
            'total_delivery' => $total_delivery,
            'product_qty_delivery' => $product_qty_delivery,
            'allProducts' => $allProducts,
            'product_ots' => $product_ots,
        ];
        
        $data['totalDifference'] = $data['totalPO'] - $data['totalDelivery'];
        
        return view('dashboards/index', $data);
    }

    /**
     * Jumlah PO pada rentang tanggal (temuan audit C-06).
     *
     * Sebelumnya angka ini DIKARANG:
     *
     *     return (int)($days * 2.5) + rand(10, 50);
     *
     * Nilainya berubah setiap kali halaman dimuat ulang, tidak berhubungan
     * dengan data apa pun, dan ikut menghitung `totalDifference` yang
     * ditampilkan sebagai selisih PO vs pengiriman. Angka yang terlihat
     * meyakinkan tetapi tidak berdasar lebih berbahaya daripada kolom kosong.
     *
     * Scope perusahaan tetap dihormati (§5): subcon hanya melihat miliknya.
     */
    private function getTotalPO($dateFrom, $dateTo): int
    {
        $builder = $this->transactionModel
            ->where('date >=', $dateFrom)
            ->where('date <=', $dateTo);

        if (! $this->scope()->canSeeAllSubcons()) {
            $builder = $builder->where('subcon_id', $this->scope()->subconId());
        }

        return (int) $builder->countAllResults();
    }

    /**
     * Jumlah surat jalan yang sudah dikonfirmasi pada rentang tanggal (C-06).
     *
     * Yang dihitung adalah pengiriman yang benar-benar terjadi — surat jalan
     * berstatus draft belum menggerakkan apa pun (§22, §24).
     */
    private function getTotalDelivery($dateFrom, $dateTo): int
    {
        $db = \Config\Database::connect();
        $total = 0;

        foreach (['delivery_products', 'delivery_materials'] as $table) {
            $total += (int) $db->table($table)
                ->where('date >=', $dateFrom)
                ->where('date <=', $dateTo)
                ->where('status', 'confirm')
                ->countAllResults();
        }

        return $total;
    }

    private function getLowStockMaterials($limit = 5)
    {
        return $this->materialModel
            ->select('materials.*, units.name as unit_name')
            ->join('units', 'units.id = materials.unit_id', 'left')
            ->where('materials.quantity <', 50)
            ->orderBy('materials.quantity', 'ASC')
            ->limit($limit)
            ->findAll();
    }

    private function getStockByProduct()
    {
        $products = $this->productModel
            ->select('products.name, COUNT(boms.id) as material_count')
            ->join('boms', 'boms.product_id = products.id', 'left')
            ->where('products.is_active', true)
            ->groupBy('products.id')
            ->orderBy('material_count', 'DESC')
            ->limit(10)
            ->findAll();

        return $products;
    }

    private function getMaterialStockChartData()
    {
        $materials = $this->materialModel
            ->select('materials.name, materials.quantity, units.name as unit_name')
            ->join('units', 'units.id = materials.unit_id', 'left')
            ->orderBy('materials.quantity', 'DESC')
            ->limit(15)
            ->findAll();

        $labels = [];
        $quantities = [];
        $colors = [];

        foreach ($materials as $material) {
            $labels[] = $material['name'] . ' (' . $material['unit_name'] . ')';
            $quantities[] = $material['quantity'];
            
            if ($material['quantity'] < 20) {
                $colors[] = '#e74c3c';
            } elseif ($material['quantity'] < 50) {
                $colors[] = '#f39c12';
            } elseif ($material['quantity'] < 100) {
                $colors[] = '#f1c40f';
            } else {
                $colors[] = '#2ecc71';
            }
        }

        return [
            'labels' => $labels,
            'quantities' => $quantities,
            'colors' => $colors
        ];
    }

    private function getProductionTrendData($dateFrom, $dateTo)
    {
        $labels = [];
        $poData = [];
        $deliveryData = [];

        $start = strtotime($dateFrom);
        $end = strtotime($dateTo);
        $interval = ($end - $start) > (7 * 24 * 60 * 60) ? 7 * 24 * 60 * 60 : 24 * 60 * 60;

        // C-06: dulu kedua deret ini diisi `rand()`, sehingga grafik trennya
        // menggambar pola yang tidak pernah terjadi. Sekarang dihitung dari
        // data yang sama dengan angka ringkasannya.
        for ($current = $start; $current <= $end; $current += $interval) {
            $bucketFrom = date('Y-m-d', $current);
            $bucketTo   = date('Y-m-d', min($current + $interval - 86400, $end));

            $labels[]       = date('M d', $current);
            $poData[]       = $this->getTotalPO($bucketFrom, $bucketTo);
            $deliveryData[] = $this->getTotalDelivery($bucketFrom, $bucketTo);
        }

        return [
            'labels' => $labels,
            'po' => $poData,
            'delivery' => $deliveryData
        ];
    }

    private function getTopProducts($limit = 8)
    {
        return $this->productModel
            ->select('products.name, products.code, COUNT(boms.id) as complexity_score')
            ->join('boms', 'boms.product_id = products.id', 'left')
            ->where('products.is_active', true)
            ->groupBy('products.id')
            ->orderBy('complexity_score', 'DESC')
            ->limit($limit)
            ->findAll();
    }

    public function getDashboardData()
    {
        $dateFrom = $this->request->getGet('date_from') ?: date('Y-m-01');
        $dateTo = $this->request->getGet('date_to') ?: date('Y-m-t');

        $data = [
            'totalPO' => $this->getTotalPO($dateFrom, $dateTo),
            'totalDelivery' => $this->getTotalDelivery($dateFrom, $dateTo),
            'productionTrend' => $this->getProductionTrendData($dateFrom, $dateTo),
            'materialStock' => $this->getMaterialStockChartData()
        ];

        $data['totalDifference'] = $data['totalPO'] - $data['totalDelivery'];

        return $this->response->setJSON($data);
    }

    public function roles()
    {
        $title = '- Roles';
        $showDeleted = $this->request->getGet('show_deleted') == '1';
        $roles = $showDeleted
            ? $this->roleModel->onlyDeleted()->orderBy('id', 'DESC')->findAll()
            : $this->roleModel->orderBy('id', 'DESC')->findAll();

        return view('dashboards/roles', compact('title', 'roles', 'showDeleted'));
    }

    public function users()
    {
        $title = '- Users';
        $showDeleted = $this->request->getGet('show_deleted') == '1';
        $query = $this->userModel->select('users.*, roles.name as role_name')
                                 ->join('roles', 'roles.id = users.role_id', 'left')
                                 ->orderBy('users.id', 'DESC');
        $users = $showDeleted ? $query->onlyDeleted()->findAll() : $query->findAll();
        $roles = $this->roleModel->findAll();

        return view('dashboards/users', compact('title', 'users', 'roles', 'showDeleted'));
    }

    public function menu()
    {
        $title = '- Menu Management';
        $menus = $this->menuModel->orderBy('id', 'DESC')->findAll();
        
        return view('dashboards/menus', compact('title', 'menus'));
    }

    public function menuPermissions($menuId)
    {
        $title = '- Menu Permissions';
        $menu = $this->menuModel->find($menuId);
        
        if (!$menu) {
            session()->setFlashdata('error', 'Menu not found!');
            return redirect()->to(route('dashboard.menu'));
        }

        $permissions = $this->permissionModel->where('menu_id', $menuId)->orderBy('id', 'DESC')->findAll();
        
        return view('dashboards/menu_permissions', compact('title', 'menu', 'permissions'));
    }

    public function permissions()
    {
        $title = '- Permissions Management';
        
        $roles = $this->roleModel->select('roles.*, COUNT(role_permissions.permission_id) as permissions_count')
                                ->join('role_permissions', 'role_permissions.role_id = roles.id', 'left')
                                ->groupBy('roles.id')
                                ->orderBy('id', 'DESC')
                                ->findAll();
        
        return view('dashboards/permissions', compact('title', 'roles'));
    }

    public function getRolePermissions($roleId)
    {
        $permissions = $this->permissionModel->select('permissions.*, menus.name as menu_name, menus.code as menu_code')
                                           ->join('menus', 'menus.id = permissions.menu_id', 'left')
                                           ->orderBy('menus.name', 'ASC')
                                           ->orderBy('permissions.name', 'ASC')
                                           ->findAll();
        
        $rolePermissions = $this->rolePermissionModel->select('permission_id')
                                                    ->where('role_id', $roleId)
                                                    ->findAll();
        
        $rolePermissionIds = array_column($rolePermissions, 'permission_id');
        
        return $this->response->setJSON([
            'permissions' => $permissions,
            'rolePermissions' => $rolePermissionIds
        ]);
    }

    public function units()
    {
        $title = '- Units';
        $showDeleted = $this->request->getGet('show_deleted') == '1';
        $units = $showDeleted
            ? $this->unitModel->onlyDeleted()->orderBy('id', 'DESC')->findAll()
            : $this->unitModel->orderBy('id', 'DESC')->findAll();
        $unit_conversions = $this->unitConversionModel->select('unit_conversions.*')
            ->orderBy('id', 'DESC')
            ->findAll();

        return view('dashboards/units', compact('title', 'units', 'unit_conversions', 'showDeleted'));
    }

    public function unitConversions($id)
    {
        $title = '- Unit Conversions';
        $units = $this->unitModel->orderBy('id', 'DESC')->findAll();

        $unit_conversions = [];
        $unit_conversion = $this->unitConversionModel
        ->select("
            unit_conversions.*,
            units.name as units_name,
            units2.name as units2_name,
        ")
        ->join('units', 'units.id = unit_conversions.unit_id', 'left')        
        ->join('units units2', 'units2.id = unit_conversions.unit_id2', 'left')        
        ->where('unit_id', $id)
        ->orWhere('unit_id2', $id)
        ->orderBy('unit_conversions.id', 'DESC')
        ->findAll();

        foreach ($unit_conversion as $value) {
            if ($value['unit_id'] == $id) {
                array_push($unit_conversions,[
                    'id' => $value['id'],
                    'unit_id' => $value['unit_id'],
                    'unit_id2' => $value['unit_id2'],
                    'ratio' => $value['ratio'],
                    'ratio2' => $value['ratio2'],
                    'units_name' => $value['units_name'],
                    'units2_name' => $value['units2_name'],
                ]);
            }else{
                array_push($unit_conversions,[
                    'id' => $value['id'],
                    'unit_id' => $value['unit_id2'],
                    'unit_id2' => $value['unit_id'],
                    'ratio' => $value['ratio2'],
                    'ratio2' => $value['ratio'],
                    'units_name' => $value['units2_name'],
                    'units2_name' => $value['units_name'],
                ]);
            }
        }
        
        $unit = $this->unitModel->find($id);
        if (!$unit) {
            session()->setFlashdata('error', 'Unit not found!');
            return redirect()->to(route('dashboard.units'));
        }

        return view('dashboards/unit_conversions', compact('title', 'unit_conversions','units','unit'));
    }

    public function schedules()
    {
        $title = '- Schedule';
        $list_month = ["JANUARI",'FEBRUARI','MARET','APRIL','MEI','JUNI','JULI','AGUSTUS','SEPTEMBER','OKTOBER','NOVEMBER','DESEMBER'];
        $month_year = $this->request->getGet('month_year') ?? date("Y-m");

        // ----
        $transaction_details = $this->transactionDetailModel
            ->select('transaction_details.*, transaction_details.product_id as transaction_details_product_id, transactions.*, subcons.id as subcon_id, subcons.name as subcon_name, mpd.main_product_id as main_product_id')
            ->join('transactions', 'transaction_details.transaction_id = transactions.id')
            ->join('subcons', 'subcons.id = transactions.subcon_id', 'left')
            ->join('main_product_details mpd', 'mpd.id = transaction_details.product_id', 'left')
            ->where('transactions.deleted_at IS NULL', null, false);

        $subconId = $this->request->getGet('subcon_id') ?? null;
        if ($subconId) {
            $transaction_details = $transaction_details->where('subcons.id',$subconId);
        }

        if ($this->scope()->isSubcon()) {
            $subconUser = $this->subconUserModel->where('user_id', session()->get('user_id'))->findAll();
            $data_filter = [];
            foreach ($subconUser as $value) {
                array_push($data_filter, $value['subcon_id']);
            }
            $transaction_details = $transaction_details->whereIn('transactions.subcon_id', $data_filter);
        }

        if ($month_year) {

            $explode = explode('-', $month_year);

            $year  = $explode[0];
            $month = ltrim($explode[1], '0');

            $transaction_details = $transaction_details
                ->where("split_part(split_part(transactions.code, '/', 1), '.', 1)", $month)
                ->where("split_part(transactions.code, '/', 5)", $year);
        }

        $transaction_details = $transaction_details->orderBy('transaction_details.id', 'DESC')->findAll();
        $subcons = $this->subconModel->findAll();

        // Kelompokkan transaction_details per (subcon_id, product_code) untuk ditampilkan per baris
        $schedule_rows = [];
        foreach ($transaction_details as $detail) {
            $key = ($detail['subcon_id'] ?? 0) . '__' . $detail['product_code'];
            if (!isset($schedule_rows[$key])) {
                $schedule_rows[$key] = [
                    'subcon_id'       => $detail['subcon_id'],
                    'subcon_name'     => $detail['subcon_name'],
                    'product_code'    => $detail['product_code'],
                    'product_name'    => $detail['product_name'],
                    'main_product_id' => $detail['main_product_id'],
                    'qty'             => 0,
                    'total'           => 0,
                    'balance'         => 0,
                    'days'            => array_fill(0, 31, 0),
                ];
            }
            $schedule_rows[$key]['qty']     += $detail['qty'];
            $schedule_rows[$key]['total']   += $detail['total'];
            $schedule_rows[$key]['balance'] += $detail['balance'];
            $parts = explode('--', $detail['detail'] ?? '');
            for ($i = 0; $i <= 30; $i++) {
                $schedule_rows[$key]['days'][$i] += isset($parts[$i]) ? (int)$parts[$i] : 0;
            }
        }

        // Total barang sudah DITERIMA (delivery status 'confirm') per (subcon_id, main_product_id).
        $received = [];

        $fgBuilder = $this->db->table('delivery_product_details dpd')
            ->select('t.subcon_id AS subcon_id, mpd.main_product_id AS pid, SUM(dpd.qty_received) AS total', false)
            ->join('delivery_products dp', 'dp.id = dpd.delivery_product_id', 'inner')
            ->join('main_product_details mpd', 'mpd.id = dpd.product_id', 'left')
            ->join('transactions t', 't.id = dpd.transaction_id', 'left')
            ->where('dp.status', 'confirm')
            ->groupBy('t.subcon_id, mpd.main_product_id');

        $matBuilder = $this->db->table('delivery_material_details dmd')
            ->select('t.subcon_id AS subcon_id, mpd.main_product_id AS pid, SUM(dmd.qty_received) AS total', false)
            ->join('delivery_materials dm', 'dm.id = dmd.delivery_material_id', 'inner')
            ->join('main_product_details mpd', 'mpd.id = dmd.material_id', 'left')
            ->join('transactions t', 't.id = dmd.transaction_id', 'left')
            ->where('dm.status', 'confirm')
            ->groupBy('t.subcon_id, mpd.main_product_id');

        if ($subconId) {
            $fgBuilder->where('t.subcon_id', $subconId);
            $matBuilder->where('t.subcon_id', $subconId);
        }
        if ($this->scope()->isSubcon() && !empty($data_filter)) {
            $fgBuilder->whereIn('t.subcon_id', $data_filter);
            $matBuilder->whereIn('t.subcon_id', $data_filter);
        }

        foreach (array_merge($fgBuilder->get()->getResultArray(), $matBuilder->get()->getResultArray()) as $r) {
            if ($r['pid'] === null) { continue; }
            $rkey = ($r['subcon_id'] ?? 0) . '_' . (int) $r['pid'];
            $received[$rkey] = ($received[$rkey] ?? 0) + (float) $r['total'];
        }

        return view('dashboards/schedules', compact('title', 'transaction_details', 'schedule_rows', 'subcons', 'received'));
    }

    public function subcons()
    {
        $title = '- Subcons';
        $showDeleted = $this->request->getGet('show_deleted') == '1';
        $subcons = $showDeleted
            ? $this->subconModel->select('subcons.*')->onlyDeleted()->orderBy('id', 'DESC')->findAll()
            : $this->subconModel->select('subcons.*')->orderBy('id', 'DESC')->findAll();

        return view('dashboards/subcons', compact('title', 'subcons', 'showDeleted'));
    }

    public function subconUsers($code)
    {
        $subcon = $this->subconModel->where('code', $code)->first();
        if (!$subcon) {
            return redirect()->to(route('dashboard.subcons'))->with('error', 'Subcon not found!');
        }
        
        $subconUsers = $this->subconUserModel
            ->select('subcon_users.id as subcon_user_id, subcon_users.user_id, subcon_users.status,
                     users.username, users.email, users.role_id,
                     roles.name as role_name')
            ->join('users', 'subcon_users.user_id = users.id')
            ->join('roles', 'users.role_id = roles.id', 'left')
            ->where('subcon_users.subcon_id', $subcon['id'])
            ->orderBy('users.username')
            ->findAll();
       
        $assignedUserIds = array_column($subconUsers, 'user_id');
        
        $availableUsers = $this->userModel->select('id, username, email');
       
        if (!empty($assignedUserIds)) {
            $availableUsers = $availableUsers->whereNotIn('id', $assignedUserIds);
        }
       
        $availableUsers = $availableUsers->findAll();
        
        $allUsers = $this->userModel->select('id, username, email')
            ->findAll();
            
        $data = [
            'title' => 'Subcon Users Management',
            'subcon' => $subcon,
            'subconUsers' => $subconUsers,
            'availableUsers' => $availableUsers,
            'allUsers' => $allUsers
        ];
        
        return view('dashboards/subcon_users', $data);
    }

    public function pricelists()
    {
        $title = '- Pricelists';
        $pricelists = $this->pricelistModel->select('pricelists.*, sc.name as subcon_name')
            ->join('subcons sc', 'sc.id = pricelists.subcon_id', 'left');
        if (! $this->scope()->canSeeAllSubcons()) {
            $subconId = $this->scope()->subconId();
            $pricelists = $pricelists->where('subcon_id',$subconId);
        }
        $pricelists = $pricelists->orderBy('id', 'DESC')->findAll();

        $subcons = $this->subconModel->findAll();
        $products = $this->productModel->select('products.*, sc.name as subcon_name')
                                        ->join('subcons sc', 'sc.id = products.subcon_id', 'left')
                                        ->orderBy('id', 'DESC')
                                        ->findAll();
        $materials = $this->materialModel->select('materials.*, sc.name as subcon_name')
                                        ->join('subcons sc', 'sc.id = materials.subcon_id', 'left')
                                        ->orderBy('id', 'DESC')
                                        ->findAll();
        $services = $this->serviceModel->select('services.*, sc.name as subcon_name')
                                        ->join('subcons sc', 'sc.id = services.subcon_id', 'left')
                                        ->orderBy('id', 'DESC')
                                        ->findAll();
        
        // §11: satuan harga & satuan berat dipilih operator, tidak lagi
        // diasumsikan dari label form.
        $units = $this->unitModel->orderBy('name', 'ASC')->findAll();

        // §7: pratinjau biaya di layar memakai faktor dari UnitConversionService,
        // bukan rumus yang ditulis ulang di JavaScript.
        $unitFactors = \App\Support\ServiceFactory::unitConversionService()
            ->factorMatrix(array_column($units, 'id'));

        return view('dashboards/pricelists', compact('title', 'pricelists', 'subcons', 'products', 'materials', 'services', 'units', 'unitFactors'));
    }

    public function services()
    {
        $subconId = $this->request->getGet('subcon_id') ?? null;
        if (! $this->scope()->canSeeAllSubcons()) {
            $subconId = $this->scope()->subconId();
        }
        $title = '- Services';
        $services = $this->serviceModel->select('services.*, sc.name as subcon_name')
                                    ->join('subcons sc', 'sc.id = services.subcon_id', 'left');
        if ($subconId) {
            $services = $services->where('sc.id',$subconId);
        }
        $services = $services->orderBy('id', 'DESC')->findAll();
        $subcons = $this->subconModel->findAll();
        
        return view('dashboards/services', compact('title', 'services','subcons'));
    }

    public function products()
    {
        $subconId = $this->request->getGet('subcon_id') ?? null;
        if (! $this->scope()->canSeeAllSubcons()) {
            $subconId = $this->scope()->subconId();
        }
        $productId = $this->request->getGet('product_id') ?? null;

        $title = '- Products';
        $allProducts = $this->productModel
            ->select('products.*, u.name as unit_name, pp.name as parent_name, sc.name as subcon_name, (SELECT COUNT(id) FROM boms WHERE boms.product_id = products.id) as bom, s.name as service_name')
            ->join('units u', 'u.id = products.unit_id', 'left')
            ->join('products pp', 'pp.id = products.parent_id', 'left')
            ->join('services s', 's.id = products.service_id', 'left')
            ->join('subcons sc', 'sc.id = products.subcon_id', 'left');

        if ($subconId) {
            $allProducts = $allProducts->where('sc.id',$subconId);
        }
        if ($productId) {
            $allProducts = $allProducts->where('products.id',$productId);
        }
        $allProducts = $allProducts->orderBy('id', 'DESC')->findAll();
    
        $products = $allProducts; // $this->buildProductTree($allProducts);
        $subcons = $this->subconModel->findAll();
        $services = $this->serviceModel->orderBy('id', 'DESC')->findAll();
    
        $units = $this->unitModel
            ->orderBy('name', 'ASC')
            ->findAll();
    
        $today = date('Y-m-d');
        $pricelists = $this->pricelistModel
            ->select('pricelists.*')
            ->where('start_date <=', $today)
            ->where('end_date >=', $today)
            ->findAll();
    
        $parentProducts = $this->productModel
            ->select('id, name')
            ->where('is_active', true)
            ->orderBy('name', 'ASC')
            ->findAll();
    
        return view('dashboards/products', compact('title', 'products', 'units', 'pricelists', 'parentProducts','subcons','services'));
    }

    public function main_product()
    {
        $category = $this->request->getGet('category') ?? null;
        $status = $this->request->getGet('status') ?? null;
        
        $title = '- Main Products';
        $allData = $this->mainProductModel
        ->select('
            main_products.id,
            main_products.code,
            main_products.name,
            main_products.category,
            main_products.unit_id,
            main_products.quantity,
            main_products.note,
            main_products.created_at,
            main_products.created_by,
            main_products.updated_at,
            main_products.updated_by,
            main_products.status,
            u.name as unit_name,
            COALESCE(SUM(mpd.quantity), 0) as total_qty
        ')
        ->join('units u', 'u.id = main_products.unit_id', 'left')
        ->join('main_product_details mpd', 'mpd.main_product_id = main_products.id', 'left');


        if ($category != null && $category != 'All') {
            $allData = $allData->where('main_products.category',$category);
        }

        if ($status != null && $status != 'All') {
            $allData = $allData->where('main_products.status',$status == 'Active' ? '1' : '0');
        }
        
        $products = $allData
        ->groupBy('
                main_products.id,
                main_products.code,
                main_products.name,
                main_products.category,
                main_products.unit_id,
                main_products.quantity,
                main_products.note,
                main_products.created_at,
                main_products.created_by,
                main_products.updated_at,
                main_products.updated_by,
                main_products.status,
            u.name
        ')
        ->orderBy('main_products.id', 'DESC')
        ->findAll();

        $units = $this->unitModel
            ->orderBy('id', 'desc')
            ->findAll();
    
        return view('dashboards/main_product', compact('title', 'products', 'units'));
    }

    public function main_product_detail($id)
    {
        $subcon_id = $this->request->getGet('subcon_id') ?? null;
        
        $title = '- Main Product Detail';
        $allData = $this->mainProductDetailModel
            ->select('main_product_details.*, main_products.name as main_product_name, subcons.name as subcon_name')
            ->join('main_products', 'main_products.id = main_product_details.main_product_id', 'left')
            ->join('subcons', 'subcons.id = main_product_details.subcon_id', 'left')
            ->where('main_product_details.main_product_id', $id);

        if ($subcon_id != null && $subcon_id != 'All') {
            $allData = $allData->where('main_product_details.subcon_id',$subcon_id);
        }
        
        $allData = $allData->orderBy('id', 'DESC')->findAll();
        $main_product_details = $allData;

        $subcons = $this->subconModel
            ->orderBy('id', 'DESC')
            ->findAll();
        $main_product = $this->mainProductModel
            ->where('id', $id)
            ->first();
    
        return view('dashboards/main_product_detail', compact('title', 'main_product_details', 'subcons', 'main_product'));
    }

    public function main_bom()
    {
        $main_product_id = $this->request->getGet('main_product_id') ?? null;
        $subcon_id = $this->request->getGet('subcon_id') ?? null;

        $title = '- Main Bom';
        $allData = $this->mainBomModel
            ->select('main_boms.*, mp.code as product_code, mp.name as product_name, s.name as subcon_name')
            ->join('main_products mp', 'mp.id = main_boms.main_product_id', 'left')
            ->join('subcons s', 's.id = main_boms.subcon_id', 'left');

        if ($main_product_id != null && $main_product_id != 'All') {
            $allData = $allData->where('main_boms.main_product_id',$main_product_id);
        }
        if ($subcon_id != null && $subcon_id != 'All') {
            $allData = $allData->where('main_boms.subcon_id',$subcon_id);
        }

        $allData = $allData->orderBy('id', 'DESC')->findAll();
        $main_boms = $allData;

        $subcons = $this->subconModel
            ->orderBy('id', 'DESC')
            ->findAll();
        $main_product_fg = $this->mainProductModel
            ->where('category','FG')
            // ->where('status','Active')
            ->orderBy('id', 'DESC')
            ->findAll();
        $main_product_material = $this->mainProductModel
            ->whereIn('category', ['Material', 'Others Material'])
            // ->where('status','Active')
            ->orderBy('id', 'DESC')
            ->findAll();
        $units = $this->unitModel
            ->orderBy('id', 'DESC')
            ->findAll();

        return view('dashboards/main_bom', compact('title', 'main_boms', 'subcons', 'main_product_fg', 'main_product_material', 'units'));
    }

    public function main_bom_detail($id)
    {
        $main_product_id = $this->request->getGet('main_product_id') ?? null;
        $main_bom_id = $this->request->getGet('main_bom_id') ?? null;
        $unit_id = $this->request->getGet('unit_id') ?? null;
        
        $title = '- Main Bom Detail';
        $allData = $this->mainBomDetailModel
            ->select('main_bom_details.*, main_products.code as main_product_code, main_products.name as main_product_name, main_boms.code as main_bom_code, units.name as unit_name')
            ->join('main_products', 'main_products.id = main_bom_details.main_product_id', 'left')
            ->join('main_boms', 'main_boms.id = main_bom_details.main_bom_id', 'left')
            ->join('units', 'units.id = main_bom_details.unit_id', 'left')
            ->where('main_bom_details.main_bom_id', $id);

        if ($main_product_id != null && $main_product_id != 'All') {
            $allData = $allData->where('main_bom_details.main_product_id',$main_product_id);
        }
        if ($main_bom_id != null && $main_bom_id != 'All') {
            $allData = $allData->where('main_bom_details.main_bom_id',$main_bom_id);
        }
        if ($unit_id != null && $unit_id != 'All') {
            $allData = $allData->where('main_bom_details.unit_id',$unit_id);
        }
        
        $allData = $allData->orderBy('id', 'DESC')->findAll();
        $main_bom_details = $allData;
        // echo json_encode($main_bom_details);die;

        $main_product_material = $this->mainProductModel
            ->whereIn('category', ['Material', 'Others Material'])
            // ->where('status','Active')
            ->orderBy('id', 'DESC')
            ->findAll();
        $main_boms = $this->mainBomModel
            ->orderBy('id', 'DESC')
            // ->where('status','Active')
            ->findAll();
        $units = $this->unitModel
            ->orderBy('id', 'DESC')
            ->findAll();
        $main_bom = $this->mainBomModel
            ->where('id', $id)
            // ->where('status','Active')
            ->first();
    
        return view('dashboards/main_bom_detail', compact('title', 'main_bom_details', 'main_product_material', 'main_boms', 'main_bom', 'units'));
    }

    public function main_pricelist()
    {
        $title = '- Main Pricelist';
        $subcon_id = $this->request->getGet('subcon_id') ?? null;

        $allData = $this->mainPricelistModel
            ->select('main_pricelists.*, s.name as subcon_name')
            ->join('subcons s', 's.id = main_pricelists.subcon_id', 'left');

        if ($subcon_id != null && $subcon_id != 'All') {
            $allData = $allData->where('main_pricelists.subcon_id',$subcon_id);
        }

        $allData = $allData->orderBy('id', 'DESC')->findAll();
        $main_pricelists = $allData;

        $main_products = $this->mainProductModel
            ->whereIn('category',['FG','Material','Others Material'])
            ->orderBy('id', 'DESC')
            ->findAll();
        $subcons = $this->subconModel
            ->orderBy('id', 'DESC')
            ->findAll();
    
        return view('dashboards/main_pricelist', compact('title', 'main_pricelists', 'main_products','subcons'));
    }

    public function main_pricelist_detail($id)
    {
        $main_product_id = $this->request->getGet('main_product_id') ?? null;
        
        $title = '- Main Pricelist Detail';
        $allData = $this->mainPricelistDetailModel
            ->select('main_pricelist_details.*, main_products.code as main_product_code, main_products.name as main_product_name, main_pricelists.number as main_pricelist_number, pricing_unit.name as pricing_unit_name')
            ->join('main_products', 'main_products.id = main_pricelist_details.main_product_id', 'left')
            ->join('main_pricelists', 'main_pricelists.id = main_pricelist_details.main_pricelist_id', 'left')
            // §11: satuan dari harga. Tanpa ini layar hanya menampilkan angka
            // tanpa menyatakan "per apa" — dan Rp150 bisa berarti per gram atau
            // per kg, dua hal yang berselisih seribu kali.
            ->join('units pricing_unit', 'pricing_unit.id = main_pricelist_details.pricing_unit_id', 'left')
            ->where('main_pricelist_details.main_pricelist_id', $id);

        if ($main_product_id != null && $main_product_id != 'All') {
            $allData = $allData->where('main_pricelist_details.main_product_id',$main_product_id);
        }
        
        $allData = $allData->orderBy('id', 'DESC')->findAll();
        $main_pricelist_details = $allData;

        $main_products = $this->mainProductModel
            ->whereIn('category',['FG','Material','Others Material'])
            ->orderBy('id', 'DESC')
            ->findAll();
        $main_pricelists = $this->mainPricelistModel
            ->orderBy('id', 'DESC')
            ->findAll();
        $main_pricelist = $this->mainPricelistModel
            ->where('id', $id)
            ->first();

        // Pilihan satuan harga. Diurut menurut nama supaya operator mencarinya
        // di tempat yang sama setiap kali, bukan menurut urutan pembuatan.
        $units = $this->unitModel->orderBy('name', 'ASC')->findAll();

        return view('dashboards/main_pricelist_detail', compact('title', 'main_pricelist_details', 'main_products', 'main_pricelists', 'main_pricelist', 'units'));
    }

    public function main_pricelist_service()
    {
        $title = '- Main Pricelist Service';
        $subcon_id = $this->request->getGet('subcon_id') ?? null;

        $allData = $this->mainPricelistServiceModel
            ->select('main_pricelist_services.*, s.name as subcon_name')
            ->join('subcons s', 's.id = main_pricelist_services.subcon_id', 'left');

        if ($subcon_id != null && $subcon_id != 'All') {
            $allData = $allData->where('main_pricelist_services.subcon_id',$subcon_id);
        }

        $allData = $allData->orderBy('id', 'DESC')->findAll();
        $main_pricelist_services = $allData;

        $main_products = $this->mainProductModel
            ->whereIn('category',['Service'])
            ->orderBy('id', 'DESC')
            ->findAll();
        $subcons = $this->subconModel
            ->orderBy('id', 'DESC')
            ->findAll();
    
        return view('dashboards/main_pricelist_service', compact('title', 'main_pricelist_services', 'main_products','subcons'));
    }

    public function main_pricelist_service_detail($id)
    {
        $main_product_id = $this->request->getGet('main_product_id') ?? null;
        
        $title = '- Main Pricelist Service Detail';
        $allData = $this->mainPricelistServiceDetailModel
            ->select('main_pricelist_service_details.*, main_products.code as main_product_code, main_products.name as main_product_name, main_pricelist_services.number as main_pricelist_number')
            ->join('main_products', 'main_products.id = main_pricelist_service_details.main_product_id', 'left')
            ->join('main_pricelist_services', 'main_pricelist_services.id = main_pricelist_service_details.main_pricelist_id', 'left')
            ->where('main_pricelist_service_details.main_pricelist_id', $id);

        if ($main_product_id != null && $main_product_id != 'All') {
            $allData = $allData->where('main_pricelist_service_details.main_product_id',$main_product_id);
        }
        
        $allData = $allData->orderBy('id', 'DESC')->findAll();
        $main_pricelist_service_details = $allData;

        $main_products = $this->mainProductModel
            ->whereIn('category',['Service'])
            ->orderBy('id', 'DESC')
            ->findAll();
        $main_pricelist_services = $this->mainPricelistServiceModel
            ->orderBy('id', 'DESC')
            ->findAll();
        $main_pricelist = $this->mainPricelistServiceModel
            ->where('id', $id)
            ->first();
    
        return view('dashboards/main_pricelist_service_detail', compact('title', 'main_pricelist_service_details', 'main_products', 'main_pricelist_services', 'main_pricelist'));
    }

    private function buildProductTree($products)
    {
        $productsByParent = [];
        $allProducts = [];
    
        foreach ($products as $product) {
            $allProducts[$product['id']] = $product;
            $parentId = $product['parent_id'] ?? null;
            if (!isset($productsByParent[$parentId])) {
                $productsByParent[$parentId] = [];
            }
            $productsByParent[$parentId][] = $product;
        }
    
        foreach ($productsByParent as &$group) {
            usort($group, function($a, $b) {
                return strcmp($a['name'], $b['name']);
            });
        }
    
        $result = [];
        $this->addChildrenToTree($result, $productsByParent, null, 0);
    
        return $result;
    }

    private function addChildrenToTree(&$result, $productsByParent, $parentId, $level)
    {
        if (!isset($productsByParent[$parentId])) {
            return;
        }
    
        foreach ($productsByParent[$parentId] as $product) {
            $product['tree_level'] = $level;
            $product['tree_prefix'] = $this->getTreePrefix($level);
        
            $result[] = $product;
        
            $this->addChildrenToTree($result, $productsByParent, $product['id'], $level + 1);
        }
    }

    private function getTreePrefix($level)
    {
        if ($level === 0) {
            return '';
        }
    
        $prefix = '';
        for ($i = 1; $i < $level; $i++) {
            $prefix .= '│&nbsp;&nbsp;&nbsp;';
        }
        $prefix .= '├─&nbsp;';
    
        return $prefix;
    }

    public function materials()
    {
        $subconId = $this->request->getGet('subcon_id') ?? null;
        if (! $this->scope()->canSeeAllSubcons()) {
            $subconId = $this->scope()->subconId();
        }
        $title = '- Materials';
        $materials = $this->materialModel
            ->select('materials.*, units.name as unit_name, sc.name as subcon_name')
            ->join('units', 'units.id = materials.unit_id', 'left')
            ->join('subcons sc', 'sc.id = materials.subcon_id', 'left');
        if ($subconId) {
            $materials = $materials->where('sc.id',$subconId);
        }
        $materials = $materials->orderBy('id', 'DESC')->findAll();

        $units = $this->unitModel->findAll();
        $subcons = $this->subconModel->findAll();
        return view('dashboards/materials', compact('title', 'materials', 'units','subcons'));
    }

    public function productBoms($productId)
    {
        $title = '- Product BOMs';
        $product = $this->productModel->select('products.*, subcons.name as subcon_name')
        ->join('subcons', 'subcons.id = products.subcon_id', 'left')
        ->where('products.id', $productId)->first();
        
        if (!$product) {
            session()->setFlashdata('error', 'Product not found!');
            return redirect()->to(route('dashboard.products'));
        }
        
        $boms = $this->bomModel->select('boms.*, materials.name as material_name, materials.code as material_code, units.name as unit_name, subcons.name as subcon_name')
                        ->join('materials', 'materials.id = boms.material_id')
                        ->join('units', 'units.id = materials.unit_id', 'left')
                        ->join('subcons', 'subcons.id = materials.subcon_id', 'left')
                        ->where('boms.product_id', $product['id'])
                        ->orderBy('materials.id', 'DESC')
                        ->findAll();
        
        $materials = $this->materialModel->select('materials.*, units.name as unit_name, subcons.name as subcon_name')
                                ->join('units', 'units.id = materials.unit_id', 'left')
                                ->join('subcons', 'subcons.id = materials.subcon_id', 'left')
                                ->orderBy('materials.id', 'DESC')
                                ->findAll();

        return view('dashboards/product_boms', compact('title', 'product', 'boms', 'materials'));
    }

    public function menuCategories()
    {
        $title = '- Menu Categories';
        $menuCategories = $this->menuCategoryModel->orderBy('order', 'ASC')->findAll();
    
        return view('dashboards/menu_categories', compact('title', 'menuCategories'));
    }

    public function menuCategoryDetails($categoryId)
    {
        $title = '- Menu Category Details';
        
        $menuCategory = $this->menuCategoryModel->find($categoryId);
        if (!$menuCategory) {
            return redirect()->to(route('dashboard.menucategories'))->with('error', 'Menu category not found.');
        }

        $categoryDetails = $this->menuCategoryDetailModel
            ->select('menu_category_details.*, menus.name as menu_name, menus.code as menu_code, menus.route as menu_route, menus.icon as menu_icon, menus.is_active as menu_is_active')
            ->join('menus', 'menus.id = menu_category_details.menu_id')
            ->where('menu_category_details.menu_category_id', $categoryId)
            ->orderBy('menu_category_details.order', 'ASC')
            ->findAll();

        $assignedMenuIds = array_column($categoryDetails, 'menu_id');

        if (!empty($assignedMenuIds)) {
            $availableMenus = $this->menuModel->whereNotIn('id', $assignedMenuIds)->findAll();
        } else {
            $availableMenus = $this->menuModel->findAll();
        }
        
        $allMenus = $this->menuModel->findAll();

        return view('dashboards/menu_category_details', compact('title', 'menuCategory', 'categoryDetails', 'availableMenus', 'allMenus'));
    }

    public function menuCategoryManage()
    {
        $categories = $this->menuCategoryModel->orderBy('order', 'ASC')->findAll();
        
        $menuCategories = [];
        foreach ($categories as $category) {
            $details = $this->menuCategoryDetailModel
                ->select('menu_category_details.*, menus.name as menu_name')
                ->join('menus', 'menus.id = menu_category_details.menu_id', 'left')
                ->where('menu_category_details.menu_category_id', $category['id'])
                ->orderBy('menu_category_details.order', 'ASC')
                ->findAll();
            
            $category['details'] = $details;
            $menuCategories[] = $category;
        }

        $data = [
            'title' => 'Manage Menu Category Order',
            'menuCategories' => $menuCategories
        ];

        return view('dashboards/menu_category_manage', $data);
    }

    public function transactions()
    {
        $title = '- Transactions';
        
        return view('dashboards/transactions', compact('title'));
    }

    public function employee()
    {
        $title = '- Employees';
        $employee = $this->employeeModel->select('employees.*')
        ->orderBy('id', 'DESC')
        ->findAll();
        
        return view('dashboards/employee', compact('title', 'employee'));
    }

    public function machine()
    {
        $title = '- Machines';
        $showDeleted = $this->request->getGet('show_deleted') == '1';
        $machine = $showDeleted
            ? $this->machineModel->select('machines.*')->onlyDeleted()->orderBy('id', 'DESC')->findAll()
            : $this->machineModel->select('machines.*')->orderBy('id', 'DESC')->findAll();

        return view('dashboards/machine', compact('title', 'machine', 'showDeleted'));
    }

    public function checkups()
    {
        $title = '- Checkup';
        $checkup = $this->checkupModel
        ->select("
            checkups.*,
            transactions.code as transaction_name,
            employees.name as employee_name,
            machines.name as machine_name,
            main_products.name as product_name,
            users1.username as username1,
            users2.username as username2,
            users3.username as username3
        ")
        ->join('transactions', 'transactions.id = checkups.transaction_id', 'left')
        ->join('employees', 'employees.id = checkups.employee_id', 'left')
        ->join('machines', 'machines.id = checkups.machine_id', 'left')
        ->join('main_product_details', 'main_product_details.id = checkups.product_id', 'left')
        ->join('main_products', 'main_products.id = main_product_details.main_product_id', 'left')
        ->join('users as users1', 'users1.id = checkups.confirm1_by', 'left')
        ->join('users as users2', 'users2.id = checkups.confirm2_by', 'left')
        ->join('users as users3', 'users3.id = checkups.confirm3_by', 'left');

        if (! $this->scope()->canSeeAllSubcons()) {
            $subconId = $this->scope()->subconId();
            $checkup = $checkup->where('transactions.subcon_id', $subconId);
        }

        $checkup = $checkup->orderBy('checkups.id', 'DESC')
        ->get()
        ->getResultArray();

        foreach ($checkup as $i => $value) {
            $data = $this->ngCheckupModel
            ->select("
                ng_checkups.*,
                master_checkups.name
            ")
            ->join('master_checkups', 'master_checkups.id = ng_checkups.master_checkup_id', 'left')
            ->where('ng_checkups.checkup_id', $value['id'])
            ->get()
            ->getResultArray();
            $checkup[$i]['details'] = $data;
        }



        $employee = $this->employeeModel->select('employees.*')
        ->orderBy('id', 'DESC')->get()->getResultArray();

        $master_checkup = $this->masterCheckupModel->select('master_checkups.*')
        ->orderBy('id', 'DESC')->get()->getResultArray();

        $machine = $this->machineModel->select('machines.*')
        ->orderBy('id', 'DESC')->get()->getResultArray();

        $transactionQuery = $this->transactionModel
        ->select("transactions.*, COALESCE(STRING_AGG(transaction_details.product_id::text, ','), '') AS product")
        ->join('transaction_details', 'transaction_details.transaction_id = transactions.id', 'left')
        ->where('transactions.status_sj', 3)
        ->groupBy('transactions.id')
        ->orderBy('transactions.id', 'DESC');

        if (! $this->scope()->canSeeAllSubcons()) {
            $transactionQuery->where('transactions.subcon_id', $this->scope()->subconId());
        }

        $transaction = $transactionQuery->get()->getResultArray();

        $product = $this->mainProductModel
        ->select("
            main_products.*,
            main_product_details.id
        ")
        ->join('main_product_details', 'main_product_details.main_product_id = main_products.id', 'left')
        ->orderBy('main_products.id', 'DESC')->get()->getResultArray();
        
        return view('dashboards/checkup', compact('title', 'checkup', 'employee', 'machine', 'transaction', 'product','master_checkup'));
    }

    public function master_checkups()
    {
        $title = '- Master Checkup';
        $checkup = $this->masterCheckupModel
        ->select("
            master_checkups.*
        ");

        $checkup = $checkup->orderBy('master_checkups.id', 'DESC')
        ->get()
        ->getResultArray();
        
        return view('dashboards/master_checkup', compact('title', 'checkup'));
    }
    
    public function deliveryProducts()
    {
        $deliveryProductModel = $this->deliveryProductModel;
        $transactionModel = $this->transactionModel;

        $filters = [
            'status'         => $this->request->getGet('status'),
            'search'         => $this->request->getGet('search'),
            'transaction_id' => $this->request->getGet('transaction_id'),
        ];

        if ($this->request->getGet('date_to') != null) {
            $filters['date_to'] = $this->request->getGet('date_to');
        }

        if ($this->request->getGet('date_from') != null) {
            $filters['date_from'] = $this->request->getGet('date_from');
        }

        $builder = $deliveryProductModel->orderBy('id', 'DESC')->getList($filters);
        $deliveryProducts = $builder->findAll();

        $txQuery = $transactionModel
            ->select('id, code, date, created_at')
            ->whereIn('transactions.status_sj', [0, 1, 3]);
        if (! $this->scope()->canSeeAllSubcons()) {
            $subconId = $this->scope()->subconId();
            $txQuery = $txQuery->where('subcon_id', $subconId);
        }
        $transactions = $txQuery->orderBy('id', 'DESC')->findAll();

        $data = [
            'title'           => 'Delivery Products',
            'deliveryProducts' => $deliveryProducts,
            'transactions'    => $transactions,
            'allTransactions' => $transactions,
            'filters'         => $filters,
        ];

        return view('dashboards/delivery_products', $data);
    }
    
    public function deliveryMaterials()
    {
        $deliveryMaterialModel = $this->deliveryMaterialModel;
        $transactionModel = $this->transactionModel;

        $filters = [
            'status'         => $this->request->getGet('status'),
            'search'         => $this->request->getGet('search'),
            'transaction_id' => $this->request->getGet('transaction_id'),
        ];

        if ($this->request->getGet('date_to') != null) {
            $filters['date_to'] = $this->request->getGet('date_to');
        }

        if ($this->request->getGet('date_from') != null) {
            $filters['date_from'] = $this->request->getGet('date_from');
        }

        $builder = $deliveryMaterialModel->getList($filters);
        $deliveryMaterials = $builder->findAll();

        // Transactions for Create dropdown — only those NOT yet fully received
        $transactions = $transactionModel
            ->select('id, code, date, created_at')
            ->where('transactions.status_sj', 3)
            ->where('transactions.transaction_material', 1)
            ->where("transactions.id IN (
                SELECT DISTINCT mo.purchase_order_id
                FROM material_orders mo
                JOIN material_order_details mo_det ON mo_det.material_order_id = mo.id
                WHERE COALESCE(
                    (SELECT SUM(dmd.qty_received)
                     FROM delivery_material_details dmd
                     JOIN delivery_materials dm ON dm.id = dmd.delivery_material_id
                     WHERE dmd.material_id = mo_det.material_id
                       AND dmd.transaction_id = mo.purchase_order_id
                       AND dm.status = 'confirm'),
                    0
                ) < mo_det.quantity_ordered
            )", null, false);
        if (! $this->scope()->canSeeAllSubcons()) {
            $subconId = $this->scope()->subconId();
            $transactions = $transactions->where('transactions.subcon_id', $subconId);
        }
        $transactions = $transactions->orderBy('id', 'DESC')->findAll();

        // All completed material transactions for list filter (no quota filter)
        $allMaterialTransactionsQuery = $transactionModel
            ->select('id, code')
            ->where('status_sj', 3)
            ->where('transaction_material', 1);
        if (! $this->scope()->canSeeAllSubcons()) {
            $subconId = $this->scope()->subconId();
            $allMaterialTransactionsQuery = $allMaterialTransactionsQuery->where('subcon_id', $subconId);
        }
        $allMaterialTransactions = $allMaterialTransactionsQuery->orderBy('id', 'DESC')->findAll();

        $data = [
            'title'                   => 'Delivery Materials',
            'deliveryMaterials'       => $deliveryMaterials,
            'transactions'            => $transactions,
            'allMaterialTransactions' => $allMaterialTransactions,
            'filters'                 => $filters,
        ];

        return view('dashboards/delivery_materials', $data);
    }

    public function retur()
    {
        $filters = [
            'direction' => $this->request->getGet('direction'),
            'status' => $this->request->getGet('status'),
            'transaction_id' => $this->request->getGet('transaction_id'),
            'date_from' => $this->request->getGet('date_from'),
            'date_to' => $this->request->getGet('date_to'),
            'search' => $this->request->getGet('search')
        ];

        $returQuery = $this->returModel->getList($filters);
        
        $data['returs'] = $returQuery->orderBy('id', 'DESC')->findAll();

        $data['transactions'] = $this->transactionModel
            ->select('transactions.id, transactions.code, transactions.name_sj, subcons.name as subcon_name')
            ->join('subcons', 'subcons.id = transactions.subcon_id', 'left')
            ->orderBy('transactions.id', 'DESC')
            ->findAll();

        // Retur berjalan dua arah, jadi layar memerlukan SELURUH subcon —
        // termasuk IRC, yang menjadi pengirim pada retur barang jadi.
        $data['subcons'] = $this->subconModel
            ->select('id, name, main')
            ->orderBy('main', 'DESC')
            ->orderBy('name', 'ASC')
            ->findAll();

        return view('dashboards/retur', $data);
    }

    public function logHistory()
    {
        $db = Database::connect();
        
        $filters = [
            'date_from' => $this->request->getGet('date_from'),
            'date_to' => $this->request->getGet('date_to'),
            'action' => $this->request->getGet('action'),
            'table' => $this->request->getGet('table')
        ];
        
        $builder = $db->table('log_histories lh')
            ->select('lh.*, u.username, u.email as full_name')
            ->join('users u', 'u.id = lh.user_id', 'left');
        
        if (!empty($filters['date_from'])) {
            $builder->where('DATE(lh.created_at) >=', $filters['date_from']);
        }
        
        if (!empty($filters['date_to'])) {
            $builder->where('DATE(lh.created_at) <=', $filters['date_to']);
        }
        
        if (!empty($filters['action'])) {
            $builder->where('lh.action', $filters['action']);
        }
        
        if (!empty($filters['table'])) {
            $builder->where('lh.table', $filters['table']);
        }
        
        $builder->orderBy('lh.created_at', 'DESC');
        
        $logs = $builder->get()->getResultArray();
        
        $tables = $db->table('log_histories')
            ->select('table')
            ->distinct()
            ->orderBy('table', 'ASC')
            ->get()
            ->getResultArray();

        $actions = $db->table('log_histories')
            ->select('action')
            ->distinct()
            ->orderBy('action', 'ASC')
            ->get()
            ->getResultArray();
        
        $tablesList = array_column($tables, 'table');
        $actionsList = array_column($actions, 'action');
        
        $data = [
            'title' => 'Log History',
            'logs' => $logs,
            'filters' => $filters,
            'tables' => $tablesList,
            'actions' => $actionsList
        ];
        
        return view('dashboards/log_histories', $data);
    }


    // ------------------------------------------------- grafik dashboard (§122)

    /**
     * Produksi per hari, satu query.
     *
     * `COUNT(total_production)` dipertahankan apa adanya: ia menghitung BARIS
     * checkup yang kolomnya terisi, bukan menjumlahkan produksinya. Boleh jadi
     * yang dimaksud `SUM` — tetapi mengubah arti angkanya sekaligus dengan
     * mengubah cara menghitungnya membuat grafik lama dan baru tidak dapat
     * dibandingkan (§146). Perubahan arti adalah keputusan tersendiri.
     *
     * @param list<int> $days
     *
     * @return array<int, array{month: int, production: int}>
     */
    private function buildDailyChart(array $days, string $month, string $year): array
    {
        $rows = $this->checkupModel
            ->select('EXTRACT(DAY FROM created_at) AS d, COUNT(total_production) AS total_sum')
            ->where('EXTRACT(MONTH FROM created_at) = ' . (int) $month, null, false)
            ->where('EXTRACT(YEAR FROM created_at) = ' . (int) $year, null, false)
            ->groupBy('d')
            ->get()->getResultArray();

        $byDay = $this->keyByDay($rows);

        $chart = [];
        foreach ($days as $day) {
            $chart[$day] = ['month' => $day, 'production' => $byDay[$day] ?? 0];
        }

        return $chart;
    }

    /**
     * Produksi & pengiriman per hari untuk SATU subcon, dua query.
     *
     * @param list<int> $days
     *
     * @return array<int, array{days: int, production: int, delivery: int}>
     */
    private function buildDailySubconChart(array $days, string $month, string $year, ?int $subconId): array
    {
        $production = $this->checkupModel
            ->select('EXTRACT(DAY FROM checkups.created_at) AS d, COUNT(checkups.total_production) AS total_sum')
            ->join('transactions', 'transactions.id = checkups.transaction_id', 'left')
            ->where('transactions.subcon_id', $subconId)
            ->where('EXTRACT(MONTH FROM checkups.created_at) = ' . (int) $month, null, false)
            ->where('EXTRACT(YEAR FROM checkups.created_at) = ' . (int) $year, null, false)
            ->groupBy('d')
            ->get()->getResultArray();

        $delivery = $this->deliveryProductModel
            ->select('EXTRACT(DAY FROM delivery_products.created_at) AS d, COUNT(delivery_products.id) AS total_sum')
            ->join('transactions', 'transactions.id = delivery_products.transaction_id', 'left')
            ->where('transactions.subcon_id', $subconId)
            ->where('status', 'pending')
            ->where('EXTRACT(MONTH FROM delivery_products.created_at) = ' . (int) $month, null, false)
            ->where('EXTRACT(YEAR FROM delivery_products.created_at) = ' . (int) $year, null, false)
            ->groupBy('d')
            ->get()->getResultArray();

        $prodByDay = $this->keyByDay($production);
        $delByDay  = $this->keyByDay($delivery);

        $chart = [];
        foreach ($days as $day) {
            $chart[$day] = [
                'days'       => $day,
                'production' => $prodByDay[$day] ?? 0,
                'delivery'   => $delByDay[$day] ?? 0,
            ];
        }

        return $chart;
    }

    /**
     * Produksi, penerimaan, dan selisihnya per subcon untuk satu TAHUN.
     *
     * @param list<array<string, mixed>> $subcons
     *
     * @return array<int, array<string, mixed>>
     */
    private function buildSubconYearChart(array $subcons, string $year): array
    {
        $production = $this->sumBySubcon(
            $this->checkupModel
                ->select('transactions.subcon_id AS sid, SUM(checkups.total_production) AS total_sum')
                ->join('transactions', 'transactions.id = checkups.transaction_id', 'left')
                ->where('EXTRACT(YEAR FROM checkups.created_at) = ' . (int) $year, null, false)
                ->groupBy('transactions.subcon_id')
                ->get()->getResultArray(),
        );

        $ots = $this->sumBySubcon(
            $this->checkupModel
                ->select('transactions.subcon_id AS sid, SUM(checkups.total_production - checkups.total_ok3) AS total_sum')
                ->join('transactions', 'transactions.id = checkups.transaction_id', 'left')
                ->where('EXTRACT(YEAR FROM checkups.created_at) = ' . (int) $year, null, false)
                ->groupBy('transactions.subcon_id')
                ->get()->getResultArray(),
        );

        $delivery = $this->sumBySubcon(
            $this->deliveryProductDetailModel
                ->select('transactions.subcon_id AS sid, SUM(delivery_product_details.qty_received) AS total_sum')
                ->join('delivery_products', 'delivery_products.id = delivery_product_details.delivery_product_id', 'left')
                ->join('transactions', 'transactions.id = delivery_products.transaction_id', 'left')
                ->where('EXTRACT(YEAR FROM delivery_product_details.created_at) = ' . (int) $year, null, false)
                ->groupBy('transactions.subcon_id')
                ->get()->getResultArray(),
        );

        return $this->composeSubconChart($subcons, $production, $delivery, $ots);
    }

    /**
     * Sama seperti di atas, tetapi pengiriman & selisihnya disaring per BULAN.
     *
     * Produksinya sengaja tetap setahun penuh — itu perilaku yang sudah
     * berjalan, dan menyamakannya di sini berarti mengubah angka yang dibaca
     * orang tanpa diminta (§146, §149). Ketidaksimetrisan itu memang layak
     * ditinjau, tetapi sebagai keputusan tersendiri.
     *
     * @param list<array<string, mixed>> $subcons
     *
     * @return array<int, array<string, mixed>>
     */
    private function buildSubconMonthChart(array $subcons, string $month, string $yearFilter, string $year): array
    {
        $production = $this->sumBySubcon(
            $this->checkupModel
                ->select('transactions.subcon_id AS sid, SUM(checkups.total_production) AS total_sum')
                ->join('transactions', 'transactions.id = checkups.transaction_id', 'left')
                ->where('EXTRACT(YEAR FROM checkups.created_at) = ' . (int) $year, null, false)
                ->groupBy('transactions.subcon_id')
                ->get()->getResultArray(),
        );

        $ots = $this->sumBySubcon(
            $this->checkupModel
                ->select('transactions.subcon_id AS sid, SUM(checkups.total_production - checkups.total_ok3) AS total_sum')
                ->join('transactions', 'transactions.id = checkups.transaction_id', 'left')
                ->where('EXTRACT(MONTH FROM checkups.created_at) = ' . (int) $month, null, false)
                ->where('EXTRACT(YEAR FROM checkups.created_at) = ' . (int) $yearFilter, null, false)
                ->groupBy('transactions.subcon_id')
                ->get()->getResultArray(),
        );

        $delivery = $this->sumBySubcon(
            $this->deliveryProductDetailModel
                ->select('transactions.subcon_id AS sid, SUM(delivery_product_details.qty_received) AS total_sum')
                ->join('delivery_products', 'delivery_products.id = delivery_product_details.delivery_product_id', 'left')
                ->join('transactions', 'transactions.id = delivery_products.transaction_id', 'left')
                ->where('EXTRACT(MONTH FROM delivery_product_details.created_at) = ' . (int) $month, null, false)
                ->where('EXTRACT(YEAR FROM delivery_product_details.created_at) = ' . (int) $yearFilter, null, false)
                ->groupBy('transactions.subcon_id')
                ->get()->getResultArray(),
        );

        return $this->composeSubconChart($subcons, $production, $delivery, $ots);
    }

    /**
     * @param list<array<string, mixed>> $subcons
     * @param array<int, float>          $production
     * @param array<int, float>          $delivery
     * @param array<int, float>          $ots
     *
     * @return array<int, array<string, mixed>>
     */
    private function composeSubconChart(array $subcons, array $production, array $delivery, array $ots): array
    {
        $chart = [];

        foreach ($subcons as $key => $row) {
            $id          = (int) $row['id'];
            $chart[$key] = [
                'month'      => $row['name'],
                'production' => $production[$id] ?? 0,
                'delivery'   => $delivery[$id] ?? 0,
                'ots'        => $ots[$id] ?? 0,
            ];
        }

        return $chart;
    }

    /**
     * @param list<array<string, mixed>> $rows
     *
     * @return array<int, int>
     */
    private function keyByDay(array $rows): array
    {
        $out = [];

        foreach ($rows as $row) {
            $out[(int) $row['d']] = (int) $row['total_sum'];
        }

        return $out;
    }

    /**
     * @param list<array<string, mixed>> $rows
     *
     * @return array<int, float>
     */
    private function sumBySubcon(array $rows): array
    {
        $out = [];

        foreach ($rows as $row) {
            if (($row['sid'] ?? null) === null) {
                continue;
            }
            $out[(int) $row['sid']] = (float) ($row['total_sum'] ?? 0);
        }

        return $out;
    }
}
