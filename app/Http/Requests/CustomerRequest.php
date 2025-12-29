<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CustomerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $customerId = $this->route('customer') ?? $this->route('id');

        return [
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', 'in:Garage,Dealership,Retailer,Other'],
            'category' => ['required', 'in:A+,A,B,C'],
            'contact_person' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:20'],
            'email' => ['required', 'email', 'max:255', 'unique:customers,email,' . $customerId],
            'tax_id' => ['nullable', 'string', 'max:50'],
            'payment_terms' => ['required', 'integer', 'min:0'],
            'credit_limit' => ['required', 'numeric', 'min:0'],
            'current_balance' => ['nullable', 'numeric', 'min:0'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'address' => ['nullable', 'string'],
        ];
    }
}

