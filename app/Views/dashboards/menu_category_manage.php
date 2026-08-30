<?= $this->extend('layouts/dashboard') ?>

<?= $this->section('content') ?>
<div class="panel-header bg-primary-gradient">
    <div class="page-inner py-5">
        <div class="d-flex align-items-left align-items-md-center flex-column flex-md-row">
            <div>
                <h2 class="text-white pb-2 fw-bold">Manage Menu Category Order</h2>
                <h5 class="text-white op-7 mb-2">Drag and drop to reorder categories and menus</h5>
            </div>
            <div class="ml-md-auto py-2 py-md-0">
                <a href="<?= route('dashboard.menucategories') ?>" class="btn btn-white btn-border btn-round mr-2">
                    <i class="fa fa-arrow-left"></i> Back to Categories
                </a>
                <button type="button" class="btn btn-success btn-round" onclick="saveOrder()">
                    <i class="fa fa-save"></i> Save Order
                </button>
            </div>
        </div>
    </div>
</div>

<div class="page-inner mt--5" id="sortableContainer">
    <?php if (session()->getFlashdata('success')): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <strong>Success!</strong> <?= session()->getFlashdata('success') ?>
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    <?php endif; ?>

    <?php if (session()->getFlashdata('error')): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <strong>Error!</strong> <?= session()->getFlashdata('error') ?>
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    <?php endif; ?>

    <div class="row mt--2">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title">Menu Categories & Details Order Management</h4>
                    <p class="card-category">Drag categories and menus to reorder them</p>
                </div>
                <div class="card-body">
                    <div id="categoryList" class="sortable-list">
                        <?php foreach ($menuCategories as $category): ?>
                        <div class="category-item" data-category-id="<?= $category['id'] ?>">
                            <div class="category-header">
                                <div class="d-flex align-items-center">
                                    <i class="fas fa-grip-vertical text-muted mr-2 drag-handle"></i>
                                    <div class="category-info flex-grow-1">
                                        <h5 class="mb-0"><?= esc($category['name']) ?></h5>
                                        <!-- <small class="text-muted">Category Order: <?= $category['order'] ?></small> -->
                                    </div>
                                    <span class="badge badge-primary"><?= count($category['details']) ?> menus</span>
                                </div>
                            </div>
                            
                            <?php if (!empty($category['details'])): ?>
                            <div class="menu-details mt-3">
                                <div class="menu-list" data-category-id="<?= $category['id'] ?>">
                                    <?php foreach ($category['details'] as $detail): ?>
                                    <div class="menu-item" data-detail-id="<?= $detail['id'] ?>">
                                        <div class="d-flex align-items-center p-2">
                                            <i class="fas fa-grip-vertical text-muted mr-2 drag-handle-menu"></i>
                                            <div class="menu-info flex-grow-1">
                                                <span class="menu-name"><?= esc($detail['menu_name']) ?></span>
                                                <!-- <small class="text-muted ml-2">Order: <?= $detail['order'] ?></small> -->
                                            </div>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            <?php else: ?>
                            <div class="menu-details mt-3">
                                <div class="text-center text-muted py-3">
                                    <i class="fas fa-utensils fa-2x mb-2"></i>
                                    <p>No menus in this category</p>
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>
                        <?php endforeach; ?>
                    </div>

                    <?php if (empty($menuCategories)): ?>
                    <div class="text-center py-5">
                        <i class="fas fa-list fa-3x text-muted mb-3"></i>
                        <h5 class="text-muted">No menu categories found</h5>
                        <p class="text-muted">Create some menu categories first to manage their order.</p>
                        <a href="<?= route('dashboard.menucategories') ?>" class="btn btn-primary">
                            <i class="fa fa-plus"></i> Add Categories
                        </a>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('styles') ?>
<style>
.sortable-list {
    min-height: 50px;
}

.category-item {
    background: #fff;
    border: 1px solid #e9ecef;
    border-radius: 8px;
    margin-bottom: 20px;
    padding: 20px;
    transition: all 0.3s ease;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.category-item:hover {
    box-shadow: 0 4px 8px rgba(0,0,0,0.15);
}

.category-item.sortable-chosen {
    transform: rotate(5deg);
    box-shadow: 0 8px 16px rgba(0,0,0,0.2);
}

.category-header {
    border-bottom: 1px solid #f1f1f1;
    padding-bottom: 15px;
    margin-bottom: 15px;
}

.drag-handle {
    cursor: grab;
    font-size: 18px;
}

.drag-handle:active {
    cursor: grabbing;
}

.menu-details {
    background: #f8f9fa;
    border-radius: 6px;
    padding: 15px;
}

.menu-list {
    min-height: 40px;
}

.menu-item {
    background: white;
    border: 1px solid #dee2e6;
    border-radius: 4px;
    margin-bottom: 8px;
    transition: all 0.3s ease;
}

.menu-item:last-child {
    margin-bottom: 0;
}

.menu-item:hover {
    border-color: #007bff;
    box-shadow: 0 2px 4px rgba(0,123,255,0.1);
}

.menu-item.sortable-chosen {
    transform: scale(1.02);
    box-shadow: 0 4px 8px rgba(0,123,255,0.2);
}

.drag-handle-menu {
    cursor: grab;
    font-size: 14px;
}

.drag-handle-menu:active {
    cursor: grabbing;
}

.menu-name {
    font-weight: 500;
    color: #495057;
}

.sortable-ghost {
    opacity: 0.5;
}

.category-info h5 {
    color: #2c3e50;
    font-weight: 600;
}

.no-menus {
    text-align: center;
    color: #6c757d;
    font-style: italic;
    padding: 20px;
}

.saving-order {
    opacity: 0.7;
    pointer-events: none;
}

.saving-order .category-item {
    background: #f8f9fa;
}
</style>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="https://cdnjs.cloudflare.com/ajax/libs/Sortable/1.15.0/Sortable.min.js"></script>
<script>
let categoryOrder = [];
let menuOrders = {};

$(document).ready(function() {
    initializeSortable();
});

function initializeSortable() {
    const categoryList = document.getElementById('categoryList');
    if (categoryList) {
        new Sortable(categoryList, {
            animation: 150,
            handle: '.drag-handle',
            ghostClass: 'sortable-ghost',
            chosenClass: 'sortable-chosen',
            onEnd: function(evt) {
                updateCategoryOrder();
            }
        });
    }

    const menuLists = document.querySelectorAll('.menu-list');
    menuLists.forEach(function(menuList) {
        new Sortable(menuList, {
            animation: 150,
            handle: '.drag-handle-menu',
            ghostClass: 'sortable-ghost',
            chosenClass: 'sortable-chosen',
            onEnd: function(evt) {
                const categoryId = evt.to.getAttribute('data-category-id');
                updateMenuOrder(categoryId);
            }
        });
    });
}

function updateCategoryOrder() {
    categoryOrder = [];
    const categoryItems = document.querySelectorAll('#categoryList .category-item');
    categoryItems.forEach(function(item, index) {
        const categoryId = item.getAttribute('data-category-id');
        categoryOrder.push({
            id: categoryId,
            order: index + 1
        });
    });
}

function updateMenuOrder(categoryId) {
    const menuItems = document.querySelectorAll(`.menu-list[data-category-id="${categoryId}"] .menu-item`);
    menuOrders[categoryId] = [];
    
    menuItems.forEach(function(item, index) {
        const detailId = item.getAttribute('data-detail-id');
        menuOrders[categoryId].push({
            id: detailId,
            order: index + 1
        });
    });
}

function saveOrder() {
    updateCategoryOrder();
    
    const menuLists = document.querySelectorAll('.menu-list');
    menuLists.forEach(function(menuList) {
        const categoryId = menuList.getAttribute('data-category-id');
        updateMenuOrder(categoryId);
    });

    const container = document.querySelector('.page-inner');
    container.classList.add('saving-order');

    const saveBtn = document.querySelector('button[onclick="saveOrder()"]');
    const originalText = saveBtn.innerHTML;
    saveBtn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Saving...';
    saveBtn.disabled = true;

    const orderData = {
        categories: categoryOrder,
        menus: menuOrders
    };

    $.ajax({
        url: '<?= route('menucategories.manage') ?>',
        method: 'POST',
        data: {
            orderData: JSON.stringify(orderData),
            // Satu-satunya POST lewat AJAX di aplikasi ini. Token dikirim
            // sebagai field biasa, sama seperti yang dilakukan csrf_field()
            // pada form (§74).
            '<?= csrf_token() ?>': '<?= csrf_hash() ?>'
        },
        headers: {
            'X-Requested-With': 'XMLHttpRequest'
        },
        success: function(response) {
            container.classList.remove('saving-order');
            saveBtn.innerHTML = originalText;
            saveBtn.disabled = false;

            showAlert('success', 'Order saved successfully!');
            
            setTimeout(function() {
                window.location.reload();
            }, 1500);
        },
        error: function(xhr, status, error) {
            container.classList.remove('saving-order');
            saveBtn.innerHTML = originalText;
            saveBtn.disabled = false;

            let errorMessage = 'Failed to save order. Please try again.';
            if (xhr.responseJSON && xhr.responseJSON.message) {
                errorMessage = xhr.responseJSON.message;
            }
            showAlert('error', errorMessage);
        }
    });
}

function showAlert(type, message) {
    const alertClass = type === 'success' ? 'alert-success' : 'alert-danger';
    const alertIcon = type === 'success' ? 'Success!' : 'Error!';
    
    const alertHtml = `
        <div class="alert ${alertClass} alert-dismissible fade show" role="alert">
            <strong>${alertIcon}</strong> ${message}
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    `;
    
    $('.alert').remove();
    
    $('#sortableContainer').prepend(alertHtml);
    
    setTimeout(function() {
        $('.alert').fadeOut();
    }, 3000);
}
</script>
<?= $this->endSection() ?>