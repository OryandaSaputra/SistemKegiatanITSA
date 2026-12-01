<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_cannot_open_admin_dashboard(): void
    {
        $student = User::create(['name'=>'Mahasiswa','email'=>'student@mahasiswa.pcr.ac.id','role'=>'student','status'=>'active']);
        $this->actingAs($student)->get('/admin/dashboard')->assertForbidden();
    }

    public function test_admin_can_open_admin_dashboard(): void
    {
        $admin = User::create(['name'=>'Admin','email'=>'admin@example.test','username'=>'admin-test','password'=>'StrongPassword123!','role'=>'admin','status'=>'active']);
        $this->actingAs($admin)->get('/admin/dashboard')->assertOk();
    }
}
