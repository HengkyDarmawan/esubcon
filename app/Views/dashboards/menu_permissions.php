<?= $this->extend('layouts/dashboard') ?>

<?= $this->section('content') ?>
<div class="panel-header bg-primary-gradient">
    <div class="page-inner py-5">
        <div class="d-flex align-items-left align-items-md-center flex-column flex-md-row">
            <div>
                <h2 class="text-white pb-2 fw-bold">Menu Permissions</h2>
                <h5 class="text-white op-7 mb-2">Manage permissions for menu: <strong><?= esc($menu['name']) ?></strong></h5>
            </div>
            <div class="ml-md-auto py-2 py-md-0">
                <a href="<?= route('dashboard.menu') ?>" class="btn btn-white btn-border btn-round mr-2">
                    <i class="fa fa-arrow-left"></i> Back to Menus
                </a>
                <button type="button" class="btn btn-white btn-border btn-round mr-2" data-toggle="modal" data-target="#addPermissionModal">
                    <i class="fa fa-plus"></i> Add Permission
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
            <div class="card card-dark bg-info-gradient">
                <div class="card-header">
                    <div class="card-title">Menu Information</div>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-3">
                            <strong>Menu Code:</strong><br>
                            <code><?= esc($menu['code']) ?></code>
                        </div>
                        <div class="col-md-3">
                            <strong>Menu Name:</strong><br>
                            <?= esc($menu['name']) ?>
                        </div>
                        <div class="col-md-3">
                            <strong>Route:</strong><br>
                            <?= esc($menu['route'] ?? 'Not set') ?>
                        </div>
                        <div class="col-md-3">
                            <strong>Status:</strong><br>
                            <?php if ($menu['is_active']): ?>
                                <span class="badge badge-success">Active</span>
                            <?php else: ?>
                                <span class="badge badge-danger">Inactive</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <div class="d-flex align-items-center">
                        <h4 class="card-title">Permissions List</h4>
                        <small class="ml-2 text-muted">(Total: <?= count($permissions) ?>)</small>
                    </div>
                </div>
                <div class="card-body">
                    <?php if (empty($permissions)): ?>
                        <div class="text-center py-4">
                            <i class="fa fa-key fa-3x text-muted mb-3"></i>
                            <p class="text-muted">No permissions found for this menu.</p>
                            <button type="button" class="btn btn-primary" data-toggle="modal" data-target="#addPermissionModal">
                                <i class="fa fa-plus"></i> Add First Permission
                            </button>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table id="permissionsTable" class="display table table-striped table-hover">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>Permission Name</th>
                                        <th style="width: 15%">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($permissions as $permission): ?>
                                    <tr>
                                        <td></td>
                                        <td><?= esc($permission['name']) ?></td>
                                        <td>
                                            <div class="form-button-action">
                                                <button type="button" class="btn btn-link btn-primary btn-lg" 
                                                        onclick="editPermission(<?= $permission['id'] ?>, '<?= esc($permission['name']) ?>')" 
                                                        data-original-title="Edit Permission">
                                                    <i class="fa fa-edit"></i>
                                                </button>
                                                <button type="button" class="btn btn-link btn-danger" 
                                                        onclick="deletePermission(<?= $permission['id'] ?>, '<?= esc($permission['name']) ?>')" 
                                                        data-original-title="Remove">
                                                    <i class="fa fa-trash"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="addPermissionModal" tabindex="-1" role="dialog" aria-labelledby="addPermissionModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="addPermissionModalLabel">Add New Permission</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form action="<?= route('menu.permission.create', $menu['id']) ?>" method="post">
                <?= csrf_field() ?>
                <div class="modal-body">
                    <div class="form-group">
                        <label for="menu_info">Menu</label>
                        <input type="text" class="form-control" value="<?= esc($menu['name']) ?>" disabled>
                        <small class="form-text text-muted">Permission will be created for this menu</small>
                    </div>
                    <div class="form-group">
                        <label for="name">Permission Name</label>
                        <select class="form-control" id="name" name="name" required>
                            <?php foreach (permission_options() as $perm): ?>
                                <option value="<?= esc($perm) ?>"><?= ucfirst($perm) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <small class="form-text text-muted">
                            Choose one of the available permissions
                        </small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary">Add Permission</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="editPermissionModal" tabindex="-1" role="dialog" aria-labelledby="editPermissionModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="editPermissionModalLabel">Edit Permission</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="editPermissionForm" method="post">
                <?= csrf_field() ?>
                <div class="modal-body">
                    <div class="form-group">
                        <label for="edit_menu_info">Menu</label>
                        <input type="text" class="form-control" value="<?= esc($menu['name']) ?>" disabled>
                    </div>
                    <div class="form-group">
                        <label for="name">Permission Name</label>
                        <select class="form-control" id="edit_name" name="name" required>
                            <?php foreach (permission_options() as $perm): ?>
                                <option value="<?= esc($perm) ?>"><?= ucfirst($perm) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <small class="form-text text-muted">
                            Choose one of the available permissions
                        </small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary">Update Permission</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="deletePermissionModal" tabindex="-1" role="dialog" aria-labelledby="deletePermissionModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="deletePermissionModalLabel">Delete Permission</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to delete permission <strong id="deletePermissionName"></strong>?</p>
                <p class="text-danger">This action cannot be undone!</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                <a href="#" id="confirmDeletePermissionBtn" class="btn btn-danger">Delete</a>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
$(document).ready(function() {
    var table = $('#permissionsTable').DataTable({
        order: [],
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

function editPermission(id, name) {
    $('#edit_name').val(name);
    $('#editPermissionForm').attr('action', '<?= route('menu.permission.update', $menu['id'], 0) ?>/' + id);
    $('#editPermissionModal').modal('show');
}

function deletePermission(id, name) {
    $('#deletePermissionName').text(name);
    $('#confirmDeletePermissionBtn').attr('href', '<?= route('menu.permission.delete', $menu['id'], 0) ?>/' + id);
    $('#deletePermissionModal').modal('show');
}
</script>
<?= $this->endSection() ?>