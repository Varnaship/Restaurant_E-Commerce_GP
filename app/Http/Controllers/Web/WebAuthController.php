<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\Address;
use App\Models\City;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class WebAuthController extends Controller
{
    /**
     * Show the login and registration page.
     */
    public function showLogin(): View
    {
        return view('pages.auth.login', [
            'cities' => City::orderBy('CityName')->get(),
        ]);
    }

    /**
     * Authenticate an existing user via session.
     */
    public function login(LoginRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $user = User::where('email', strtolower($validated['email']))->first();

        if ($user === null || ! Hash::check($validated['password'], (string) $user->UserPassword)) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Invalid email or password.']);
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(route('menu'));
    }

    /**
     * Register a new customer account and sign them in.
     */
    public function register(RegisterRequest $request): RedirectResponse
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

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('menu')->with('success', 'Welcome! Your customer account has been created.');
    }

    /**
     * Log out the current session user.
     */
    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
