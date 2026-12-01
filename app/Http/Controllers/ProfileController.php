<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProfileController extends Controller
{
    public function show()
    {
        $user = auth()->user()->load('studentProfile');

        return view('student.profile.show', compact('user'));
    }

    public function edit()
    {
        $user = auth()->user()->load('studentProfile');

        return view('student.profile.edit', compact('user'));
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:500'],
            'birth_date' => ['nullable', 'date', 'before:today'],
            'phone' => ['nullable', 'string', 'max:25'],
        ]);

        $user = $request->user();

        DB::transaction(function () use ($user, $data): void {
            $user->update(['name' => $data['name']]);
            $user->studentProfile()->updateOrCreate(
                ['user_id' => $user->id],
                [
                    'address' => $data['address'] ?? null,
                    'birth_date' => $data['birth_date'] ?? null,
                    'phone' => $data['phone'] ?? null,
                ]
            );
        }, 3);

        return redirect()->route('student.profile.show')->with('success', 'Profil berhasil diperbarui.');
    }
}
