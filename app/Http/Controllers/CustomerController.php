<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    public function index(Request $request)
    {
        $query = Customer::query()->latest('id');

        if ($request->has('page')) {
            $perPage = min(100, max(1, (int) $request->integer('per_page', 50)));
            $page = $query->paginate($perPage);

            return response()->json([
                'success' => true,
                'customers' => $page->items(),
                'meta' => [
                    'current_page' => $page->currentPage(),
                    'last_page' => $page->lastPage(),
                    'per_page' => $page->perPage(),
                    'total' => $page->total(),
                ],
            ]);
        }

        return response()->json([
            'success' => true,
            'customers' => $query->get(),
        ]);
    }

    public function show(Customer $customer)
    {
        return response()->json([
            'success' => true,
            'customer' => $customer,
        ]);
    }

    public function store(Request $request)
    {
        $customer = Customer::create($this->validatedPayload($request));

        return response()->json([
            'success' => true,
            'message' => 'Customer created successfully.',
            'customer' => $customer,
        ], 201);
    }

    public function update(Request $request, Customer $customer)
    {
        $customer->update($this->validatedPayload($request));

        return response()->json([
            'success' => true,
            'message' => 'Customer updated successfully.',
            'customer' => $customer->fresh(),
        ]);
    }

    private function validatedPayload(Request $request): array
    {
        if ($request->exists('email') && ! $request->filled('email')) {
            $request->merge(['email' => null]);
        }

        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'company' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'building_no' => ['nullable', 'string', 'max:80'],
            'street_name' => ['nullable', 'string', 'max:255'],
            'district_name' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:120'],
            'country' => ['nullable', 'string', 'max:120'],
            'postal_code' => ['nullable', 'string', 'max:40'],
            'address' => ['nullable', 'string', 'max:1000'],
            'vat_number' => ['nullable', 'string', 'max:100'],
            'cr_number' => ['nullable', 'string', 'max:100'],
            'cust_supp_id' => ['nullable', 'string', 'max:80'],
            'quotation_no' => ['nullable', 'string', 'max:120'],
        ]);
    }
}
