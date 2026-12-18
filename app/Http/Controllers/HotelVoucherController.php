<?php

namespace App\Http\Controllers;

use App\Models\HotelVoucher;
use Illuminate\Http\Request;

class HotelVoucherController extends Controller
{
    public function index(Request $request)
    {
        $query = HotelVoucher::query();

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('voucher_number', 'like', "%{$search}%")
                  ->orWhere('guest_name', 'like', "%{$search}%")
                  ->orWhere('hotel_name', 'like', "%{$search}%")
                  ->orWhere('city', 'like', "%{$search}%")
                  ->orWhere('hotel_confirmation', 'like', "%{$search}%");
            });
        }

        $vouchers = $query->orderByDesc('id')->paginate(20);

        return view('hotel_vouchers.index', compact('vouchers'));
    }

    public function create()
    {
        return view('hotel_vouchers.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'voucher_number' => 'required|string|max:100|unique:hotel_vouchers,voucher_number',
            'voucher_date' => 'required|date',
            'guest_name' => 'required|string|max:255',
            'pax' => 'required|integer|min:1',
            'whatsapp' => 'nullable|string|max:100',
            'city' => 'nullable|string|max:100',
            'hotel_name' => 'required|string|max:255',
            'view_type' => 'nullable|string|max:100',
            'room_type' => 'nullable|string|max:100',
            'meal_plan' => 'nullable|string|max:100',
            'check_in_date' => 'nullable|date',
            'check_out_date' => 'nullable|date',
            'nights' => 'nullable|integer|min:0',
            'rooms_count' => 'nullable|integer|min:1',
            'hotel_confirmation' => 'nullable|string|max:100',
            'vendor' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
        ]);

        $validated['rooms_count'] = $validated['rooms_count'] ?? 1;
        $validated['created_by'] = auth()->id();

        $voucher = HotelVoucher::create($validated);

        return redirect()->route('hotel-vouchers.show', $voucher->id)
            ->with('success', 'Hotel Voucher created successfully.');
    }

    public function show(HotelVoucher $hotelVoucher)
    {
        return view('hotel_vouchers.show', compact('hotelVoucher'));
    }

    public function edit(HotelVoucher $hotelVoucher)
    {
        return view('hotel_vouchers.edit', compact('hotelVoucher'));
    }

    public function update(Request $request, HotelVoucher $hotelVoucher)
    {
        $validated = $request->validate([
            'voucher_number' => 'required|string|max:100|unique:hotel_vouchers,voucher_number,' . $hotelVoucher->id,
            'voucher_date' => 'required|date',
            'guest_name' => 'required|string|max:255',
            'pax' => 'required|integer|min:1',
            'whatsapp' => 'nullable|string|max:100',
            'city' => 'nullable|string|max:100',
            'hotel_name' => 'required|string|max:255',
            'view_type' => 'nullable|string|max:100',
            'room_type' => 'nullable|string|max:100',
            'meal_plan' => 'nullable|string|max:100',
            'check_in_date' => 'nullable|date',
            'check_out_date' => 'nullable|date',
            'nights' => 'nullable|integer|min:0',
            'rooms_count' => 'nullable|integer|min:1',
            'hotel_confirmation' => 'nullable|string|max:100',
            'vendor' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
        ]);

        $validated['rooms_count'] = $validated['rooms_count'] ?? 1;
        $hotelVoucher->update($validated);

        return redirect()->route('hotel-vouchers.show', $hotelVoucher->id)
            ->with('success', 'Hotel Voucher updated successfully.');
    }

    public function destroy(HotelVoucher $hotelVoucher)
    {
        $hotelVoucher->delete();

        return redirect()->route('hotel-vouchers.index')
            ->with('success', 'Hotel Voucher deleted successfully.');
    }

    public function print(HotelVoucher $hotelVoucher)
    {
        return view('hotel_vouchers.print', compact('hotelVoucher'));
    }
}
