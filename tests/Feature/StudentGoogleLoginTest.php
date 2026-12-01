<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Contracts\Provider;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;
use Mockery;
use Tests\TestCase;

class StudentGoogleLoginTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['itsa.google_allowed_domain' => 'mahasiswa.pcr.ac.id']);
    }

    public function test_verified_campus_google_account_can_sign_in_as_student(): void
    {
        $google = GoogleUser::fake([
            'id' => 'google-student-001',
            'name' => 'Mahasiswa ITSA',
            'email' => 'student01@mahasiswa.pcr.ac.id',
        ]);
        $google->user['verified_email'] = true;
        $this->mockGoogleUser($google);

        $this->get(route('google.callback'))
            ->assertRedirect(route('student.dashboard'));

        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', [
            'email' => 'student01@mahasiswa.pcr.ac.id',
            'google_id' => 'google-student-001',
            'role' => 'student',
            'status' => 'active',
        ]);
    }

    public function test_unverified_google_email_is_not_allowed(): void
    {
        $google = GoogleUser::fake([
            'id' => 'google-student-002',
            'email' => 'student02@mahasiswa.pcr.ac.id',
        ]);
        $google->user['verified_email'] = false;
        $this->mockGoogleUser($google);

        $this->get(route('google.callback'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('google');

        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'student02@mahasiswa.pcr.ac.id']);
    }

    public function test_google_account_outside_campus_domain_is_rejected(): void
    {
        $google = GoogleUser::fake([
            'id' => 'google-personal-001',
            'email' => 'personal@gmail.com',
        ]);
        $google->user['verified_email'] = true;
        $this->mockGoogleUser($google);

        $this->get(route('google.callback'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('google');

        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'personal@gmail.com']);
    }

    public function test_inactive_student_is_not_automatically_reactivated_by_google_login(): void
    {
        User::create([
            'name' => 'Mahasiswa Nonaktif',
            'email' => 'inactive@mahasiswa.pcr.ac.id',
            'role' => 'student',
            'status' => 'rejected',
        ]);

        $google = GoogleUser::fake([
            'id' => 'google-inactive-001',
            'email' => 'inactive@mahasiswa.pcr.ac.id',
        ]);
        $google->user['verified_email'] = true;
        $this->mockGoogleUser($google);

        $this->get(route('google.callback'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('google');

        $this->assertGuest();
        $this->assertDatabaseHas('users', [
            'email' => 'inactive@mahasiswa.pcr.ac.id',
            'status' => 'rejected',
        ]);
    }

    private function mockGoogleUser(GoogleUser $google): void
    {
        $provider = Mockery::mock(Provider::class);
        $provider->shouldReceive('user')->once()->andReturn($google);
        Socialite::shouldReceive('driver')->with('google')->once()->andReturn($provider);
    }
}
