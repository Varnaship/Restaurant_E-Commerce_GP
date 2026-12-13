<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\Address;
use App\Models\City;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    /**
     * Register a new customer account and issue a Sanctum token.
     */
    public function register(RegisterRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $user = DB::transaction(function () use ($validated): User {
            $addressId = null;

            if (! empty($validated['address_name'])) {
                $cityId = $validated['city_id'] ?? null;

                if ($cityId === null && ! empty($validated['city_name'])) {
                    $cityId = City::firstOrCreate(['CityName' => $validated['city_name']])->CityID;
                }

                if ($cityId === null) {
                    $cityId = City::firstOrCreate(['CityName' => 'Sofia'])->CityID;
                }

                $addressId = Address::create([
                    'AddressName' => $validated['address_name'],
                    'City_CityID' => $cityId,
                ])->AddressID;
            }

            return User::create([
                'UserFirstName' => $validated['first_name'],
                'UserSecondName' => $validated['second_name'] ?? null,
                'UserLastName' => $validated['last_name'],
                'UserPassword' => Hash::make($validated['password']),
                'email' => strtolower($validated['email']),
                'phone' => $validated['phone'],
                'Adress_AddressID' => $addressId,
                'IsAdmin' => false,
                'role' => User::ROLE_CUSTOMER,
            ]);
        });

        $token = $user->createToken('api-token')->plainTextToken;

        return response()->json([
            'user' => new UserResource($user->load('address.city')),
            'token' => $token,
        ], 201);
    }

    /**
     * Authenticate an existing user and issue a Sanctum personal access token.
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $user = User::where('email', strtolower($validated['email']))->first();

        if ($user === null || ! Hash::check($validated['password'], (string) $user->UserPassword)) {
            return response()->json([
                'message' => 'Invalid credentials.',
            ], 401);
        }

        $token = $user->createToken('api-token')->plainTextToken;

        return response()->json([
            'user' => new UserResource($user->load('address.city')),
            'token' => $token,
        ]);
    }

    /**
     * Revoke the current access token.
     */
    public function logout(Request $request): JsonResponse
    {
        $request->user()?->currentAccessToken()?->delete();

        return response()->json([
            'message' => 'Logged out successfully.',
        ]);
    }

    /**
     * Return the authenticated user profile and role.
     */
    public function me(Request $request): JsonResponse
    {
        $user = $request->user()?->load('address.city');

        return response()->json([
            'user' => new UserResource($user),
        ]);
    }
}
