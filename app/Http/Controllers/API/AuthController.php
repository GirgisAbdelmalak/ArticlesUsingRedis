<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use App\Http\Resources\UserResource;

class AuthController extends Controller
{
    //
    public function register(Request $request){
        $request->validate([
            'name'=>'required|string|max:255',
            'email'=>'required|string|email|max:255|unique:users',
            'password'=>'required|string|min:8|confirmed'
        ]);
        $user = User::create([
            'name'=>$request->name,
            'email'=>$request->email,
            'password'=>$request->password
        ]);

        $token = $user->createToken('API Token')->plainTextToken;

        return response()->json([
            'message'=>'user registered successfully',
            'token'=>$token,
            'user'=>new UserResource($user)
        ]);
    }

    
}
