<?php

if (! function_exists('permission_options')) {
    function permission_options()
    {
        return [
            'view',
            'create',
            'edit',
            'delete',
            'export',
            'import',
            'report',
            'approve',
            'reject',
            'process',
            'print',
            'download',
            'upload',
            'share',
            'archive',
            'restore',
            'manage',
            'material',
            'force_delete',
        ];
    }
}

use Config\Database;

if (! function_exists('user_permission')) {
    function user_permission($can)
    {
        $db = Database::connect();

        $userId = session()->get('user_id');
        if (! $userId) {
            return false;
        }

        $user = $db->table('users')
            ->select('role_id')
            ->where('id', $userId)
            ->get()
            ->getRow();

        if (! $user) {
            return false;
        }

        $roleId = $user->role_id;

        [$menuCode, $permissionName] = explode('.', $can);

        $perm = $db->table('permissions p')
            ->select('p.id')
            ->join('menus m', 'm.id = p.menu_id')
            ->where('m.code', $menuCode)
            ->where('p.name', $permissionName)
            ->get()
            ->getRow();

        if (! $perm) {
            return false;
        }

        $hasPermission = $db->table('role_permissions')
            ->where('role_id', $roleId)
            ->where('permission_id', $perm->id)
            ->countAllResults();

        return $hasPermission > 0;
    }
}
