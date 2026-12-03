<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UserController extends Controller
{
    public function index()
    {
        return response()->json([
            'message' => 'Admin access granted'
        ]);
    }

    public function show(Request $request, User $user)
    {
        abort_unless($request->user()->id === $user->id, 403);

        return response()->json([
            'user' => [
                'id' => $user->id,
                'username' => $user->username,
                'email' => $user->email,
                'role' => $user->role,
                'profile_photo' => $user->profile_photo,
            ],
        ], 200);
    }

    public function updateProfile(Request $request, User $user)
    {
        abort_unless($request->user()->id === $user->id, 403);

        $data = $request->validate([
            'username' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => ['sometimes', 'required', 'string', 'lowercase', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['sometimes', 'required', 'confirmed', Password::default()],
            'profile_photo' => [
                'sometimes',
                'nullable',
                'max:2048',
                function ($attribute, $file, $fail) {
                    if (!$file->isValid()) {
                        $fail('The profile photo upload failed. Please try again.');
                        return;
                    }

                    $imageInfo = @getimagesize($file->getRealPath());
                    $allowedTypes = [
                        IMAGETYPE_JPEG => ['jpg', 'jpeg'],
                        IMAGETYPE_PNG => ['png'],
                        IMAGETYPE_WEBP => ['webp'],
                    ];
                    $extension = strtolower($file->getClientOriginalExtension());
                    $imageType = $imageInfo[2] ?? null;

                    if (!isset($allowedTypes[$imageType]) || !in_array($extension, $allowedTypes[$imageType], true)) {
                        $fail('Choose a valid JPG, PNG, or WebP image.');
                    }
                },
            ],
        ]);
        $user->fill(collect($data)->except('password')->all());
        if (!empty($data['password'])) {
            $user->password = Hash::make($data['password']);
        }
        if ($request->hasFile('profile_photo')) {
            $photo = $request->file('profile_photo');
            $extension = strtolower($photo->getClientOriginalExtension());
            $filename = Str::uuid() . '.' . $extension;
            $relativePath = 'profile_photo/' . $filename;
            $photoDirectory = storage_path('app/public/profile_photo');

            if (!is_dir($photoDirectory) && !mkdir($photoDirectory, 0755, true) && !is_dir($photoDirectory)) {
                throw new \RuntimeException('Could not create the profile photo directory.');
            }

            $photo->move($photoDirectory, $filename);

            if ($user->profile_photo && str_starts_with($user->profile_photo, 'profile_photo/')) {
                $oldPhotoPath = storage_path('app/public/' . $user->profile_photo);
                if (is_file($oldPhotoPath)) {
                    unlink($oldPhotoPath);
                }
            }

            $user->profile_photo = $relativePath;
        }

        $user->save();
        return response()->json([
            'message' => 'User profile successfully updated!',
            'user' => $user->only('id', 'username', 'email', 'role', 'profile_photo'),
        ], 200);
    }
}
