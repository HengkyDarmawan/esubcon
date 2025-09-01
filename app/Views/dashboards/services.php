<?= $this->extend('layouts/dashboard') ?>

<?= $this->section('content') ?>
<div class="panel-header bg-primary-gradient">
    <div class="page-inner py-5">
        <div class="d-flex align-items-left align-items-md-center flex-column flex-md-row">
            <div>
                <h2 class="text-white pb-2 fw-bold">Services Management</h2>
                <h5 class="text-white op-7 mb-2">Manage system services</h5>
            </div>
            <?php if (user_permission('services.create')) { ?>
                <div class="ml-md-auto py-2 py-md-0">
                    <button type="button" class="btn btn-white btn-border btn-round mr-2" data-toggle="modal" data-target="#addServiceModal">
                        <i class="fa fa-plus"></i> Add Service
                    </button>
                </div>
            <?php } ?>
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
                        <h4 class="card-title">Services List</h4>
                    </div>
                    <?php if (session()->get('role') == 'admin'): ?>
                        <form action="" class="row mt-2 ml-0">
                            <select class="form-control col-sm-3" name="subcon_id">
                                <option value="">Pilih Subcon</option>
                                <?php foreach ($subcons as $subcon): ?>
                                    <option <?= $subcon['id'] == service('request')->getGet('subcon_id') ? 'selected' : '' ?> value="<?= $subcon['id'] ?>"><?= esc($subcon['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit" class="btn btn-dark ml-3">Filter</button>
                        </form>
                    <?php endif ?>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table id="servicesTable" class="display table table-striped table-hover">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Service Name</th>
                                    <th>Pricelist</th>
                                    <th>Subcon</th>
                                    <th style="width: 10%">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($services as $service): ?>
                                <tr>
                                    <td></td>
                                    <td><?= esc($service['name']) ?></td>
                                    <td>
                                        <?php if ($service['pricelist_name']): ?>
                                            Rp <?= number_format($service['pricelist_name'], 0, ',', '.') ?>
                                            <?php if ($service['subcon_name']): ?>
                                                <br><small class="text-muted">(<?= esc($service['subcon_name']) ?>)</small>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            -
                                        <?php endif; ?>
                                    </td>
                                    <td><?= esc($service['subcon_name'] ?? 'No Subcon') ?></td>
                                    <td>
                                        <div class="form-button-action">
                                            <?php if (user_permission('services.edit')) { ?>
                                                <button type="button" class="btn btn-link btn-primary btn-lg" 
                                                        onclick="editService(<?= $service['id'] ?>, '<?= esc($service['name']) ?>', <?= $service['pricelist_id'] ?>,<?= $service['subcon_id'] ?>)" 
                                                        data-original-title="Edit Service">
                                                    <i class="fa fa-edit"></i>
                                                </button>
                                            <?php } ?>
                                            <?php if (user_permission('services.delete')) { ?>
                                                <button type="button" class="btn btn-link btn-danger" 
                                                        onclick="deleteService(<?= $service['id'] ?>, '<?= esc($service['name']) ?>')" 
                                                        data-original-title="Remove">
                                                    <i class="fa fa-trash"></i>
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

<?php if (user_permission('services.create')) { ?>
<div class="modal fade" id="addServiceModal" tabindex="-1" role="dialog" aria-labelledby="addServiceModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="addServiceModalLabel">Add New Service</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form action="<?= route('services.create') ?>" method="post">
                <div class="modal-body">
                    <div class="form-group">
                        <label for="name">Service Name</label>
                        <input type="text" class="form-control" id="name" name="name" required>
                    </div>
                    <div class="form-group">
                        <label for="pricelist_id">Pricelist</label>
                        <select class="form-control" id="pricelist_id" name="pricelist_id" required>
                            <option value="">Select Pricelist</option>
                            <?php foreach ($pricelists as $pricelist): ?>
                                <option value="<?= $pricelist['id'] ?>"><?= esc($pricelist['price']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="subcon_id">Subcon</label>
                        <select class="form-control" id="subcon_id" name="subcon_id" required>
                            <option value="">Select Subcon</option>
                            <?php foreach ($subcons as $subcon): ?>
                                <option value="<?= $subcon['id'] ?>"><?= esc($subcon['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary">Add Service</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php } ?>

<?php if (user_permission('services.edit')) { ?>
<div class="modal fade" id="editServiceModal" tabindex="-1" role="dialog" aria-labelledby="editServiceModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="editServiceModalLabel">Edit Service</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="editServiceForm" method="post">
                <div class="modal-body">
                    <div class="form-group">
                        <label for="edit_name">Service Name</label>
                        <input type="text" class="form-control" id="edit_name" name="name" required>
                    </div>
                    <div class="form-group">
                        <label for="edit_pricelist_id">Pricelist</label>
                        <select class="form-control" id="edit_pricelist_id" name="pricelist_id" required>
                            <option value="">Select Pricelist</option>
                            <?php foreach ($pricelists as $pricelist): ?>
                                <option value="<?= $pricelist['id'] ?>"><?= esc($pricelist['price']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="edit_subcon_id">Subcon</label>
                        <select class="form-control" id="edit_subcon_id" name="subcon_id" required>
                            <option value="">Select Subcon</option>
                            <?php foreach ($subcons as $subcon): ?>
                                <option value="<?= $subcon['id'] ?>"><?= esc($subcon['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary">Update Service</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php } ?>

<?php if (user_permission('services.delete')) { ?>
<div class="modal fade" id="deleteServiceModal" tabindex="-1" role="dialog" aria-labelledby="deleteServiceModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="deleteServiceModalLabel">Delete Service</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to delete service <strong id="deleteServiceName"></strong>?</p>
                <p class="text-danger">This action cannot be undone!</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                <a href="#" id="confirmDeleteBtn" class="btn btn-danger">Delete</a>
            </div>
        </div>
    </div>
</div>
<?php } ?>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
$(document).ready(function() {
    var table = $('#servicesTable').DataTable({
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

function editService(id, name, pricelistId, subconId) {
    $('#edit_name').val(name);
    $('#edit_pricelist_id').val(pricelistId);
    $('#edit_subcon_id').val(subconId);
    $('#editServiceForm').attr('action', '<?= route('services.update', 0) ?>/' + id);
    $('#editServiceModal').modal('show');
}

function deleteService(id, name) {
    $('#deleteServiceName').text(name);
    $('#confirmDeleteBtn').attr('href', '<?= route('services.delete', 0) ?>/' + id);
    $('#deleteServiceModal').modal('show');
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