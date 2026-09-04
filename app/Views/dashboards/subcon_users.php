<?= $this->extend('layouts/dashboard') ?>

<?= $this->section('content') ?>
<div class="panel-header bg-primary-gradient">
    <div class="page-inner py-5">
        <div class="d-flex align-items-left align-items-md-center flex-column flex-md-row">
            <div>
                <h2 class="text-white pb-2 fw-bold">Company Users Management</h2>
                <h5 class="text-white op-7 mb-2">Manage users for <?= esc($subcon['name']) ?> (<?= esc($subcon['code']) ?>)</h5>
            </div>
            <div class="ml-md-auto py-2 py-md-0 d-flex align-items-center">
                <?php $bulkModule = 'subcon_users'; $bulkTable = '#subconUsersTable'; ?>
                <?= $this->include('partials/_bulk_toolbar') ?>
            </div>
            <div class="py-2 py-md-0 ml-2">
                <a href="<?= route('dashboard.subcons') ?>" class="btn btn-white btn-border btn-round mr-2">
                    <i class="fa fa-arrow-left"></i> Back to Company
                </a>
                <button type="button" class="btn btn-white btn-border btn-round mr-2" data-toggle="modal" data-target="#addSubconUserModal">
                    <i class="fa fa-plus"></i> Add User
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
            <div class="card card-info">
                <div class="card-header">
                    <div class="card-title">Company Information</div>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-3">
                            <strong>Code:</strong> <span class="badge badge-info"><?= esc($subcon['code']) ?></span>
                        </div>
                        <div class="col-md-3">
                            <strong>Name:</strong> <?= esc($subcon['name']) ?>
                        </div>
                        <div class="col-md-3">
                            <strong>Email:</strong> <?= esc($subcon['email']) ?>
                        </div>
                        <div class="col-md-3">
                            <strong>Phone:</strong> <?= esc($subcon['phone']) ?>
                        </div>
                    </div>
                    <div class="row mt-2">
                        <div class="col-md-12">
                            <strong>Address:</strong> <?= esc($subcon['address']) ?>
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
                        <h4 class="card-title">Users List</h4>
                        <span class="badge badge-primary ml-2"><?= count($subconUsers) ?> users</span>
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table id="subconUsersTable" class="display table table-striped table-hover">
                            <thead>
                                <tr>
                                    <th class="bulk-col" style="width: 34px;"><input type="checkbox" id="bulkSelectAll" title="Pilih semua"></th>
                                    <th>#</th>
                                    <th>Username</th>
                                    <th>Email</th>
                                    <th>Role</th>
                                    <th>Status</th>
                                    <th style="width: 10%">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($subconUsers as $subconUser): ?>
                                <tr>
                                    <td><input type="checkbox" class="bulk-check" value="<?= (int) $subconUser['subcon_user_id'] ?>"></td>
                                    <td></td>
                                    <td><?= esc($subconUser['username']) ?></td>
                                    <td><?= esc($subconUser['email']) ?></td>
                                    <td><span class="badge badge-secondary"><?= esc($subconUser['role_name']) ?></span></td>
                                    <td>
                                        <?php if ($subconUser['status'] == 'active'): ?>
                                            <span class="badge badge-success">Active</span>
                                        <?php else: ?>
                                            <span class="badge badge-warning">Inactive</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="form-button-action">
                                            <button type="button" class="btn btn-link btn-primary btn-lg" 
                                                    onclick="editSubconUser(<?= $subconUser['subcon_user_id'] ?>, <?= $subconUser['user_id'] ?>, '<?= esc($subconUser['status']) ?>')" 
                                                    data-original-title="Edit User">
                                                <i class="fa fa-edit"></i>
                                            </button>
                                            <button type="button" class="btn btn-link btn-danger" 
                                                    onclick="deleteSubconUser(<?= $subconUser['subcon_user_id'] ?>, '<?= esc($subconUser['username']) ?>')" 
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
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="addSubconUserModal" tabindex="-1" role="dialog" aria-labelledby="addSubconUserModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="addSubconUserModalLabel">Add User to Subcon</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form action="<?= route('subcons.users.create', $subcon['id']) ?>" method="post">
                <?= csrf_field() ?>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group">
                                <label for="user_id">Select User</label>
                                <select class="form-control" id="user_id" name="user_id" required>
                                    <option value="">-- Select User --</option>
                                    <?php foreach ($availableUsers as $user): ?>
                                        <option value="<?= $user['id'] ?>"><?= esc($user['email']) ?> (<?= esc($user['username']) ?>)</option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group">
                                <label for="status">Status</label>
                                <select class="form-control" id="status" name="status" required>
                                    <option value="active">Active</option>
                                    <option value="inactive">Inactive</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary">Add User</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="editSubconUserModal" tabindex="-1" role="dialog" aria-labelledby="editSubconUserModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="editSubconUserModalLabel">Edit Company User</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="editSubconUserForm" method="post">
                <?= csrf_field() ?>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group">
                                <label for="edit_user_id">User</label>
                                <select class="form-control" id="edit_user_id" name="user_id" required>
                                    <?php foreach ($allUsers as $user): ?>
                                        <option value="<?= $user['id'] ?>"><?= esc($user['email']) ?> (<?= esc($user['username']) ?>)</option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group">
                                <label for="edit_status">Status</label>
                                <select class="form-control" id="edit_status" name="status" required>
                                    <option value="active">Active</option>
                                    <option value="inactive">Inactive</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary">Update User</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="deleteSubconUserModal" tabindex="-1" role="dialog" aria-labelledby="deleteSubconUserModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="deleteSubconUserModalLabel">Remove User from Subcon</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to remove user <strong id="deleteSubconUserName"></strong> from this subcon?</p>
                <p class="text-danger">This action cannot be undone!</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                <a href="#" id="confirmDeleteUserBtn" class="btn btn-danger">Remove</a>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
$(document).ready(function() {
    var table = $('#subconUsersTable').DataTable({
        order: [],
        columnDefs: [
            {
                // Kolom 0 kini kotak centang aksi massal, kolom 1 nomor urut.
                targets: [0, 1],
                orderable: false
            }
        ]
    });

    table.on('order.dt search.dt draw.dt', function() {
        let i = 1;
        table.column(1, {search:'applied', order:'applied', page:'current'})
             .nodes()
             .each(function(cell) {
                 cell.innerHTML = i++;
             });
    }).draw();
});

function editSubconUser(subconUserId, userId, status) {
    $('#edit_user_id').val(userId);
    $('#edit_status').val(status);
    $('#editSubconUserForm').attr('action', '<?= route('subcons.users.update', $subcon['id'], 0) ?>' + '/' + subconUserId);
    $('#editSubconUserModal').modal('show');
}

function deleteSubconUser(subconUserId, userName) {
    $('#deleteSubconUserName').text(userName);
    $('#confirmDeleteUserBtn').attr('href', '<?= route('subcons.users.delete', $subcon['id'], 0) ?>' + '/' + subconUserId);
    $('#deleteSubconUserModal').modal('show');
}
</script>
<?= $this->include('partials/_bulk_scripts') ?>
<?= $this->endSection() ?>