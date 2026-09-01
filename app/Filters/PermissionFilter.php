<?php

namespace App\Filters;

use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\Filters\FilterInterface;

class PermissionFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $permissionKey = $arguments[0] ?? null;

        if (! $permissionKey) {
            return;
        }

        if (! user_permission($permissionKey)) {
            return service('response')
                ->setStatusCode(403)
                ->setBody("Forbidden: You do not have permission ({$permissionKey}) to access this page.");
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        
    }
}
