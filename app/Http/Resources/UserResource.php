<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $roles = [
            1 => 'Admin',
            2 => 'User',
        ];

        $data = [
            'id' => $this->id,
            'email' => $this->email,
            'bill_count' => $this->bill_count,
            'is_profile_setup' => $this->is_profile_setup,
             // ✅ PLAN NAME FROM PACKAGE TABLE
            'plan_name' => optional(
                optional($this->activeSubscription)->package
            )->plan_name,

            'device_type' => $this->device_type,
            'device_id' => $this->device_id,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];

        // Add only if set (not null)
        if (!is_null($this->dob)) {
            $data['dob'] = $this->dob;
        }

        // Add only if set (not null)
        if (!is_null($this->name)) {
            $data['name'] = $this->name;
        }

        if (!is_null($this->profile_photo)) {
            $data['profile_photo'] = asset($this->profile_photo);
        }

        if (!is_null($this->phone_no)) {
            $data['phone_no'] = $this->phone_no;
        }

        return $data;
    }
}
