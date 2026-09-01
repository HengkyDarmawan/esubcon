<?= $this->extend('layouts/dashboard') ?>

<?= $this->section('content') ?>
<div class="panel-header bg-primary-gradient">
    <div class="page-inner py-5">
        <div class="d-flex align-items-left align-items-md-center flex-column flex-md-row">
            <div>
                <h2 class="text-white pb-2 fw-bold">My Profile</h2>
                <h5 class="text-white op-7 mb-2">Update your profile information</h5>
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
        <div class="col-md-8 mx-auto">
            <div class="card">
                <div class="card-header">
                    <div class="d-flex align-items-center">
                        <h4 class="card-title">Profile Information</h4>
                    </div>
                </div>
                <div class="card-body">
                    <form action="<?= route('dashboard.profile') ?>" method="post">
                        <?= csrf_field() ?>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="username">Username <span class="text-danger">*</span></label>
                                    <input type="text" 
                                           class="form-control" 
                                           id="username" 
                                           name="username" 
                                           value="<?= esc($user['username']) ?>" 
                                           required>
                                    <small class="form-text text-muted">Username must be unique and 3-50 characters long</small>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="email">Email</label>
                                    <input type="email" 
                                           class="form-control" 
                                           id="email" 
                                           value="<?= esc($user['email']) ?>" 
                                           readonly>
                                    <small class="form-text text-muted">Email cannot be changed</small>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="telp">Phone Number</label>
                                    <input type="text" 
                                           class="form-control" 
                                           id="telp" 
                                           name="telp" 
                                           value="<?= esc($user['telp'] ?? '') ?>" 
                                           placeholder="Enter phone number">
                                    <small class="form-text text-muted">10-15 digits, numbers only</small>
                                </div>
                            </div>
                        </div>

                        <hr>

                        <h5 class="mb-3">Change Password</h5>
                        <p class="text-muted">Leave password fields empty if you don't want to change your password</p>

                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="current_password">Current Password</label>
                                    <input type="password" 
                                           class="form-control" 
                                           id="current_password" 
                                           name="current_password" 
                                           placeholder="Enter current password">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="new_password">New Password</label>
                                    <input type="password" 
                                           class="form-control" 
                                           id="new_password" 
                                           name="new_password" 
                                           placeholder="Enter new password">
                                    <small class="form-text text-muted">Min 8 chars with letters and numbers</small>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="confirm_password">Confirm New Password</label>
                                    <input type="password" 
                                           class="form-control" 
                                           id="confirm_password" 
                                           name="confirm_password" 
                                           placeholder="Confirm new password">
                                </div>
                            </div>
                        </div>

                        <div class="form-group mt-4 d-flex justify-content-between">
                            <a href="<?= base_url('dashboard') ?>" class="btn btn-secondary ml-2">
                                <i class="fa fa-arrow-left"></i> Back to Dashboard
                            </a>
                            <button type="submit" class="btn btn-primary">
                                <i class="fa fa-save"></i> Update Profile
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
$(document).ready(function() {
    $('#new_password').on('input', function() {
        const password = $(this).val();
        const isValid = /^(?=.*[A-Za-z])(?=.*\d)[A-Za-z\d@$!%*?&]{8,}$/.test(password);
        
        if (password.length > 0) {
            if (isValid) {
                $(this).removeClass('is-invalid').addClass('is-valid');
            } else {
                $(this).removeClass('is-valid').addClass('is-invalid');
            }
        } else {
            $(this).removeClass('is-valid is-invalid');
        }
    });

    $('#confirm_password').on('input', function() {
        const password = $('#new_password').val();
        const confirmPassword = $(this).val();
        
        if (confirmPassword.length > 0) {
            if (password === confirmPassword) {
                $(this).removeClass('is-invalid').addClass('is-valid');
            } else {
                $(this).removeClass('is-valid').addClass('is-invalid');
            }
        } else {
            $(this).removeClass('is-valid is-invalid');
        }
    });

    $('#new_password, #confirm_password').on('input', function() {
        const hasNewPassword = $('#new_password').val().length > 0;
        const hasConfirmPassword = $('#confirm_password').val().length > 0;
        
        if (hasNewPassword || hasConfirmPassword) {
            $('#current_password').attr('required', true);
            $('label[for="current_password"]').html('Current Password <span class="text-danger">*</span>');
        } else {
            $('#current_password').removeAttr('required');
            $('label[for="current_password"]').text('Current Password');
        }
    });

    $('#username').on('blur', function() {
        const username = $(this).val().trim();
        if (username.length < 3) {
            $(this).addClass('is-invalid');
        } else {
            $(this).removeClass('is-invalid');
        }
    });

    $('#telp').on('input', function() {
        let value = $(this).val().replace(/\D/g, '');
        $(this).val(value);
        
        if (value.length > 0 && (value.length < 10 || value.length > 15)) {
            $(this).addClass('is-invalid');
        } else {
            $(this).removeClass('is-invalid');
        }
    });

    $('form').on('submit', function(e) {
        let isValid = true;
        
        const currentPass = $('#current_password').val();
        const newPass = $('#new_password').val();
        const confirmPass = $('#confirm_password').val();
        
        if (newPass || confirmPass) {
            if (!currentPass) {
                $('#current_password').addClass('is-invalid');
                isValid = false;
            }
            
            if (newPass !== confirmPass) {
                $('#confirm_password').addClass('is-invalid');
                isValid = false;
            }
            
            if (!/^(?=.*[A-Za-z])(?=.*\d)[A-Za-z\d@$!%*?&]{8,}$/.test(newPass)) {
                $('#new_password').addClass('is-invalid');
                isValid = false;
            }
        }
        
        if (!isValid) {
            e.preventDefault();
            alert('Please fix the validation errors before submitting.');
        }
    });
});
</script>
<?= $this->endSection() ?>