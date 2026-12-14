<?php
namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = [
            'unit.manage',
            'file.view.all',   // lihat semua unit (reviewer/superadmin)
            'file.upload',
            'folder.create',
            'folder.delete',
            'file.delete.any', // hapus file milik orang lain
            'event.manage',
            'event.review',
        ];

        foreach ($permissions as $p) {
            Permission::findOrCreate($p);
        }

        Role::findOrCreate('superadmin')->syncPermissions(Permission::all());

        Role::findOrCreate('admin_unit')->syncPermissions([
            'file.upload', 'folder.create', 'folder.delete', 'file.delete.any',
        ]);

        Role::findOrCreate('staff')->syncPermissions([
            'file.upload', 'folder.create',
        ]);

        Role::findOrCreate('reviewer')->syncPermissions([
            'file.view.all', 'event.review',
        ]);

        $admin = User::firstOrCreate(
            ['email' => 'admin@example.com'],
            ['name' => 'Super Admin', 'password' => bcrypt('password')]
        );
        $admin->assignRole('superadmin');

        $permissions = array_merge($permissions, [
            'academic.manage',   // tahun ajaran, semester, kalender
            'kpi.manage',        // buat/ubah KPI (admin)
            'kpi.view.all',      // lihat progres semua user
            'kpi.view.unit',     // lihat progres user di unitnya (kaprodi)
        ]);

        foreach (['academic.manage', 'kpi.manage', 'kpi.view.all', 'kpi.view.unit'] as $p) {
            Permission::findOrCreate($p);
        }

        Role::findOrCreate('superadmin')->syncPermissions(Permission::all());
        Role::findOrCreate('reviewer')->givePermissionTo('kpi.view.all');

        // Role stakeholder baru
        Role::findOrCreate('kaprodi')->syncPermissions(['file.upload', 'folder.create', 'kpi.view.unit']);
        foreach (['dosen', 'tata_usaha', 'himpunan'] as $role) {
            Role::findOrCreate($role)->syncPermissions(['file.upload']);
        }
    }
}
