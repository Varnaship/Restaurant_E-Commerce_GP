<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Extension\StoreAddressRequest;
use App\Models\Address;
use App\Models\Allergen;
use App\Models\City;
use App\Models\User;
use Illuminate\Http\JsonResponse;

class ExtensionController extends Controller
{
    /**
     * List all allergens for catalog filtering.
     */
    public function allergens(): JsonResponse
    {
        $allergens = Allergen::orderBy('AllergenName')->get()->map(static fn (Allergen $allergen): array => [
            'id' => $allergen->AllergenID,
            'name' => $allergen->AllergenName,
        ]);

        return response()->json(['data' => $allergens]);
    }

    /**
     * List all supported delivery cities.
     */
    public function cities(): JsonResponse
    {
        $cities = City::orderBy('CityName')->get()->map(static fn (City $city): array => [
            'id' => $city->CityID,
            'name' => $city->CityName,
        ]);

        return response()->json(['data' => $cities]);
    }

    /**
     * Create a new delivery address and bind it as the user's primary address.
     */
    public function storeAddress(StoreAddressRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $address = Address::create([
            'City_CityID' => (int) $validated['city_id'],
            'AddressName' => $validated['address_name'],
        ]);

        /** @var User $user */
        $user = $request->user();
        $user->update(['Adress_AddressID' => $address->AddressID]);

        $address->load('city');

        return response()->json([
            'data' => [
                'id' => $address->AddressID,
                'street' => $address->AddressName,
                'city' => [
                    'id' => $address->city->CityID,
                    'name' => $address->city->CityName,
                ],
            ],
        ], 201);
    }
}
