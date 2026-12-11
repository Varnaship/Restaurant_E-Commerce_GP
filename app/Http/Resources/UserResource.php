<?php

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin User
 */
class UserResource extends JsonResource
{
    /**
     * Transform the user model into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->UserID,
            'first_name' => $this->UserFirstName,
            'second_name' => $this->UserSecondName,
            'last_name' => $this->UserLastName,
            'email' => $this->email,
            'phone' => $this->phone,
            'role' => $this->role,
            'is_admin' => (bool) $this->IsAdmin,
            'address' => $this->whenLoaded('address', function (): ?array {
                if ($this->address === null) {
                    return null;
                }

                return [
                    'id' => $this->address->AddressID,
                    'street' => $this->address->AddressName,
                    'city' => $this->address->relationLoaded('city') && $this->address->city !== null
                        ? [
                            'id' => $this->address->city->CityID,
                            'name' => $this->address->city->CityName,
                        ]
                        : null,
                ];
            }),
        ];
    }
}
