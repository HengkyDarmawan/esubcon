<?= $this->extend('layouts/dashboard') ?>

<?= $this->section('content') ?>
<div class="panel-header bg-primary-gradient">
    <div class="page-inner py-5">
        <div class="d-flex align-items-left align-items-md-center flex-column flex-md-row">
            <div>
                <h2 class="text-white pb-2 fw-bold">Main Products Management</h2>
                <h5 class="text-white op-7 mb-2">Manage system main products</h5>
            </div>
            <div class="ml-md-auto py-2 py-md-0 d-flex align-items-center">
                <?php $bulkModule = 'main_products'; $bulkTable = '#productsTable'; ?>
                <?= $this->include('partials/_bulk_toolbar') ?>
            </div>
            <?php if (user_permission('mainproduct.import') || user_permission('mainproduct.create')) { ?>
                <div class="py-2 py-md-0 ml-2">
                    <?php if (user_permission('mainproduct.import')) { ?>
                        <button type="button" class="btn btn-info btn-border btn-round mr-2" data-toggle="modal" data-target="#importProductModal">
                            <i class="fa fa-upload"></i> Import Products
                        </button>
                    <?php } ?>
                    
                    <?php if (user_permission('mainproduct.create')) { ?>
                        <button type="button" class="btn btn-white btn-border btn-round mr-2" data-toggle="modal" data-target="#addProductModal">
                            <i class="fa fa-plus"></i> Add Product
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
                    <h4 class="card-title">Main Products List</h4>
                    <form action="" class="row mt-2 ml-0">
                        <div class="form-group col-sm-3">
                            <select class="form-control selectpicker" data-live-search="true"  name="category">
                                <option value="All">Filter Category</option>
                                <option <?= service('request')->getGet('category') == 'FG' ? 'selected' : '' ?> value="FG">FG</option>
                                <option <?= service('request')->getGet('category') == 'Material' ? 'selected' : '' ?> value="Material">Material</option>
                                <option <?= service('request')->getGet('category') == 'Others Material' ? 'selected' : '' ?> value="Others Material">Others Material</option>
                                <option <?= service('request')->getGet('category') == 'Service' ? 'selected' : '' ?> value="Service">Service</option>
                            </select>
                        </div>

                        <div class="form-group col-sm-3">
                            <select class="form-control selectpicker"name="status" data-live-search="true" >
                                <option value="All">Filter Status</option>
                                <option <?= service('request')->getGet('status') == 'Active' ? 'selected' : '' ?> value="Active">Active</option>
                                <option <?= service('request')->getGet('status') == 'Inactive' ? 'selected' : '' ?> value="Inactive">Inactive</option>
                            </select>
                        </div>
                        <div class="col-sm-1 d-flex align-items-center">
                            <button type="submit" class="btn btn-dark ml-3">Filter</button>
                        </div>
                        <div class="col-sm-1 d-flex align-items-center">
                            <a href="<?= base_url('dashboard/main_product') ?>" class="btn btn-secondary ml-3">Reset</a>
                        </div>
                    </form>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table id="productsTable" class="display table table-striped table-hover">
                            <thead>
                                <tr>
                                    <th class="bulk-col" style="width: 34px;"><input type="checkbox" id="bulkSelectAll" title="Pilih semua"></th>
                                    <th>#</th>
                                    <th>Code</th>
                                    <th>Name</th>
                                    <th>Category</th>
                                    <th>Unit</th>
                                    <th>Quantity</th>
                                    <th>Status</th>
                                    <th>Note</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $counter = 1; ?>
                                <?php foreach ($products as $product): ?>
                                <tr class="product-row" data-level="1">
                                    <td><input type="checkbox" class="bulk-check" value="<?= (int) $product['id'] ?>"></td>
                                    <td class="text-center"><?= $counter++ ?></td>
                                    <td>
                                        <span class="product-code"><?= esc($product['code']) ?></span>
                                    </td>
                                    <td class="product-name-cell">
                                        <div class="d-flex align-items-center">
                                            <span class="product-name"><?= esc($product['name']) ?></span>
                                        </div>
                                    </td>
                                    <td><?= $product['category'] ?></td>
                                    <?php if ($product['category'] == 'Service'): ?>
                                        <td>-</td>
                                        <td>-</td>
                                    <?php else: ?>
                                        <td><?= esc($product['unit_name'] ?? '-') ?></td>
                                        <td>
                                            <?= number_format($product['total_qty'], 2, ',', '.') ?>
                                        </td>
                                    <?php endif ?>
                                    <td>
                                        <?php if ($product['status'] == 1): ?>
                                            <span class="badge badge-success">Active</span>
                                        <?php else: ?>
                                            <span class="badge badge-danger">Inactive</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= esc($product['note'] ?? '-') ?></td>
                                    <td>
                                        <div class="form-button-action">
                                            <?php if (user_permission('mainproduct.manage')) { ?>
                                                <a href="<?= base_url('dashboard/main_product_detail').'/'.$product['id'] ?>" class="btn btn-primary btn-sm m-auto" data-original-title="Detail Pricelist" title="Detail Pricelist">
                                                    Detail
                                                </a>
                                            <?php } ?>
                                            <?php if (user_permission('mainproduct.edit')) { ?>
                                                <button type="button" class="btn btn-link btn-primary btn-lg" 
                                                        onclick="editProduct(
                                                            <?= $product['id'] ?>, 
                                                            '<?= esc($product['code']) ?>', 
                                                            '<?= esc($product['name']) ?>', 
                                                            '<?= $product['unit_id'] ?>', 
                                                            '<?= $product['category'] ?>', 
                                                            '<?= $product['status'] ?>',
                                                            '<?= $product['note'] ?>',
                                                        )" 
                                                        data-original-title="Edit Product"
                                                        title="Edit Product">
                                                    <i class="fa fa-edit"></i>
                                                </button>
                                            <?php } ?>

                                            <?php if (user_permission('mainproduct.delete') && $product['status'] == 1) { ?>
                                                <button type="button" class="btn btn-link btn-warning"
                                                        onclick="deleteProduct(<?= $product['id'] ?>, '<?= esc($product['name']) ?>')"
                                                        title="Nonaktifkan">
                                                    <i class="fa fa-eye-slash"></i>
                                                </button>
                                            <?php } ?>
                                            <?php if (user_permission('mainproduct.restore') && $product['status'] == 0) { ?>
                                                <a href="<?= base_url('main_product/restore/' . $product['id']) ?>"
                                                   class="btn btn-link btn-success"
                                                   onclick="return confirm('Pulihkan product ini?')"
                                                   title="Pulihkan">
                                                    <i class="fa fa-undo"></i>
                                                </a>
                                            <?php } ?>
                                            <?php if (user_permission('mainproduct.force_delete')) { ?>
                                                <button type="button" class="btn btn-link btn-danger"
                                                        onclick="destroyProduct(<?= $product['id'] ?>, '<?= esc($product['name']) ?>')"
                                                        title="Hapus Permanen">
                                                    <i class="fa fa-trash"></i>
                                                </button>
                                            <?php } ?>

                                            <?php
                                                /*
                                                 * Gerbangnya `products.process`, bukan
                                                 * `mainproduct.process`.
                                                 *
                                                 * Tombol ini menuju `dashboard.product.boms`, dan
                                                 * route itu memang menyaring `products.process`
                                                 * (Routes.php:59). `mainproduct.process` tidak
                                                 * pernah ada di katalog, sehingga
                                                 * `user_permission()` selalu menjawab false dan
                                                 * tombolnya tidak terlihat oleh SIAPA PUN —
                                                 * termasuk superadmin.
                                                 */
                                            ?>
                                            <?php if (user_permission('products.process')) { ?>
                                                <button type="button" class="btn btn-link btn-success" 
                                                        onclick="addBom('<?= route('dashboard.product.boms', $product['id']) ?>')" 
                                                        data-original-title="BOM"
                                                        title="BOM">
                                                    <i class="fa fa-plus"></i> BOM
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

<?php if (user_permission('mainproduct.create')) { ?>
    <div class="modal fade" id="addProductModal" tabindex="-1" role="dialog" aria-labelledby="addProductModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="addProductModalLabel">Add New Product</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form action="<?= base_url('main_product') ?>" method="post">
                    <?= csrf_field() ?>
                    <div class="modal-body">
                        <div class="form-group">
                            <label for="category">Category</label>
                            <select class="form-control selectpicker" data-live-search="true" id="category" name="category" required>
                                <option value="">Select Category</option>
                                <option value="FG">FG</option>
                                <option value="Material">Material</option>
                                <option value="Others Material">Others Material</option>
                                <option value="Service">Service</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="code">Code</label>
                            <input type="text" class="form-control" id="code" name="code" required>
                        </div>
                        <div class="form-group">
                            <label for="name">Name</label>
                            <input type="text" class="form-control" id="name" name="name" required>
                        </div>
                        <div class="form-group unit-add d-none">
                            <label for="unit_id">Unit</label>
                            <select class="form-control selectpicker" data-live-search="true" id="unit_id" name="unit_id">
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
                        <div class="form-group">
                            <label for="note">Note</label>
                            <textarea class="form-control selectpicker" id="note" name="note"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary">Add Product</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php } ?>

<?php if (user_permission('mainproduct.edit')) { ?>
    <div class="modal fade" id="editProductModal" tabindex="-1" role="dialog" aria-labelledby="editProductModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editProductModalLabel">Edit Product</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form id="editProductForm" method="post">
                    <?= csrf_field() ?>
                    <div class="modal-body">
                        <div class="form-group">
                            <label for="edit_category">Category</label>
                            <select class="form-control selectpicker" data-live-search="true" id="edit_category" name="category" required>
                                <option value="">Select Category</option>
                                <option value="FG" selected>FG</option>
                                <option value="Material">Material</option>
                                <option value="Others Material">Others Material</option>
                                <option value="Service">Service</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="edit_code">Code</label>
                            <input type="text" class="form-control" id="edit_code" name="code" required>
                        </div>
                        <div class="form-group">
                            <label for="edit_name">Name</label>
                            <input type="text" class="form-control" id="edit_name" name="name" required>
                        </div>
                        <div class="form-group unit-edit d-none">
                            <label for="edit_unit_id">Unit</label>
                            <select class="form-control selectpicker" id="edit_unit_id" name="unit_id" data-live-search="true" >
                                <option value="">Select Unit</option>
                                <?php foreach ($units as $unit): ?>
                                    <option value="<?= $unit['id'] ?>"><?= esc($unit['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="edit_status">Status</label>
                            <select class="form-control" id="edit_status" name="status" required>
                                <option value="1">Active</option>
                                <option value="0">Inactive</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="edit_note">Note</label>
                            <textarea class="form-control selectpicker" id="edit_note" name="note"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary">Update Product</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php } ?>

<?php if (user_permission('mainproduct.delete')) { ?>
    <div class="modal fade" id="deleteProductModal" tabindex="-1" role="dialog" aria-labelledby="deleteProductModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="deleteProductModalLabel">Nonaktifkan Product</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <p>Nonaktifkan product <strong id="deleteProductName"></strong>?</p>
                    <p class="text-muted">Data tidak dihapus permanen — bisa dipulihkan kembali (status menjadi Inactive).</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                    <a href="#" id="confirmDeleteBtn" class="btn btn-warning">Nonaktifkan</a>
                </div>
            </div>
        </div>
    </div>
<?php } ?>

<?php if (user_permission('mainproduct.force_delete')) { ?>
    <div class="modal fade" id="destroyProductModal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title">Hapus Permanen Product</h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <p>Hapus permanen product <strong id="destroyProductName"></strong>?</p>
                    <div class="alert alert-danger mb-0">
                        <i class="fa fa-exclamation-triangle"></i>
                        <strong>PERINGATAN:</strong> Data akan dihapus selamanya dan TIDAK BISA dipulihkan!
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                    <a href="#" id="confirmDestroyProductBtn" class="btn btn-danger">Hapus Permanen</a>
                </div>
            </div>
        </div>
    </div>
<?php } ?>

<?php if (user_permission('mainproduct.import')) { ?>
    <div class="modal fade" id="importProductModal" tabindex="-1" role="dialog" aria-labelledby="importProductModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="importProductModalLabel">Import Products</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form action="<?= route('main_product.import') ?>" method="post" enctype="multipart/form-data" id="importForm">
                    <?= csrf_field() ?>
                    <div class="modal-body">
                        <div class="text-center mb-3">
                            <a href="<?= route('main_product.template') ?>" class="btn btn-success btn-border btn-round mr-2 w-100">
                                <i class="fa fa-download"></i> Download Template Import
                            </a>
                        </div>
                        <div class="alert alert-info">
                            <strong>Instructions:</strong>
                            <ol class="mb-0 pl-3">
                                <li>Download the template file first</li>
                                <li>Fill in the product data according to the format</li>
                                <li>Quantity is optional (default: 0)</li>
                                <li>Unit is optional (default: 0)</li>
                                <li>Upload the completed file below</li>
                            </ol>
                        </div>

                        <input type="file" class="form-control" name="import_file" accept=".xlsx,.xls" required>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary" id="">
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

    function editProduct(id, code, name, unitId, category, status, note) {
        $('#edit_code').val(code);
        $('#edit_name').val(name);
        $('#edit_unit_id').val(unitId);
        $('#edit_unit_id').selectpicker('refresh');
        $('#edit_category').val(category);
        $('#edit_category').selectpicker('refresh');
        $(".unit-edit").addClass('d-none')
        if (category != 'Service') {
            $(".unit-edit").removeClass('d-none')
        }
        $('#edit_status').val(status);
        $('#edit_status').selectpicker('refresh');
        $('#edit_note').val(note);
        $('#editProductForm').attr('action', '<?= base_url('main_product/update') ?>/' + id);
        $('#editProductModal').modal('show');
    }

    function deleteProduct(id, name) {
        $('#deleteProductName').text(name);
        $('#confirmDeleteBtn').attr('href', '<?= base_url('main_product/delete') ?>/' + id);
        $('#deleteProductModal').modal('show');
    }

    function destroyProduct(id, name) {
        $('#destroyProductName').text(name);
        $('#confirmDestroyProductBtn').attr('href', '<?= base_url('main_product/destroy') ?>/' + id);
        $('#destroyProductModal').modal('show');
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

$('#category').on('change', function () {
    $(".unit-add").addClass('d-none')
    if ($(this).val() != 'Service') {
        $(".unit-add").removeClass('d-none')
    }
});

$('#edit_category').on('change', function () {
    $(".unit-edit").addClass('d-none')
    if ($(this).val() != 'Service') {
        $(".unit-edit").removeClass('d-none')
    }
});
</script>
<?= $this->include('partials/_bulk_scripts') ?>
<?= $this->endSection() ?>