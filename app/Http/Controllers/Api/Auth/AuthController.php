<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class AuthController extends Controller
{
    public function create(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name'     => 'required|string|max:255',
            'email'    => 'required|email|unique:users',
            'password' => 'required|string|min:6',
            'role'     => 'required|string'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 422,
                'errors' => $validator->errors()
            ]);
        }

        $user = User::create([
            'name'     => $request->name,
            'email'    => $request->email,
            'password' => Hash::make($request->password),
        ]);

        // Assign role (Spatie)
        $user->assignRole($request->role);

        return response()->json([
            'status' => 200,
            'message' => 'User created successfully',
            'user' => $user
        ]);
    }

    // LOGIN
    public function login(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email'    => 'required|email',
            'password' => 'required|string'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 422,
                'errors' => $validator->errors()
            ]);
        }

        $user = User::where('email', $request->email)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            return response()->json([
                'status' => 401,
                'message' => 'Invalid credentials'
            ]);
        }

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'status' => 200,
            'message' => 'Login Successful',
            'token' => $token,
            'user' => $user,
            'roles' => $user->getRoleNames()
        ]);
    }

    // LOGOUT
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'status' => 200,
            'message' => 'Logged out successfully'
        ]);
    }

    public function user(Request $request)
    {
        try {
            $user = User::with('roles')->where('id', auth()->id())->first();
        
            return response()->json([
                'user' => $user
            ]);
        } catch(\Exception $e) {
            return response()->json([
                'status' => 500,
                'message' => 'Internal Server Error !',
            ]);
        }
    }

    public function changePassword(Request $request) {
        $validate = Validator::make($request->all(), [
            'old_password'            => 'required|min:8',
            'new_password'            => 'required|min:8',
            'password_confirmation'   => 'required_with:new_password|same:new_password'
        ]);

        if($validate->fails()) {
            return response()->json([
                'status' => 400,
                'errors' => $validate->errors()
            ]);
        }

        $user = User::where('id', auth()->id())->first();

        if (!Hash::check($request->old_password, $user->password)) {
            return response()->json([
                'status'  => 401,
                'message' => 'Password did not match'
            ]);
        } else {
            try {
                $user = User::where('id', auth()->id())->update([
                    'password'      => Hash::make($request->new_password)
                ]);
    
                return response()->json([
                    'status'  => 200,
                    'message' => 'Password Updated successfully'
                ]);
            } catch(\Exception $e) {
                return response()->json([
                    'status'  => 500,
                    'message' => $e
                ]);
            }
        }
    }

    public function updateUser(Request $request)
    {
        try {
            $user = User::find(auth()->id()); 

            $user->update([
                'name' => $request->name,
                'email' => $request->email,
                'phone' => $request->phone
            ]);

            if($request->role_id){
                $role = \Spatie\Permission\Models\Role::find($request->role_id);

                if($role){
                    $user->syncRoles([$role->name]);
                }
            }

            return response()->json([
                'message' => "User Info Updated successfully !",
                'status' => 200
            ]);
        } catch(\Exception $e) {
            return response()->json([
                'message' => "Internal Server Error !",
                'status' => 500
            ]);
        }
    }
}
