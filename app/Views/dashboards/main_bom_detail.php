<?= $this->extend('layouts/dashboard') ?>

<?= $this->section('content') ?>
<div class="panel-header bg-primary-gradient">
    <div class="page-inner py-5">
        <div class="d-flex align-items-left align-items-md-center flex-column flex-md-row">
            <div>
                <h2 class="text-white pb-2 fw-bold">Main Detail Bom <?= $main_bom['code'] ?></h2>
                <h5 class="text-white op-7 mb-2">Manage system main Detail Bom</h5>
            </div>
        </div>
        <div class="d-flex align-items-center">
            <div class=" py-2 py-md-0">
                <a href="<?= route('dashboard.main_bom') ?>" class="btn btn-warning btn-border btn-round mr-2">
                    <i class="fa fa-arrow-left"></i> Back to Bom
                </a>
            </div>
            <?php if (user_permission('mainbom.create')) { ?>
                <div class="ml-md-auto py-2 py-md-0">
                    <?php if (user_permission('mainbom.create')) { ?>
                        <button type="button" class="btn btn-white btn-border btn-round mr-2" data-toggle="modal" data-target="#addProductModal">
                            <i class="fa fa-plus"></i> Add Data
                        </button>
                    <?php } ?>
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

    <?php if (session()->getFlashdata('warning')): ?>
        <div class="alert alert-warning alert-dismissible fade show" role="alert">
            <strong>Warning!</strong> <?= session()->getFlashdata('warning') ?>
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

    <?php if (session()->getFlashdata('import_errors')): ?>
        <div class="alert alert-warning alert-dismissible fade show" role="alert">
            <strong>Import Errors:</strong>
            <ul class="mb-0" style="max-height: 300px; overflow-y: auto;">
                <?php foreach (session()->getFlashdata('import_errors') as $error): ?>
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
                    <h4 class="card-title">Main Detail Bom List</h4>
                    <form action="" class="row mt-2 ml-0">
                        <div class="form-group col-sm-3">
                            <select class="form-control selectpicker" data-live-search="true" id="category" name="main_product_id">
                                <option value="All">Filter Material</option>
                                <?php foreach ($main_product_material as $value): ?>
                                    <option <?= service('request')->getGet('main_product_id') == $value['id'] ? 'selected' : '' ?> value="<?= $value['id'] ?>"><?= $value['code'] ?></option>
                                <?php endforeach ?>
                            </select>
                        </div>
                        <div class="form-group col-sm-3">
                            <select class="form-control selectpicker" data-live-search="true" id="category" name="unit_id">
                                <option value="All">Filter Units</option>
                                <?php foreach ($units as $value): ?>
                                    <option <?= service('request')->getGet('unit_id') == $value['id'] ? 'selected' : '' ?> value="<?= $value['id'] ?>"><?= $value['name'] ?></option>
                                <?php endforeach ?>
                            </select>
                        </div>
                        <div class="col-sm-1 d-flex align-items-center">
                            <button type="submit" class="btn btn-dark ml-3">Filter</button>
                        </div>
                        <div class="col-sm-1 d-flex align-items-center">
                            <a href="<?= base_url('dashboard/main_bom_detail/').current_url(true)->getSegment(3) ?>" class="btn btn-secondary ml-3">Reset</a>
                        </div>
                    </form>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table id="productsTable" class="display table table-striped table-hover">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Material</th>
                                    <th>Code</th>
                                    <th>Quantity</th>
                                    <th>Unit</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $counter = 1; ?>
                                <?php foreach ($main_bom_details as $product): ?>
                                <tr class="product-row" data-level="1">
                                    <td class="text-center"><?= $counter++ ?></td>
                                    <td class="product-name-cell">
                                        <span class="product-code"><?= esc($product['main_product_code']) ?> - <?= esc($product['main_product_name']) ?></span>
                                    </td>
                                    <td><?= esc($product['name']) ?></td>
                                    <td>
                                        <span class="badge badge-primary rounded-pill"><?= number_format($product['quantity'], 2, ',', '.') ?></span>
                                    </td>
                                    <td><?= esc($product['unit_name'] ?? 'Unit') ?></td>
                                    <td>
                                        <?php if ($product['status'] == 1): ?>
                                            <span class="badge badge-success">Active</span>
                                        <?php else: ?>
                                            <span class="badge badge-danger">Inactive</span>
                                        <?php endif; ?>
                                    </td>
                                    <!-- <td>
                                        Rp <?= number_format($product['quantity'], 2, ',', '.') ?>
                                    </td> -->
                                    <td>
                                        <div class="form-button-action">
                                            <?php if (user_permission('mainbom.edit')) { ?>
                                                <button type="button" class="btn btn-link btn-primary btn-lg" 
                                                        onclick="editProduct(
                                                            <?= $product['id'] ?>, 
                                                            '<?= esc($product['main_bom_id']) ?>', 
                                                            '<?= esc($product['main_product_id']) ?>', 
                                                            '<?= $product['name'] ?>', 
                                                            '<?= $product['quantity'] ?>', 
                                                            '<?= $product['unit_id'] ?>', 
                                                            '<?= $product['price'] ?>', 
                                                            '<?= $product['status'] ?>', 
                                                        )" 
                                                        data-original-title="Edit Detail Bom"
                                                        title="Edit Detail Bom">
                                                    <i class="fa fa-edit"></i>
                                                </button>
                                            <?php } ?>

                                            <?php if (user_permission('mainbom.delete') && $product['status'] == 1) { ?>
                                                <button type="button" class="btn btn-link btn-danger" 
                                                        onclick="deleteProduct(<?= $product['id'] ?>, '<?= esc($product['name']) ?>')" 
                                                        data-original-title="Remove"
                                                        title="Delete Detail Bom">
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

<?php if (user_permission('mainbom.create')) { ?>
    <div class="modal fade" id="addProductModal" tabindex="-1" role="dialog" aria-labelledby="addProductModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="addProductModalLabel">Add New Detail Bom</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form action="<?= base_url('main_bom_detail') ?>" method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="main_bom_id" value="<?= current_url(true)->getSegment(3) ?>">
                    <div class="modal-body">
                        <div class="form-group">
                            <label for="main_product_id">Material</label>
                            <select class="form-control selectpicker" data-live-search="true" id="main_product_id" name="main_product_id" required>
                                <option value="">Select Material</option>
                                <?php foreach ($main_product_material as $unit): ?>
                                    <option value="<?= $unit['id'] ?>"><?= esc($unit['code']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="code">Code</label>
                            <input type="text" class="form-control" id="name" name="name" required>
                        </div>
                        <div class="form-group">
                            <label for="name">Quantity</label>
                            <input type="text" class="form-control" id="quantity" name="quantity" required>
                        </div>
                        <div class="form-group">
                            <label for="unit_id">Unit</label>
                            <select class="form-control selectpicker" data-live-search="true" id="unit_id" name="unit_id" required>
                                <option value="">Select Unit</option>
                                <?php foreach ($units as $unit): ?>
                                    <option value="<?= $unit['id'] ?>"><?= esc($unit['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="status">Status</label>
                            <select class="form-control selectpicker" id="status" name="status" required data-live-search="true" >
                                <option value="1" selected>Active</option>
                                <option value="0">Inactive</option>
                            </select>
                        </div>
                        <!-- <div class="form-group">
                            <label for="price">Price</label>
                            <input type="number" class="form-control" id="price" name="price" required>
                        </div> -->
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary">Add Detail Bom</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php } ?>

<?php if (user_permission('mainbom.edit')) { ?>
    <div class="modal fade" id="editProductModal" tabindex="-1" role="dialog" aria-labelledby="editProductModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editProductModalLabel">Edit Detail Bom</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form id="editProductForm" method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="main_bom_id" value="<?= current_url(true)->getSegment(3) ?>">
                    <div class="modal-body">
                        <div class="form-group">
                            <label for="main_product_id">Material</label>
                            <select class="form-control selectpicker" data-live-search="true" id="edit_main_product_id" name="main_product_id" required>
                                <option value="">Select Material</option>
                                <?php foreach ($main_product_material as $unit): ?>
                                    <option value="<?= $unit['id'] ?>"><?= esc($unit['code']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="edit_code">Code</label>
                            <input type="text" class="form-control" id="edit_name" name="name" required>
                        </div>
                        <div class="form-group">
                            <label for="name">Quantity</label>
                            <input type="text" class="form-control" id="edit_quantity" name="quantity" required>
                        </div>
                        <div class="form-group">
                            <label for="unit_id">Unit</label>
                            <select class="form-control selectpicker" data-live-search="true" id="edit_unit_id" name="unit_id" required>
                                <option value="">Select Unit</option>
                                <?php foreach ($units as $unit): ?>
                                    <option value="<?= $unit['id'] ?>"><?= esc($unit['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="status">Status</label>
                            <select class="form-control selectpicker" id="status" name="status" required data-live-search="true" >
                                <option value="1" selected>Active</option>
                                <option value="0">Inactive</option>
                            </select>
                        </div>
                        <!-- <div class="form-group">
                            <label for="price">Price</label>
                            <input type="number" class="form-control" id="price" name="price" required>
                        </div> -->
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary">Update Detail Bom</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php } ?>

<?php if (user_permission('mainbom.delete')) { ?>
    <div class="modal fade" id="deleteProductModal" tabindex="-1" role="dialog" aria-labelledby="deleteProductModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="deleteProductModalLabel">Delete Detail Bom</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to delete Detail Bom <strong id="deleteProductName"></strong>?</p>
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

<?php if (user_permission('mainbom.import')) { ?>
    <div class="modal fade" id="importProductModal" tabindex="-1" role="dialog" aria-labelledby="importProductModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="importProductModalLabel">Import Detail Boms</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form action="<?= route('mainbom.import') ?>" method="post" enctype="multipart/form-data" id="importForm">
                    <?= csrf_field() ?>
                    <div class="modal-body">
                        <div class="alert alert-info">
                            <strong>Instructions:</strong>
                            <ol class="mb-0 pl-3">
                                <li>Download the template file first</li>
                                <li>Fill in the Detail Bom data according to the format</li>
                                <li>Code is optional (auto-generated if empty)</li>
                                <li>Name must be unique per subcon</li>
                                <li>Unit ID and Service ID must be selected from dropdown</li>
                                <li>Status: Active or Inactive</li>
                                <li>Quantity is optional (default: 0)</li>
                                <li>Upload the completed file below</li>
                            </ol>
                        </div>

                        <div class="form-group">
                            <label for="import_file">Excel File <span class="text-danger">*</span></label>
                            <div class="custom-file">
                                <input type="file" class="custom-file-input" id="import_file" name="import_file" accept=".xlsx,.xls" required>
                                <label class="custom-file-label" for="import_file">Choose file...</label>
                            </div>
                            <small class="form-text text-muted">Supported formats: .xlsx, .xls</small>
                        </div>

                        <div class="form-group">
                            <div class="custom-control custom-checkbox">
                                <input type="checkbox" class="custom-control-input" id="confirm_import" required>
                                <label class="custom-control-label" for="confirm_import">
                                    I have reviewed the data
                                </label>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary" id="btnImport" disabled>
                            <i class="fa fa-upload"></i> Import
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php } ?>

<?= $this->endSection() ?>

<?= $this->section('styles') ?>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-select@1.13.14/dist/css/bootstrap-select.min.css">
    <style>
        .tree-prefix {
            font-family: monospace;
            white-space: pre;
            font-size: 14px;
            color: #6c757d !important;
        }

        .product-name-cell {
            min-width: 250px;
        }

        .product-row[data-level="1"] {
            background-color: rgba(0, 123, 255, 0.05);
        }

        .product-row[data-level="2"] {
            background-color: rgba(0, 123, 255, 0.08);
        }

        .product-row[data-level="3"] {
            background-color: rgba(0, 123, 255, 0.12);
        }
    </style>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap-select@1.13.14/dist/js/bootstrap-select.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap-select@1.13.14/dist/js/i18n/defaults-*.min.js"></script>

<script>
    $(document).ready(function() {
        var table = $('#productsTable').DataTable({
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

    function editProduct(id, main_bom_id, main_product_id, name, quantity, unit_id, price, status) {
        $('#edit_main_bom_id').val(main_bom_id);
        $('#edit_main_product_id').val(main_product_id);
        $('#edit_main_product_id').selectpicker('refresh');
        $('#edit_name').val(name);
        $('#edit_quantity').val(quantity);
        $('#edit_unit_id').val(unit_id);
        $('#edit_unit_id').selectpicker('refresh');
        $('#edit_price').val(price);
        $('#edit_status').val(status);
        $('#editProductForm').attr('action', '<?= base_url('main_bom_detail/update') ?>/' + id);
        $('#editProductModal').modal('show');
    }

    function deleteProduct(id, name) {
        $('#deleteProductName').text(name);
        $('#confirmDeleteBtn').attr('href', '<?= base_url('main_bom_detail/delete') ?>/' + id);
        $('#deleteProductModal').modal('show');
    }

    function addBom(url) {
        window.location.href = url;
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
<script>
$('#import_file').on('change', function() {
    var fileName = $(this).val().split('\\').pop();
    $(this).next('.custom-file-label').html(fileName);
    
    var ext = fileName.split('.').pop().toLowerCase();
    if ($.inArray(ext, ['xlsx', 'xls']) == -1) {
        alert('Please upload Excel file (.xlsx or .xls)');
        $(this).val('');
        $(this).next('.custom-file-label').html('Choose file...');
    }
});

$('#confirm_import').on('change', function() {
    if ($(this).is(':checked') && $('#import_file').val() !== '') {
        $('#btnImport').prop('disabled', false);
    } else {
        $('#btnImport').prop('disabled', true);
    }
});

$('#import_file').on('change', function() {
    if ($(this).val() !== '' && $('#confirm_import').is(':checked')) {
        $('#btnImport').prop('disabled', false);
    } else {
        $('#btnImport').prop('disabled', true);
    }
});

$('#importForm').on('submit', function() {
    $('#btnImport').html('<i class="fa fa-spinner fa-spin"></i> Importing...').prop('disabled', true);
});

$('#importProductModal').on('hidden.bs.modal', function () {
    $('#importForm')[0].reset();
    $('#import_file').next('.custom-file-label').html('Choose file...');
    $('#confirm_import').prop('checked', false);
    $('#btnImport').prop('disabled', true).html('<i class="fa fa-upload"></i> Import');
    $('.selectpicker').selectpicker('refresh');
});

$(document).on('input', '[name="quantity"]', function () {
    let val = $(this).val();

    val = val.replace(/,/g, '.');
    val = val.replace(/[^0-9.]/g, '');

    const parts = val.split('.');
    if (parts.length > 2) {
        val = parts[0] + '.' + parts.slice(1).join('');
    }

    $(this).val(val);
});

</script>
<?= $this->endSection() ?>