<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class SuperAdminFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $session = session();
        if (!$session->has('adminloggedid')) {
            return redirect()->to(base_url(route_to('login')));
        }

        $permissions = new \App\Libraries\PermissionService();
        $permissionContext = $permissions->getPermissionContext($session->get('adminloggedid'));
        if ($permissionContext['has_all_permissions']) {
            return null;
        }

        return service('response')
            ->setStatusCode(403)
            ->setBody('Access denied.');
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}
