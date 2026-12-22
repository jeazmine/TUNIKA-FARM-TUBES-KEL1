<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\PelangganResource;
use App\Models\Customer;

class PelangganController extends Controller
{
    public function index()
    {
        return PelangganResource::collection(
            Customer::withCount('orders')->orderBy('name')->orderBy('id')->paginate(10)
        );
    }

    public function show(Customer $customer)
    {
        return new PelangganResource($customer->loadCount('orders'));
    }
}
