<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\AddressService;
use App\Http\Requests\Api\StoreAddressRequest;
use App\Data\AddressData;
use App\Models\UserAddress;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class AddressController extends Controller
{
    private AddressService $addressService;

    public function __construct(AddressService $addressService)
    {
        $this->addressService = $addressService;
    }

    /**
     * Display a listing of the user's addresses.
     */
    public function index(Request $request)
    {
        $addresses = $this->addressService->getUserAddresses($request->user());
        
        return AddressData::collect($addresses);
    }

    /**
     * Store a newly created address in storage.
     */
    public function store(StoreAddressRequest $request)
    {
        $address = $this->addressService->createAddress($request->user(), $request->validated());
        
        return response()->json(AddressData::fromModel($address), 201);
    }

    /**
     * Update the specified address in storage.
     */
    public function update(StoreAddressRequest $request, UserAddress $address)
    {
        Gate::authorize('update', $address);
        
        $updated = $this->addressService->updateAddress($request->user(), $address, $request->validated());
        
        return AddressData::fromModel($updated);
    }

    /**
     * Remove the specified address from storage.
     */
    public function destroy(Request $request, UserAddress $address)
    {
        Gate::authorize('delete', $address);
        
        $this->addressService->deleteAddress($request->user(), $address);
        
        return response()->json(['success' => true, 'message' => 'Address deleted successfully'], 200);
    }
}