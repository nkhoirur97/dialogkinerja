<?php

declare(strict_types=1);

if (! function_exists('is_superadmin')) {
    function is_superadmin(): bool
    {
        return session()->get('role') === 'superadmin';
    }
}

if (! function_exists('is_admin_opd')) {
    function is_admin_opd(): bool
    {
        return in_array(session()->get('role'), ['admin_opd', 'superadmin']);
    }
}

if (! function_exists('is_user')) {
    function is_user(): bool
    {
        return session()->get('role') === 'user';
    }
}

if (! function_exists('can_edit_dialog')) {
    function can_edit_dialog(string $created_by_role): bool
    {
        return is_superadmin() || ($created_by_role === 'admin_opd' && is_admin_opd());
    }
}
