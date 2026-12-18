<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hotel Voucher - {{ $hotelVoucher->voucher_number }}</title>
    <style>
        body { font-family: Arial, Helvetica, sans-serif; color: #111827; margin: 0; padding: 16px; background: #fff; font-size: 12px; }
        .no-print { text-align: center; margin-bottom: 14px; }
        .btn-print { background: #1d4ed8; color: #fff; border: none; padding: 8px 18px; border-radius: 6px; cursor: pointer; font-size: 13px; margin-right: 6px; }
        .btn-close { background: #f3f4f6; color: #111827; border: 1px solid #d1d5db; padding: 8px 18px; border-radius: 6px; cursor: pointer; font-size: 13px; }
        .container { max-width: 960px; margin: 0 auto; }
        .header-row { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 10px; }
        .brand-left { display: flex; align-items: center; gap: 14px; }
        .company-title { font-size: 17px; font-weight: bold; color: #1e3a8a; margin: 0 0 6px 0; }
        .meta-grid { display: grid; grid-template-columns: 110px 140px; row-gap: 3px; font-size: 11px; }
        .address-right { text-align: right; font-size: 11px; line-height: 1.5; }
        .info-bar { display: table; width: 100%; border-collapse: collapse; margin-bottom: 8px; border: 1px solid #9ca3af; }
        .info-bar td { padding: 5px 10px; font-size: 12px; border: 1px solid #9ca3af; }
        .vou-badge { background: #15803d; color: #fff; font-weight: bold; text-align: center; }
        .section-hdr { background: #0f3a7d; color: #fff; text-align: center; font-weight: bold; padding: 5px; font-size: 12px; letter-spacing: 0.4px; }
        table.data-table { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
        table.data-table th { background: #1e40af; color: #fff; font-size: 11px; padding: 5px 6px; border: 1px solid #9ca3af; text-align: center; }
        table.data-table td { font-size: 11px; padding: 6px; border: 1px solid #9ca3af; text-align: center; }
        .total-nights-row { text-align: right; font-size: 11px; margin-bottom: 10px; }
        .total-nights-box { display: inline-block; border: 1px solid #9ca3af; padding: 2px 12px; font-weight: bold; margin-left: 6px; }
        .comments-box { border: 1px solid #9ca3af; padding: 8px 10px; margin-bottom: 14px; }
        .comments-title { font-weight: bold; color: #1e3a8a; font-size: 11px; margin-bottom: 4px; }
        .urdu-notes { direction: rtl; text-align: right; font-family: 'Jameel Noori Nastaleeq', 'Noto Nastaliq Urdu', Arial, sans-serif; font-size: 12px; line-height: 1.9; color: #1f2937; }
        @media print {
            body { padding: 0; }
            .no-print { display: none; }
        }
    </style>
</head>
<body>
    <div class="no-print">
        <button class="btn-print" onclick="window.print()">Print Voucher</button>
        <button class="btn-close" onclick="window.close()">Close</button>
    </div>

    <div class="container">
        <div class="header-row">
            <div class="brand-left">
                <img src="{{ asset('MADINA-LOGO-3.png') }}" style="height: 60px; max-width: 100%; object-fit: contain;" alt="Logo">
                <div>
                    <h1 class="company-title">MADINA SHAREEF TRAVELS &amp; TOURS</h1>
                    <div class="meta-grid">
                        <span>Voucher Date:</span><strong>{{ $hotelVoucher->voucher_date ? $hotelVoucher->voucher_date->format('d/m/y') : '-' }}</strong>
                        <span>Rooms:</span><strong>{{ $hotelVoucher->rooms_count ?? 1 }}</strong>
                        <span>PAX:</span><strong>{{ $hotelVoucher->pax }}</strong>
                    </div>
                </div>
            </div>
            <div class="address-right">
                <div>Address: 211A- GT Road Opposite Brains Baghbanpura, Lahore</div>
                <div>Whats APP: <strong>{{ $hotelVoucher->whatsapp ?: 'N/A' }}</strong></div>
            </div>
        </div>

        <table class="info-bar">
            <tr>
                <td style="width: 35%;"><span style="color:#15803d; font-weight:bold;">F.Head</span> &nbsp; <strong>{{ $hotelVoucher->guest_name }}</strong></td>
                <td class="vou-badge" style="width: 30%;">{{ $hotelVoucher->voucher_number }}</td>
                <td style="width: 35%; text-align:right;">Hotel Voucher</td>
            </tr>
        </table>

        <div class="section-hdr">ACCOMMODATION</div>
        <table class="data-table">
            <thead>
                <tr>
                    <th>City</th>
                    <th>Hotel Name</th>
                    <th>View</th>
                    <th>Meal</th>
                    <th>Conf#</th>
                    <th>Room Type</th>
                    <th>Checkin</th>
                    <th>Checkout</th>
                    <th>Nights</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>{{ $hotelVoucher->city ?: '-' }}</td>
                    <td><strong>{{ $hotelVoucher->hotel_name }}</strong></td>
                    <td>{{ $hotelVoucher->view_type ?: '-' }}</td>
                    <td>{{ $hotelVoucher->meal_plan ?: '-' }}</td>
                    <td>{{ $hotelVoucher->hotel_confirmation ?: '-' }}</td>
                    <td>{{ $hotelVoucher->room_type ?: '-' }}</td>
                    <td>{{ $hotelVoucher->check_in_date ? $hotelVoucher->check_in_date->format('d-m-y') : '-' }}</td>
                    <td>{{ $hotelVoucher->check_out_date ? $hotelVoucher->check_out_date->format('d-m-y') : '-' }}</td>
                    <td>{{ $hotelVoucher->nights ?? '-' }}</td>
                </tr>
            </tbody>
        </table>

        <div class="total-nights-row">
            Total Nights: <span class="total-nights-box">{{ $hotelVoucher->nights ?? 0 }}</span>
        </div>

        <div class="comments-box">
            <div class="comments-title">COMMENTS / REMARKS:</div>
            <div>{{ $hotelVoucher->notes ?: 'None' }}</div>
        </div>

        <div class="urdu-notes">
            <strong>ضروری ہدایات:-</strong><br>
            * ہوٹل میں چیک ان اور چیک آؤٹ کا وقت ظہر 2 بجے ہے۔ جبکہ مدینہ میں ہوٹل خالی اور صفائی کی صورت میں کچھ دیر انتظار کرنا پڑ سکتا ہے۔<br>
            * معتمرین ووچر پر درج شیڈول یا ادارے کے سٹاف کی طرف سے دیئے گئے اوقات پر عمل کرنے کے پابند ہونگے۔<br>
            * کسی بھی پریشانی کی صورت میں عازمین ووچر پر درج شدہ سعودی سٹاف کے نمبرز پر رابطہ کریں۔
        </div>
    </div>
</body>
</html>
