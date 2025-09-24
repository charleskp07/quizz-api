<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function tokenLogin()
    {
        return [
            "message" => "Authentification requise pour avoir un token valide.",
        ];
    }


    public function login(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'error' => $validator->errors()
            ], 422);
        }

        $user = User::where('email', $request->email)->first();

        if (!$user) {
            $user = User::create([
                'email' => $request->email,
                'name' => '',
                'role' => 'player',
            ]);
            $token = $user->createToken($user->id)->plainTextToken;
            Auth::login($user);

            return response()->json([
                'user' => $user,
                'token' => $token,
                'is_new' => true
            ]);
        }

        $user->tokens()->delete();
            Auth::login($user);

            $token = $user->createToken($user->id)->plainTextToken;

        return response()->json([
            'user' => $user,
            'token' => $token,
            'is_new' => false
        ]);
    }

    public function updateProfile(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required',
            'name' => 'required|string|max:255'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'error' => $validator->errors()
            ], 422);
        }

        $user = User::where('email', $request->email)->first();

        if (!$user) {
            return response()->json([
                'error' => 'Utilisateur non trouvé'
            ], 404);
        }

        $user->update(['name' => $request->name]);

        return response()->json($user);
    }

    public function logout(Request $request)
    {
        try {
            $user = Auth::user();

            $user->tokens()->delete();
            Auth::logout();

            return [
                'message' => "Déconnexion réussie.",
            ];
        } catch (ValidationException $err) {
        } catch (\Throwable $th) {
            return [
                'message' => "Déconnexion réussie.",
            ];
        }
    }
}
