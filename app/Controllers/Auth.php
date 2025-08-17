<?php

namespace App\Controllers;

use App\Models\RoleModel;
use App\Models\UserModel;
use App\Models\LoginAttemptModel;

class Auth extends BaseController
{
    protected $userModel;
    protected $roleModel;
    protected $attemptModel;

    protected $maxAttempts;
    protected $lockoutTime;

    public function __construct()
    {
        $this->userModel = new UserModel();
        $this->roleModel = new RoleModel();
        $this->attemptModel = new LoginAttemptModel();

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
            'email' => 'required|valid_email',
            'password' => 'required',
        ];

        if ($failCount >= 3) {
            $rules['h-captcha-response'] = 'required';
        }

        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $email    = $this->request->getPost('email');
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

            session()->set([
                'user_id'    => $user['id'],
                'username'   => $user['username'],
                'email'      => $user['email'],
                'role'       => $this->roleModel->where('id', $user['role_id'])->first()['name'],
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
        return redirect()->back()->withInput()->with('error', 'Email atau password salah.');
    }

    public function logout()
    {
            
        addLogHistory(session()->get('user_id'), 'LOGOUT', 'users');
        session()->destroy();
        return redirect()->route('auth.login')->with('success', 'Anda telah logout.');
    }

    public function register()
    {
        $email = $this->request->getPost('email');
        $email    = $this->request->getPost('email');
        $password = password_hash($this->request->getPost('password'), PASSWORD_DEFAULT);

        $this->userModel->insert([
            'email'      => $email,
            'email'         => $email,
            'password' => $password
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
}
