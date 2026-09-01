<?php

namespace App\Filters;

use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\Exceptions\PageNotFoundException;

class AuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $roles = null)
    {
        $session = session();

        if (! $session->get('isLoggedIn')) {
            return redirect()
                ->route('auth.login')
                ->with('error', 'Silakan login dulu.');
        }

        if (! empty($roles)) {
            $userRole = $session->get('role');
            $allowedRoles = $roles;

            if (! in_array($userRole, $allowedRoles)) {
                throw new PageNotFoundException('Anda tidak memiliki akses.');
            }
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // Tidak ada aksi setelahnya
    }
}
