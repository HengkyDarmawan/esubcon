<?php $failCount = session()->get('login_fail_count') ?? 0; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Subcon Login</title>
    <!-- Bootstrap 4 CSS -->
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
	<link rel="icon" href="<?= base_url('assets/dashboard/img/icon.ico') ?>" type="image/x-icon"/>
    <style>
        :root {
            --primary-color: #4361ee;
            --secondary-color: #3f37c9;
            --accent-color: #4cc9f0;
            --light-color: #f8f9fa;
            --dark-color: #212529;
        }
        
        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            height: 100vh;
            overflow: hidden;
        }
        
        .login-container {
            max-width: 400px;
            margin: auto;
            margin-top: 5%;
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.1);
            border-radius: 15px;
            overflow: hidden;
            background: white;
            position: relative;
            z-index: 1;
        }
        
        .login-container::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 10px;
            background: linear-gradient(90deg, var(--primary-color), var(--accent-color));
        }
        
        .login-header {
            padding: 30px;
            text-align: center;
            background: white;
        }
        
        .login-header h3 {
            color: var(--primary-color);
            font-weight: 600;
            margin-bottom: 5px;
        }
        
        .login-header p {
            color: #6c757d;
            font-size: 14px;
        }
        
        .login-body {
            padding: 0 30px 30px;
        }
        
        .form-group {
            margin-bottom: 20px;
            position: relative;
        }
        
        .form-control {
            height: 45px;
            border-radius: 8px;
            padding-left: 40px;
            border: 1px solid #e1e5ee;
            transition: all 0.3s;
        }
        
        .form-control:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.2rem rgba(67, 97, 238, 0.25);
        }
        
        .input-icon {
            position: absolute;
            left: 15px;
            top: 14px;
            color: #adb5bd;
        }
        
        .btn-login {
            background: linear-gradient(90deg, var(--primary-color), var(--secondary-color));
            border: none;
            color: white;
            height: 45px;
            border-radius: 8px;
            font-weight: 500;
            transition: all 0.3s;
        }
        
        .btn-login:hover {
            background: linear-gradient(90deg, var(--secondary-color), var(--primary-color));
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(67, 97, 238, 0.3);
            color: white;
        }
        
        .login-footer {
            text-align: center;
            padding: 15px 0;
            border-top: 1px solid #e1e5ee;
            margin-top: 20px;
        }
        
        .login-footer a {
            color: var(--primary-color);
            text-decoration: none;
            font-size: 14px;
        }
        
        .login-footer a:hover {
            text-decoration: underline;
        }
        
        .social-login {
            display: flex;
            justify-content: center;
            margin-top: 20px;
        }
        
        .social-btn {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 5px;
            color: white;
            text-decoration: none;
            transition: all 0.3s;
        }
        
        .social-btn:hover {
            transform: translateY(-3px);
        }
        
        .facebook {
            background-color: #3b5998;
        }
        
        .google {
            background-color: #db4437;
        }
        
        .twitter {
            background-color: #1da1f2;
        }
        
        .floating-bg {
            position: absolute;
            width: 300px;
            height: 300px;
            border-radius: 50%;
            background: rgba(67, 97, 238, 0.1);
            z-index: 0;
        }
        
        .bg-1 {
            top: -100px;
            right: -100px;
        }
        
        .bg-2 {
            bottom: -100px;
            left: -100px;
        }
        
        @media (max-width: 576px) {
            .login-container {
                margin: 20px;
                margin-top: 15%;
            }
            
            .login-header {
                padding: 20px;
            }
            
            .login-body {
                padding: 0 20px 20px;
            }
        }
    </style>
</head>
<body>
    <div class="floating-bg bg-1"></div>
    <div class="floating-bg bg-2"></div>
    
    <div class="container" style="margin-top: 100px !important;">
        <div class="login-container">
            <div class="login-header">
                <img src="<?= base_url('assets/dashboard/img/icon.svg'); ?>" width="100" alt="Logo" class="mb-3">
                <h3>Welcome Back</h3>
                <p>Sign in to continue to your account</p>
            </div>
            
            <div class="login-body">
                <?php if (session('error')): ?>
                    <div class="alert alert-danger" role="alert">
                        <?= session('error') ?>
                    </div>
                <?php endif; ?>

                <?php if (session('success')): ?>
                    <div class="alert alert-success" role="alert">
                        <?= session('success') ?>
                    </div>
                <?php endif; ?>

                <?php if (session('errors')): ?>
                    <div class="alert alert-danger" role="alert">
                        <ul>
                            <?php foreach (session('errors') as $error): ?>
                                <li><?= esc($error) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>
                
                <form id="loginForm" action="<?= route('auth.login'); ?>" method="post">
                    <?= csrf_field(); ?>
                    
                    <div class="form-group">
                        <i class="fas fa-envelope input-icon"></i>
                        <input type="text" class="form-control" id="username" placeholder="Username" name="username" value="<?= old('username'); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <i class="fas fa-lock input-icon"></i>
                        <input type="password" class="form-control" id="password" placeholder="Password" name="password" required>
                    </div>
                    
                    <div class="form-group form-check">
                        <!-- <input type="checkbox" class="form-check-input" id="remember">
                        <label class="form-check-label" for="remember">Remember me</label> -->
                        <a href="<?= route('auth.forgot-password'); ?>" class="float-right mb-2">Forgot password?</a>
                    </div>

                    <?php if ($failCount >= 3): ?>
                        <div class="h-captcha" data-sitekey="<?= env('HCAPTCHA_SITEKEY') ?>"></div>
                    <?php endif; ?>
                    
                    <button type="submit" class="btn btn-login btn-block">Sign In</button>
                    
                    <!-- <div class="social-login">
                        <a href="#" class="social-btn facebook"><i class="fab fa-facebook-f"></i></a>
                        <a href="#" class="social-btn google"><i class="fab fa-google"></i></a>
                        <a href="#" class="social-btn twitter"><i class="fab fa-twitter"></i></a>
                    </div> -->
                </form>
            </div>
            
            <!-- <div class="login-footer">
                Don't have an account? <a href="#">Sign up</a>
            </div> -->
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/popper.js@1.16.1/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
    <?php if ($failCount >= 3): ?>
        <script src="https://js.hcaptcha.com/1/api.js" async defer></script>
    <?php endif; ?>
    
    <script>
        $(document).ready(function() {        
            $('.form-control').on('focus', function() {
                $(this).parent().find('.input-icon').css('color', '#4361ee');
            });
            
            $('.form-control').on('blur', function() {
                $(this).parent().find('.input-icon').css('color', '#adb5bd');
            });
            
            $('.btn-login, .social-btn').on('click', function(e) {
                const btn = $(this);
                const x = e.pageX - btn.offset().left;
                const y = e.pageY - btn.offset().top;
                
                $('<span class="ripple"></span>').css({
                    left: x,
                    top: y
                }).appendTo(btn);
                
                setTimeout(function() {
                    $('.ripple').remove();
                }, 800);
            });
        });
    </script>
</body>
</html>