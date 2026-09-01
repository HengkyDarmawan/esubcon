<?php

namespace App\Controllers;

use App\Models\RoleModel;
use App\Models\UserModel;
use App\Models\LoginAttemptModel;
use App\Models\SubconUserModel;
use App\Models\SubconModel;
use App\Services\CompanyScopeService;

class Auth extends BaseController
{
    protected $userModel;
    protected $roleModel;
    protected $attemptModel;
    protected $subconUserModel;
    protected $subconModel;

    protected $maxAttempts;
    protected $lockoutTime;

    public function __construct()
    {
        $this->userModel = new UserModel();
        $this->roleModel = new RoleModel();
        $this->attemptModel = new LoginAttemptModel();
        $this->subconUserModel     = new SubconUserModel();
        $this->subconModel     = new SubconModel();

        $this->maxAttempts = 5;
        $this->lockoutTime = 300;
    }

    public function checkAuth()
    {
        if (!session()->get('isLoggedIn')) {
            return redirect()->to('/login');
        }

        return redirect()->to('/dashboard');
    }

    public function login()
    {
        return view('authentications/login');
    }

    public function attemptLogin()
    {
        $failCount = session()->get('login_fail_count') ?? 0;

        $rules = [
            'username' => 'required',
            'password' => 'required',
        ];

        if ($failCount >= 3) {
            $rules['h-captcha-response'] = 'required';
        }

        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $username = $this->request->getPost('username');
        $data_user = $this->userModel->where('username',$username)->get()->getRowArray();
        if ($data_user == null) {
            return redirect()->back()->withInput()->with('error', "Username not found");
        }

        $email    = $data_user['email'];
        $password = $this->request->getPost('password');
        $ip       = $this->request->getIPAddress();

        if ($failCount >= 3) {
            $captchaResponse = $this->request->getPost('h-captcha-response');
            $secret    = env('HCAPTCHA_SECRET');
            $verifyUrl = env('HCAPTCHA_VERIFY_URL');

            $postData = [
                'secret'   => $secret,
                'response' => $captchaResponse,
                'remoteip' => $ip
            ];

            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $verifyUrl);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($postData));
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

            $output = curl_exec($ch);
            curl_close($ch);

            $result = json_decode($output, true);

            if (empty($result['success']) || $result['success'] !== true) {
                return redirect()->back()->withInput()->with('error', 'Verifikasi captcha gagal. Silakan coba lagi.');
            }
        }

        if ($this->isBlocked($ip, $email)) {
            $lastAttempt = $this->getAttempt($ip, $email);
            $retryAfter = $this->lockoutTime;
            $waitTime = $retryAfter - (time() - strtotime($lastAttempt['last_attempt_at']));
            return redirect()->back()->withInput()->with('error', 'Terlalu banyak percobaan login. Coba lagi dalam ' . $waitTime . ' detik.');
        }

        $user = $this->userModel->where('email', $email)->first();

        if ($user && password_verify($password, $user['password'])) {
            session()->remove('login_fail_count');

            $role     = $this->roleModel->where('id', $user['role_id'])->first();
            $roleType = $role['role_type'] ?? null;

            $subcon  = $this->subconUserModel->where('user_id', $user['id'])->first();
            $subcon2 = $subcon !== null
                ? $this->subconModel->where('id', $subcon['subcon_id'])->first()
                : null;

            // AUDIT_AND_REFACTOR.md §4: SUPER_ADMIN mengurus sistem dan TIDAK
            // bernaung di perusahaan mana pun — "Super Admin is NOT the PT IRC
            // operational user". Peran lain tetap wajib punya perusahaan.
            if ($subcon === null && $roleType !== CompanyScopeService::ROLE_SUPER_ADMIN) {
                $this->addAttempt($ip, $email);
                return redirect()->back()->withInput()->with('error', "Account Don't have Company");
            }

            session()->set([
                'user_id'    => $user['id'],
                'subcon_id'  => $subcon['subcon_id'] ?? null,
                'main'       => $subcon2['main'] ?? 0,
                'username'   => $user['username'],
                'email'      => $user['email'],
                'role'       => $role['name'] ?? null,
                'isLoggedIn' => true
            ]);

            $this->attemptModel->where('ip_address', $ip)
                            ->where('email', $email)
                            ->delete();
            addLogHistory($user['id'], 'LOGIN', 'users');

            return redirect()->route('dashboard.index');
        }

        session()->set('login_fail_count', $failCount + 1);

        $this->addAttempt($ip, $email);
        return redirect()->back()->withInput()->with('error', 'Incorrect username or password.');
    }

    public function logout()
    {
            
        addLogHistory(session()->get('user_id'), 'LOGOUT', 'users');
        session()->destroy();
        return redirect()->route('auth.login')->with('success', 'Anda telah logout.');
    }

    public function register()
    {
        $email    = $this->request->getPost('email');
        $username = $this->request->getPost('username') ?: explode('@', $email)[0];
        $password = password_hash($this->request->getPost('password'), PASSWORD_DEFAULT);

        $this->userModel->insert([
            'username' => $username,
            'email'    => $email,
            'password' => $password,
        ]);

        return redirect()->route('auth.login')->with('success', 'Registrasi berhasil, silakan login.');
    }

    private function isBlocked($ip, $email)
    {
        $attempt = $this->attemptModel
            ->where('ip_address', $ip)
            ->where('email', $email)
            ->first();

        if ($attempt) {
            $maxAttempts = $this->maxAttempts;
            $lockoutTime = $this->lockoutTime;

            if ($attempt['attempts'] >= $maxAttempts) {
                $last = strtotime($attempt['last_attempt_at']);
                if (time() - $last < $lockoutTime) {
                    return true;
                }
            }
        }
        return false;
    }

    private function getAttempt($ip, $email)
    {
        return $this->attemptModel
            ->where('ip_address', $ip)
            ->where('email', $email)
            ->first();
    }

    private function addAttempt($ip, $email)
    {
        $attempt = $this->attemptModel
            ->where('ip_address', $ip)
            ->where('email', $email)
            ->first();

        if ($attempt) {
            $this->attemptModel->update($attempt['id'], [
                'attempts'       => $attempt['attempts'] + 1,
                'last_attempt_at'=> date('Y-m-d H:i:s')
            ]);
        } else {
            $this->attemptModel->insert([
                'ip_address' => $ip,
                'email'   => $email,
                'attempts'   => 1
            ]);
        }
    }

    public function forgotPassword()
    {
        return view('authentications/forgot_password');
    }

    public function sendForgotPassword()
    {
        $email = $this->request->getPost('email');

        $user = $this->userModel->where('email', $email)->first();
        if (!$user) {
            return redirect()->back()->with('error', 'Email not found.');
        }

        $token = generateResetToken([
            'id' => $user['id'],
            'email' => $user['email']
        ]);

        $this->userModel->update($user['id'], [
            'reset_token' => $token
        ]);

        $resetLink = base_url('reset-password/' . $token);

        $emailService = \Config\Services::email();
        $emailService->setTo($email);
        $emailService->setSubject('Reset Password');
        $emailService->setMessage("
            Hello {$user['username']},<br><br>
            Click the link below to reset your password:<br>
            <a href='{$resetLink}'>{$resetLink}</a><br><br>
            This link will expire in 1 hour.
        ");

        if ($emailService->send()) {
            return redirect()->back()->with('success', 'Reset password link has been sent to your email.');
        } else {
            return redirect()->back()->with('error', 'Failed to send email. Please try again.');
        }
    }

    public function resetPassword($token)
    {
        $data = validateResetToken($token);

        if (!$data) {
            return redirect()->to('/forgot-password')->with('error', 'Invalid or expired token.');
        }

        $user = $this->userModel->where('id', $data['id'])->where('reset_token', $token)->first();
        if (!$user) {
            return redirect()->to('/forgot-password')->with('error', 'Invalid token.');
        }

        return view('authentications/reset_password', compact('token'));
    }

    public function processResetPassword($token)
    {
        $validation = \Config\Services::validation();

        $rules = [
            'password' => [
                'label'  => 'New Password',
                'rules'  => 'required|min_length[8]|regex_match[/^(?=.*[A-Za-z])(?=.*\d)[A-Za-z\d@$!%*?&]{8,}$/]',
                'errors' => [
                    'required'    => 'New password is required',
                    'min_length'  => 'Password must be at least 8 characters long',
                    'regex_match' => 'Password must contain at least one letter and one number'
                ]
            ],
            'password_confirm' => [
                'label'  => 'Password Confirmation',
                'rules'  => 'required|matches[password]',
                'errors' => [
                    'required' => 'Password confirmation is required',
                    'matches'  => 'Password confirmation does not match'
                ]
            ]
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $validation->getErrors());
        }

        $password = $this->request->getPost('password');

        $data = validateResetToken($token);

        if (! $data || ! isset($data['id'])) {
            return redirect()->back()->with('error', 'Invalid or expired token.');
        }

        $this->userModel->update($data['id'], [
            'password' => password_hash($password, PASSWORD_BCRYPT),
            'reset_token' => null,
        ]);

        return redirect()->to('/login')->with('success', 'Password has been reset. Please login with your new password.');
    }
}
