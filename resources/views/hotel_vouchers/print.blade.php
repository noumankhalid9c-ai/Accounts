<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hotel Voucher - {{ $hotelVoucher->voucher_number }}</title>
    <style>
        body { font-family: Arial, Helvetica, sans-serif; color: #1e293b; margin: 0; padding: 24px; background: #fff; }
        .container { max-width: 820px; margin: 0 auto; border: 2px solid #0f172a; padding: 20px; }
        .header { display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #0f172a; padding-bottom: 12px; margin-bottom: 16px; }
        .company-name { font-size: 20px; font-weight: bold; color: #0f172a; margin: 0 0 4px 0; }
        .company-sub { font-size: 12px; color: #475569; margin: 0; }
        .title-box { text-align: right; }
        .title-box h2 { margin: 0; font-size: 18px; color: #0f172a; text-transform: uppercase; letter-spacing: 0.5px; }
        .title-box p { margin: 4px 0 0 0; font-size: 12px; color: #475569; }
        .grid { display: table; width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        .row { display: table-row; }
        .box { display: table-cell; border: 1px solid #334155; padding: 8px 10px; vertical-align: top; }
        .label { font-size: 10px; text-transform: uppercase; color: #64748b; font-weight: bold; margin-bottom: 3px; }
        .val { font-size: 13px; font-weight: bold; color: #0f172a; }
        .section-title { background: #0f172a; color: #fff; font-size: 12px; font-weight: bold; padding: 6px 10px; text-transform: uppercase; letter-spacing: 0.5px; margin-top: 10px; }
        .footer { margin-top: 32px; display: flex; justify-content: space-between; font-size: 12px; }
        .sig-line { width: 200px; border-top: 1px solid #0f172a; padding-top: 6px; text-align: center; font-weight: bold; }
        .no-print { text-align: right; margin-bottom: 12px; }
        .btn-print { background: #0f172a; color: #fff; border: none; padding: 8px 16px; border-radius: 6px; cursor: pointer; font-size: 13px; }
        @media print {
            body { padding: 0; }
            .no-print { display: none; }
        }
    </style>
</head>
<body>
    <div class="no-print">
        <button class="btn-print" onclick="window.print()">Print Hotel Voucher</button>
    </div>

    <div class="container">
        <div class="header">
            <div style="display: flex; align-items: center; gap: 12px;">
                <img src="{{ asset('MADINA-LOGO-3.png') }}" style="height: 60px; max-width: 100%; object-fit: contain;" alt="Logo">
                <div>
                    <h1 class="company-name">MADINA SHAREEF TRAVEL &amp; TOURS</h1>
                    <p class="company-sub">211-A GT Road Baghbanpura, Lahore | Phone: 0339-5120008</p>
                </div>
            </div>
            <div class="title-box">
                <h2>Hotel Voucher</h2>
                <p>Voucher #: <strong>{{ $hotelVoucher->voucher_number }}</strong></p>
                <p>Date: <strong>{{ $hotelVoucher->voucher_date ? $hotelVoucher->voucher_date->format('d M Y') : '-' }}</strong></p>
            </div>
        </div>

        <div class="section-title">Guest Information</div>
        <div class="grid">
            <div class="row">
                <div class="box" style="width: 45%;">
                    <div class="label">Guest / Group Head</div>
                    <div class="val">{{ $hotelVoucher->guest_name }}</div>
                </div>
                <div class="box" style="width: 20%;">
                    <div class="label">Total Pax</div>
                    <div class="val">{{ $hotelVoucher->pax }}</div>
                </div>
                <div class="box" style="width: 35%;">
                    <div class="label">WhatsApp / Contact</div>
                    <div class="val">{{ $hotelVoucher->whatsapp ?: '-' }}</div>
                </div>
            </div>
        </div>

        <div class="section-title">Hotel Accommodation Details</div>
        <div class="grid">
            <div class="row">
                <div class="box" style="width: 30%;">
                    <div class="label">City</div>
                    <div class="val">{{ $hotelVoucher->city ?: '-' }}</div>
                </div>
                <div class="box" style="width: 70%;">
                    <div class="label">Hotel Name</div>
                    <div class="val">{{ $hotelVoucher->hotel_name }}</div>
                </div>
            </div>
        </div>
        <div class="grid">
            <div class="row">
                <div class="box" style="width: 33.3%;">
                    <div class="label">Room Type</div>
                    <div class="val">{{ $hotelVoucher->room_type ?: '-' }}</div>
                </div>
                <div class="box" style="width: 33.3%;">
                    <div class="label">Meal Plan</div>
                    <div class="val">{{ $hotelVoucher->meal_plan ?: '-' }}</div>
                </div>
                <div class="box" style="width: 33.3%;">
                    <div class="label">Rooms Count</div>
                    <div class="val">{{ $hotelVoucher->rooms_count }}</div>
                </div>
            </div>
            <div class="row">
                <div class="box">
                    <div class="label">Check-In Date</div>
                    <div class="val">{{ $hotelVoucher->check_in_date ? $hotelVoucher->check_in_date->format('d M Y') : '-' }}</div>
                </div>
                <div class="box">
                    <div class="label">Check-Out Date</div>
                    <div class="val">{{ $hotelVoucher->check_out_date ? $hotelVoucher->check_out_date->format('d M Y') : '-' }}</div>
                </div>
                <div class="box">
                    <div class="label">Nights</div>
                    <div class="val">{{ $hotelVoucher->nights ?? '-' }}</div>
                </div>
            </div>
        </div>

        <div class="grid">
            <div class="row">
                <div class="box" style="width: 35%;">
                    <div class="label">Hotel Confirmation #</div>
                    <div class="val">{{ $hotelVoucher->hotel_confirmation ?: '-' }}</div>
                </div>
                <div class="box" style="width: 65%;">
                    <div class="label">Notes / Special Instructions</div>
                    <div class="val">{{ $hotelVoucher->notes ?: '-' }}</div>
                </div>
            </div>
        </div>

        <div class="footer">
            <div class="sig-line">Prepared By / Signature</div>
            <div class="sig-line">Approved By</div>
        </div>
    </div>
</body>
</html>
