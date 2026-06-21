
<?php 
    $currentSegment = service('uri')->getSegment(2);
?>
<!-- Sidebar -->
<div class="sidebar sidebar-style-2" data-background-color="white">
    <div class="sidebar-wrapper scrollbar scrollbar-inner">
        <div class="sidebar-content">
            <div class="user">
                <div class="avatar-sm float-left mr-2">
                    <img src="<?= base_url('assets/dashboard/img/profile.jpg'); ?>" alt="..." class="avatar-img rounded-circle">
                </div>
                <div class="info">
                    <a data-toggle="collapse" href="#collapseExample" aria-expanded="true">
                        <span>
                            <?= session()->get('username'); ?>
                            <span class="user-level"><?= ucfirst(session()->get('role')); ?></span>
                            <span class="caret"></span>
                        </span>
                    </a>
                    <div class="clearfix"></div>

                    <div class="collapse in" id="collapseExample">
                        <ul class="nav">
                            <li>
                                <a href="<?= route('dashboard.profile') ?>">
                                    <span class="link-collapse">My Profile</span>
                                </a>
                            </li>
                            <li>
                                <a href="#settings">
                                    <span class="link-collapse">Settings</span>
                                </a>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
            <ul class="nav nav-primary">
                <?php
                $db = \Config\Database::connect();

                $categories = $db->table('menu_categories')
                    ->select('id, name, "order"')
                    ->orderBy('"order"', 'asc')
                    ->get()
                    ->getResultArray();

                $assignedMenus = $db->table('menu_category_details')
                    ->select('menu_id')
                    ->get()
                    ->getResultArray();
                $assignedMenuIds = array_column($assignedMenus, 'menu_id');

                $otherMenus = [];
                if (!empty($assignedMenuIds)) {
                    $otherMenus = $db->table('menus')
                        ->select('id, name, code, route, icon')
                        ->where('is_active', true)
                        ->whereNotIn('id', $assignedMenuIds)
                        ->orderBy('id', 'asc')
                        ->get()
                        ->getResultArray();
                } else {
                    $otherMenus = $db->table('menus')
                        ->select('id, name, code, route, icon')
                        ->where('is_active', true)
                        ->orderBy('id', 'asc')
                        ->get()
                        ->getResultArray();
                }

                $currentRoute = service('router')->getMatchedRouteOptions()['as'] ?? null;
                ?>

                <?php foreach ($categories as $category): ?>
                    <?php
                    $menus = $db->table('menu_category_details')
                        ->select('menus.id, menus.name, menus.code, menus.route, menus.icon')
                        ->join('menus', 'menus.id = menu_category_details.menu_id')
                        ->where('menu_category_details.menu_category_id', $category['id'])
                        ->where('menus.is_active', true)
                        ->orderBy('menu_category_details."order"', 'asc')
                        ->get()
                        ->getResultArray();

                    $accessibleMenus = array_filter($menus, function ($menu) {
                        return user_permission($menu['code'] . '.view');
                    });
                    ?>

                    <?php if (!empty($accessibleMenus)): ?>
                        <li class="nav-section">
                            <span class="sidebar-mini-icon">
                                <i class="fa fa-ellipsis-h"></i>
                            </span>
                            <h4 class="text-section"><?= esc($category['name']) ?></h4>
                        </li>

                        <?php foreach ($accessibleMenus as $menu): ?>
                            <li class="nav-item <?= $currentRoute == $menu['route'] ? 'active' : '' ?>">
                                <a href="<?= route($menu['route']) ?>">
                                    <i class="<?= $menu['icon'] ?>"></i>
                                    <p><?= esc($menu['name']) ?></p>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    <?php endif; ?>
                <?php endforeach; ?>

                <?php
                $accessibleOtherMenus = array_filter($otherMenus, function ($menu) {
                    return user_permission($menu['code'] . '.view');
                });
                ?>

                <?php if (!empty($accessibleOtherMenus)): ?>
                    <li class="nav-section">
                        <span class="sidebar-mini-icon">
                            <i class="fa fa-ellipsis-h"></i>
                        </span>
                        <h4 class="text-section">Others</h4>
                    </li>

                    <?php foreach ($accessibleOtherMenus as $menu): ?>
                        <li class="nav-item <?= $currentRoute == $menu['route'] ? 'active' : '' ?>">
                            <a href="<?= route($menu['route']) ?>">
                                <i class="<?= $menu['icon'] ?>"></i>
                                <p><?= esc($menu['name']) ?></p>
                            </a>
                        </li>
                    <?php endforeach; ?>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</div>
<!-- End Sidebar -->