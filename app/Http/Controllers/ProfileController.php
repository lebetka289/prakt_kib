<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(): View
    {
        return view('profile.edit', ['user' => auth()->user()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:20', 'unique:users,phone,'.$user->id],
            'avatar' => ['nullable', 'image', 'max:4096'],
        ]);

        if ($request->hasFile('avatar')) {
            $ext = $request->file('avatar')->getClientOriginalExtension() ?: 'jpg';
            $filename = 'u'.$user->id.'_'.time().'.'.$ext;
            Storage::disk('local')->putFileAs('avatars', $request->file('avatar'), $filename);
            $data['avatar_path'] = 'avatars/'.$filename;
        }

        $user->update($data);

        return back()->with('status', 'Профиль обновлен.');
    }

    public function avatar(User $user): Response
    {
        $relativePath = $user->avatar_path;
        abort_unless($relativePath, 404);

        $fullPath = storage_path('app/'.$relativePath);
        abort_unless(File::exists($fullPath), 404);

        return response()->file($fullPath);
    }
}
