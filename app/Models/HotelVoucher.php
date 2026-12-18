<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HotelVoucher extends Model
{
    use HasFactory;

    protected $fillable = [
        'voucher_number',
        'voucher_date',
        'guest_name',
        'pax',
        'whatsapp',
        'city',
        'hotel_name',
        'view_type',
        'room_type',
        'meal_plan',
        'check_in_date',
        'check_out_date',
        'nights',
        'rooms_count',
        'hotel_confirmation',
        'vendor',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'voucher_date' => 'date',
        'check_in_date' => 'date',
        'check_out_date' => 'date',
    ];
}
