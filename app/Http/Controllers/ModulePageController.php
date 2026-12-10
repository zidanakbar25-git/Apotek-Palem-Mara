<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class ModulePageController extends Controller
{
    /**
     * Tampilkan halaman modul berdasarkan identitas modul dari config/navigation.php.
     */
    public function show(string $module): View
    {
        $meta = $this->findModuleMeta($module);

        return view('modules.placeholder', [
            'moduleId' => $module,
            'pageTitle' => $meta['label'],
            'pageSubtitle' => $meta['desc'],
            'moduleIcon' => $meta['icon'],
            'moduleSection' => $meta['section'],
            'allowedRoles' => $this->allowedRolesForPermission($meta['perm']),
        ]);
    }

    /**
     * Tampilkan halaman Dashboard utama dengan penanda peran dan hak akses.
     */
    public function dashboard(): View
    {
        $meta = $this->findModuleMeta('dashboard');

        return view('dashboard.index', [
            'pageTitle' => $meta['label'],
            'pageSubtitle' => $meta['desc'],
            'allowedRoles' => $this->allowedRolesForPermission($meta['perm']),
        ]);
    }

    /**
     * Daftar peran yang memiliki izin untuk mengakses modul tertentu.
     *
     * @return list<string>
     */
    protected function allowedRolesForPermission(string $permission): array
    {
        /** @var array<string, list<string>> $rolePermissions */
        $rolePermissions = config('navigation.role_permissions', []);
        $roles = [];

        foreach ($rolePermissions as $role => $permissions) {
            if (in_array($permission, $permissions, true)) {
                $roles[] = $role;
            }
        }

        return $roles;
    }

    /**
     * Cari metadata modul (judul, deskripsi, ikon, bagian) dari konfigurasi navigasi.
     *
     * @return array{id: string, route: string, label: string, icon: string, perm: string, desc: string, section: string}
     */
    protected function findModuleMeta(string $moduleId): array
    {
        /** @var array<int, array{section: string, items: array<int, array{id: string, route: string, label: string, icon: string, perm: string, desc: string}>}> $sections */
        $sections = config('navigation.sections', []);

        foreach ($sections as $group) {
            foreach ($group['items'] as $item) {
                if ($item['id'] === $moduleId) {
                    return [
                        ...$item,
                        'section' => $group['section'],
                    ];
                }
            }
        }

        return [
            'id' => $moduleId,
            'route' => 'dashboard',
            'label' => 'Apotek Palem Mara',
            'icon' => 'dashboard',
            'perm' => 'route:dashboard',
            'desc' => 'Sistem Informasi Inventaris & Penjualan Apotek Palem Mara.',
            'section' => 'Operasional & Penjualan',
        ];
    }
}
