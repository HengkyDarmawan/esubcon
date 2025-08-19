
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
                                <a href="#profile">
                                    <span class="link-collapse">My Profile</span>
                                </a>
                            </li>
                            <li>
                                <a href="#edit">
                                    <span class="link-collapse">Edit Profile</span>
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
                <!-- <li class="nav-item <?= empty($currentSegment) || $currentSegment == 'index' ? 'active' : '' ?>">
                    <a href="<?= route('dashboard.index') ?>">
                        <i class="fas fa-home"></i>
                        <p>Dashboard</p>
                    </a>
                </li>
                <li class="nav-item <?= $currentSegment == 'services' ? 'active' : '' ?>">
                    <a href="<?= route('dashboard.services') ?>">
                        <i class="fas fa-concierge-bell"></i>
                        <p>Services</p>
                    </a>
                </li>
                <li class="nav-item <?= $currentSegment == 'products' || $currentSegment == 'product' ? 'active' : '' ?>">
                    <a href="<?= route('dashboard.products') ?>">
                        <i class="fas fa-box"></i>
                        <p>Products</p>
                    </a>
                </li>
                <li class="nav-section">
                    <span class="sidebar-mini-icon">
                        <i class="fa fa-ellipsis-h"></i>
                    </span>
                    <h4 class="text-section">Master</h4>
                </li>
                <li class="nav-item <?= $currentSegment == 'roles' ? 'active' : '' ?>">
                    <a href="<?= route('dashboard.roles') ?>">
                        <i class="fas fa-user-shield"></i>
                        <p>Roles</p>
                    </a>
                </li>
                <li class="nav-item <?= $currentSegment == 'users' ? 'active' : '' ?>">
                    <a href="<?= route('dashboard.users') ?>">
                        <i class="fas fa-users"></i>
                        <p>Users</p>
                    </a>
                </li>
                <li class="nav-item <?= $currentSegment == 'menu' ? 'active' : '' ?>">
                    <a href="<?= route('dashboard.menu') ?>">
                        <i class="fas fa-sitemap"></i>
                        <p>Menu</p>
                    </a>
                </li>
                <li class="nav-item <?= $currentSegment == 'permissions' ? 'active' : '' ?>">
                    <a href="<?= route('dashboard.permissions') ?>">
                        <i class="fas fa-user-shield"></i>
                        <p>Permissions</p>
                    </a>
                </li>
                <li class="nav-item <?= $currentSegment == 'units' ? 'active' : '' ?>">
                    <a href="<?= route('dashboard.units') ?>">
                        <i class="fas fa-ruler-combined"></i>
                        <p>Units</p>
                    </a>
                </li>
                <li class="nav-item <?= $currentSegment == 'subcons' ? 'active' : '' ?>">
                    <a href="<?= route('dashboard.subcons') ?>">
                        <i class="fas fa-handshake"></i>
                        <p>Subcons</p>
                    </a>
                </li>
                <li class="nav-item <?= $currentSegment == 'pricelists' ? 'active' : '' ?>">
                    <a href="<?= route('dashboard.pricelists') ?>">
                        <i class="fas fa-tags"></i>
                        <p>Pricelists</p>
                    </a>
                </li>
                <li class="nav-item <?= $currentSegment == 'materials' ? 'active' : '' ?>">
                    <a href="<?= route('dashboard.materials') ?>">
                        <i class="fas fa-cubes"></i>
                        <p>Materials</p>
                    </a>
                </li> -->
                <!-- <li class="nav-section">
                    <span class="sidebar-mini-icon">
                        <i class="fa fa-ellipsis-h"></i>
                    </span>
                    <h4 class="text-section">Example Menu</h4>
                </li>
                <li class="nav-item">
                    <a data-toggle="collapse" href="#base">
                        <i class="fas fa-layer-group"></i>
                        <p>Collapsed Menu</p>
                        <span class="caret"></span>
                    </a>
                    <div class="collapse" id="base">
                        <ul class="nav nav-collapse">
                            <li>
                                <a href="#">
                                    <span class="sub-item">Avatars</span>
                                </a>
                            </li>
                            <li>
                                <a href="#">
                                    <span class="sub-item">Buttons</span>
                                </a>
                            </li>
                        </ul>
                    </div>
                </li>
                <li class="nav-item">
                    <a href="widgets.html">
                        <i class="fas fa-desktop"></i>
                        <p>Single Menu</p>
                        <span class="badge badge-success">4</span>
                    </a>
                </li> -->
                <li class="nav-section">
                    <span class="sidebar-mini-icon">
                        <i class="fa fa-ellipsis-h"></i>
                    </span>
                    <h4 class="text-section">Menu</h4>
                </li>
                <?php
                    $db = \Config\Database::connect();
                    $menus = $db->table('menus')
                        ->select('name, code, route, icon')
                        ->orderBy('id', 'asc')
                        ->get()
                        ->getResultArray();
                        
                    $currentRoute = service('router')->getMatchedRouteOptions()['as'] ?? null;
                ?>

                <?php foreach ($menus as $menu): ?>
                    <?php if (user_permission($menu['code'] . '.view')): ?>
                        <li class="nav-item <?= $currentRoute == $menu['route'] ? 'active' : '' ?>">
                            <a href="<?= route($menu['route']) ?>">
                                <i class="<?= $menu['icon'] ?>"></i>
                                <p><?= esc($menu['name']) ?></p>
                            </a>
                        </li>
                    <?php endif; ?>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
</div>
<!-- End Sidebar -->