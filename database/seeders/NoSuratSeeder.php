<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Organization;
use App\Models\Department;
use App\Models\Branch;
use App\Models\Position;
use App\Models\LetterType;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class NoSuratSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create Organizations
        $this->createOrganizations();
        
        // Create Departments
        $this->createDepartments();
        
        // Create Branches
        $this->createBranches();
        
        // Create Positions
        $this->createPositions();
        
        // Create Letter Types
        $this->createLetterTypes();
        
        // Create Users
        $this->createUsers();
    }

    /**
     * Create sample organizations.
     */
    private function createOrganizations(): void
    {
        Organization::insert([
            [
                'id' => 1,
                'code' => 'YTP',
                'short_name' => 'Yapindo Transportama',
                'full_name' => 'PT Yapindo Transportama',
                'address' => 'Jakarta',
                'phone' => '021-1234567',
                'email' => 'info@ytp.co.id',
                'settings' => json_encode(['timezone' => 'Asia/Jakarta']),
                'management_code' => 'YTP',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 2,
                'code' => 'PBA',
                'short_name' => 'Pinastika Berkah Andalan',
                'full_name' => 'PT Pinastika Berkah Andalan',
                'address' => 'Jakarta',
                'phone' => '021-7654321',
                'email' => 'info@pba.co.id',
                'settings' => json_encode(['timezone' => 'Asia/Jakarta']),
                'management_code' => 'PBA',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }

    /**
     * Create sample departments.
     */
    private function createDepartments(): void
    {
        Department::insert([
            // YTP Departments
            [
                'id' => 1,
                'organization_id' => 1,
                'parent_id' => null,
                'code' => 'HRD',
                'name' => 'Human Resources',
                'description' => 'Human Resources Department',
                'management_code' => 'HRD',
                'letter_counter' => 0,
                'settings' => json_encode([]),
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 2,
                'organization_id' => 1,
                'parent_id' => null,
                'code' => 'FIN',
                'name' => 'Finance',
                'description' => 'Finance Department',
                'management_code' => 'FIN',
                'letter_counter' => 0,
                'settings' => json_encode([]),
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 3,
                'organization_id' => 1,
                'parent_id' => null,
                'code' => 'OPS',
                'name' => 'Operations',
                'description' => 'Operations Department',
                'management_code' => 'OPS',
                'letter_counter' => 0,
                'settings' => json_encode([]),
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            // PBA Departments
            [
                'id' => 4,
                'organization_id' => 2,
                'parent_id' => null,
                'code' => 'ADM',
                'name' => 'Administration',
                'description' => 'Administration Department',
                'management_code' => 'ADM',
                'letter_counter' => 0,
                'settings' => json_encode([]),
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 5,
                'organization_id' => 2,
                'parent_id' => null,
                'code' => 'MKT',
                'name' => 'Marketing',
                'description' => 'Marketing Department',
                'management_code' => 'MKT',
                'letter_counter' => 0,
                'settings' => json_encode([]),
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }

    /**
     * Create sample branches.
     */
    private function createBranches(): void
    {
        Branch::insert([
            // YTP Branches
            [
                'id' => 1,
                'organization_id' => 1,
                'code' => 'JKT',
                'name' => 'Jakarta',
                'address' => 'Jakarta Head Office',
                'phone' => '021-1111111',
                'email' => 'jakarta@ytp.co.id',
                'management_code' => 'JKT',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 2,
                'organization_id' => 1,
                'code' => 'SBY',
                'name' => 'Surabaya',
                'address' => 'Surabaya Branch',
                'phone' => '031-2222222',
                'email' => 'surabaya@ytp.co.id',
                'management_code' => 'SBY',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            // PBA Branches
            [
                'id' => 3,
                'organization_id' => 2,
                'code' => 'HBO',
                'name' => 'Head Office',
                'address' => 'Jakarta Head Office PBA',
                'phone' => '021-3333333',
                'email' => 'hq@pba.co.id',
                'management_code' => 'HBO',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }

    /**
     * Create sample positions.
     */
    private function createPositions(): void
    {
        Position::insert([
            [
                'id' => 1,
                'organization_id' => 1,
                'department_id' => null,
                'code' => 'DIR',
                'name' => 'Director',
                'description' => 'Company Director',
                'hierarchy_level' => 1,
                'management_code' => 'DIR',
                'permissions' => json_encode(['all']),
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 2,
                'organization_id' => 1,
                'department_id' => null,
                'code' => 'MGR',
                'name' => 'Manager',
                'description' => 'Department Manager',
                'hierarchy_level' => 3,
                'management_code' => 'MGR',
                'permissions' => json_encode(['manage_department']),
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 3,
                'organization_id' => 1,
                'department_id' => null,
                'code' => 'STF',
                'name' => 'Staff',
                'description' => 'Regular Staff',
                'hierarchy_level' => 8,
                'management_code' => 'STF',
                'permissions' => json_encode(['basic']),
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }

    /**
     * Create sample letter types.
     */
    private function createLetterTypes(): void
    {
        LetterType::insert([
            [
                'id' => 1,
                'organization_id' => 1,
                'code' => 'SKP',
                'name' => 'Surat Keputusan',
                'description' => 'Surat keputusan pimpinan',
                'management_code' => 'SKP',
                'requires_approval' => true,
                'approval_levels' => json_encode([1, 2, 3]),
                'color' => '#007bff',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 2,
                'organization_id' => 1,
                'code' => 'SPT',
                'name' => 'Surat Perintah Tugas',
                'description' => 'Surat perintah tugas/perjalanan dinas',
                'management_code' => 'SPT',
                'requires_approval' => true,
                'approval_levels' => json_encode([1, 2]),
                'color' => '#28a745',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 3,
                'organization_id' => 1,
                'code' => 'MEM',
                'name' => 'Memo Internal',
                'description' => 'Memo komunikasi internal',
                'management_code' => 'MEM',
                'requires_approval' => false,
                'approval_levels' => null,
                'color' => '#ffc107',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 4,
                'organization_id' => 1,
                'code' => 'SPK',
                'name' => 'Surat Perintah Kerja',
                'description' => 'Surat perintah kerja/projek',
                'management_code' => 'SPK',
                'requires_approval' => true,
                'approval_levels' => json_encode([1, 2, 3]),
                'color' => '#dc3545',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }

    /**
     * Create sample users.
     */
    private function createUsers(): void
    {
        // Super Admin
        User::create([
            'organization_id' => 1,
            'department_id' => 1,
            'branch_id' => 1,
            'position_id' => 1,
            'name' => 'Super Administrator',
            'username' => 'superadmin',
            'email' => 'superadmin@nosurat.com',
            'password' => Hash::make('password'),
            'first_name' => 'Super',
            'last_name' => 'Administrator',
            'management_code' => 'SA001',
            'is_super_admin' => true,
            'is_admin' => true,
            'is_active' => true,
            'employment_status' => 'active',
            'employment_type' => 'permanent',
        ]);

        // Organization Admin
        User::create([
            'organization_id' => 1,
            'department_id' => 1,
            'branch_id' => 1,
            'position_id' => 2,
            'name' => 'Admin YTP',
            'username' => 'admin',
            'email' => 'admin@ytp.co.id',
            'password' => Hash::make('password'),
            'first_name' => 'Admin',
            'last_name' => 'YTP',
            'management_code' => 'AD001',
            'is_super_admin' => false,
            'is_admin' => true,
            'is_active' => true,
            'employment_status' => 'active',
            'employment_type' => 'permanent',
        ]);

        // Regular User
        User::create([
            'organization_id' => 1,
            'department_id' => 1,
            'branch_id' => 1,
            'position_id' => 3,
            'name' => 'Regular User',
            'username' => 'user',
            'email' => 'user@ytp.co.id',
            'password' => Hash::make('password'),
            'first_name' => 'Regular',
            'last_name' => 'User',
            'management_code' => 'US001',
            'is_super_admin' => false,
            'is_admin' => false,
            'is_active' => true,
            'employment_status' => 'active',
            'employment_type' => 'permanent',
        ]);
    }
}
