<?php

namespace App\Controllers;
use App\Models\BomModel;
use App\Models\MenuModel;
use App\Models\RoleModel;
use App\Models\UnitModel;
use App\Models\UserModel;
use App\Models\SubconModel;
use App\Models\ProductModel;
use App\Models\ServiceModel;
use App\Models\MaterialModel;
use App\Models\PricelistModel;
use App\Models\PermissionModel;
use App\Controllers\BaseController;
use App\Models\RolePermissionModel;
use CodeIgniter\HTTP\ResponseInterface;

class Dashboard extends BaseController
{
    protected $userModel;
    protected $roleModel;
    protected $menuModel;
    protected $permissionModel;
    protected $rolePermissionModel;
    protected $unitModel;
    protected $subconModel;
    protected $pricelistModel;
    protected $serviceModel;
    protected $productModel;
    protected $materialModel;
    protected $bomModel;

    public function __construct()
    {
        $this->userModel           = new UserModel();
        $this->roleModel           = new RoleModel();
        $this->menuModel           = new MenuModel();
        $this->permissionModel     = new PermissionModel();
        $this->rolePermissionModel = new RolePermissionModel();
        $this->unitModel           = new UnitModel();
        $this->subconModel         = new SubconModel();
        $this->pricelistModel      = new PricelistModel();
        $this->serviceModel        = new ServiceModel();
        $this->productModel        = new ProductModel();
        $this->materialModel       = new MaterialModel();
        $this->bomModel            = new BomModel();
    }

    public function index()
    {
        $title = '- Dashboard';
        return view('dashboards/index', compact('title'));
    }

    public function roles()
    {
        $title = '- Roles';
        $roles = $this->roleModel->findAll();
        
        return view('dashboards/roles', compact('title', 'roles'));
    }
    
    public function users()
    {
        $title = '- Users';
        $users = $this->userModel->select('users.*, roles.name as role_name')
                                 ->join('roles', 'roles.id = users.role_id', 'left')
                                 ->findAll();
        $roles = $this->roleModel->findAll();
        
        return view('dashboards/users', compact('title', 'users', 'roles'));
    }

    public function menu()
    {
        $title = '- Menu Management';
        $menus = $this->menuModel->findAll();
        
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

        $permissions = $this->permissionModel->where('menu_id', $menuId)->findAll();
        
        return view('dashboards/menu_permissions', compact('title', 'menu', 'permissions'));
    }

    public function permissions()
    {
        $title = '- Permissions Management';
        
        $roles = $this->roleModel->select('roles.*, COUNT(role_permissions.permission_id) as permissions_count')
                                ->join('role_permissions', 'role_permissions.role_id = roles.id', 'left')
                                ->groupBy('roles.id')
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
        $units = $this->unitModel->findAll();

        return view('dashboards/units', compact('title', 'units'));
    }

    public function subcons()
    {
        $title = '- Subcons';
        $subcons = $this->subconModel->select('subcons.*, users.username')
                                    ->join('users', 'users.id = subcons.user_id', 'left')
                                    ->findAll();
        $users = $this->userModel->findAll();
        
        return view('dashboards/subcons', compact('title', 'subcons', 'users'));
    }

    public function pricelists()
    {
        $title = '- Pricelists';
        $pricelists = $this->pricelistModel->select('pricelists.*, subcons.name as subcon_name')
                                        ->join('subcons', 'subcons.id = pricelists.subcon_id', 'left')
                                        ->orderBy('pricelists.start_date', 'DESC')
                                        ->findAll();
        $subcons = $this->subconModel->findAll();
        
        return view('dashboards/pricelists', compact('title', 'pricelists', 'subcons'));
    }

    public function services()
    {
        $title = '- Services';
        $services = $this->serviceModel->select('services.*, pr.price as pricelist_name, sc.name as subcon_name')
                                    ->join('pricelists pr', 'pr.id = services.pricelist_id', 'left')
                                    ->join('subcons sc', 'sc.id = pr.subcon_id', 'left')
                                    ->findAll();
        $today = date('Y-m-d');
        $pricelists = $this->pricelistModel
            ->select('pricelists.*, sc.name as subcon_name')
            ->join('subcons sc', 'sc.id = pricelists.subcon_id', 'left')
            ->where('start_date <=', $today)
            ->where('end_date >=', $today)
            ->orderBy('sc.name', 'ASC')
            ->findAll();
        
        return view('dashboards/services', compact('title', 'services', 'pricelists'));
    }

    public function products()
    {
        $title = '- Products';
        $allProducts = $this->productModel
            ->select('products.*, u.name as unit_name, pr.price as pricelist_name, pp.name as parent_name, sc.name as subcon_name, (SELECT COUNT(id) FROM boms WHERE boms.product_id = products.id) as bom')
            ->join('units u', 'u.id = products.unit_id', 'left')
            ->join('pricelists pr', 'pr.id = products.pricelist_id', 'left')
            ->join('products pp', 'pp.id = products.parent_id', 'left')
            ->join('subcons sc', 'sc.id = pr.subcon_id', 'left')
            ->findAll();
    
        $products = $this->buildProductTree($allProducts);
    
        $units = $this->unitModel
            ->orderBy('name', 'ASC')
            ->findAll();
    
        $today = date('Y-m-d');
        $pricelists = $this->pricelistModel
            ->select('pricelists.*, sc.name as subcon_name')
            ->join('subcons sc', 'sc.id = pricelists.subcon_id', 'left')
            ->where('start_date <=', $today)
            ->where('end_date >=', $today)
            ->orderBy('sc.name', 'ASC')
            ->findAll();
    
        $parentProducts = $this->productModel
            ->select('id, name')
            ->where('is_active', true)
            ->orderBy('name', 'ASC')
            ->findAll();
    
        return view('dashboards/products', compact('title', 'products', 'units', 'pricelists', 'parentProducts'));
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
        $title = '- Materials';
        $materials = $this->materialModel
            ->select('materials.*, units.name as unit_name')
            ->join('units', 'units.id = materials.unit_id', 'left')
            ->findAll();
        $units = $this->unitModel->findAll();
        return view('dashboards/materials', compact('title', 'materials', 'units'));
    }

    public function productBoms($productCode)
    {
        $title = '- Product BOMs';
        $product = $this->productModel->where('code', $productCode)->first();
        
        if (!$product) {
            session()->setFlashdata('error', 'Product not found!');
            return redirect()->to(route('dashboard.products'));
        }
        
        $boms = $this->bomModel->select('boms.*, materials.name as material_name, materials.code as material_code, units.name as unit_name')
                        ->join('materials', 'materials.id = boms.material_id')
                        ->join('units', 'units.id = materials.unit_id', 'left')
                        ->where('boms.product_id', $product['id'])
                        ->orderBy('materials.name', 'ASC')
                        ->findAll();
        
        $materials = $this->materialModel->select('materials.*, units.name as unit_name')
                                ->join('units', 'units.id = materials.unit_id', 'left')
                                ->orderBy('materials.name', 'ASC')
                                ->findAll();

        return view('dashboards/product_boms', compact('title', 'product', 'boms', 'materials'));
    }
}