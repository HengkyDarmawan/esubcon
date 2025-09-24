<?= $this->extend('layouts/dashboard') ?>

<?= $this->section('content') ?>
<div class="panel-header bg-primary-gradient">
    <div class="page-inner py-5">
        <div class="d-flex align-items-left align-items-md-center flex-column flex-md-row">
            <div>
                <h2 class="text-white pb-2 fw-bold">Unit Conversions Management</h2>
                <h5 class="text-white op-7 mb-2">Manage unit conversions for <?= esc($unit['name']) ?></h5>
            </div>
            <div class="ml-md-auto py-2 py-md-0">
                <a href="<?= route('dashboard.units') ?>" class="btn btn-white btn-border btn-round mr-2">
                    <i class="fa fa-arrow-left"></i> Back to Units
                </a>
                <?php if (user_permission('units.process')) { ?>
                    <button type="button" class="btn btn-white btn-border btn-round mr-2" data-toggle="modal" data-target="#addConversionModal">
                        <i class="fa fa-plus"></i> Add Conversion
                    </button>
                <?php } ?>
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
                        <h4 class="card-title">Unit Conversions for <?= esc($unit['name']) ?></h4>
                    </div>
                </div>
                <div class="card-body">
                    <?php if (empty($unit_conversions)): ?>
                        <div class="text-center py-5">
                            <i class="fa fa-exchange-alt fa-3x text-muted mb-3"></i>
                            <h5 class="text-muted">No unit conversions found</h5>
                            <p class="text-muted">Start by adding a new unit conversion for <?= esc($unit['name']) ?></p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table id="conversionsTable" class="display table table-striped table-hover">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>From Unit</th>
                                        <th>To Unit</th>
                                        <th>Ratio (From)</th>
                                        <th>Ratio (To)</th>
                                        <th style="width: 10%">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($unit_conversions as $conversion): ?>
                                    <tr>
                                        <td></td>
                                        <td><?= esc($unit['name']) ?></td>
                                        <td>
                                            <?php 
                                            $toUnit = null;
                                            foreach ($units as $u) {
                                                if ($u['id'] == $conversion['unit_id2']) {
                                                    $toUnit = $u;
                                                    break;
                                                }
                                            }
                                            echo esc($toUnit ? $toUnit['name'] : 'Unknown Unit');
                                            ?>
                                        </td>
                                        <td><?= number_format($conversion['ratio'], 2) ?></td>
                                        <td><?= number_format($conversion['ratio2'], 2) ?></td>
                                        <td>
                                            <div class="form-button-action">
                                                <?php if (user_permission('units.process')) { ?>
                                                    <button type="button" class="btn btn-link btn-primary btn-lg" 
                                                            onclick="editConversion(<?= $conversion['id'] ?>, <?= $conversion['unit_id2'] ?>, '<?= $conversion['ratio'] ?>', '<?= $conversion['ratio2'] ?>')" 
                                                            data-original-title="Edit Conversion">
                                                        <i class="fa fa-edit"></i>
                                                    </button>
                                                    <button type="button" class="btn btn-link btn-danger" 
                                                            onclick="deleteConversion(<?= $conversion['id'] ?>, '<?= esc($toUnit ? $toUnit['name'] : 'Unknown Unit') ?>')" 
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
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php if (user_permission('units.process')) { ?>
    <div class="modal fade" id="addConversionModal" tabindex="-1" role="dialog" aria-labelledby="addConversionModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="addConversionModalLabel">Add New Unit Conversion</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form action="<?= route('units.conversions.create', $unit['id']) ?>" method="post">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="from_unit">From Unit</label>
                                    <input type="text" class="form-control" value="<?= esc($unit['name']) ?>" readonly>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="unit_id2">To Unit <span class="text-danger">*</span></label>
                                    <select class="form-control" id="unit_id2" name="unit_id2" required>
                                        <option value="">Select unit to convert to</option>
                                        <?php foreach ($units as $u): ?>
                                            <?php if ($u['id'] != $unit['id']): ?>
                                                <option value="<?= $u['id'] ?>"><?= esc($u['name']) ?></option>
                                            <?php endif; ?>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="ratio">Ratio (From) <span class="text-danger">*</span></label>
                                    <input type="number" step="0.01" class="form-control" id="ratio" name="ratio" placeholder="e.g., 1.00" required>
                                    <small class="form-text text-muted">How many units of "<?= esc($unit['name']) ?>"</small>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="ratio2">Ratio (To) <span class="text-danger">*</span></label>
                                    <input type="number" step="0.01" class="form-control" id="ratio2" name="ratio2" placeholder="e.g., 100.00" required>
                                    <small class="form-text text-muted">Equals how many units of target unit</small>
                                </div>
                            </div>
                        </div>
                        <div class="alert alert-info">
                            <i class="fa fa-info-circle"></i> 
                            <strong>Example:</strong> If 1 Meter = 100 Centimeters, then Ratio (From) = 1 and Ratio (To) = 100
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary">Add Conversion</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="editConversionModal" tabindex="-1" role="dialog" aria-labelledby="editConversionModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editConversionModalLabel">Edit Unit Conversion</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form id="editConversionForm" method="post">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="edit_from_unit">From Unit</label>
                                    <input type="text" class="form-control" value="<?= esc($unit['name']) ?>" readonly>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="edit_unit_id2">To Unit <span class="text-danger">*</span></label>
                                    <select class="form-control" id="edit_unit_id2" name="unit_id2" required>
                                        <option value="">Select unit to convert to</option>
                                        <?php foreach ($units as $u): ?>
                                            <?php if ($u['id'] != $unit['id']): ?>
                                                <option value="<?= $u['id'] ?>"><?= esc($u['name']) ?></option>
                                            <?php endif; ?>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="edit_ratio">Ratio (From) <span class="text-danger">*</span></label>
                                    <input type="number" step="0.01" class="form-control" id="edit_ratio" name="ratio" placeholder="e.g., 1.00" required>
                                    <small class="form-text text-muted">How many units of "<?= esc($unit['name']) ?>"</small>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="edit_ratio2">Ratio (To) <span class="text-danger">*</span></label>
                                    <input type="number" step="0.01" class="form-control" id="edit_ratio2" name="ratio2" placeholder="e.g., 100.00" required>
                                    <small class="form-text text-muted">Equals how many units of target unit</small>
                                </div>
                            </div>
                        </div>
                        <div class="alert alert-info">
                            <i class="fa fa-info-circle"></i> 
                            <strong>Example:</strong> If 1 Meter = 100 Centimeters, then Ratio (From) = 1 and Ratio (To) = 100
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary">Update Conversion</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="deleteConversionModal" tabindex="-1" role="dialog" aria-labelledby="deleteConversionModalLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="deleteConversionModalLabel">Delete Unit Conversion</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="text-center">
                        <i class="fa fa-exclamation-triangle fa-3x text-warning mb-3"></i>
                        <h5>Are you sure?</h5>
                        <p>You are about to delete the conversion from <strong><?= esc($unit['name']) ?></strong> to unit <strong id="deleteConversionName"></strong>.</p>
                        <p class="text-danger"><strong>This action cannot be undone!</strong></p>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                    <a href="#" id="confirmDeleteConversionBtn" class="btn btn-danger">
                        <i class="fa fa-trash"></i> Delete Conversion
                    </a>
                </div>
            </div>
        </div>
    </div>
<?php } ?>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
$(document).ready(function() {
    <?php if (!empty($unit_conversions)): ?>
    var table = $('#conversionsTable').DataTable({
        order: [],
        columnDefs: [
            {
                targets: 0,
                orderable: false
            }
        ],
        language: {
            emptyTable: "No unit conversions available",
            zeroRecords: "No matching unit conversions found"
        }
    });

    table.on('order.dt search.dt draw.dt', function() {
        let i = 1;
        table.column(0, {search:'applied', order:'applied', page:'current'})
             .nodes()
             .each(function(cell) {
                 cell.innerHTML = i++;
             });
    }).draw();
    <?php endif; ?>

    $('[data-original-title]').tooltip();
});

function editConversion(id, unitId2, ratio, ratio2) {
    $('#edit_unit_id2').val(unitId2);
    $('#edit_ratio').val(ratio);
    $('#edit_ratio2').val(ratio2);
    // $('#editConversionForm').attr('action', '<?= route('units.conversions.update', $unit['id'], 0) ?>'.replace('/0', '/' + id));
    $('#editConversionForm').attr('action', '<?= route('units.conversions.update', $unit['id'], 0) ?>' + '/' + id);
    $('#editConversionModal').modal('show');
}

function deleteConversion(id, unitName) {
    $('#deleteConversionName').text(unitName);
    // $('#confirmDeleteConversionBtn').attr('href', '<?= route('units.conversions.delete', $unit['id'], 0) ?>'.replace('/0', '/' + id));
    $('#confirmDeleteConversionBtn').attr('href', '<?= route('units.conversions.delete', $unit['id'], 0) ?>' + '/' + id);
    $('#deleteConversionModal').modal('show');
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

$('#addConversionModal form, #editConversionModal form').on('submit', function() {
    var ratio = parseFloat($(this).find('input[name="ratio"]').val());
    var ratio2 = parseFloat($(this).find('input[name="ratio2"]').val());
    
    if (ratio <= 0 || ratio2 <= 0) {
        alert('Ratios must be greater than 0');
        return false;
    }
});
</script>
<?= $this->endSection() ?>