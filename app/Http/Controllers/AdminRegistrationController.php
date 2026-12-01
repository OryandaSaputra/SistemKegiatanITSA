<?php

namespace App\Http\Controllers;

use App\Models\AdminAccessRequest;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminRegistrationController extends Controller
{
    public function create()
    {
        return view('auth.admin-register');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'class_name' => ['required', 'string', 'max:30'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'username' => ['required', 'alpha_dash', 'min:4', 'max:30', 'unique:users,username'],
            'password' => ['required', 'confirmed', 'min:10'],
        ]);

        DB::transaction(function () use ($data): void {
            $user = User::create([
                'name' => $data['name'],
                'class_name' => $data['class_name'],
                'email' => mb_strtolower($data['email']),
                'username' => $data['username'],
                'password' => $data['password'],
                'role' => 'admin',
                'status' => 'pending',
            ]);

            AdminAccessRequest::create([
                'user_id' => $user->id,
                'class_name' => $data['class_name'],
                'status' => 'pending',
            ]);
        }, 3);

        return redirect()->route('login')
            ->with('success', 'Pendaftaran berhasil dikirim. Akun dapat digunakan setelah disetujui Kaprodi.');
    }
}
