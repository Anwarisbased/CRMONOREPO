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
        // Returns Collection (JSON Array)
        return AddressData::collect(
            $this->addressService->getUserAddresses($request->user())
        );
    }

    public function store(StoreAddressRequest $request)
    {
        $address = $this->addressService->createAddress(
            $request->user(), 
            $request->validated()
        );
        
        // Returns Object
        return AddressData::from($address);
    }

    public function update(StoreAddressRequest $request, UserAddress $address)
    {
        Gate::authorize('update', $address);
        
        $updated = $this->addressService->updateAddress(
            $request->user(), 
            $address, 
            $request->validated()
        );
        
        return AddressData::from($updated);
    }

    public function destroy(Request $request, UserAddress $address)
    {
        Gate::authorize('delete', $address);
        $this->addressService->deleteAddress($request->user(), $address);
        return response()->noContent(); // Standard 204
    }
}