<?= $this->extend('layouts/dashboard') ?>

<?= $this->section('content') ?>
<div class="panel-header bg-primary-gradient">
    <div class="page-inner py-5">
        <div class="d-flex justify-content-between">
            <div>
                <h2 class="text-white pb-2 fw-bold">Pricelist Management</h2>
                <h5 class="text-white op-7 mb-2">Manage pricelists</h5>
            </div>
            <?php if (user_permission('pricelists.create')) { ?>
                <div class="d-flex align-items-end">
                    <div class="ml-md-auto py-2 py-md-0">
                        <button type="button" class="btn btn-white btn-border btn-round mr-2" data-toggle="modal" data-target="#addPricelistModal">
                            <i class="fa fa-plus"></i> Add Pricelist Product
                        </button>
                    </div>
                    <div class="ml-md-auto py-2 py-md-0">
                        <button type="button" class="btn btn-white btn-border btn-round mr-2" data-toggle="modal" data-target="#addPricelist2Modal">
                            <i class="fa fa-plus"></i> Add Pricelist Material
                        </button>
                    </div>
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
                                    <th>Code</th>
                                    <th>Subcon</th>
                                    <th>Price</th>
                                    <th>Start Date</th>
                                    <th>End Date</th>
                                    <th>Status</th>
                                    <th style="width: 10%">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($pricelists as $no => $pricelist): ?>
                                <tr>
                                    <td><?= $no+1 ?></td>
                                    <td><?= $pricelist['code'] ?></td>
                                    <td><?= esc($pricelist['subcon_name'] ?? 'No Subcon') ?></td>
                                    <td>Rp <?= number_format($pricelist['grand_total_price_per_pcs'], 0) ?></td>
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
                                            <button type="button" class="btn btn-link btn-info btn-lg" 
                                                    onclick="detailPricelist('<?= number_format($pricelist['price'], 0, ',', '.') ?>','<?= $pricelist['start_date'] ?>','<?= $pricelist['end_date'] ?>','<?= $pricelist['code'] ?>','<?= $pricelist['subcon_id'] ?>','<?= $pricelist['code_compd'] ?>','<?= number_format($pricelist['berat_bahan_pcs'], 0, ',', '.') ?>','<?= number_format($pricelist['harga_material_pcs_incld_waste_5'], 0, ',', '.') ?>','<?= number_format($pricelist['harga_proses_pcs'], 0, ',', '.') ?>','<?= number_format($pricelist['harga_check'], 0, ',', '.') ?>','<?= number_format($pricelist['harga_pack'], 0, ',', '.') ?>','<?= number_format($pricelist['harga_reject'], 0, ',', '.') ?>','<?= number_format($pricelist['oh_cost'], 0, ',', '.') ?>','<?= number_format($pricelist['total_price_per_pcs'], 0, ',', '.') ?>','<?= number_format($pricelist['grand_total_price_per_pcs'], 0, ',', '.') ?>','<?= $pricelist['product_id'] ?>','<?= $pricelist['material_id'] ?>')" 
                                                    data-original-title="Detail Pricelist">
                                                <i class="fa fa-eye"></i>
                                            </button>
                                            <?php if (user_permission('pricelists.edit')) { ?>
                                                <button type="button" class="btn btn-link btn-primary btn-lg" 
                                                        onclick="editPricelist('<?= $pricelist['id'] ?>', '<?= explode('.00',$pricelist['price'])[0] ?>','<?= $pricelist['start_date'] ?>','<?= $pricelist['end_date'] ?>','<?= $pricelist['code'] ?>','<?= $pricelist['subcon_id'] ?>','<?= $pricelist['code_compd'] ?>','<?= explode('.00',$pricelist['berat_bahan_pcs'])[0] ?>','<?= explode('.00',$pricelist['harga_material_pcs_incld_waste_5'])[0] ?>','<?= explode('.00',$pricelist['harga_proses_pcs'])[0] ?>','<?= explode('.00',$pricelist['harga_check'])[0] ?>','<?= explode('.00',$pricelist['harga_pack'])[0] ?>','<?= explode('.00',$pricelist['harga_reject'])[0] ?>','<?= explode('.00',$pricelist['oh_cost'])[0] ?>','<?= explode('.00',$pricelist['total_price_per_pcs'])[0] ?>','<?= explode('.00',$pricelist['grand_total_price_per_pcs'])[0] ?>','<?= $pricelist['product_id'] ?>','<?= $pricelist['material_id'] ?>')" 
                                                        data-original-title="Edit Pricelist">
                                                    <i class="fa fa-edit"></i>
                                                </button>
                                            <?php } ?>

                                            <?php if (user_permission('pricelists.delete')) { ?>
                                                <button type="button" class="btn btn-link btn-danger" 
                                                        onclick="deletePricelist(<?= $pricelist['id'] ?>)" 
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
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="addPricelistModalLabel">Add Pricelist Product</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form action="<?= route('pricelists.create') ?>" method="post">
                    <div class="modal-body row">
                        <div class="col-sm-6">
                            <div class="form-group">
                                <label for="code">Code</label>
                                <input type="text" class="form-control" id="code" name="code" required>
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
                            <div class="form-group">
                                <label for="product_id">Product</label>
                                <select class="form-control" id="product_id" name="product_id">
                                    <option value="">Select Product</option>
                                    <?php foreach ($products as $product): ?>
                                        <option value="<?= $product['id'] ?>"><?= esc($product['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group d-none">
                                <label for="material_id">Material</label>
                                <select class="form-control" id="material_id" name="material_id">
                                    <option value="">Select Material</option>
                                    <?php foreach ($materials as $material): ?>
                                        <option value="<?= $material['id'] ?>"><?= esc($material['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="price">Harga Compd (Kg) </label>
                                <input type="number" step="0.01" class="form-control" id="price" name="price" required>
                            </div>
                            <div class="form-group">
                                <label for="berat_bahan_pcs">Berat Bahan/pcs (Gr)</label>
                                <input type="number" step="0.01" class="form-control" id="berat_bahan_pcs" name="berat_bahan_pcs" required>
                            </div>
                            <div class="form-group">
                                <label for="harga_material_pcs_incld_waste_5">Harga Material/Pcs Incld Waste (5%)</label>
                                <input type="number" step="0.01" class="form-control" id="harga_material_pcs_incld_waste_5" name="harga_material_pcs_incld_waste_5" readonly>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="form-group">
                                <label for="harga_proses_pcs">Harga Proses/Pcs</label>
                                <input type="number" step="0.01" class="form-control" id="harga_proses_pcs" name="harga_proses_pcs" required>
                            </div>
                            <div class="form-group">
                                <label for="harga_check">Harga Check</label>
                                <input type="number" step="0.01" class="form-control" id="harga_check" name="harga_check" required>
                            </div>
                            <div class="form-group">
                                <label for="harga_pack">Harga Pack</label>
                                <input type="number" step="0.01" class="form-control" id="harga_pack" name="harga_pack" required>
                            </div>
                            <div class="form-group">
                                <label for="harga_reject">Harga Reject</label>
                                <input type="number" step="0.01" class="form-control" id="harga_reject" name="harga_reject" required>
                            </div>
                            <div class="form-group">
                                <label for="oh_cost">OH Cost</label>
                                <input type="number" step="0.01" class="form-control" id="oh_cost" name="oh_cost" required>
                            </div>
                            <div class="form-group">
                                <label for="total_price_per_pcs">Total Price Per-pcs </label>
                                <input type="number" step="0.01" class="form-control" id="total_price_per_pcs" name="total_price_per_pcs" readonly>
                            </div>
                            <div class="form-group">
                                <label for="grand_total_price_per_pcs">Grand Total Price Per-pcs </label>
                                <input type="number" step="0.01" class="form-control" id="grand_total_price_per_pcs" name="grand_total_price_per_pcs" required>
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
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary">Add Pricelist</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <div class="modal fade" id="addPricelist2Modal" tabindex="-1" role="dialog" aria-labelledby="addPricelist2ModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="addPricelist2ModalLabel">Add Pricelist Material</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form action="<?= route('pricelists.create') ?>" method="post">
                    <div class="modal-body row">
                        <div class="col-sm-6">
                            <div class="form-group">
                                <label for="code">Code</label>
                                <input type="text" class="form-control" id="code" name="code" required>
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
                            <div class="form-group d-none">
                                <label for="product_id">Product</label>
                                <select class="form-control" id="product_id" name="product_id">
                                    <option value="">Select Product</option>
                                    <?php foreach ($products as $product): ?>
                                        <option value="<?= $product['id'] ?>"><?= esc($product['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="material_id">Material</label>
                                <select class="form-control" id="material_id" name="material_id">
                                    <option value="">Select Material</option>
                                    <?php foreach ($materials as $material): ?>
                                        <option value="<?= $material['id'] ?>"><?= esc($material['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="price">Harga Compd (Kg) </label>
                                <input type="number" step="0.01" class="form-control" id="price" name="price" required>
                            </div>
                            <div class="form-group">
                                <label for="berat_bahan_pcs">Berat Bahan/pcs (Gr)</label>
                                <input type="number" step="0.01" class="form-control" id="berat_bahan_pcs" name="berat_bahan_pcs" required>
                            </div>
                            <div class="form-group">
                                <label for="harga_material_pcs_incld_waste_5">Harga Material/Pcs Incld Waste (5%)</label>
                                <input type="number" step="0.01" class="form-control" id="harga_material_pcs_incld_waste_5" name="harga_material_pcs_incld_waste_5" readonly>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="form-group">
                                <label for="harga_proses_pcs">Harga Proses/Pcs</label>
                                <input type="number" step="0.01" class="form-control" id="harga_proses_pcs" name="harga_proses_pcs" required>
                            </div>
                            <div class="form-group">
                                <label for="harga_check">Harga Check</label>
                                <input type="number" step="0.01" class="form-control" id="harga_check" name="harga_check" required>
                            </div>
                            <div class="form-group">
                                <label for="harga_pack">Harga Pack</label>
                                <input type="number" step="0.01" class="form-control" id="harga_pack" name="harga_pack" required>
                            </div>
                            <div class="form-group">
                                <label for="harga_reject">Harga Reject</label>
                                <input type="number" step="0.01" class="form-control" id="harga_reject" name="harga_reject" required>
                            </div>
                            <div class="form-group">
                                <label for="oh_cost">OH Cost</label>
                                <input type="number" step="0.01" class="form-control" id="oh_cost" name="oh_cost" required>
                            </div>
                            <div class="form-group">
                                <label for="total_price_per_pcs">Total Price Per-pcs </label>
                                <input type="number" step="0.01" class="form-control" id="total_price_per_pcs" name="total_price_per_pcs" readonly>
                            </div>
                            <div class="form-group">
                                <label for="grand_total_price_per_pcs">Grand Total Price Per-pcs </label>
                                <input type="number" step="0.01" class="form-control" id="grand_total_price_per_pcs" name="grand_total_price_per_pcs" required>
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
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editPricelistModalLabel">Edit Pricelist Product</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form id="editPricelistForm" method="post">
                    <div class="modal-body row">
                        <div class="col-sm-6">
                            <div class="form-group">
                                <label for="edit_code">Code</label>
                                <input type="text" class="form-control" id="edit_code" name="code" required>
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
                            <div class="form-group">
                                <label for="edit_product_id">Product</label>
                                <select class="form-control" id="edit_product_id" name="product_id" >
                                    <option value="">Select Product</option>
                                    <?php foreach ($products as $product): ?>
                                        <option value="<?= $product['id'] ?>"><?= esc($product['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group d-none">
                                <label for="edit_material_id">Material</label>
                                <select class="form-control" id="edit_material_id" name="material_id" >
                                    <option value="">Select Material</option>
                                    <?php foreach ($materials as $material): ?>
                                        <option value="<?= $material['id'] ?>"><?= esc($material['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <!-- <div class="form-group">
                                <label for="edit_price">Code Compd </label>
                                <input type="text" class="form-control" id="edit_code_compd" name="code_compd" readonly>
                            </div> -->
                            <div class="form-group">
                                <label for="edit_price">Harga Compd (Kg) </label>
                                <input type="number" step="0.01" class="form-control" id="edit_price" name="price" required>
                            </div>
                            <div class="form-group">
                                <label for="edit_berat_bahan_pcs">Berat Bahan/pcs (Gr)</label>
                                <input type="number" step="0.01" class="form-control" id="edit_berat_bahan_pcs" name="berat_bahan_pcs" required>
                            </div>
                            <div class="form-group">
                                <label for="edit_harga_material_pcs_incld_waste_5">Harga Material/Pcs Incld Waste (5%)</label>
                                <input type="number" step="0.01" class="form-control" id="edit_harga_material_pcs_incld_waste_5" readonly>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="form-group">
                                <label for="edit_harga_proses_pcs">Harga Proses/Pcs</label>
                                <input type="number" step="0.01" class="form-control" id="edit_harga_proses_pcs" name="harga_proses_pcs" required>
                            </div>
                            <div class="form-group">
                                <label for="edit_harga_check">Harga Check</label>
                                <input type="number" step="0.01" class="form-control" id="edit_harga_check" name="harga_check" required>
                            </div>
                            <div class="form-group">
                                <label for="edit_harga_pack">Harga Pack</label>
                                <input type="number" step="0.01" class="form-control" id="edit_harga_pack" name="harga_pack" required>
                            </div>
                            <div class="form-group">
                                <label for="edit_harga_reject">Harga Reject</label>
                                <input type="number" step="0.01" class="form-control" id="edit_harga_reject" name="harga_reject" required>
                            </div>
                            <div class="form-group">
                                <label for="edit_oh_cost">OH Cost</label>
                                <input type="number" step="0.01" class="form-control" id="edit_oh_cost" name="oh_cost" required>
                            </div>
                            <div class="form-group">
                                <label for="edit_total_price_per_pcs">Total Price Per-pcs </label>
                                <input type="number" step="0.01" class="form-control" id="edit_total_price_per_pcs" name="total_price_per_pcs" readonly>
                            </div>
                            <div class="form-group">
                                <label for="edit_grand_total_price_per_pcs">Grand Total Price Per-pcs </label>
                                <input type="number" step="0.01" class="form-control" id="edit_grand_total_price_per_pcs" name="grand_total_price_per_pcs" required>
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
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary">Update Pricelist</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <div class="modal fade" id="editPricelist2Modal" tabindex="-1" role="dialog" aria-labelledby="editPricelist2ModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editPricelist2ModalLabel">Edit Pricelist Material</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form id="editPricelistForm" method="post">
                    <div class="modal-body row">
                        <div class="col-sm-6">
                            <div class="form-group">
                                <label for="edit_code">Code</label>
                                <input type="text" class="form-control" id="edit_code" name="code" required>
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
                            <div class="form-group d-none">
                                <label for="edit_product_id">Product</label>
                                <select class="form-control" id="edit_product_id" name="product_id" >
                                    <option value="">Select Product</option>
                                    <?php foreach ($products as $product): ?>
                                        <option value="<?= $product['id'] ?>"><?= esc($product['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="edit_material_id">Material</label>
                                <select class="form-control" id="edit_material_id" name="material_id" >
                                    <option value="">Select Material</option>
                                    <?php foreach ($materials as $material): ?>
                                        <option value="<?= $material['id'] ?>"><?= esc($material['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <!-- <div class="form-group">
                                <label for="edit_price">Code Compd </label>
                                <input type="text" class="form-control" id="edit_code_compd" name="code_compd" readonly>
                            </div> -->
                            <div class="form-group">
                                <label for="edit_price">Harga Compd (Kg) </label>
                                <input type="number" step="0.01" class="form-control" id="edit_price" name="price" required>
                            </div>
                            <div class="form-group">
                                <label for="edit_berat_bahan_pcs">Berat Bahan/pcs (Gr)</label>
                                <input type="number" step="0.01" class="form-control" id="edit_berat_bahan_pcs" name="berat_bahan_pcs" required>
                            </div>
                            <div class="form-group">
                                <label for="edit_harga_material_pcs_incld_waste_5">Harga Material/Pcs Incld Waste (5%)</label>
                                <input type="number" step="0.01" class="form-control" id="edit_harga_material_pcs_incld_waste_5" readonly>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="form-group">
                                <label for="edit_harga_proses_pcs">Harga Proses/Pcs</label>
                                <input type="number" step="0.01" class="form-control" id="edit_harga_proses_pcs" name="harga_proses_pcs" required>
                            </div>
                            <div class="form-group">
                                <label for="edit_harga_check">Harga Check</label>
                                <input type="number" step="0.01" class="form-control" id="edit_harga_check" name="harga_check" required>
                            </div>
                            <div class="form-group">
                                <label for="edit_harga_pack">Harga Pack</label>
                                <input type="number" step="0.01" class="form-control" id="edit_harga_pack" name="harga_pack" required>
                            </div>
                            <div class="form-group">
                                <label for="edit_harga_reject">Harga Reject</label>
                                <input type="number" step="0.01" class="form-control" id="edit_harga_reject" name="harga_reject" required>
                            </div>
                            <div class="form-group">
                                <label for="edit_oh_cost">OH Cost</label>
                                <input type="number" step="0.01" class="form-control" id="edit_oh_cost" name="oh_cost" required>
                            </div>
                            <div class="form-group">
                                <label for="edit_total_price_per_pcs">Total Price Per-pcs </label>
                                <input type="number" step="0.01" class="form-control" id="edit_total_price_per_pcs" name="total_price_per_pcs" readonly>
                            </div>
                            <div class="form-group">
                                <label for="edit_grand_total_price_per_pcs">Grand Total Price Per-pcs </label>
                                <input type="number" step="0.01" class="form-control" id="edit_grand_total_price_per_pcs" name="grand_total_price_per_pcs" required>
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

<div class="modal fade" id="detailPricelistModal" tabindex="-1" role="dialog" aria-labelledby="detailPricelistModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="detailPricelistModalLabel">Detail Pricelist Product</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body row">
                <div class="col-sm-6">
                    <div class="form-group">
                        <label for="detail_code">Code</label>
                        <input type="text" class="form-control" id="detail_code" name="code" readonly>
                    </div>
                    <div class="form-group">
                        <label for="detail_subcon_id">Subcon</label>
                        <select class="form-control" id="detail_subcon_id" name="subcon_id" readonly>
                            <?php foreach ($subcons as $subcon): ?>
                                <option value="<?= $subcon['id'] ?>"><?= esc($subcon['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="detail_product_id">Product</label>
                        <select class="form-control" id="detail_product_id" name="product_id" readonly>
                            <option value="">Select Product</option>
                            <?php foreach ($products as $product): ?>
                                <option value="<?= $product['id'] ?>"><?= esc($product['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group d-none">
                        <label for="detail_material_id">Material</label>
                        <select class="form-control" id="detail_material_id" name="material_id" readonly>
                            <option value="">Select Material</option>
                            <?php foreach ($materials as $material): ?>
                                <option value="<?= $material['id'] ?>"><?= esc($material['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <!-- <div class="form-group">
                        <label>Code Compd</label>
                        <input type="text" class="form-control" id="detail_code_compd" readonly>
                    </div> -->
                    <div class="form-group">
                        <label>Harga Compd (Kg) </label>
                        <input type="number" class="form-control" id="detail_price" name="price" readonly>
                    </div>
                    <div class="form-group">
                        <label>Berat Bahan/pcs (Gr)</label>
                        <input type="number" class="form-control" id="detail_berat_bahan_pcs" readonly>
                    </div>
                    <div class="form-group">
                        <label>Harga Material/Pcs Incld Waste (5%)</label>
                        <input type="number" class="form-control" id="detail_harga_material_pcs_incld_waste_5" readonly>
                    </div>
                </div>
                <div class="col-sm-6">
                    <div class="form-group">
                        <label>Harga Proses/Pcs</label>
                        <input type="number" class="form-control" id="detail_harga_proses_pcs" readonly>
                    </div>
                    <div class="form-group">
                        <label>Harga Check</label>
                        <input type="number" class="form-control" id="detail_harga_check" readonly>
                    </div>
                    <div class="form-group">
                        <label>Harga Pack</label>
                        <input type="number" class="form-control" id="detail_harga_pack" readonly>
                    </div>
                    <div class="form-group">
                        <label>Harga Reject</label>
                        <input type="number" class="form-control" id="detail_harga_reject" readonly>
                    </div>
                    <div class="form-group">
                        <label>OH Cost</label>
                        <input type="number" class="form-control" id="detail_oh_cost" readonly>
                    </div>
                    <div class="form-group">
                        <label>Total Price Per-pcs </label>
                        <input type="number" class="form-control" id="detail_total_price_per_pcs" readonly>
                    </div>
                    <div class="form-group">
                        <label>Grand Total Price Per-pcs </label>
                        <input type="number" class="form-control" id="detail_grand_total_price_per_pcs" readonly>
                    </div>
                    <div class="form-group">
                        <label>Start Date</label>
                        <input type="date" class="form-control" id="detail_start_date" readonly>
                    </div>
                    <div class="form-group">
                        <label>End Date</label>
                        <input type="date" class="form-control" id="detail_end_date" readonly>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>
<div class="modal fade" id="detailPricelist2Modal" tabindex="-1" role="dialog" aria-labelledby="detailPricelist2ModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="detailPricelist2ModalLabel">Detail Pricelist Material</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body row">
                <div class="col-sm-6">
                    <div class="form-group">
                        <label for="detail_code">Code</label>
                        <input type="text" class="form-control" id="detail_code" name="code" readonly>
                    </div>
                    <div class="form-group">
                        <label for="detail_subcon_id">Subcon</label>
                        <select class="form-control" id="detail_subcon_id" name="subcon_id" readonly>
                            <?php foreach ($subcons as $subcon): ?>
                                <option value="<?= $subcon['id'] ?>"><?= esc($subcon['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group d-none">
                        <label for="detail_product_id">Product</label>
                        <select class="form-control" id="detail_product_id" name="product_id" readonly>
                            <option value="">Select Product</option>
                            <?php foreach ($products as $product): ?>
                                <option value="<?= $product['id'] ?>"><?= esc($product['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="detail_material_id">Material</label>
                        <select class="form-control" id="detail_material_id" name="material_id" readonly>
                            <option value="">Select Material</option>
                            <?php foreach ($materials as $material): ?>
                                <option value="<?= $material['id'] ?>"><?= esc($material['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <!-- <div class="form-group">
                        <label>Code Compd</label>
                        <input type="text" class="form-control" id="detail_code_compd" readonly>
                    </div> -->
                    <div class="form-group">
                        <label>Harga Compd (Kg) </label>
                        <input type="number" class="form-control" id="detail_price" name="price" readonly>
                    </div>
                    <div class="form-group">
                        <label>Berat Bahan/pcs (Gr)</label>
                        <input type="number" class="form-control" id="detail_berat_bahan_pcs" readonly>
                    </div>
                    <div class="form-group">
                        <label>Harga Material/Pcs Incld Waste (5%)</label>
                        <input type="number" class="form-control" id="detail_harga_material_pcs_incld_waste_5" readonly>
                    </div>
                </div>
                <div class="col-sm-6">
                    <div class="form-group">
                        <label>Harga Proses/Pcs</label>
                        <input type="number" class="form-control" id="detail_harga_proses_pcs" readonly>
                    </div>
                    <div class="form-group">
                        <label>Harga Check</label>
                        <input type="number" class="form-control" id="detail_harga_check" readonly>
                    </div>
                    <div class="form-group">
                        <label>Harga Pack</label>
                        <input type="number" class="form-control" id="detail_harga_pack" readonly>
                    </div>
                    <div class="form-group">
                        <label>Harga Reject</label>
                        <input type="number" class="form-control" id="detail_harga_reject" readonly>
                    </div>
                    <div class="form-group">
                        <label>OH Cost</label>
                        <input type="number" class="form-control" id="detail_oh_cost" readonly>
                    </div>
                    <div class="form-group">
                        <label>Total Price Per-pcs </label>
                        <input type="number" class="form-control" id="detail_total_price_per_pcs" readonly>
                    </div>
                    <div class="form-group">
                        <label>Grand Total Price Per-pcs </label>
                        <input type="number" class="form-control" id="detail_grand_total_price_per_pcs" readonly>
                    </div>
                    <div class="form-group">
                        <label>Start Date</label>
                        <input type="date" class="form-control" id="detail_start_date" readonly>
                    </div>
                    <div class="form-group">
                        <label>End Date</label>
                        <input type="date" class="form-control" id="detail_end_date" readonly>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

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
                    <p>Are you sure you want to delete pricelist?</p>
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
    
    // var today = new Date().toISOString().split('T')[0];
    // $('#start_date, #edit_start_date').attr('min', today);
    
    // $('#start_date').on('change', function() {
    //     var startDate = $(this).val();
    //     if (startDate) {
    //         $('#end_date').attr('min', startDate);
    //     }
    // });
    
    // $('#edit_start_date').on('change', function() {
    //     var startDate = $(this).val();
    //     if (startDate) {
    //         $('#edit_end_date').attr('min', startDate);
    //     }
    // });
});

function detailPricelist(price, start_date, end_date, code, subcon_id, code_compd, berat_bahan_pcs, harga_material_pcs_incld_waste_5, harga_proses_pcs, harga_check, harga_pack, harga_reject, oh_cost, total_price_per_pcs, grand_total_price_per_pcs, product_id, material_id) {
    let initial = product_id != "" ? "#detailPricelistModal " :  "#detailPricelist2Modal "

    $(initial+'#detail_price').val(price);
    $(initial+'#detail_start_date').val(start_date);
    $(initial+'#detail_end_date').val(end_date);
    $(initial+'#detail_code').val(code);
    $(initial+'#detail_subcon_id').val(subcon_id);
    $(initial+'#detail_code_compd').val(code_compd);
    $(initial+'#detail_berat_bahan_pcs').val(berat_bahan_pcs);
    $(initial+'#detail_harga_material_pcs_incld_waste_5').val(harga_material_pcs_incld_waste_5);
    $(initial+'#detail_harga_proses_pcs').val(harga_proses_pcs);
    $(initial+'#detail_harga_check').val(harga_check);
    $(initial+'#detail_harga_pack').val(harga_pack);
    $(initial+'#detail_harga_reject').val(harga_reject);
    $(initial+'#detail_oh_cost').val(oh_cost);
    $(initial+'#detail_total_price_per_pcs').val(total_price_per_pcs);
    $(initial+'#detail_grand_total_price_per_pcs').val(grand_total_price_per_pcs);
    $(initial+'#detail_product_id').val(product_id);
    $(initial+'#detail_material_id').val(material_id);
    // $('#detail_price').keyup();
    
    if (product_id != "") {
        $('#detailPricelistModal').modal('show');
    }else{
        $('#detailPricelist2Modal').modal('show');
    }
}

function editPricelist(id, price, start_date, end_date, code, subcon_id, code_compd, berat_bahan_pcs, harga_material_pcs_incld_waste_5, harga_proses_pcs, harga_check, harga_pack, harga_reject, oh_cost, total_price_per_pcs, grand_total_price_per_pcs, product_id, material_id) {

    let initial = product_id != "" ? "#editPricelistModal " :  "#editPricelist2Modal "
    $(initial+'#edit_price').val(price);
    $(initial+'#edit_start_date').val(start_date);
    $(initial+'#edit_end_date').val(end_date);
    $(initial+'#edit_code').val(code);
    $(initial+'#edit_subcon_id').val(subcon_id);
    $(initial+'#edit_berat_bahan_pcs').val(berat_bahan_pcs);
    $(initial+'#edit_harga_material_pcs_incld_waste_5').val(harga_material_pcs_incld_waste_5);
    $(initial+'#edit_harga_proses_pcs').val(harga_proses_pcs);
    $(initial+'#edit_harga_check').val(harga_check);
    $(initial+'#edit_harga_pack').val(harga_pack);
    $(initial+'#edit_harga_reject').val(harga_reject);
    $(initial+'#edit_oh_cost').val(oh_cost);
    $(initial+'#edit_total_price_per_pcs').val(total_price_per_pcs);
    $(initial+'#edit_grand_total_price_per_pcs').val(grand_total_price_per_pcs);
    $(initial+'#edit_product_id').val(product_id);
    $(initial+'#edit_material_id').val(material_id);
    $(initial+'#editPricelistForm').attr('action', '<?= route('pricelists.update', 0) ?>/' + id);
    
    
    if (product_id != "") {
        $('#editPricelistModal').modal('show');
    }else{
        $('#editPricelist2Modal').modal('show');
    }
}

function deletePricelist(id) {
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


$("#price, #berat_bahan_pcs").keyup(function(){
    let price       = parseFloat($("#price").val()) || 0;
    let berat_bahan_pcs       = parseFloat($("#berat_bahan_pcs").val()) || 0;
    let harga_proses_pcs      = parseFloat($("#harga_proses_pcs").val()) || 0;
    let harga_check       = parseFloat($("#harga_check").val()) || 0;
    let harga_pack        = parseFloat($("#harga_pack").val()) || 0;
    let harga_reject      = parseFloat($("#harga_reject").val()) || 0;
    let oh_cost     = parseFloat($("#oh_cost").val()) || 0;

    let vall = (price * berat_bahan_pcs) / 1000 * 1.05
    $("#harga_material_pcs_incld_waste_5").val(vall.toFixed(4))

    vall = vall+harga_proses_pcs+harga_check+harga_pack+harga_reject+oh_cost
    $("#total_price_per_pcs").val(vall.toFixed(4))
})

$("#edit_price, #edit_berat_bahan_pcs").keyup(function(){
    let price       = parseFloat($("#edit_price").val()) || 0;
    let berat_bahan_pcs       = parseFloat($("#edit_berat_bahan_pcs").val()) || 0;
    let harga_proses_pcs      = parseFloat($("#edit_harga_material_pcs_incld_waste_5").val()) || 0;
    let harga_check       = parseFloat($("#edit_harga_proses_pcs").val()) || 0;
    let harga_pack        = parseFloat($("#edit_harga_check").val()) || 0;
    let harga_reject      = parseFloat($("#edit_harga_pack").val()) || 0;
    let oh_cost     = parseFloat($("#edit_harga_reject").val()) || 0;

    let vall = (price * berat_bahan_pcs) / 1000 * 1.05
    $("#edit_harga_material_pcs_incld_waste_5").val(vall.toFixed(4))

    vall = vall+harga_proses_pcs+harga_check+harga_pack+harga_reject+oh_cost
    $("#edit_total_price_per_pcs").val(vall.toFixed(4))
})

$("#detail_price, #detail_berat_bahan_pcs").keyup(function(){
    let price       = parseFloat($("#detail_price").val()) || 0;
    let berat_bahan_pcs       = parseFloat($("#detail_berat_bahan_pcs").val()) || 0;
    let harga_proses_pcs      = parseFloat($("#detail_harga_material_pcs_incld_waste_5").val()) || 0;
    let harga_check       = parseFloat($("#detail_harga_proses_pcs").val()) || 0;
    let harga_pack        = parseFloat($("#detail_harga_check").val()) || 0;
    let harga_reject      = parseFloat($("#detail_harga_pack").val()) || 0;
    let oh_cost     = parseFloat($("#detail_harga_reject").val()) || 0;

    let vall = (price * berat_bahan_pcs) / 1000 * 1.05
    $("#detail_harga_material_pcs_incld_waste_5").val(vall.toFixed(4))

    vall = vall+harga_proses_pcs+harga_check+harga_pack+harga_reject+oh_cost
    $("#detail_total_price_per_pcs").val(vall.toFixed(4))
})


$("#price, #berat_bahan_pcs, #harga_proses_pcs, #harga_check, #harga_pack, #harga_reject, #oh_cost").keyup(function(){
    let price       = parseFloat($("#price").val()) || 0;
    let berat_bahan_pcs       = parseFloat($("#berat_bahan_pcs").val()) || 0;
    let harga_proses_pcs      = parseFloat($("#harga_proses_pcs").val()) || 0;
    let harga_check       = parseFloat($("#harga_check").val()) || 0;
    let harga_pack        = parseFloat($("#harga_pack").val()) || 0;
    let harga_reject      = parseFloat($("#harga_reject").val()) || 0;
    let oh_cost     = parseFloat($("#oh_cost").val()) || 0;

    let vall = ((price * berat_bahan_pcs) / 1000 * 1.05)+harga_proses_pcs+harga_check+harga_pack+harga_reject+oh_cost
    $("#total_price_per_pcs").val(vall.toFixed(4))
})

$("#edit_price, #edit_berat_bahan_pcs, #edit_harga_proses_pcs, #edit_harga_check, #edit_harga_pack, #edit_harga_reject, #edit_oh_cost").keyup(function(){
    let price       = parseFloat($("#edit_price").val()) || 0;
    let berat_bahan_pcs       = parseFloat($("#edit_berat_bahan_pcs").val()) || 0;
    let harga_proses_pcs      = parseFloat($("#edit_harga_proses_pcs").val()) || 0;
    let harga_check       = parseFloat($("#edit_harga_check").val()) || 0;
    let harga_pack        = parseFloat($("#edit_harga_pack").val()) || 0;
    let harga_reject      = parseFloat($("#edit_harga_reject").val()) || 0;
    let oh_cost     = parseFloat($("#edit_oh_cost").val()) || 0;

    let vall = ((price * berat_bahan_pcs) / 1000 * 1.05)+harga_proses_pcs+harga_check+harga_pack+harga_reject+oh_cost
    $("#edit_total_price_per_pcs").val(vall.toFixed(4))
})

$("#detail_price, #detail_berat_bahan_pcs, #detail_harga_proses_pcs, #detail_harga_check, #detail_harga_pack, #detail_harga_reject, #detail_oh_cost").keyup(function(){
    let price       = parseFloat($("#detail_price").val()) || 0;
    let berat_bahan_pcs       = parseFloat($("#detail_berat_bahan_pcs").val()) || 0;
    let harga_proses_pcs      = parseFloat($("#detail_harga_proses_pcs").val()) || 0;
    let harga_check       = parseFloat($("#detail_harga_check").val()) || 0;
    let harga_pack        = parseFloat($("#detail_harga_pack").val()) || 0;
    let harga_reject      = parseFloat($("#detail_harga_reject").val()) || 0;
    let oh_cost     = parseFloat($("#detail_oh_cost").val()) || 0;

    let vall = ((price * berat_bahan_pcs) / 1000 * 1.05)+harga_proses_pcs+harga_check+harga_pack+harga_reject+oh_cost
    $("#detail_total_price_per_pcs").val(vall.toFixed(4))
})


checkAction();
</script>
<?= $this->endSection() ?>