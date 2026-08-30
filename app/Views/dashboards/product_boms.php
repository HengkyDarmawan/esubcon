<?= $this->extend('layouts/dashboard') ?>

<?= $this->section('content') ?>
<div class="panel-header bg-primary-gradient">
    <div class="page-inner py-5">
        <div class="d-flex align-items-left align-items-md-center flex-column flex-md-row">
            <div>
                <h2 class="text-white pb-2 fw-bold">Product BOMs Management</h2>
                <h5 class="text-white op-7 mb-2">Manage Bill of Materials for <?= esc($product['name']) ?> (<?= esc($product['code']) ?>)</h5>
            </div>
            <div class="ml-md-auto py-2 py-md-0">
                <a href="<?= route_to('dashboard.products') ?>" class="btn btn-white btn-border btn-round mr-2">
                    <i class="fa fa-arrow-left"></i> Back to Products
                </a>
                <button type="button" class="btn btn-white btn-border btn-round mr-2" data-toggle="modal" data-target="#addBomModal">
                    <i class="fa fa-plus"></i> Add BOM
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
                <div class="card-body">
                    <table>
                        <tr>
                            <td>
                                <div class="card-title">Product Information</div>
                            </td>
                        <tr>
                            <td>
                                <strong>Product Code</strong> 
                            </td>
                            <td>
                                : <?= esc($product['code']) ?>
                            </td>
                        </tr>
                        <tr>
                            <td>
                                <strong>Company</strong> 
                            </td>
                            <td>
                                : <?= esc($product['subcon_name']) ?>
                            </td>
                        </tr>
                        <tr>
                            <td>
                                <strong>Product Name</strong> 
                            </td>
                            <td>
                                : <?= esc($product['name']) ?>
                            </td>
                        </tr>
                        <tr>
                            <td>
                                <strong>Total BOMs</strong> 
                            </td>
                            <td>
                                : <span class="badge badge-primary"><?= count($boms) ?></span>
                            </td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <div class="d-flex align-items-center">
                        <h4 class="card-title">Bill of Materials</h4>
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table id="bomsTable" class="display table table-striped table-hover">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Material Code</th>
                                    <th>Material Name</th>
                                    <th>Quantity</th>
                                    <th style="width: 10%">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($boms as $bom): ?>
                                <tr>
                                    <td></td>
                                    <td><?= esc($bom['material_code']) ?></td>
                                    <td>
                                        <?= esc($bom['material_name']) ?>
                                        <br>
                                        (<small class="text-small"><?= esc($bom['subcon_name']) ?></small>)
                                    </td>
                                    <td>
                                        <span class="badge badge-primary rounded-pill"><?= $bom['material_quantity'] ?> <?= esc($bom['unit_name']) ?></span>
                                    </td>
                                    <td>
                                        <div class="form-button-action">
                                            <button type="button" class="btn btn-link btn-primary btn-lg" 
                                                    onclick="editBom(<?= $bom['id'] ?>, <?= $bom['material_id'] ?>, '<?= $bom['material_quantity'] ?>')" 
                                                    data-original-title="Edit BOM">
                                                <i class="fa fa-edit"></i>
                                            </button>
                                            <button type="button" class="btn btn-link btn-danger" 
                                                    onclick="deleteBom(<?= $bom['id'] ?>, '<?= esc($bom['material_name']) ?>')" 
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

<div class="modal fade" id="addBomModal" tabindex="-1" role="dialog" aria-labelledby="addBomModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="addBomModalLabel">Add New BOM</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form action="<?= route_to('product.boms.create', $product['code']) ?>" method="post">
                <?= csrf_field() ?>
                <div class="modal-body">
                    <div class="form-group">
                        <label for="material_id">Material</label>
                        <select class="form-control selectpicker" data-live-search="true"  id="material_id" name="material_id" required>
                            <option value="">Select Material</option>
                            <?php foreach ($materials as $material): ?>
                                <?php if ($product['subcon_id'] == $material['subcon_id']): ?>
                                <option value="<?= $material['id'] ?>" data-unit="<?= $material['unit_name'] ?>">
                                    <?= esc($material['code']) ?> - <?= esc($material['name']) ?> (<?= esc($material['unit_name']) ?>) (<?= esc($material['subcon_name']) ?>)
                                </option>
                                <?php endif ?>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="mb-0" for="material_quantity">Quantity</label>
                        <br>
                        <small>for decimal use (.)</small>
                        <div class="input-group">
                            <input type="text" class="form-control" id="material_quantity" name="material_quantity" required oninput="this.value = this.value.replace(/[^0-9.]/g, '').replace(/(\..*?)\..*/g, '$1');">
                            <div class="input-group-append">
                                <span class="input-group-text" id="unit-display">Unit</span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary">Add BOM</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="editBomModal" tabindex="-1" role="dialog" aria-labelledby="editBomModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="editBomModalLabel">Edit BOM</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="editBomForm" method="post">
                <?= csrf_field() ?>
                <div class="modal-body">
                    <div class="form-group">
                        <label for="edit_material_id">Material</label>
                        <select class="form-control selectpicker" data-live-search="true"  id="edit_material_id" name="material_id" required>
                            <option value="">Select Material</option>
                            <?php foreach ($materials as $material): ?>
                                <?php if ($product['subcon_id'] == $material['subcon_id']): ?>
                                <option value="<?= $material['id'] ?>" data-unit="<?= $material['unit_name'] ?>">
                                    <?= esc($material['code']) ?> - <?= esc($material['name']) ?> (<?= esc($material['unit_name']) ?>) (<?= esc($material['subcon_name']) ?>)
                                </option>
                                <?php endif ?>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="mb-0" for="edit_material_quantity">Quantity</label>
                        <br>
                        <small>for decimal use (.)</small>
                        <div class="input-group">
                            <input type="text" class="form-control" id="edit_material_quantity" name="material_quantity" required oninput="this.value = this.value.replace(/[^0-9.]/g, '').replace(/(\..*?)\..*/g, '$1');">
                            <div class="input-group-append">
                                <span class="input-group-text" id="edit-unit-display">Unit</span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary">Update BOM</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="deleteBomModal" tabindex="-1" role="dialog" aria-labelledby="deleteBomModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="deleteBomModalLabel">Delete BOM</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to delete BOM for material <strong id="deleteBomMaterial"></strong>?</p>
                <p class="text-danger">This action cannot be undone!</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                <a href="#" id="confirmDeleteBomBtn" class="btn btn-danger">Delete</a>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('styles') ?>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-select@1.13.14/dist/css/bootstrap-select.min.css">
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap-select@1.13.14/dist/js/bootstrap-select.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap-select@1.13.14/dist/js/i18n/defaults-*.min.js"></script>
<script>
$(document).ready(function() {
    var table = $('#bomsTable').DataTable({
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
    
    $('#material_id').change(function() {
        var selectedOption = $(this).find('option:selected');
        var unit = selectedOption.data('unit') || 'Unit';
        $('#unit-display').text(unit);
    });
    
    $('#edit_material_id').change(function() {
        var selectedOption = $(this).find('option:selected');
        var unit = selectedOption.data('unit') || 'Unit';
        $('#edit-unit-display').text(unit);
    });
});

function editBom(id, materialId, quantity) {
    $('#edit_material_id').val(materialId);
    $('#edit_material_id').selectpicker('refresh');
    $('#edit_material_quantity').val(quantity);
    
    var selectedOption = $('#edit_material_id').find('option:selected');
    var unit = selectedOption.data('unit') || 'Unit';
    $('#edit-unit-display').text(unit);
    
    $('#editBomForm').attr('action', '<?= route_to('product.boms.update', $product['code'], 0) ?>' + id);
    $('#editBomModal').modal('show');
}

function deleteBom(id, materialName) {
    $('#deleteBomMaterial').text(materialName);
    $('#confirmDeleteBomBtn').attr('href', '<?= route_to('product.boms.delete', $product['code'], 0) ?>' + id);
    $('#deleteBomModal').modal('show');
}
</script>
<?= $this->endSection() ?>