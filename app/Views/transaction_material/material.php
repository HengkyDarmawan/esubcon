<?= $this->extend('layouts/dashboard') ?>

<?= $this->section('content') ?>
<div class="panel-header bg-primary-gradient">
    <div class="page-inner py-5">
        <div class="d-flex align-items-left align-items-md-center flex-column flex-md-row">
            <div>
                <h2 class="text-white pb-2 fw-bold">Schdule Details</h2>
                <h5 class="text-white op-7 mb-2"><?= esc($transaction['code']) ?></h5>
            </div>
            <div class="ml-md-auto py-2 py-md-0">
                <a href="<?= route('dashboard.transaction_material') ?>" class="btn btn-sm btn-white btn-border btn-round mr-2">
                    <i class="fa fa-arrow-left"></i> Back to List
                </a>
                <?php if (user_permission('transaction_material.view')): ?>
                <!-- <a href="<?= route('transaction_material.edit', $transaction['id']) ?>" class="btn btn-sm btn-white btn-border btn-round">
                    <i class="fa fa-edit"></i> Edit
                </a> -->
                <?php endif; ?>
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
                        <h4 class="card-title">Schedule Information</h4>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <table class="table table-borderless">
                                <tr>
                                    <td><strong>Code:</strong></td>
                                    <td><?= esc($transaction['code'] ?? 'Not specified') ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Date:</strong></td>
                                    <td><?= esc($transaction['date'] ?? 'Not specified') ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Vendor:</strong></td>
                                    <td><?= esc($transaction['vendor'] ?? 'Not specified') ?></td>
                                </tr>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

<?php
$globalStock = [];
// echo json_encode($transaction);die;
foreach ($transaction['details'] as $detail) {
    foreach ($detail['boms'] as $idx => $mat) {
        if (!isset($globalStock[$idx])) {
            $globalStock[$idx] = $mat['material_quantity_real'];
        } else {
            $globalStock[$idx] += $mat['material_quantity_real'];
        }
    }
}
?>

<?php $shortage_total = 99 ?>
<?php foreach ($transaction['details'] as $index => $detail): ?>
<?php  
    if (($detail['product'] ? $detail['product']['quantity'] : 0) - $detail['qty'] > 0) {
        $shortage_total = 0;
    }
?>
<?php endforeach ?>

    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <div class="d-flex align-items-center justify-content-between">
                        <h4 class="card-title">Material Orders</h4>
                        <div>

                            <?php if ($shortage_total == 99 && $materialOrders == null && user_permission('transaction_material.approve')): ?>
                                <form action="<?= route('dashboard.transaction_material.createMaterialOrder', $transaction['id']) ?>" method="post" class="d-inline">
                                    <button type="submit" class="btn btn-sm btn-info" onclick="return confirm('Create material order for this purchase order?')">
                                        <i class="fa fa-plus"></i> Generate PO Material
                                    </button>
                                </form>
                            <?php endif ?>

                            <?php if ($shortage_total == 99 && $materialOrders != null && ($transaction['status_sj'] == 0) && user_permission('transaction_material.approve')): ?>
                                <form action="<?= route('transaction_material.material_save', $transaction['id']) ?>" method="post" class="d-inline">
                                    <button type="submit" class="btn btn-sm btn-primary" onclick="return confirm('Create material order for this purchase order?')">
                                        <i class="fa fa-plus"></i> Save PO Material
                                    </button>
                                </form>
                            <?php endif ?>
                            
                            <?php if ($shortage_total == 99 && ($transaction['status_sj'] == 1)): ?>
                                <!-- <a href="<?= route("dashboard.transactions.download_sj", $transaction['id']) ?>" target="_blank" class="btn btn-sm btn-danger text-white"><i class="fa fa-download"></i> Download SJ</a> -->
                                <a href="<?= route("dashboard.transactions.download_po_material", $transaction['id']) ?>" target="_blank" class="btn btn-sm m-1 btn-info"><i class="fa fa-download"></i> PDF PO Material</a>

                                <?php if (user_permission('transaction_material.create')): ?>
                                <form action="<?= route('transaction_material.material_approve', $transaction['id']) ?>" method="post" class="d-inline">
                                    <button type="submit" class="btn btn-sm btn-primary" onclick="return confirm('Create material order for this purchase order?')">
                                        <i class="fa fa-plus"></i> Kirim PO
                                    </button>
                                </form>
                                <?php endif ?>
                            <?php endif ?>
                            
                            <?php if ($shortage_total == 99 && ($transaction['status_sj'] == 2)): ?>
                                <button type="button" class="badge badge-sm btn-success">Material delivery processed</button>
                                <a href="<?= route("dashboard.transactions.download_sj_mo", $transaction['id']) ?>" target="_blank" class="btn btn-sm m-1 btn-info"><i class="fa fa-download"></i> PDF SJ Material Order</a>
                                <?php if(user_permission('transaction_material.approve') && ($transaction['status_sj'] == 10)): ?>
                                    <button type="button" class="btn btn-sm btn-primary" id="btn-confirm-receive" data-toggle="modal" data-target="#finishTransactionModal">
                                        <i class="fa fa-plus"></i> Confirm Material Received
                                    </button>
                                <?php endif ?>
                            <?php endif ?>

                            <?php if ($shortage_total == 0 && ($transaction['status_sj'] != 3) && user_permission('transaction_material.create')): ?>
                                <button type="button" class="btn btn-sm btn-primary" data-toggle="modal" data-target="#endTransactionModal">
                                    <i class="fa fa-plus"></i> End Transaction
                                </button>
                            <?php endif ?>
                            
                            
                            <?php if ($shortage_total == 0 && ($transaction['status_sj'] == 3) && user_permission('transaction_material.create')): ?>
                                <button type="button" class="badge badge-sm badge-warning">Finished</button>
                            <?php endif ?>
                            
                            
                            <?php if ($shortage_total == 99 && ($transaction['status_sj'] == 3)): ?>
                                <a href="<?= route("dashboard.transactions.download_po_gr", $transaction['id']) ?>" target="_blank" class="btn btn-sm m-1 btn-info"><i class="fa fa-download"></i> PDF PO GR</a>
                                <button type="button" class="badge badge-sm badge-warning">Finished</button>
                            <?php endif ?>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped table-hover">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Order Number</th>
                                    <th>Product</th>
                                    <th>Material</th>
                                    <th>Quantity Ordered</th>
                                    <!-- <th>Price</th>
                                    <th>Total Price</th>
                                    <th>Status</th> -->
                                    <?php if (in_array($transaction['status_sj'], [2,3])): ?>
                                        <th>Quantity Received</th>
                                        <th>Note Received</th>
                                    <?php else: ?>
                                        <th>Note Order</th>
                                    <?php endif ?>
                                    <th>Opsi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($materialOrders as $index => $materialOrder): ?>
                                <tr>
                                    <td><?= $index + 1 ?></td>
                                    <td>
                                        <strong><?= esc($materialOrder['order_number']) ?></strong> 
                                        <br> 
                                        <?= date('d/m/Y', strtotime($materialOrder['order_date'])) ?>
                                    </td>
                                    <td><?= esc($materialOrder['product_name']) ?></td>
                                    <td><?= esc($materialOrder['material_name']) ?></td>
                                    <td>
                                        <?php if ($materialOrder['quantity_ordered2'] != 0): ?>
                                            <?= number_format($materialOrder['quantity_ordered'] ?? 0, 2) ?> <?= $materialOrder['unit1'] ?>
                                            <i class="fa fa-arrow-right mx-3"></i>
                                            <?= number_format($materialOrder['quantity_ordered2'] ?? 0, 2) ?> <?= $materialOrder['unit2'] ?>
                                            <?php else: ?>
                                        <?= number_format($materialOrder['quantity_ordered'] ?? 0, 2) ?> <?= $materialOrder['unit1'] ?>
                                        <?php endif ?>
                                    </td>
                                    <!-- <td><?= number_format($materialOrder['unit_price'] ?? 0, 2) ?></td>
                                    <td><?= number_format($materialOrder['total_price'] ?? 0, 2) ?></td> -->
                                    <?php if (in_array($transaction['status_sj'], [2,3])): ?>
                                        <td>
                                            <div class="badge <? ($materialOrder['quantity_received'] == '0.00') ? 'badge-warning' : 'badge-primary'?>">
                                                <?= number_format($materialOrder['quantity_received'] ?? 0, 2) ?> <?= $materialOrder['unit2'] ? $materialOrder['unit2'] : $materialOrder['unit1'] ?>
                                            </div>
                                            <?php if ($materialOrder['quantity_received'] == '0.00'): ?>
                                                <script>
                                                    document.getElementById("btn-confirm-receive").disabled = true
                                                </script>
                                            <?php endif ?>
                                        </td>
                                        <td>
                                            <?= ($materialOrder['notes_received']) ?>
                                        </td>
                                    <?php else: ?>
                                        <td>
                                            <?= ($materialOrder['notes']) ?>
                                        </td>
                                    <?php endif ?>
                                    <td>
                                        <!-- <a href="<?= route('dashboard.material_orders.view', $materialOrder['id']) ?>" 
                                           class="btn btn-sm btn-sm btn-primary" title="View Details">
                                            <i class="fa fa-eye"></i>
                                        </a> -->
                                        <?php if (
                                            ($materialOrders != null && ($transaction['status_sj'] == 0) && user_permission('transaction_material.approve')) 
                                            || 
                                            (($transaction['status_sj'] == 1) && user_permission('transaction_material.create'))
                                        ): ?>
                                            <button type="button" class="btn btn-sm btn-link btn-primary btn-lg" 
                                                    onclick="editMaterial(
                                                        <?= $materialOrder['id'] ?>, 
                                                        <?= $materialOrder['unit_price'] ?>, 
                                                        <?= $materialOrder['total_price'] ?>, 
                                                        <?= esc($materialOrder['quantity_ordered']) ?>, 
                                                        <?= esc($materialOrder['quantity_ordered2']) ?>, 
                                                        '<?= esc($materialOrder['unit1']) ?>', 
                                                        '<?= esc($materialOrder['unit2']) ?>', 
                                                        '<?= $materialOrder['notes'] ?>'
                                                    )" 
                                                    data-original-title="Edit Material">
                                                <i class="fa fa-edit"></i>
                                            </button>
                                        <?php endif ?>
                                        <?php if (($transaction['status_sj'] == 10) && user_permission('transaction_material.approve')): ?>
                                            <button type="button" class="btn btn-sm btn-primary btn-lg" 
                                                    onclick="receiveMaterial(
                                                        <?= $materialOrder['id'] ?>, 
                                                        <?= $materialOrder['unit_price'] ?>, 
                                                        <?= $materialOrder['total_price'] ?>, 
                                                        <?= $materialOrder['quantity_ordered'] ?>, 
                                                        <?= $materialOrder['quantity_ordered2'] ?>, 
                                                        '<?= esc($materialOrder['unit1']) ?>', 
                                                        '<?= esc($materialOrder['unit2']) ?>', 
                                                        <?= $materialOrder['quantity_received'] != 0 ? $materialOrder['quantity_received'] : ($materialOrder['quantity_ordered2'] != 0 ? $materialOrder['quantity_ordered2'] : $materialOrder['quantity_ordered']) ?>,
                                                        '<?= $materialOrder['notes'] ?>',
                                                        '<?= $materialOrder['notes_received'] ?>'
                                                    )" 
                                                    data-original-title="Receive Material">
                                                Update Quantity Received
                                            </button>
                                        <?php endif ?>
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

<div class="modal fade" id="finishTransactionModal" tabindex="-1" role="dialog" aria-labelledby="addMaterialModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="addMaterialModalLabel">Finish Confirm Material</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body text-right">
                <form action="<?= route('transaction_material.material_finished', $transaction['id']) ?>" method="post" class="d-inline">
                    <label for="">Date</label>
                    <input type="datetime-local" name="finished_irc_at" class="form-control" value="<?= date("Y-m-d H:i:s") ?>">
                    <button type="submit" class="btn btn-sm btn-primary mt-2" id="btn-confirm-receive" onclick="return confirm('Confirm material order received?')">
                        <i class="fa fa-plus"></i> Confirm Material Received
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="endTransactionModal" tabindex="-1" role="dialog" aria-labelledby="addMaterialModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="addMaterialModalLabel">End Transaction</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body text-right">
                <form action="<?= route('transaction_material.material_finished', $transaction['id']) ?>" method="post" class="d-inline">
                    <input type="hidden" value="1" name="nullable">
                    <input type="datetime-local" name="finished_irc_at" class="form-control" value="<?= date("Y-m-d H:i:s") ?>">
                    <button type="submit" class="btn btn-sm btn-primary mt-2" id="btn-confirm-receive" onclick="return confirm('End transaction?')">
                        <i class="fa fa-plus"></i> End Transaction
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="editMaterialModal" tabindex="-1" role="dialog" aria-labelledby="editMaterialModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="editMaterialModalLabel">Edit Material</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="editMaterialForm" method="post">
                <div class="modal-body">
                    <div class="form-group">
                        <label for="edit_quantity_ordered">Quantity Order</label>
                        <input type="text" class="form-control" id="edit_quantity_ordered" name="quantity_ordered" required oninput="this.value = this.value.replace(/[^0-9.]/g, '').replace(/(\..*?)\..*/g, '$1');">
                    </div>
                    <!-- <div class="form-group">
                        <label for="edit_unit_price">Unit Price</label>
                        <input type="number" class="form-control" id="edit_unit_price" name="unit_price" readonly>
                    </div>
                    <div class="form-group">
                        <label for="edit_total_price">Total Price</label>
                        <input type="number" class="form-control" id="edit_total_price" name="total_price" required>
                    </div> -->
                    <div class="form-group">
                        <label for="edit_unit1">Unit</label>
                        <input type="text" class="form-control" id="edit_unit1" name="unit1" readonly>
                    </div>
                    <div class="form-group">
                        <label for="edit_unit2">Conversion To Unit</label>
                        <select class="form-control" id="edit_unit2" name="unit2">
                            <option value="">Choose Unit</option>
                            <?php foreach ($units as $value): ?>
                                <option value="<?= $value['name'] ?>"><?= $value['name'] ?></option>
                            <?php endforeach ?>
                        </select>
                    </div>
                    <!-- <div class="form-group">
                        <label for="edit_quantity_ordered2">Result Quantity Ordered</label>
                        <select class="form-control" id="edit_quantity_ordered2" name="quantity_ordered2"></select>
                    </div> -->
                    <div class="form-group">
                        <label for="edit_notes">Note</label>
                        <textarea class="form-control" id="edit_notes" name="notes" ></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-sm btn-secondary" data-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-sm btn-primary">Update Material</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="receiveMaterialModal" tabindex="-1" role="dialog" aria-labelledby="receiveMaterialModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="receiveMaterialModalLabel">Update Receive Material</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="receiveMaterialForm" method="post">
                <div class="modal-body">
                    <div class="form-group">
                        <label for="receive_quantity_ordered" readonly>Quantity Order</label>
                        <div class="input-group">
                            <input type="text" class="form-control" id="receive_quantity_ordered" name="quantity_ordered" required readonly oninput="this.value = this.value.replace(/[^0-9.]/g, '').replace(/(\..*?)\..*/g, '$1');">
                            <div class="input-group-append">
                                <span class="input-group-text" id="receive_unit"></span>
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="notes">Note</label>
                        <textarea class="form-control" id="notes" name="notes" readonly></textarea>
                    </div>
                    <div class="form-group">
                        <label for="receive_quantity_received">Quantity Received</label>
                        <div class="input-group">
                            <input type="text" class="form-control" id="receive_quantity_received" name="quantity_received" oninput="this.value = this.value.replace(/[^0-9.]/g, '').replace(/(\..*?)\..*/g, '$1');">
                            <div class="input-group-append">
                                <span class="input-group-text" id="receive_unit2"></span>
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="notes_received">Note Receive</label>
                        <textarea class="form-control" id="notes_received" name="notes_received"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-sm btn-secondary" data-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-sm btn-primary">Update Receive Material</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('styles') ?>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/selectize.js/0.15.2/css/selectize.default.min.css"
        integrity="sha512-pTaEn+6gF1IeWv3W1+7X7eM60TFu/agjgoHmYhAfLEU8Phuf6JKiiE8YmsNC0aCgQv4192s4Vai8YZ6VNM6vyQ=="
        crossorigin="anonymous" referrerpolicy="no-referrer" />
<style>
    .modal-xl{
        max-width:1140px
    }
    .selectize-control.single .selectize-input,
    .selectize-dropdown.single {
        border: none;
    }

    .selectize-control.single .selectize-input {
        box-shadow: none;
        background-color: white;
        background-image: none;
        background-repeat: repeat-x;
        font-family: "ubuntu-regular", sans-serif;
        font-size: 14px;
    }

    .selectize-dropdown .selectize-dropdown-content .option {
        font-size: 14px;   /* samain dengan input */
        padding: 8px 12px;   /* biar nyaman */
    }
    .selectize-control {
        position: relative;
        padding: 3px;
    }
</style>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="https://cdnjs.cloudflare.com/ajax/libs/selectize.js/0.15.2/js/selectize.min.js"
        integrity="sha512-IOebNkvA/HZjMM7MxL0NYeLYEalloZ8ckak+NDtOViP7oiYzG5vn6WVXyrJDiJPhl4yRdmNAG49iuLmhkUdVsQ=="
        crossorigin="anonymous" referrerpolicy="no-referrer"></script>
<script>
$(document).ready(function() {
    $('#edit_unit2').selectize()

        var table = $('#materialsTable').DataTable({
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

    function editMaterial(id, unit_price, total_price, quantity_ordered, quantity_ordered2, unit1, unit2, notes) {
        $('#edit_unit2').selectize()[0].selectize.clear()

        $('#edit_id').val(id);
        $('#edit_unit_price').val(unit_price);
        $('#edit_total_price').val(total_price);
        $('#edit_quantity_ordered').val(quantity_ordered);
        $('#edit_quantity_ordered2').val(quantity_ordered2);
        $('#edit_unit1').val(unit1);

        $('#edit_unit2').selectize()[0].selectize.destroy();
        $('#edit_unit2').val(unit2);
        $('#edit_unit2').selectize();
        // $('#edit_unit2')[0].selectize.disable();

        $('#edit_notes').val(notes);
        $('#editMaterialForm').attr('action', '<?= route('dashboard.material_orders.update', 0) ?>/' + id);
        $('#editMaterialModal').modal('show');
    }

    function receiveMaterial(id, unit_price, total_price, quantity_ordered, quantity_ordered2, unit1, unit2, quantity_received, notes, notes_received) {

        $('#receive_id').val(id);
        $('#receive_unit_price').val(unit_price);
        $('#receive_total_price').val(total_price);
        $('#receive_quantity_ordered').val(quantity_ordered2 ? quantity_ordered2 : quantity_ordered);
        $('#receive_quantity_ordered2').val(quantity_ordered2);
        $('#receive_quantity_received').val(quantity_received);
        $('#receive_unit').html(unit2 ? unit2 : unit1);
        $('#receive_unit2').html(unit2 ? unit2 : unit1);

        $('#receive_notes_received').val(notes_received);
        $('#receiveMaterialForm').attr('action', '<?= route('dashboard.material_orders.update_receive', 0) ?>/' + id);
        $('#receiveMaterialModal').modal('show');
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