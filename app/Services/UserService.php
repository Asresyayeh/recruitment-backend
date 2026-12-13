<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Tymon\JWTAuth\Facades\JWTAuth;

class UserService
{
   
    public function register(array $data)
    {
        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'role' => $data['role'] ?? 'candidate', 
        ]);

        $token = JWTAuth::fromUser($user);

        return [
            'user' => $user,
            'token' => $token,
        ];
    }



    public function login(array $credentials)
    {
        if (!$token = JWTAuth::attempt($credentials)) {
            return null; 
        }

        $user = \App\Models\User::where('email', $credentials['email'])->first();

        $user = JWTAuth::user()->load('company');
        if ($user) {
            $user->load('company');
        }

        return [
            'user' => $user,
            'token' => $token,
        ];
    }



    public function me()
    {
        return JWTAuth::parseToken()->authenticate();
    }

    
    public function logout()
    {
        JWTAuth::parseToken()->invalidate();
        return true;
    }

    public function getUsers()
    {
        $admin = JWTAuth::parseToken()->authenticate();

        if (!$admin || $admin->role !== 'admin') {
            throw new \Exception('Only admins can view users.', 403);
        }

        return User::with('company')->get();
    }

    public function getUserById(int $id)
    {
        $admin = JWTAuth::parseToken()->authenticate();

        if (!$admin || $admin->role !== 'admin') {
            throw new \Exception('Only admins can view users.', 403);
        }

        $user = User::with('company')->find($id);

        if (!$user) {
            throw new \Exception('User not found.', 404);
        }

        return $user;
    }

    public function updateUser(int $id, array $data)
    {
        $admin = JWTAuth::parseToken()->authenticate();

        if (!$admin || $admin->role !== 'admin') {
            throw new \Exception('Only admins can update users.', 403);
        }

        $user = User::find($id);

        if (!$user) {
            throw new \Exception('User not found.', 404);
        }

        if (!empty($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        } else {
            unset($data['password']);
        }

        $user->update($data);

        return $user->fresh('company');
    }

    public function deleteUser(int $id)
    {
        $admin = JWTAuth::parseToken()->authenticate();

        if (!$admin || $admin->role !== 'admin') {
            throw new \Exception('Only admins can delete users.', 403);
        }

        if ($admin->id === $id) {
            throw new \Exception('You cannot delete your own admin account.', 400);
        }

        $user = User::find($id);

        if (!$user) {
            throw new \Exception('User not found.', 404);
        }

        $user->delete();

        return true;
    }
}
