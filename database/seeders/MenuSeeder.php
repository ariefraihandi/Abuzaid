<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Menu;
use App\Models\MenuSub;
use App\Models\MenuSubChild;
use App\Models\AccessMenu;
use App\Models\AccessSub;
use App\Models\AccessSubChild;
use App\Models\Role;

class MenuSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Asumsi Role ID untuk Administrator adalah 1 (berdasarkan skema migration Anda)
        $adminRoleId = 1; 

        // Pastikan Role Administrator ada
        Role::firstOrCreate(['id' => $adminRoleId], ['name' => 'Administrator']);

        // ==========================================
        // 1. MENU UTAMA: ADMIN
        // ==========================================
        $menuAdmin = Menu::firstOrCreate(
            ['menu_name' => 'Admin'], // Kondisi Pencarian
            ['order' => 3, 'status' => 1] // Data yang diisi jika belum ada
        );

        // Berikan akses Menu Utama ke role Administrator
        AccessMenu::firstOrCreate([
            'role_id' => $adminRoleId,
            'menu_id' => $menuAdmin->id
        ]);

        // ==========================================
        // 2. SUB MENU 1: MENUS
        // ==========================================
        $subMenuMenus = MenuSub::firstOrCreate(
            ['title' => 'menus', 'menu_id' => $menuAdmin->id],
            [
                'order'     => 2,
                'url'       => 'admin.menus',
                'icon'      => 'bx bx-list-ul', // Menggunakan Boxicons
                'itemsub'   => 1, 
                'is_active' => 1
            ]
        );

        AccessSub::firstOrCreate([
            'role_id'    => $adminRoleId,
            'submenu_id' => $subMenuMenus->id
        ]);

            // --- CHILD DARI SUB MENU "menus" ---
            
            // a. Menu List
            $childMenuList = MenuSubChild::firstOrCreate(
                ['title' => 'Menu List', 'id_submenu' => $subMenuMenus->id],
                ['order' => 1, 'url' => 'admin.menus.menulist', 'is_active' => 1]
            );
            AccessSubChild::firstOrCreate(['role_id' => $adminRoleId, 'childsubmenu_id' => $childMenuList->id]);

            // b. Sub Menu List
            $childSubMenuList = MenuSubChild::firstOrCreate(
                ['title' => 'Sub Menu List', 'id_submenu' => $subMenuMenus->id],
                ['order' => 2, 'url' => 'admin.menus.submenulist', 'is_active' => 1]
            );
            AccessSubChild::firstOrCreate(['role_id' => $adminRoleId, 'childsubmenu_id' => $childSubMenuList->id]);

            // c. Child Menu
            $childChildMenu = MenuSubChild::firstOrCreate(
                ['title' => 'Child Menu', 'id_submenu' => $subMenuMenus->id],
                ['order' => 3, 'url' => 'admin.menus.childmenulist', 'is_active' => 1]
            );
            AccessSubChild::firstOrCreate(['role_id' => $adminRoleId, 'childsubmenu_id' => $childChildMenu->id]);


        // ==========================================
        // 3. SUB MENU 2: USERS
        // ==========================================
        $subMenuUsers = MenuSub::firstOrCreate(
            ['title' => 'Users', 'menu_id' => $menuAdmin->id],
            [
                'order'     => 3, 
                'url'       => 'admin.users', 
                'icon'      => 'bx bx-group', // Menggunakan Boxicons untuk group user
                'itemsub'   => 1, 
                'is_active' => 1
            ]
        );

        AccessSub::firstOrCreate([
            'role_id'    => $adminRoleId,
            'submenu_id' => $subMenuUsers->id
        ]);

            // --- CHILD DARI SUB MENU "Users" ---

            // a. User List
            $childUserList = MenuSubChild::firstOrCreate(
                ['title' => 'User List', 'id_submenu' => $subMenuUsers->id],
                ['order' => 1, 'url' => 'admin.users.list', 'is_active' => 1]
            );
            AccessSubChild::firstOrCreate(['role_id' => $adminRoleId, 'childsubmenu_id' => $childUserList->id]);

            // b. User Roles
            $childUserRoles = MenuSubChild::firstOrCreate(
                ['title' => 'User Roles', 'id_submenu' => $subMenuUsers->id],
                ['order' => 2, 'url' => 'admin.users.roles', 'is_active' => 1]
            );
            AccessSubChild::firstOrCreate(['role_id' => $adminRoleId, 'childsubmenu_id' => $childUserRoles->id]);

            // c. User Access
            $childUserAccess = MenuSubChild::firstOrCreate(
                ['title' => 'User Access', 'id_submenu' => $subMenuUsers->id],
                ['order' => 3, 'url' => 'admin.users.access', 'is_active' => 1]
            );
            AccessSubChild::firstOrCreate(['role_id' => $adminRoleId, 'childsubmenu_id' => $childUserAccess->id]);

        $this->command->info('Menu & Access Seeder berhasil dijalankan!');
    }
}