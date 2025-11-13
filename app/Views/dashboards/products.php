<?= $this->extend('layouts/dashboard') ?>

<?= $this->section('content') ?>
<div class="panel-header bg-primary-gradient">
    <div class="page-inner py-5">
        <div class="d-flex align-items-left align-items-md-center flex-column flex-md-row">
            <div>
                <h2 class="text-white pb-2 fw-bold">Products Management</h2>
                <h5 class="text-white op-7 mb-2">Manage system products</h5>
            </div>
            <?php if (user_permission('products.create')) { ?>
                <div class="ml-md-auto py-2 py-md-0">
                    <button type="button" class="btn btn-white btn-border btn-round mr-2" data-toggle="modal" data-target="#addProductModal">
                        <i class="fa fa-plus"></i> Add Product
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
                    <h4 class="card-title">Products List</h4>
                    <?php if (session()->get('role') == 'admin'): ?>
                        <form action="" class="row mt-2 ml-0">
                            <select class="form-control col-sm-3 selectpicker" name="subcon_id" data-live-search="true" >
                                <option value="">Pilih Subcon</option>
                                <?php foreach ($subcons as $subcon): ?>
                                    <option <?= $subcon['id'] == service('request')->getGet('subcon_id') ? 'selected' : '' ?> value="<?= $subcon['id'] ?>"><?= esc($subcon['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <select class="form-control col-sm-3 ml-3 selectpicker" name="product_id" data-live-search="true" >
                                <option value="">Pilih Product</option>
                                <?php foreach ($products as $product): ?>
                                    <option <?= $product['id'] == service('request')->getGet('product_id') ? 'selected' : '' ?> value="<?= $product['id'] ?>"><?= esc($product['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit" class="btn btn-dark ml-3">Filter</button>
                            <a href="<?= base_url('dashboard/products') ?>" class="btn btn-primary ml-3">Reset</a>
                        </form>
                    <?php endif ?>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table id="productsTable" class="display table table-striped table-hover">
                            <thead>
                                <tr>
                                    <th style="width: 50px;">#</th>
                                    <th>Code</th>
                                    <th>Name</th>
                                    <th>Unit</th>
                                    <th>Subcon</th>
                                    <th>Stock</th>
                                    <th>BOM</th>
                                    <th>Status</th>
                                    <th style="width: 120px;">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $counter = 1; ?>
                                <?php foreach ($products as $product): ?>
                                <tr class="product-row" data-level="1">
                                    <td class="text-center"><?= $counter++ ?></td>
                                    <td>
                                        <span class="product-code"><?= esc($product['code']) ?></span>
                                    </td>
                                    <td class="product-name-cell">
                                        <div class="d-flex align-items-center">
                                            <span class="product-name"><?= esc($product['name']) ?></span>
                                        </div>
                                    </td>
                                    <td><?= esc($product['unit_name'] ?? '-') ?></td>
                                    <td><?= esc($product['subcon_name'] ?? 'No Subcon') ?></td>
                                    <td>
                                        <span class="badge badge-primary rounded-pill"><?= number_format($product['quantity'], 0, ',', '.') ?></span>
                                    </td>
                                    <td>
                                        <span class="badge badge-primary rounded-pill"><?= number_format($product['bom'], 0, ',', '.') ?></span>
                                    </td>
                                    <td>
                                        <?php if ($product['is_active']): ?>
                                            <span class="badge badge-success">Active</span>
                                        <?php else: ?>
                                            <span class="badge badge-secondary">Inactive</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="form-button-action">
                                            <?php if (user_permission('products.edit')) { ?>
                                                <button type="button" class="btn btn-link btn-primary btn-lg" 
                                                        onclick="editProduct(
                                                            <?= $product['id'] ?>, 
                                                            '<?= esc($product['code']) ?>', 
                                                            '<?= esc($product['name']) ?>', 
                                                            '<?= $product['unit_id'] ?>', 
                                                            '<?= $product['service_id'] ?>', 
                                                            <?= $product['is_active'] ? 'true' : 'false' ?>,
                                                            '<?= $product['subcon_id'] ?>', 
                                                        )" 
                                                        data-original-title="Edit Product"
                                                        title="Edit Product">
                                                    <i class="fa fa-edit"></i>
                                                </button>
                                            <?php } ?>

                                            <?php if (user_permission('products.delete')) { ?>
                                                <button type="button" class="btn btn-link btn-danger" 
                                                        onclick="deleteProduct(<?= $product['id'] ?>, '<?= esc($product['name']) ?>')" 
                                                        data-original-title="Remove"
                                                        title="Delete Product">
                                                    <i class="fa fa-trash"></i>
                                                </button>
                                            <?php } ?>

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

<?php if (user_permission('products.create')) { ?>
    <div class="modal fade" id="addProductModal" tabindex="-1" role="dialog" aria-labelledby="addProductModalLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="addProductModalLabel">Add New Product</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form action="<?= route('products.create') ?>" method="post">
                    <div class="modal-body">
                        <div class="form-group">
                            <label for="code">Code</label>
                            <input type="text" class="form-control" id="code" name="code" required>
                        </div>
                        <div class="form-group">
                            <label for="name">Name</label>
                            <input type="text" class="form-control" id="name" name="name" required>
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
                            <label for="service_id">Service</label>
                            <select class="form-control selectpicker" data-live-search="true" id="service_id" name="service_id" required>
                                <option value="">Select Service</option>
                                <?php foreach ($services as $value): ?>
                                    <option value="<?= $value['id'] ?>"><?= esc($value['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <?php if (session()->get('main') == 1): ?>
                            <div class="form-group">
                                <label for="subcon_id">Subcon</label>
                                <select class="form-control selectpicker" id="subcon_id" name="subcon_id" required data-live-search="true" >
                                    <option value="">Select Subcon</option>
                                    <?php foreach ($subcons as $subcon): ?>
                                        <option value="<?= $subcon['id'] ?>"><?= esc($subcon['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        <?php endif ?>
                        <div class="form-group">
                            <label for="is_active">Status</label>
                            <select class="form-control selectpicker" id="is_active" name="is_active" required data-live-search="true" >
                                <option value="1" selected>Active</option>
                                <option value="0">Inactive</option>
                            </select>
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

<?php if (user_permission('products.edit')) { ?>
    <div class="modal fade" id="editProductModal" tabindex="-1" role="dialog" aria-labelledby="editProductModalLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editProductModalLabel">Edit Product</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form id="editProductForm" method="post">
                    <div class="modal-body">
                        <div class="form-group">
                            <label for="edit_code">Code</label>
                            <input type="text" class="form-control" id="edit_code" name="code" required>
                        </div>
                        <div class="form-group">
                            <label for="edit_name">Name</label>
                            <input type="text" class="form-control" id="edit_name" name="name" required>
                        </div>
                        <div class="form-group">
                            <label for="edit_unit_id">Unit</label>
                            <select class="form-control selectpicker" id="edit_unit_id" name="unit_id" required data-live-search="true" >
                                <option value="">Select Unit</option>
                                <?php foreach ($units as $unit): ?>
                                    <option value="<?= $unit['id'] ?>"><?= esc($unit['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="edit_service_id">Service</label>
                            <select class="form-control selectpicker" id="edit_service_id" name="service_id" required data-live-search="true" >
                                <option value="">Select Service</option>
                                <?php foreach ($services as $value): ?>
                                    <option value="<?= $value['id'] ?>"><?= esc($value['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <?php if (session()->get('main') == 1): ?>
                        <div class="form-group">
                            <label for="edit_subcon_id">Subcon</label>
                            <select class="form-control selectpicker" id="edit_subcon_id" name="subcon_id" required data-live-search="true" >
                                <option value="">Select Subcon</option>
                                <?php foreach ($subcons as $subcon): ?>
                                    <option value="<?= $subcon['id'] ?>"><?= esc($subcon['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <?php endif ?>
                        <div class="form-group">
                            <label for="edit_is_active">Status</label>
                            <select class="form-control" id="edit_is_active" name="is_active" required>
                                <option value="1">Active</option>
                                <option value="0">Inactive</option>
                            </select>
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

<?php if (user_permission('products.delete')) { ?>
    <div class="modal fade" id="deleteProductModal" tabindex="-1" role="dialog" aria-labelledby="deleteProductModalLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="deleteProductModalLabel">Delete Product</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to delete product <strong id="deleteProductName"></strong>?</p>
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

<?= $this->section('styles') ?>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-select@1.13.14/dist/css/bootstrap-select.min.css">
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap-select@1.13.14/dist/js/bootstrap-select.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap-select@1.13.14/dist/js/i18n/defaults-*.min.js"></script>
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

function editProduct(id, code, name, unitId, serviceId, isActive, subconId) {
    $('#edit_code').val(code);
    $('#edit_name').val(name);
    $('#edit_unit_id').val(unitId);
    $('#edit_unit_id').selectpicker('refresh');
    $('#edit_service_id').val(serviceId);
    $('#edit_service_id').selectpicker('refresh');
    $('#edit_is_active').val(isActive ? '1' : '0');
    $('#edit_subcon_id').val(subconId);
    $('#edit_subcon_id').selectpicker('refresh');
    $('#editProductForm').attr('action', '<?= route('products.update', 0) ?>/' + id);
    $('#editProductModal').modal('show');
}

function deleteProduct(id, name) {
    $('#deleteProductName').text(name);
    $('#confirmDeleteBtn').attr('href', '<?= route('products.delete', 0) ?>/' + id);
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
<?= $this->endSection() ?>