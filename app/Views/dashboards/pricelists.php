<?= $this->extend('layouts/dashboard') ?>

<?= $this->section('content') ?>
<div class="panel-header bg-primary-gradient">
    <div class="page-inner py-5">
        <div class="d-flex align-items-left align-items-md-center flex-column flex-md-row">
            <div>
                <h2 class="text-white pb-2 fw-bold">Pricelist Management</h2>
                <h5 class="text-white op-7 mb-2">Manage subcon pricelists</h5>
            </div>
            <?php if (user_permission('pricelists.create')) { ?>
                <div class="ml-md-auto py-2 py-md-0">
                    <button type="button" class="btn btn-white btn-border btn-round mr-2" data-toggle="modal" data-target="#addPricelistModal">
                        <i class="fa fa-plus"></i> Add Pricelist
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
                        <h4 class="card-title">Pricelist</h4>
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table id="pricelistsTable" class="display table table-striped table-hover">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Subcon</th>
                                    <th>Price</th>
                                    <th>Start Date</th>
                                    <th>End Date</th>
                                    <th>Status</th>
                                    <th style="width: 10%">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($pricelists as $pricelist): ?>
                                <tr>
                                    <td></td>
                                    <td><?= esc($pricelist['subcon_name'] ?? 'No Subcon') ?></td>
                                    <td>Rp <?= number_format($pricelist['price'], 0, ',', '.') ?></td>
                                    <td><?= date('d/m/Y', strtotime($pricelist['start_date'])) ?></td>
                                    <td><?= date('d/m/Y', strtotime($pricelist['end_date'])) ?></td>
                                    <td>
                                        <?php
                                        $today = date('Y-m-d');
                                        $status = 'Expired';
                                        $badgeClass = 'badge-danger';
                                        
                                        if ($today >= $pricelist['start_date'] && $today <= $pricelist['end_date']) {
                                            $status = 'Active';
                                            $badgeClass = 'badge-success';
                                        } elseif ($today < $pricelist['start_date']) {
                                            $status = 'Upcoming';
                                            $badgeClass = 'badge-warning';
                                        }
                                        ?>
                                        <span class="badge <?= $badgeClass ?>"><?= $status ?></span>
                                    </td>
                                    <td>
                                        <div class="form-button-action">
                                            <?php if (user_permission('pricelists.edit')) { ?>
                                                <button type="button" class="btn btn-link btn-primary btn-lg" 
                                                        onclick="editPricelist(<?= $pricelist['id'] ?>, <?= $pricelist['subcon_id'] ?>, '<?= $pricelist['price'] ?>', '<?= $pricelist['start_date'] ?>', '<?= $pricelist['end_date'] ?>')" 
                                                        data-original-title="Edit Pricelist">
                                                    <i class="fa fa-edit"></i>
                                                </button>
                                            <?php } ?>

                                            <?php if (user_permission('pricelists.delete')) { ?>
                                                <button type="button" class="btn btn-link btn-danger" 
                                                        onclick="deletePricelist(<?= $pricelist['id'] ?>, '<?= esc($pricelist['subcon_name']) ?>')" 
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

<?php if (user_permission('pricelists.create')) { ?>
    <div class="modal fade" id="addPricelistModal" tabindex="-1" role="dialog" aria-labelledby="addPricelistModalLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="addPricelistModalLabel">Add New Pricelist</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form action="<?= route('pricelists.create') ?>" method="post">
                    <div class="modal-body">
                        <div class="form-group">
                            <label for="subcon_id">Subcon</label>
                            <select class="form-control" id="subcon_id" name="subcon_id" required>
                                <option value="">Select Subcon</option>
                                <?php foreach ($subcons as $subcon): ?>
                                    <option value="<?= $subcon['id'] ?>"><?= esc($subcon['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="price">Price</label>
                            <input type="number" step="0.01" class="form-control" id="price" name="price" required>
                        </div>
                        <div class="form-group">
                            <label for="start_date">Start Date</label>
                            <input type="date" class="form-control" id="start_date" name="start_date" required>
                        </div>
                        <div class="form-group">
                            <label for="end_date">End Date</label>
                            <input type="date" class="form-control" id="end_date" name="end_date" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary">Add Pricelist</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php } ?>

<?php if (user_permission('pricelists.edit')) { ?>
    <div class="modal fade" id="editPricelistModal" tabindex="-1" role="dialog" aria-labelledby="editPricelistModalLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editPricelistModalLabel">Edit Pricelist</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form id="editPricelistForm" method="post">
                    <div class="modal-body">
                        <div class="form-group">
                            <label for="edit_subcon_id">Subcon</label>
                            <select class="form-control" id="edit_subcon_id" name="subcon_id" required>
                                <option value="">Select Subcon</option>
                                <?php foreach ($subcons as $subcon): ?>
                                    <option value="<?= $subcon['id'] ?>"><?= esc($subcon['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="edit_price">Price</label>
                            <input type="number" step="0.01" class="form-control" id="edit_price" name="price" required>
                        </div>
                        <div class="form-group">
                            <label for="edit_start_date">Start Date</label>
                            <input type="date" class="form-control" id="edit_start_date" name="start_date" required>
                        </div>
                        <div class="form-group">
                            <label for="edit_end_date">End Date</label>
                            <input type="date" class="form-control" id="edit_end_date" name="end_date" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary">Update Pricelist</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php } ?>

<?php if (user_permission('pricelists.delete')) { ?>
    <div class="modal fade" id="deletePricelistModal" tabindex="-1" role="dialog" aria-labelledby="deletePricelistModalLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="deletePricelistModalLabel">Delete Pricelist</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to delete pricelist for <strong id="deletePricelistName"></strong>?</p>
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
    var table = $('#pricelistsTable').DataTable({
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
    
    var today = new Date().toISOString().split('T')[0];
    $('#start_date, #edit_start_date').attr('min', today);
    
    $('#start_date').on('change', function() {
        var startDate = $(this).val();
        if (startDate) {
            $('#end_date').attr('min', startDate);
        }
    });
    
    $('#edit_start_date').on('change', function() {
        var startDate = $(this).val();
        if (startDate) {
            $('#edit_end_date').attr('min', startDate);
        }
    });
});

function editPricelist(id, subconId, price, startDate, endDate) {
    $('#edit_subcon_id').val(subconId);
    $('#edit_price').val(price);
    $('#edit_start_date').val(startDate);
    $('#edit_end_date').val(endDate);
    $('#editPricelistForm').attr('action', '<?= route('pricelists.update', 0) ?>/' + id);
    
    $('#edit_end_date').attr('min', startDate);
    
    $('#editPricelistModal').modal('show');
}

function deletePricelist(id, subconName) {
    $('#deletePricelistName').text(subconName);
    $('#confirmDeleteBtn').attr('href', '<?= route('pricelists.delete', 0) ?>/' + id);
    $('#deletePricelistModal').modal('show');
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