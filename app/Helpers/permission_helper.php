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
            'restore'
        ];
    }
}