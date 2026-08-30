<?= $this->extend('layouts/dashboard') ?>

<?= $this->section('content') ?>
<div class="panel-header bg-primary-gradient">
    <div class="page-inner py-5">
        <div class="d-flex align-items-left align-items-md-center flex-column flex-md-row">
            <div>
                <h2 class="text-white pb-2 fw-bold">Menu Category Details</h2>
                <h5 class="text-white op-7 mb-2">Category: <?= esc($menuCategory['name']) ?></h5>
            </div>
            <div class="ml-md-auto py-2 py-md-0">
                <a href="<?= route('dashboard.menucategories') ?>" class="btn btn-white btn-border btn-round mr-2">
                    <i class="fa fa-arrow-left"></i> Back to Categories
                </a>
                <button type="button" class="btn btn-white btn-border btn-round mr-2" data-toggle="modal" data-target="#addMenuDetailModal">
                    <i class="fa fa-plus"></i> Add Menu to Category
                </button>
            </div>
        </div>
    </div>
</div>

<div class="page-inner mt--5">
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

    <?php if (session()->getFlashdata('errors')): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <strong>Validation Errors:</strong>
            <ul class="mb-0">
                <?php foreach (session()->getFlashdata('errors') as $error): ?>
                    <li><?= esc($error) ?></li>
                <?php endforeach; ?>
            </ul>
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    <?php endif; ?>

    <div class="row mt--2">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <div class="d-flex align-items-center">
                        <h4 class="card-title">Menus in Category: <?= esc($menuCategory['name']) ?></h4>
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table id="menuDetailsTable" class="display table table-striped table-hover">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Menu Name</th>
                                    <th>Menu Code</th>
                                    <th>Route</th>
                                    <th>Icon</th>
                                    <th>Status</th>
                                    <th style="width: 15%">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($categoryDetails as $detail): ?>
                                <tr>
                                    <td></td>
                                    <td><?= esc($detail['menu_name']) ?></td>
                                    <td><code><?= esc($detail['menu_code']) ?></code></td>
                                    <td><?= esc($detail['menu_route'] ?? '-') ?></td>
                                    <td>
                                        <?php if ($detail['menu_icon']): ?>
                                            <i class="<?= esc($detail['menu_icon']) ?>"></i> <?= esc($detail['menu_icon']) ?>
                                        <?php else: ?>
                                            -
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($detail['menu_is_active']): ?>
                                            <span class="badge badge-success">Active</span>
                                        <?php else: ?>
                                            <span class="badge badge-danger">Inactive</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="form-button-action">
                                            <button type="button" class="btn btn-link btn-primary btn-lg" 
                                                    onclick="editMenuDetail(<?= $detail['id'] ?>, <?= $detail['menu_id'] ?>)" 
                                                    data-original-title="Edit Order">
                                                <i class="fa fa-edit"></i>
                                            </button>
                                            <button type="button" class="btn btn-link btn-danger" 
                                                    onclick="deleteMenuDetail(<?= $detail['id'] ?>, '<?= esc($detail['menu_name']) ?>')" 
                                                    data-original-title="Remove from Category">
                                                <i class="fa fa-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="addMenuDetailModal" tabindex="-1" role="dialog" aria-labelledby="addMenuDetailModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="addMenuDetailModalLabel">Add Menu to Category</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form action="<?= route('menucategories.details.create', $menuCategory['id']) ?>" method="post">
                <?= csrf_field() ?>
                <div class="modal-body">
                    <div class="form-group">
                        <label for="menu_id">Select Menu</label>
                        <select class="form-control" id="menu_id" name="menu_id" required>
                            <option value="">-- Select Menu --</option>
                            <?php foreach ($availableMenus as $menu): ?>
                                <option value="<?= $menu['id'] ?>"><?= esc($menu['name']) ?> (<?= esc($menu['code']) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary">Add to Category</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="editMenuDetailModal" tabindex="-1" role="dialog" aria-labelledby="editMenuDetailModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="editMenuDetailModalLabel">Edit Menu Detail</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="editMenuDetailForm" method="post">
                <?= csrf_field() ?>
                <div class="modal-body">
                    <div class="form-group">
                        <label for="edit_menu_id">Select Menu</label>
                        <select class="form-control" id="edit_menu_id" name="menu_id" required>
                            <option value="">-- Select Menu --</option>
                            <?php foreach ($allMenus as $menu): ?>
                                <option value="<?= $menu['id'] ?>"><?= esc($menu['name']) ?> (<?= esc($menu['code']) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary">Update Detail</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="deleteMenuDetailModal" tabindex="-1" role="dialog" aria-labelledby="deleteMenuDetailModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="deleteMenuDetailModalLabel">Remove Menu from Category</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to remove menu <strong id="deleteMenuDetailName"></strong> from this category?</p>
                <p class="text-danger">This action cannot be undone!</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                <a href="#" id="confirmDeleteMenuDetailBtn" class="btn btn-danger">Remove</a>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
$(document).ready(function() {
    var table = $('#menuDetailsTable').DataTable({
        order: [[6, 'asc']],
        columnDefs: [
            {
                targets: 0,
                orderable: false
            }
        ]
    });

    table.on('order.dt search.dt draw.dt', function() {
        let i = 1;
        table.column(0, {search:'applied', order:'applied', page:'current'})
             .nodes()
             .each(function(cell) {
                 cell.innerHTML = i++;
             });
    }).draw();
});

function editMenuDetail(detailId, menuId) {
    $('#edit_menu_id').val(menuId);
    $('#editMenuDetailForm').attr('action', '<?= route('menucategories.details.update', $menuCategory['id'], 0) ?>/' + detailId);
    $('#editMenuDetailModal').modal('show');
}

function deleteMenuDetail(detailId, menuName) {
    $('#deleteMenuDetailName').text(menuName);
    $('#confirmDeleteMenuDetailBtn').attr('href', '<?= route('menucategories.details.delete', $menuCategory['id'], 0) ?>/' + detailId);
    $('#deleteMenuDetailModal').modal('show');
}
</script>
<?= $this->endSection() ?>