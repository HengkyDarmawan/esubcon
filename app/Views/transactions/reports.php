<?= $this->extend('layouts/dashboard') ?>

<?= $this->section('content') ?>
<div class="panel-header bg-primary-gradient">
    <div class="page-inner py-5">
        <div class="d-flex align-items-left align-items-md-center flex-column flex-md-row">
            <div>
                <h2 class="text-white pb-2 fw-bold">Transaction Reports</h2>
                <h5 class="text-white op-7 mb-2">View completed transaction reports and delivery invoices</h5>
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

    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <div class="d-flex align-items-center">
                        <h4 class="card-title">Completed Transactions</h4>
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table id="reportsTable" class="display table table-striped table-hover">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>PO Code</th>
                                    <th>Date</th>
                                    <th>Vendor</th>
                                    <th>Status</th>
                                    <th style="width: 15%">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($transactions as $no => $transaction): ?>
                                <tr>
                                    <td><?= $no+1 ?></td>
                                    <td><strong><?= esc($transaction['code']) ?></strong></td>
                                    <td><?= esc($transaction['date']) ?></td>
                                    <td><?= esc($transaction['vendor']) ?></td>
                                    <td>
                                        <span class="badge badge-success">Finished</span>
                                    </td>
                                    <td>
                                        <div class="form-button-action">
                                            <button type="button" 
                                                    class="btn btn-info btn-sm m-1" 
                                                    onclick="viewDeliveries(<?= $transaction['id'] ?>, '<?= esc($transaction['code']) ?>')">
                                                <i class="fa fa-list"></i> View Deliveries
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

<!-- Modal for Deliveries List -->
<div class="modal fade" id="deliveriesModal" tabindex="-1" role="dialog" aria-labelledby="deliveriesModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="deliveriesModalLabel">Delivery Products - <span id="transactionCode"></span></h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div id="deliveriesContent">
                    <div class="text-center py-4">
                        <div class="spinner-border text-primary" role="status">
                            <span class="sr-only">Loading...</span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal for Invoice - CHANGED TO modal-lg -->
<div class="modal fade" id="invoiceModal" tabindex="-1" role="dialog" aria-labelledby="invoiceModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="invoiceModalLabel">Delivery Invoice</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body" id="invoiceContent">
                <!-- Invoice content will be loaded here -->
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                <button type="button" class="btn btn-primary action_print">
                    <i class="fa fa-print"></i> Print Invoice
                </button>
            </div>
        </div>
    </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
$(document).ready(function() {
    var table = $('#reportsTable').DataTable({
        order: [[2, 'desc']],
        columnDefs: [
            {
                targets: 0,
                orderable: false
            }
        ],
        pageLength: 25,
        lengthMenu: [[10, 25, 50, 100], [10, 25, 50, 100]]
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

function viewDeliveries(transactionId, transactionCode) {
    $('#transactionCode').text(transactionCode);
    $('#deliveriesModal').modal('show');
    
    $.ajax({
        url: '<?= base_url('dashboard/transactions/get-deliveries') ?>/' + transactionId,
        method: 'GET',
        dataType: 'json',
        success: function(response) {
            if (response.success) {
                renderDeliveries(response.data, transactionCode);
            } else {
                $('#deliveriesContent').html(
                    '<div class="alert alert-warning">' +
                    '<i class="fa fa-exclamation-triangle"></i> ' + response.message +
                    '</div>'
                );
            }
        },
        error: function() {
            $('#deliveriesContent').html(
                '<div class="alert alert-danger">' +
                '<i class="fa fa-times-circle"></i> Failed to load deliveries. Please try again.' +
                '</div>'
            );
        }
    });
}

function renderDeliveries(deliveries, transactionCode) {
    if (deliveries.length === 0) {
        $('#deliveriesContent').html(
            '<div class="alert alert-info">' +
            '<i class="fa fa-info-circle"></i> No delivery records found for this transaction.' +
            '</div>'
        );
        return;
    }
    
    let html = '<div class="table-responsive">' +
               '<table class="table table-bordered table-hover">' +
               '<thead class="bg-light">' +
               '<tr>' +
               '<th width="5%">#</th>' +
               '<th width="20%">Delivery Code</th>' +
               '<th width="15%">Date</th>' +
               '<th width="15%">Status</th>' +
               '<th width="15%">Total Items</th>' +
               '<th width="30%">Action</th>' +
               '</tr>' +
               '</thead>' +
               '<tbody>';
    
    deliveries.forEach(function(delivery, index) {
        let statusBadge = delivery.status === 'confirm' 
            ? '<span class="badge badge-success">Confirmed</span>' 
            : '<span class="badge badge-warning">Pending</span>';
        
        html += '<tr>' +
                '<td class="text-center">' + (index + 1) + '</td>' +
                '<td><strong>' + delivery.code + '</strong></td>' +
                '<td>' + formatDate(delivery.date) + '</td>' +
                '<td>' + statusBadge + '</td>' +
                '<td class="text-center">' + (delivery.total_items || 0) + ' items</td>' +
                '<td>';
        
        if (delivery.status === 'confirm') {
            html += '<button class="btn btn-sm btn-primary m-1" onclick="printDeliveryInvoice(' + delivery.id + ', \'' + transactionCode + '\',1)">' +
                    '<i class="fa fa-print"></i> Print Invoice Product' +
                    '</button>';
            html += '<button class="btn btn-sm btn-info m-1" onclick="printDeliveryInvoice(' + delivery.id + ', \'' + transactionCode + '\',0)">' +
                    '<i class="fa fa-print"></i> Print Invoice Service' +
                    '</button>';
        }
        
        html += '</td>' +
                '</tr>';
    });
    
    html += '</tbody></table></div>';
    
    $('#deliveriesContent').html(html);
}

function formatDate(dateString) {
    const date = new Date(dateString);
    const options = { year: 'numeric', month: 'long', day: 'numeric' };
    return date.toLocaleDateString('id-ID', options);
}

function printDeliveryInvoice(deliveryId, transactionCode, product) {
    $.ajax({
        url: '<?= base_url('dashboard/transactions/get-delivery-invoice') ?>/' + deliveryId,
        method: 'GET',
        dataType: 'json',
        success: function(response) {
            if (response.success) {
                if (product == 1) {
                    renderInvoice(response.data, transactionCode);
                }else{
                    renderInvoiceService(response.data, transactionCode);
                }
                $('#invoiceModal').modal('show');
            } else {
                alert('Failed to load invoice: ' + response.message);
            }
        },
        error: function() {
            alert('Failed to load invoice. Please try again.');
        }
    });
}

function renderInvoice(data, transactionCode) {
    let html = `
        <div class="invoice-container" id="printableInvoice" style="font-size: 0.9rem;">
            <!-- Header -->
            <div class="text-center mb-3 pb-2 border-bottom">
                <h4 class="mb-1 font-weight-bold">DELIVERY INVOICE</h4>
                <p class="text-muted mb-0">${data.code}</p>
            </div>
            
            <!-- Company Information Section -->
            <div class="mb-3 pb-2 border-bottom">
                <h6 class="font-weight-bold mb-2">Company Information</h6>
                <div class="row">
                    <div class="col-12">
                        <table class="table table-sm table-borderless mb-0" style="font-size: 0.85rem;">
                            <tr>
                                <td width="100" class="p-0 pb-1"><strong>Company</strong></td>
                                <td class="p-0 pb-1">: PT. Your Company Name</td>
                            </tr>
                            <tr>
                                <td class="p-0 pb-1"><strong>Address</strong></td>
                                <td class="p-0 pb-1">: Your Company Address</td>
                            </tr>
                            <tr>
                                <td class="p-0"><strong>Phone</strong></td>
                                <td class="p-0">: +62 xxx xxxx xxxx</td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>
            
            <!-- Delivery Information Section -->
            <div class="mb-3 pb-2 border-bottom">
                <h6 class="font-weight-bold mb-2">Delivery Information</h6>
                <div class="row">
                    <div class="col-6">
                        <table class="table table-sm table-borderless mb-0" style="font-size: 0.85rem;">
                            <tr>
                                <td width="130" class="p-0 pb-1"><strong>Invoice No</strong></td>
                                <td class="p-0 pb-1">: ${data.code}</td>
                            </tr>
                            <tr>
                                <td class="p-0 pb-1"><strong>PO Number</strong></td>
                                <td class="p-0 pb-1">: ${transactionCode}</td>
                            </tr>
                        </table>
                    </div>
                    <div class="col-6">
                        <table class="table table-sm table-borderless mb-0" style="font-size: 0.85rem;">
                            <tr>
                                <td width="70" class="p-0 pb-1"><strong>Date</strong></td>
                                <td class="p-0 pb-1">: ${formatDate(data.date)}</td>
                            </tr>
                            <tr>
                                <td class="p-0"><strong>Status</strong></td>
                                <td class="p-0">: <span class="badge badge-success badge-sm">CONFIRMED</span></td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>
            
            <!-- Items Table -->
            <h6 class="font-weight-bold mb-2">Delivery Items</h6>
            <div class="table-responsive">
                <table class="table table-bordered table-sm mb-3" style="font-size: 0.85rem;">
                    <thead class="bg-light">
                        <tr>
                            <th width="5%" class="text-center">#</th>
                            <th width="15%">Code</th>
                            <th width="28%">Product Name</th>
                            <th width="12%" class="text-right">Delivered</th>
                            <th width="12%" class="text-right">Received</th>
                            <th width="10%" class="text-center">Unit</th>
                            <th width="10%" class="text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody>`;
    
    let totalDelivered = 0;
    let totalReceived = 0;
    
    data.details.forEach((item, index) => {
        totalDelivered += parseFloat(item.qty);
        totalReceived += parseFloat(item.qty_received || 0);
        
        html += `
            <tr>
                <td class="text-center">${index + 1}</td>
                <td><small>${item.product_code}</small></td>
                <td><small>${item.product_name}</small></td>
                <td class="text-right">${parseFloat(item.qty).toLocaleString('id-ID', {minimumFractionDigits: 2, maximumFractionDigits: 2})}</td>
                <td class="text-right">${parseFloat(item.qty_received || 0).toLocaleString('id-ID', {minimumFractionDigits: 2, maximumFractionDigits: 2})}</td>
                <td class="text-center"><small>${item.unit_name}</small></td>
                <td class="text-center">
                    ${parseFloat(item.qty) === parseFloat(item.qty_received || 0) 
                        ? '<span class="badge badge-success badge-sm">OK</span>' 
                        : '<span class="badge badge-warning badge-sm">Partial</span>'}
                </td>
            </tr>`;
    });
    
    html += `
                        <tr class="bg-light font-weight-bold">
                            <td colspan="3" class="text-right"><strong>TOTAL</strong></td>
                            <td class="text-right"><strong>${totalDelivered.toLocaleString('id-ID', {minimumFractionDigits: 2, maximumFractionDigits: 2})}</strong></td>
                            <td class="text-right"><strong>${totalReceived.toLocaleString('id-ID', {minimumFractionDigits: 2, maximumFractionDigits: 2})}</strong></td>
                            <td colspan="2"></td>
                        </tr>
                    </tbody>
                </table>
            </div>
            
            <!-- Bottom Section -->
            <div class="row">
                <div class="col-7">
                    <div class="border p-2">
                        <h6 class="font-weight-bold mb-1" style="font-size: 0.9rem;">Notes</h6>
                        <p class="mb-0" style="font-size: 0.8rem;">${data.notes || 'No additional notes'}</p>
                    </div>
                </div>
                <div class="col-5">
                    <div class="border p-2">
                        <h6 class="font-weight-bold mb-1" style="font-size: 0.9rem;">Summary</h6>
                        <table class="table table-sm table-borderless mb-0" style="font-size: 0.8rem;">
                            <tr>
                                <td class="p-0 pb-1">Total Items:</td>
                                <td class="text-right p-0 pb-1"><strong>${data.details.length}</strong></td>
                            </tr>
                            <tr>
                                <td class="p-0 pb-1">Delivered:</td>
                                <td class="text-right p-0 pb-1"><strong>${totalDelivered.toLocaleString('id-ID', {minimumFractionDigits: 2, maximumFractionDigits: 2})}</strong></td>
                            </tr>
                            <tr>
                                <td class="p-0">Received:</td>
                                <td class="text-right p-0"><strong>${totalReceived.toLocaleString('id-ID', {minimumFractionDigits: 2, maximumFractionDigits: 2})}</strong></td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>
            
            <!-- Signature Section -->
            <div class="row mt-3 pt-3 border-top">
                <div class="col-4 text-center">
                    <p class="mb-4" style="font-size: 0.8rem;">Prepared By</p>
                    <div class="pt-3 border-top d-inline-block" style="min-width: 120px;">
                        <p class="mb-0" style="font-size: 0.75rem;">(_____________)</p>
                    </div>
                </div>
                <div class="col-4 text-center">
                    <p class="mb-4" style="font-size: 0.8rem;">Checked By</p>
                    <div class="pt-3 border-top d-inline-block" style="min-width: 120px;">
                        <p class="mb-0" style="font-size: 0.75rem;">(_____________)</p>
                    </div>
                </div>
                <div class="col-4 text-center">
                    <p class="mb-4" style="font-size: 0.8rem;">Approved By</p>
                    <div class="pt-3 border-top d-inline-block" style="min-width: 120px;">
                        <p class="mb-0" style="font-size: 0.75rem;">(_____________)</p>
                    </div>
                </div>
            </div>
            
            <!-- Footer -->
            <div class="mt-2 text-center">
                <p class="mb-0"><small class="text-muted" style="font-size: 0.7rem;">Generated on: ${new Date().toLocaleString('id-ID')}</small></p>
            </div>
        </div>`;

    $(".action_print").attr("onclick","printInvoice()");
    $('#invoiceContent').html(html);
}

function renderInvoiceService(data, transactionCode) {
    let html = `
        <div class="invoice-container" id="printableInvoice" style="font-size: 0.9rem;">
            <!-- Header -->
            <div class="text-center mb-3 pb-2 border-bottom">
                <h4 class="mb-1 font-weight-bold">DELIVERY INVOICE</h4>
                <p class="text-muted mb-0">${data.code}</p>
            </div>
            
            <!-- Company Information Section -->
            <div class="mb-3 pb-2 border-bottom">
                <h6 class="font-weight-bold mb-2">Company Information</h6>
                <div class="row">
                    <div class="col-12">
                        <table class="table table-sm table-borderless mb-0" style="font-size: 0.85rem;">
                            <tr>
                                <td width="100" class="p-0 pb-1"><strong>Company</strong></td>
                                <td class="p-0 pb-1">: PT. Your Company Name</td>
                            </tr>
                            <tr>
                                <td class="p-0 pb-1"><strong>Address</strong></td>
                                <td class="p-0 pb-1">: Your Company Address</td>
                            </tr>
                            <tr>
                                <td class="p-0"><strong>Phone</strong></td>
                                <td class="p-0">: +62 xxx xxxx xxxx</td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>
            
            <!-- Delivery Information Section -->
            <div class="mb-3 pb-2 border-bottom">
                <h6 class="font-weight-bold mb-2">Delivery Information</h6>
                <div class="row">
                    <div class="col-6">
                        <table class="table table-sm table-borderless mb-0" style="font-size: 0.85rem;">
                            <tr>
                                <td width="130" class="p-0 pb-1"><strong>Invoice No</strong></td>
                                <td class="p-0 pb-1">: ${data.code}</td>
                            </tr>
                            <tr>
                                <td class="p-0 pb-1"><strong>PO Number</strong></td>
                                <td class="p-0 pb-1">: ${transactionCode}</td>
                            </tr>
                        </table>
                    </div>
                    <div class="col-6">
                        <table class="table table-sm table-borderless mb-0" style="font-size: 0.85rem;">
                            <tr>
                                <td width="70" class="p-0 pb-1"><strong>Date</strong></td>
                                <td class="p-0 pb-1">: ${formatDate(data.date)}</td>
                            </tr>
                            <tr>
                                <td class="p-0"><strong>Status</strong></td>
                                <td class="p-0">: <span class="badge badge-success badge-sm">CONFIRMED</span></td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>
            
            <!-- Items Table -->
            <h6 class="font-weight-bold mb-2">Delivery Items</h6>
            <div class="table-responsive">
                <table class="table table-bordered table-sm mb-3" style="font-size: 0.85rem;">
                    <thead class="bg-light">
                        <tr>
                            <th width="5%" class="text-center">#</th>
                            <th width="15%">Code</th>
                            <th width="28%">Product Name</th>
                            <th width="12%" class="text-right">Delivered</th>
                            <th width="12%" class="text-right">Received</th>
                            <th width="10%" class="text-center">Unit</th>
                            <th width="10%" class="text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody>`;
    
    let totalDelivered = 0;
    let totalReceived = 0;
    
    data.details.forEach((item, index) => {
        totalDelivered += parseFloat(item.qty);
        totalReceived += parseFloat(item.qty_received || 0);
        
        html += `
            <tr>
                <td class="text-center">${index + 1}</td>
                <td><small>${item.product_code}</small></td>
                <td><small>${item.product_name}</small></td>
                <td class="text-right">${parseFloat(item.qty).toLocaleString('id-ID', {minimumFractionDigits: 2, maximumFractionDigits: 2})}</td>
                <td class="text-right">${parseFloat(item.qty_received || 0).toLocaleString('id-ID', {minimumFractionDigits: 2, maximumFractionDigits: 2})}</td>
                <td class="text-center"><small>${item.unit_name}</small></td>
                <td class="text-center">
                    ${parseFloat(item.qty) === parseFloat(item.qty_received || 0) 
                        ? '<span class="badge badge-success badge-sm">OK</span>' 
                        : '<span class="badge badge-warning badge-sm">Partial</span>'}
                </td>
            </tr>`;
    });
    
    html += `
                        <tr class="bg-light font-weight-bold">
                            <td colspan="3" class="text-right"><strong>TOTAL</strong></td>
                            <td class="text-right"><strong>${totalDelivered.toLocaleString('id-ID', {minimumFractionDigits: 2, maximumFractionDigits: 2})}</strong></td>
                            <td class="text-right"><strong>${totalReceived.toLocaleString('id-ID', {minimumFractionDigits: 2, maximumFractionDigits: 2})}</strong></td>
                            <td colspan="2"></td>
                        </tr>
                    </tbody>
                </table>
            </div>
            
            <!-- Bottom Section -->
            <div class="row">
                <div class="col-7">
                    <div class="border p-2">
                        <h6 class="font-weight-bold mb-1" style="font-size: 0.9rem;">Notes</h6>
                        <p class="mb-0" style="font-size: 0.8rem;">${data.notes || 'No additional notes'}</p>
                    </div>
                </div>
                <div class="col-5">
                    <div class="border p-2">
                        <h6 class="font-weight-bold mb-1" style="font-size: 0.9rem;">Summary</h6>
                        <table class="table table-sm table-borderless mb-0" style="font-size: 0.8rem;">
                            <tr>
                                <td class="p-0 pb-1">Total Items:</td>
                                <td class="text-right p-0 pb-1"><strong>${data.details.length}</strong></td>
                            </tr>
                            <tr>
                                <td class="p-0 pb-1">Delivered:</td>
                                <td class="text-right p-0 pb-1"><strong>${totalDelivered.toLocaleString('id-ID', {minimumFractionDigits: 2, maximumFractionDigits: 2})}</strong></td>
                            </tr>
                            <tr>
                                <td class="p-0">Received:</td>
                                <td class="text-right p-0"><strong>${totalReceived.toLocaleString('id-ID', {minimumFractionDigits: 2, maximumFractionDigits: 2})}</strong></td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>
            
            <!-- Signature Section -->
            <div class="row mt-3 pt-3 border-top">
                <div class="col-4 text-center">
                    <p class="mb-4" style="font-size: 0.8rem;">Prepared By</p>
                    <div class="pt-3 border-top d-inline-block" style="min-width: 120px;">
                        <p class="mb-0" style="font-size: 0.75rem;">(_____________)</p>
                    </div>
                </div>
                <div class="col-4 text-center">
                    <p class="mb-4" style="font-size: 0.8rem;">Checked By</p>
                    <div class="pt-3 border-top d-inline-block" style="min-width: 120px;">
                        <p class="mb-0" style="font-size: 0.75rem;">(_____________)</p>
                    </div>
                </div>
                <div class="col-4 text-center">
                    <p class="mb-4" style="font-size: 0.8rem;">Approved By</p>
                    <div class="pt-3 border-top d-inline-block" style="min-width: 120px;">
                        <p class="mb-0" style="font-size: 0.75rem;">(_____________)</p>
                    </div>
                </div>
            </div>
            
            <!-- Footer -->
            <div class="mt-2 text-center">
                <p class="mb-0"><small class="text-muted" style="font-size: 0.7rem;">Generated on: ${new Date().toLocaleString('id-ID')}</small></p>
            </div>
        </div>`;
    
    $(".action_print").attr("onclick","printInvoiceService()");
    $('#invoiceContent').html(html);
}

function printInvoice() {
    const printContent = document.getElementById('printableInvoice').innerHTML;
    const originalContent = document.body.innerHTML;
    
    document.body.innerHTML = `
        <html>
        <head>
            <title>Print Invoice</title>
            <style>
                @media print {
                    body { 
                        font-family: Arial, sans-serif; 
                        margin: 20px;
                    }
                    table { 
                        width: 100%; 
                        border-collapse: collapse; 
                    }
                    th, td { 
                        padding: 8px; 
                        text-align: left; 
                    }
                    .table-bordered th, .table-bordered td { 
                        border: 1px solid #000; 
                    }
                    .bg-light { 
                        background-color: #f8f9fa !important; 
                    }
                    .badge { 
                        padding: 4px 8px; 
                        border-radius: 3px; 
                        font-size: 12px; 
                    }
                    .badge-success { 
                        background-color: #28a745; 
                        color: white; 
                    }
                    .badge-warning { 
                        background-color: #ffc107; 
                        color: black; 
                    }
                    .border { 
                        border: 1px solid #dee2e6; 
                    }
                    .border-top { 
                        border-top: 1px solid #000; 
                    }
                    .border-bottom { 
                        border-bottom: 1px solid #dee2e6; 
                    }
                }
            </style>
        </head>
        <body>${printContent}</body>
        </html>
    `;
    
    window.print();
    document.body.innerHTML = originalContent;
    window.location.reload();
}

function printInvoiceService    () {
    const printContent = document.getElementById('printableInvoice').innerHTML;
    const originalContent = document.body.innerHTML;
    
    document.body.innerHTML = `
        <html>
        <head>
            <title>Print Invoice</title>
            <style>
                @media print {
                    body { 
                        font-family: Arial, sans-serif; 
                        margin: 20px;
                    }
                    table { 
                        width: 100%; 
                        border-collapse: collapse; 
                    }
                    th, td { 
                        padding: 8px; 
                        text-align: left; 
                    }
                    .table-bordered th, .table-bordered td { 
                        border: 1px solid #000; 
                    }
                    .bg-light { 
                        background-color: #f8f9fa !important; 
                    }
                    .badge { 
                        padding: 4px 8px; 
                        border-radius: 3px; 
                        font-size: 12px; 
                    }
                    .badge-success { 
                        background-color: #28a745; 
                        color: white; 
                    }
                    .badge-warning { 
                        background-color: #ffc107; 
                        color: black; 
                    }
                    .border { 
                        border: 1px solid #dee2e6; 
                    }
                    .border-top { 
                        border-top: 1px solid #000; 
                    }
                    .border-bottom { 
                        border-bottom: 1px solid #dee2e6; 
                    }
                }
            </style>
        </head>
        <body>${printContent}</body>
        </html>
    `;
    
    window.print();
    document.body.innerHTML = originalContent;
    window.location.reload();
}

</script>
<?= $this->endSection() ?>