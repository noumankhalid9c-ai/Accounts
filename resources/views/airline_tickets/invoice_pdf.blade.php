<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>E-Ticket / Invoice - {{ $ticket->pnr }}</title>
    <style>
        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            font-size: 13px;
            line-height: 1.4;
            color: #333;
            margin: 0;
            padding: 20px;
        }
        .header {
            width: 100%;
            border-bottom: 2px solid #2b2c68;
            padding-bottom: 10px;
            margin-bottom: 20px;
        }
        .header table {
            width: 100%;
        }
        .company-name {
            font-size: 24px;
            font-weight: bold;
            color: #2b2c68;
        }
        .company-details {
            font-size: 11px;
            color: #666;
        }
        .doc-title {
            font-size: 20px;
            font-weight: bold;
            text-align: right;
            color: #484baf;
        }
        .info-section {
            width: 100%;
            margin-bottom: 20px;
        }
        .info-table {
            width: 100%;
            border-collapse: collapse;
        }
        .info-table td {
            vertical-align: top;
            padding: 4px 8px;
        }
        .box {
            border: 1px solid #ddd;
            border-radius: 4px;
            padding: 10px;
            background-color: #f9f9f9;
        }
        .section-title {
            font-size: 14px;
            font-weight: bold;
            color: #2b2c68;
            border-bottom: 1px solid #ddd;
            padding-bottom: 5px;
            margin-top: 20px;
            margin-bottom: 10px;
        }
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        .data-table th {
            background-color: #2b2c68;
            color: white;
            padding: 8px;
            text-align: left;
            font-size: 12px;
        }
        .data-table td {
            padding: 8px;
            border-bottom: 1px solid #eee;
            font-size: 12px;
        }
        .totals-table {
            width: 100%;
            border-collapse: collapse;
        }
        .totals-table td {
            padding: 6px 8px;
            border-bottom: 1px solid #eee;
        }
        .totals-table .total-row {
            font-weight: bold;
            background-color: #f2f2f2;
        }
        .qr-code {
            text-align: center;
            margin-top: 20px;
        }
        .footer {
            margin-top: 40px;
            font-size: 10px;
            text-align: center;
            color: #999;
            border-top: 1px solid #eee;
            padding-top: 10px;
        }
    </style>
</head>
<body>

    <div class="header">
        <table>
            <tr>
                <td width="60%">
                    @if(extension_loaded('gd') && file_exists(public_path('MADINA-LOGO-3.png')))
                        <img src="{{ public_path('MADINA-LOGO-3.png') }}" style="max-height: 60px; float: left; margin-right: 15px;" alt="Logo">
                    @endif
                    <div style="float: left;">
                        <div class="company-name">Madina Shareef Travels & Tours</div>
                        <div class="company-details">
                            211A- GT Road Opposite Brains Baghbanpura, Lahore<br>
                            Phone: +92 300 1234567 | Email: info@madinashareeftravels.pk
                        </div>
                    </div>
                </td>
                <td width="40%" style="text-align: right;">
                    <div class="doc-title">E-TICKET / INVOICE</div>
                    <div style="margin-top: 5px;">
                        <strong>Date:</strong> {{ \Carbon\Carbon::now()->format('d M Y') }}<br>
                        <strong>Invoice #:</strong> {{ $ticket->invoice->invoice_number ?? ('INV-TKT-' . str_pad($ticket->id, 5, '0', STR_PAD_LEFT)) }}<br>
                        <strong>Status:</strong> {{ ucfirst($ticket->ticket_status) }}<br>
                        <strong>Payment:</strong> {{ strtoupper($ticket->payment_status ?? 'Pending') }}
                    </div>
                </td>
            </tr>
        </table>
    </div>

    <div class="info-section">
        <table class="info-table">
            <tr>
                <td width="50%" class="box">
                    <strong>Billed To:</strong><br>
                    @if($ticket->customer_id && $ticket->customer)
                        {{ $ticket->customer->name }}<br>
                        Phone: {{ $ticket->customer->phone ?? 'N/A' }}
                    @elseif($ticket->b2b_agent_id && $ticket->b2bAgent)
                        {{ $ticket->b2bAgent->company_name ?: $ticket->b2bAgent->name }} (B2B)<br>
                        Phone: {{ $ticket->b2bAgent->contact ?? 'N/A' }}
                    @else
                        {{ $ticket->passengers->first()->passenger_name ?? 'Direct Client' }}
                    @endif
                </td>
                <td width="50%" class="box" style="margin-left: 10px;">
                    <strong>Booking Reference:</strong><br>
                    <span style="font-size: 20px; font-weight: bold;">{{ $ticket->pnr }}</span><br>
                    <strong>Issue Date:</strong> {{ $ticket->ticket_date ? \Carbon\Carbon::parse($ticket->ticket_date)->format('d M Y') : now()->format('d M Y') }}
                </td>
            </tr>
        </table>
    </div>

    <div class="section-title">PASSENGER DETAILS</div>
    <table class="data-table">
        <thead>
            <tr>
                <th>Passenger Name</th>
                <th>Type</th>
                <th>Ticket Number</th>
            </tr>
        </thead>
        <tbody>
            @foreach($ticket->passengers as $pax)
            <tr>
                <td><strong>{{ $pax->passenger_name }}</strong></td>
                <td>{{ $pax->passenger_type }}</td>
                <td>{{ $pax->ticket_number ?? 'TBA' }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <div class="section-title">FLIGHT ITINERARY</div>
    <table class="data-table">
        <thead>
            <tr>
                <th>Flight</th>
                <th>Departure</th>
                <th>Arrival</th>
            </tr>
        </thead>
        <tbody>
            @foreach($ticket->segments as $seg)
            <tr>
                <td>
                    <strong>{{ $seg->airline->name ?? '' }}</strong><br>
                    Flight: {{ $seg->flight_number }}
                </td>
                <td>
                    <strong>{{ $seg->departureAirport->iata_code ?? '' }} - {{ $seg->departureAirport->city ?? '' }}</strong><br>
                    Date: {{ \Carbon\Carbon::parse($seg->departure_date)->format('d M Y') }}<br>
                    Time: {{ \Carbon\Carbon::parse($seg->departure_time)->format('H:i') }}
                </td>
                <td>
                    <strong>{{ $seg->arrivalAirport->iata_code ?? '' }} - {{ $seg->arrivalAirport->city ?? '' }}</strong><br>
                    Date: {{ \Carbon\Carbon::parse($seg->arrival_date)->format('d M Y') }}<br>
                    Time: {{ \Carbon\Carbon::parse($seg->arrival_time)->format('H:i') }}
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>

    @if($ticket->payments && $ticket->payments->count() > 0)
    <div class="section-title">PAYMENT / INSTALLMENT HISTORY</div>
    <table class="data-table">
        <thead>
            <tr>
                <th>Date</th>
                <th>Method</th>
                <th>Reference</th>
                <th>Notes</th>
                <th style="text-align: right;">Amount</th>
            </tr>
        </thead>
        <tbody>
            @foreach($ticket->payments as $pay)
            <tr>
                <td>{{ \Carbon\Carbon::parse($pay->payment_date)->format('d M Y') }}</td>
                <td>{{ ucwords(str_replace('_', ' ', (string) $pay->payment_method)) }}</td>
                <td>{{ $pay->reference_number ?? '-' }}</td>
                <td>{{ $pay->notes ?? '-' }}</td>
                <td align="right">PKR {{ number_format((float)$pay->amount, 2) }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
    @endif

    <div class="section-title">FINANCIAL SUMMARY</div>
    <table style="width: 100%;">
        <tr>
            <td width="50%"></td>
            <td width="50%">
                <table class="totals-table">
                    <tr>
                        <td>Ticket Total Amount:</td>
                        <td align="right">PKR {{ number_format((float)$ticket->total_fare, 2) }}</td>
                    </tr>
                    <tr>
                        <td>Amount Paid:</td>
                        <td align="right" style="color: #009900;">PKR {{ number_format((float)$ticket->amount_paid, 2) }}</td>
                    </tr>
                    <tr class="total-row">
                        <td>Pending Balance Due:</td>
                        <td align="right" style="color: {{ (float)$ticket->amount_pending > 0 ? '#cc0000' : '#009900' }}">
                            PKR {{ number_format((float)$ticket->amount_pending, 2) }}
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <div class="footer">
        This is a computer generated invoice/e-ticket and does not require a physical signature.<br>
        Thank you for choosing Madina Shareef Travels & Tours!
    </div>

</body>
</html>
