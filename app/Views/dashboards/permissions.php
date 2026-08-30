<?= $this->extend('layouts/dashboard') ?>

<?= $this->section('styles') ?>
<style>
.custom-control-input:checked ~ .custom-control-label::before {
    background-color: #007bff;
    border-color: #007bff;
}

.custom-control-input:focus ~ .custom-control-label::before {
    box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.25);
    border-color: #007bff;
}

.custom-control-label {
    cursor: pointer;
    line-height: 1.4;
}

.custom-control-label code {
    font-size: 0.85em;
    background: rgba(0, 123, 255, 0.1);
    padding: 2px 4px;
    border-radius: 3px;
}

#permissionsList .card {
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

#permissionsList .card-header {
    border-bottom: 1px solid rgba(255,255,255,0.2);
}

.modal-xl {
    max-width: 1200px;
}

.fa-spinner {
    animation: fa-spin 1s infinite linear;
}

@keyframes fa-spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}
</style>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="panel-header bg-primary-gradient">
    <div class="page-inner py-5">
        <div class="d-flex align-items-left align-items-md-center flex-column flex-md-row">
            <div>
                <h2 class="text-white pb-2 fw-bold">Permissions Management</h2>
                <h5 class="text-white op-7 mb-2">Manage role permissions</h5>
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

    <div class="row mt--2">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <div class="d-flex align-items-center">
                        <h4 class="card-title">Role Permissions</h4>
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table id="permissionsTable" class="display table table-striped table-hover">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Role Name</th>
                                    <th>Permissions Count</th>
                                    <th style="width: 10%">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($roles as $role): ?>
                                <tr>
                                    <td></td>
                                    <td><?= esc($role['name']) ?></td>
                                    <td>
                                        <span class="badge badge-info"><?= $role['permissions_count'] ?></span>
                                    </td>
                                    <td>
                                        <div class="form-button-action">
                                            <?php if (user_permission('permissions.process')) { ?>
                                                <button type="button" class="btn btn-link btn-primary btn-lg" 
                                                        onclick="settingPermissions(<?= $role['id'] ?>, '<?= esc($role['name']) ?>')" 
                                                        data-original-title="Setting Permissions">
                                                    <i class="fa fa-cogs"></i>
                                                </button>
                                            <?php } ?>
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

<div class="modal fade" id="permissionModal" tabindex="-1" role="dialog" aria-labelledby="permissionModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="permissionModalLabel">Setting Permissions for <span id="roleName"></span></h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="permissionForm" method="post">
                <?= csrf_field() ?>
                <div class="modal-body">
                    <div class="row mb-3">
                        <div class="col-md-12">
                            <div class="card bg-light">
                                <div class="card-body py-2">
                                    <div class="custom-control custom-checkbox">
                                        <input type="checkbox" class="custom-control-input" id="selectAll">
                                        <label class="custom-control-label" for="selectAll">
                                            <strong>Select All Permissions</strong>
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-12">
                            <div id="permissionsList">
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fa fa-save"></i> Save Permissions
                    </button>
                </div>
            </form>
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

    $(document).on('change', '#selectAll', function() {
        var isChecked = $(this).is(':checked');
        $('.permission-checkbox').prop('checked', isChecked);
        updateSelectAllState();
    });

    $(document).on('change', '.permission-checkbox', function() {
        updateSelectAllState();
    });

    function updateSelectAllState() {
        var totalCheckboxes = $('.permission-checkbox').length;
        var checkedCheckboxes = $('.permission-checkbox:checked').length;
        
        if (totalCheckboxes === 0) {
            $('#selectAll').prop('checked', false);
        } else if (checkedCheckboxes === totalCheckboxes) {
            $('#selectAll').prop('checked', true).prop('indeterminate', false);
        } else if (checkedCheckboxes > 0) {
            $('#selectAll').prop('checked', false).prop('indeterminate', true);
        } else {
            $('#selectAll').prop('checked', false).prop('indeterminate', false);
        }
    }
});

function settingPermissions(roleId, roleName) {
    $('#roleName').text(roleName);
    $('#permissionForm').attr('action', '<?= route('menu.role.setting', 0) ?>/' + roleId);
    
    $('#permissionsList').html(`
        <div class="text-center py-4">
            <i class="fa fa-spinner fa-spin fa-2x text-primary"></i>
            <p class="mt-2">Loading permissions...</p>
        </div>
    `);
    
    $.ajax({
        url: '<?= base_url('dashboard/get-role-permissions') ?>/' + roleId,
        type: 'GET',
        dataType: 'json',
        success: function(response) {
            buildPermissionsList(response);
        },
        error: function(xhr, status, error) {
            $('#permissionsList').html(`
                <div class="alert alert-danger">
                    <i class="fa fa-exclamation-triangle"></i> 
                    Failed to load permissions. Please try again.
                </div>
            `);
        }
    });
    
    $('#permissionModal').modal('show');
}

function buildPermissionsList(response) {
    var html = '';
    var currentMenu = '';
    
    if (response.permissions && response.permissions.length > 0) {
        response.permissions.forEach(function(permission, index) {
            if (currentMenu !== permission.menu_name) {
                if (currentMenu !== '') {
                    html += '</div></div></div>';
                }
                
                currentMenu = permission.menu_name;
                html += `
                    <div class="card mb-3 border">
                        <div class="card-header bg-primary text-white">
                            <h6 class="mb-0">
                                <i class="fa fa-folder-open"></i> ${permission.menu_name}
                            </h6>
                        </div>
                        <div class="card-body">
                            <div class="row">
                `;
            }
            
            var isChecked = response.rolePermissions.includes(permission.id);
            var checkedAttr = isChecked ? 'checked' : '';
            
            html += `
                <div class="col-md-4 col-sm-6 mb-3">
                    <div class="custom-control custom-checkbox">
                        <input class="custom-control-input permission-checkbox" 
                               type="checkbox" 
                               name="permissions[]" 
                               value="${permission.id}" 
                               id="perm_${permission.id}" 
                               ${checkedAttr}>
                        <label class="custom-control-label" for="perm_${permission.id}">
                            <code class="text-primary">${permission.menu_code}.${permission.name}</code>
                        </label>
                    </div>
                </div>
            `;
        });
        
        if (currentMenu !== '') {
            html += '</div></div></div>';
        }
    } else {
        html = `
            <div class="alert alert-info text-center">
                <i class="fa fa-info-circle"></i> 
                No permissions available for this role.
            </div>
        `;
    }
    
    $('#permissionsList').html(html);
    
    setTimeout(function() {
        var totalCheckboxes = $('.permission-checkbox').length;
        var checkedCheckboxes = $('.permission-checkbox:checked').length;
        
        if (totalCheckboxes > 0) {
            if (checkedCheckboxes === totalCheckboxes) {
                $('#selectAll').prop('checked', true).prop('indeterminate', false);
            } else if (checkedCheckboxes > 0) {
                $('#selectAll').prop('checked', false).prop('indeterminate', true);
            } else {
                $('#selectAll').prop('checked', false).prop('indeterminate', false);
            }
        }
    }, 100);
}

function checkAction() {
    setInterval(() => {
        const button = $('.form-button-action').find('button');
        if (button.length <= 0) {
            $('.form-button-action').html('~');
        }
    }, 1000);
}
checkAction();
</script>
<?= $this->endSection() ?>