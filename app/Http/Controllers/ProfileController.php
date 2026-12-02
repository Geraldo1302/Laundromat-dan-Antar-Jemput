<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileRequest;

class ProfileController extends Controller
{
    public function edit()
    {
        return view('profile', ['user' => auth()->user()]);
    }

    public function update(ProfileRequest $request)
    {
        $data = $request->safe()->except(['current_password', 'password']);
        $user = $request->user();
        $user->fill($data);

        if ($request->filled('password')) {
            $user->password = $request->input('password');   // otomatis di-hash oleh cast
        }

        $user->save();

        return back()->with('success', 'Profil berhasil diperbarui.');
    }
}
