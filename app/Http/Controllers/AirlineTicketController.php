<?php

namespace App\Http\Controllers;

use App\Models\AirlineTicket;
use App\Models\TicketFlightSegment;
use App\Models\TicketPassenger;
use App\Models\TicketPayment;
use App\Models\TicketInvoice;
use App\Models\Airline;
use App\Models\Airport;
use App\Models\Customer;
use App\Models\B2bAgent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Str;

class AirlineTicketController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('permission:airline_tickets.view')->only(['dashboard', 'index', 'show', 'todayFlights', 'upcomingFlights', 'invoice', 'invoicePdf', 'printTicket']);
        $this->middleware('permission:airline_tickets.create')->only(['create', 'store', 'reissue']);
        $this->middleware('permission:airline_tickets.edit')->only(['edit', 'update']);
        $this->middleware('permission:airline_tickets.delete')->only(['destroy', 'cancel']);
        $this->middleware('permission:airline_tickets.payments')->only(['addPayment', 'destroyPayment']);
    }

    public function dashboard()
    {
        $today = now()->format('Y-m-d');
        
        $todayFlights = TicketFlightSegment::where('departure_date', $today)
            ->with(['ticket.passengers', 'airline', 'departureAirport', 'arrivalAirport'])
            ->get();
            
        $todayTickets = AirlineTicket::whereDate('created_at', $today)->count();
        $todaySales = AirlineTicket::whereDate('created_at', $today)->sum('amount_paid');
        $todayPending = AirlineTicket::whereDate('created_at', $today)->sum('amount_pending');
        
        $monthTickets = AirlineTicket::whereMonth('created_at', now()->month)->count();
        $monthRevenue = AirlineTicket::whereMonth('created_at', now()->month)->sum('total_fare');
        
        return view('airline_tickets.dashboard', compact('todayFlights', 'todayTickets', 'todaySales', 'todayPending', 'monthTickets', 'monthRevenue'));
    }

    public function todayFlights()
    {
        $today = now()->format('Y-m-d');
        $flights = TicketFlightSegment::where('departure_date', $today)
            ->with(['ticket.passengers', 'airline', 'departureAirport', 'arrivalAirport'])
            ->orderBy('departure_time')
            ->get();
            
        return view('airline_tickets.today_flights', compact('flights'));
    }

    public function upcomingFlights(Request $request)
    {
        $startDate = $request->input('start_date', now()->addDay()->format('Y-m-d'));
        $endDate = $request->input('end_date', now()->addDays(7)->format('Y-m-d'));
        
        $flights = TicketFlightSegment::whereBetween('departure_date', [$startDate, $endDate])
            ->with(['ticket.passengers', 'airline', 'departureAirport', 'arrivalAirport'])
            ->orderBy('departure_date')
            ->orderBy('departure_time')
            ->get();
            
        return view('airline_tickets.upcoming_flights', compact('flights', 'startDate', 'endDate'));
    }

    public function index(Request $request)
    {
        $query = AirlineTicket::with(['customer', 'b2bAgent', 'segments.airline', 'passengers']);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('ticket_number', 'like', "%{$search}%")
                  ->orWhere('pnr', 'like', "%{$search}%")
                  ->orWhereHas('customer', function ($cq) use ($search) {
                      $cq->where('name', 'like', "%{$search}%")
                         ->orWhere('phone', 'like', "%{$search}%");
                  })
                  ->orWhereHas('b2bAgent', function ($aq) use ($search) {
                      $aq->where('company_name', 'like', "%{$search}%")
                         ->orWhere('name', 'like', "%{$search}%");
                  });
            });
        }

        if ($request->filled('payment_status')) {
            $query->where('payment_status', $request->payment_status);
        }

        $tickets = $query->latest()->paginate(15);
        return view('airline_tickets.index', compact('tickets'));
    }

    public function create()
    {
        $this->syncClientsToCustomers();
        $customers = Customer::orderBy('name')->get();
        $b2bAgents = B2bAgent::orderBy('company_name')->get();
        $airlines = Airline::where('status', true)->get();
        $airports = Airport::where('status', true)->get();
        
        return view('airline_tickets.create', compact('customers', 'b2bAgents', 'airlines', 'airports'));
    }

    public function store(Request $request)
    {
        $ticketDate = $request->ticket_date ?? $request->issue_date ?? now()->format('Y-m-d');

        $officeParts = array_filter([
            $request->filled('office_ticket_from') ? 'Ticket From: ' . $request->office_ticket_from : null,
            $request->filled('office_airline') ? 'Airline: ' . $request->office_airline : null,
            $request->filled('office_provider') ? 'Provider: ' . $request->office_provider : null,
            $request->filled('office_cost') && (float)$request->office_cost > 0 ? 'Cost: ' . $request->office_cost : null,
        ]);
        $combinedNotes = trim(implode(' | ', array_filter([
            $request->notes,
            !empty($officeParts) ? '[Office Use] ' . implode(', ', $officeParts) : null,
        ])));

        // Add ticket
        $ticket = AirlineTicket::create([
            'ticket_number' => $request->ticket_number ?? 'TK-' . strtoupper(Str::random(6)),
            'customer_id' => $request->customer_id,
            'b2b_agent_id' => $request->b2b_agent_id,
            'pnr' => $request->pnr,
            'booking_reference' => $request->booking_reference,
            'ticket_date' => $ticketDate,
            'ticket_type' => $request->ticket_type,
            'route_type' => $request->route_type,
            'base_fare' => $request->office_cost ?? $request->base_fare ?? 0,
            'taxes' => $request->taxes ?? 0,
            'airline_charges' => $request->airline_charges ?? 0,
            'service_charges' => $request->service_charges ?? 0,
            'discount' => $request->discount ?? 0,
            'other_charges' => $request->other_charges ?? 0,
            'total_fare' => $request->total_fare ?? 0,
            'amount_paid' => 0,
            'amount_pending' => $request->total_fare ?? 0,
            'payment_status' => 'Pending',
            'ticket_status' => $request->ticket_status ?? 'Reserved',
            'notes' => $combinedNotes ?: null,
            'qr_token' => Str::random(40),
            'created_by' => auth()->id(),
        ]);

        // Add segments
        if ($request->has('segments')) {
            foreach ($request->segments as $index => $segment) {
                if (!empty($segment['airline_id']) || !empty($segment['flight_number'])) {
                    TicketFlightSegment::create(array_merge($segment, [
                        'ticket_id' => $ticket->id,
                        'segment_order' => $index,
                    ]));
                }
            }
        }

        // Add passengers
        if ($request->has('passengers')) {
            foreach ($request->passengers as $passenger) {
                if (!empty($passenger['passenger_name'])) {
                    TicketPassenger::create(array_merge($passenger, [
                        'ticket_id' => $ticket->id,
                    ]));
                }
            }
        }

        // Initial Payment
        if ($request->filled('amount_paid') && (float)$request->amount_paid > 0) {
            TicketPayment::create([
                'ticket_id' => $ticket->id,
                'payment_date' => $ticketDate,
                'amount' => (float)$request->amount_paid,
                'payment_method' => $request->payment_method ?? 'Cash',
                'received_by' => auth()->user()->name ?? 'Admin',
            ]);
        }

        // Recalculate and synchronize financials after initial payment
        $this->updateFinancials($ticket);

        // Generate Invoice
        TicketInvoice::create([
            'ticket_id' => $ticket->id,
            'invoice_number' => 'TKT-INV-' . str_pad($ticket->id, 6, '0', STR_PAD_LEFT),
            'invoice_date' => now()->format('Y-m-d'),
        ]);

        return redirect()->route('airline-tickets.show', $ticket->id)->with('success', 'Ticket created successfully.');
    }


    public function edit(AirlineTicket $ticket)
    {
        $this->syncClientsToCustomers();
        $ticket->load(['segments', 'passengers', 'payments', 'invoice', 'customer', 'b2bAgent']);
        $customers = Customer::orderBy('name')->get();
        $b2bAgents = B2bAgent::orderBy('company_name')->get();
        $airlines = Airline::where('status', true)->get();
        $airports = Airport::where('status', true)->get();

        return view('airline_tickets.edit', compact('ticket', 'customers', 'b2bAgents', 'airlines', 'airports'));
    }

    public function update(Request $request, AirlineTicket $ticket)
    {
        $request->validate([
            'ticket_status' => 'required|string',
            'pnr' => 'required|string|max:255',
            'ticket_date' => 'required|date',
            'ticket_number' => 'nullable|string|max:255',
            'booking_reference' => 'nullable|string|max:255',
            'ticket_type' => 'nullable|string|max:50',
            'route_type' => 'nullable|string|max:50',
            'client_type' => 'nullable|in:retail,b2b',
            'customer_id' => 'nullable|exists:customers,id',
            'b2b_agent_id' => 'nullable|exists:b2b_agents,id',
            'base_fare' => 'nullable|numeric|min:0',
            'taxes' => 'nullable|numeric|min:0',
            'airline_charges' => 'nullable|numeric|min:0',
            'service_charges' => 'nullable|numeric|min:0',
            'discount' => 'nullable|numeric|min:0',
            'other_charges' => 'nullable|numeric|min:0',
            'total_fare' => 'required|numeric|min:0',
            'notes' => 'nullable|string',
        ]);

        DB::transaction(function () use ($request, $ticket) {
            $updateData = [
                'ticket_status' => $request->ticket_status,
                'pnr' => strtoupper(trim($request->pnr)),
                'ticket_date' => $request->ticket_date,
                'base_fare' => $request->base_fare ?? 0,
                'taxes' => $request->taxes ?? 0,
                'total_fare' => $request->total_fare,
            ];

            if ($request->has('ticket_number')) {
                $updateData['ticket_number'] = $request->filled('ticket_number')
                    ? strtoupper(trim($request->ticket_number))
                    : $ticket->ticket_number;
            }
            if ($request->has('booking_reference')) {
                $updateData['booking_reference'] = $request->booking_reference;
            }
            if ($request->has('ticket_type')) {
                $updateData['ticket_type'] = $request->ticket_type;
            }
            if ($request->has('route_type')) {
                $updateData['route_type'] = $request->route_type;
            }
            if ($request->has('airline_charges')) {
                $updateData['airline_charges'] = $request->airline_charges ?? 0;
            }
            if ($request->has('service_charges')) {
                $updateData['service_charges'] = $request->service_charges ?? 0;
            }
            if ($request->has('discount')) {
                $updateData['discount'] = $request->discount ?? 0;
            }
            if ($request->has('other_charges')) {
                $updateData['other_charges'] = $request->other_charges ?? 0;
            }
            if ($request->has('notes')) {
                $updateData['notes'] = $request->notes;
            }

            if ($request->input('client_type') === 'b2b') {
                $updateData['customer_id'] = null;
                $updateData['b2b_agent_id'] = $request->b2b_agent_id ?: null;
            } elseif ($request->input('client_type') === 'retail') {
                $updateData['customer_id'] = $request->customer_id ?: null;
                $updateData['b2b_agent_id'] = null;
            } elseif ($request->has('customer_id') || $request->has('b2b_agent_id')) {
                $updateData['customer_id'] = $request->customer_id ?: null;
                $updateData['b2b_agent_id'] = $request->b2b_agent_id ?: null;
            }

            $ticket->update($updateData);

            // Replace flight segments when full edit form submits segments
            if ($request->has('segments_submitted') || $request->has('segments')) {
                $ticket->segments()->delete();
                $order = 0;
                foreach ($request->input('segments', []) as $segment) {
                    if (!empty($segment['airline_id']) || !empty($segment['flight_number'])) {
                        TicketFlightSegment::create([
                            'ticket_id' => $ticket->id,
                            'airline_id' => $segment['airline_id'] ?? null,
                            'flight_number' => strtoupper(trim((string) ($segment['flight_number'] ?? ''))),
                            'departure_airport_id' => $segment['departure_airport_id'] ?? null,
                            'arrival_airport_id' => $segment['arrival_airport_id'] ?? null,
                            'departure_date' => $segment['departure_date'] ?? null,
                            'departure_time' => $segment['departure_time'] ?? null,
                            'arrival_date' => $segment['arrival_date'] ?? null,
                            'arrival_time' => $segment['arrival_time'] ?? null,
                            'terminal' => $segment['terminal'] ?? null,
                            'cabin_class' => $segment['cabin_class'] ?? null,
                            'baggage_allowance' => $segment['baggage_allowance'] ?? null,
                            'meal' => $segment['meal'] ?? null,
                            'seat' => $segment['seat'] ?? null,
                            'flight_status' => $segment['flight_status'] ?? 'confirmed',
                            'segment_order' => $order++,
                        ]);
                    }
                }
            }

            // Replace passengers when full edit form submits passengers
            if ($request->has('passengers_submitted') || $request->has('passengers')) {
                $ticket->passengers()->delete();
                foreach ($request->input('passengers', []) as $passenger) {
                    if (!empty($passenger['passenger_name'])) {
                        TicketPassenger::create([
                            'ticket_id' => $ticket->id,
                            'customer_id' => $updateData['customer_id'] ?? $ticket->customer_id,
                            'passenger_name' => strtoupper(trim((string) $passenger['passenger_name'])),
                            'passenger_type' => $passenger['passenger_type'] ?? 'Adult',
                            'title' => $passenger['title'] ?? null,
                            'gender' => $passenger['gender'] ?? null,
                            'date_of_birth' => !empty($passenger['date_of_birth']) ? $passenger['date_of_birth'] : null,
                            'passport_number' => !empty($passenger['passport_number']) ? strtoupper(trim($passenger['passport_number'])) : null,
                            'passport_expiry' => !empty($passenger['passport_expiry']) ? $passenger['passport_expiry'] : null,
                            'nationality' => $passenger['nationality'] ?? null,
                            'ticket_number' => !empty($passenger['ticket_number']) ? strtoupper(trim($passenger['ticket_number'])) : null,
                            'frequent_flyer_number' => $passenger['frequent_flyer_number'] ?? null,
                            'seat' => $passenger['seat'] ?? null,
                            'baggage' => $passenger['baggage'] ?? null,
                            'meal' => $passenger['meal'] ?? null,
                            'special_request' => $passenger['special_request'] ?? null,
                        ]);
                    }
                }
            }

            // Optional new partial payment recorded right from edit screen
            if ($request->filled('add_payment_amount') && (float) $request->add_payment_amount > 0) {
                $ticket->refresh();
                $alreadyPaid = (float) $ticket->payments()->sum('amount');
                $remaining = max(0, (float) $ticket->total_fare - $alreadyPaid);
                $payAmount = min((float) $request->add_payment_amount, $remaining > 0 ? $remaining : (float) $request->add_payment_amount);
                if ($payAmount > 0) {
                    TicketPayment::create([
                        'ticket_id' => $ticket->id,
                        'payment_date' => $request->input('add_payment_date', now()->format('Y-m-d')),
                        'amount' => $payAmount,
                        'payment_method' => $request->input('add_payment_method', 'Cash'),
                        'reference_number' => $request->input('add_payment_reference'),
                        'received_by' => auth()->user()->name ?? 'Admin',
                        'notes' => $request->input('add_payment_notes'),
                    ]);
                }
            }

            $ticket->refresh();
            $this->updateFinancials($ticket);
        });

        return redirect()->route('airline-tickets.show', $ticket->id)->with('success', 'Ticket and all associated details updated successfully.');
    }

    public function destroy(AirlineTicket $ticket)
    {
        $ticket->delete();
        return redirect()->route('airline-tickets.index')->with('success', 'Ticket deleted successfully.');
    }


    public function show(AirlineTicket $ticket)
    {
        $ticket->load(['segments.airline', 'segments.departureAirport', 'segments.arrivalAirport', 'passengers', 'payments', 'invoice', 'customer', 'b2bAgent']);
        return view('airline_tickets.show', compact('ticket'));
    }
    
    public function invoice(AirlineTicket $ticket)
    {
        $ticket->load(['segments.airline', 'segments.departureAirport', 'segments.arrivalAirport', 'passengers', 'payments', 'invoice', 'customer', 'b2bAgent']);
        return view('airline_tickets.invoice', compact('ticket'));
    }

    public function invoicePdf(AirlineTicket $ticket)
    {
        $ticket->load(['segments.airline', 'segments.departureAirport', 'segments.arrivalAirport', 'passengers', 'payments', 'invoice', 'customer', 'b2bAgent']);
        $pdf = Pdf::loadView('airline_tickets.invoice_pdf', compact('ticket'));
        return $pdf->download('Invoice_' . $ticket->ticket_number . '.pdf');
    }

    public function printTicket(AirlineTicket $ticket)
    {
        $ticket->load(['segments.airline', 'segments.departureAirport', 'segments.arrivalAirport', 'passengers', 'payments', 'customer', 'b2bAgent']);
        return view('airline_tickets.print', compact('ticket'));
    }

    public function addPayment(Request $request, AirlineTicket $ticket)
    {
        $totalFare = (float) $ticket->total_fare;
        $alreadyPaid = (float) $ticket->payments()->sum('amount');
        $remaining = max(0, round($totalFare - $alreadyPaid, 2));

        if ($remaining <= 0) {
            return back()->with('error', 'This ticket invoice is already paid in full (Pending balance: Rs 0.00).');
        }

        $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01', 'max:' . $remaining],
            'payment_date' => 'required|date',
            'payment_method' => 'required|string|max:100',
            'reference_number' => 'nullable|string|max:150',
            'notes' => 'nullable|string|max:500',
        ], [
            'amount.max' => 'Payment amount cannot exceed the pending balance of Rs ' . number_format($remaining, 2) . '.',
        ]);

        TicketPayment::create([
            'ticket_id' => $ticket->id,
            'payment_date' => $request->payment_date,
            'amount' => (float) $request->amount,
            'payment_method' => $request->payment_method,
            'reference_number' => $request->reference_number,
            'received_by' => $request->received_by ?? (auth()->user()->name ?? 'Admin'),
            'notes' => $request->notes,
        ]);

        $ticket->refresh();
        $this->updateFinancials($ticket);

        $newPending = (float) $ticket->amount_pending;
        $msg = 'Payment of Rs ' . number_format((float) $request->amount, 2) . ' recorded. Pending balance: Rs ' . number_format($newPending, 2) . '.';

        return back()->with('success', $msg);
    }

    public function destroyPayment(AirlineTicket $ticket, TicketPayment $payment)
    {
        abort_unless((int) $payment->ticket_id === (int) $ticket->id, 404);

        $amount = (float) $payment->amount;
        $payment->delete();

        $ticket->refresh();
        $this->updateFinancials($ticket);

        return back()->with('success', 'Payment of Rs ' . number_format($amount, 2) . ' removed. Updated pending balance: Rs ' . number_format((float) $ticket->amount_pending, 2) . '.');
    }
    
    public function cancel(AirlineTicket $ticket)
    {
        $ticket->update(['ticket_status' => 'Cancelled']);
        return back()->with('success', 'Ticket cancelled successfully.');
    }
    
    public function reissue(AirlineTicket $ticket)
    {
        $ticket->update(['ticket_status' => 'Reissued']);
        return back()->with('success', 'Ticket marked as reissued.');
    }
    
    public function verify($token)
    {
        $ticket = AirlineTicket::where('qr_token', $token)
            ->with(['segments.airline', 'segments.departureAirport', 'segments.arrivalAirport', 'passengers'])
            ->firstOrFail();
            
        return view('airline_tickets.verify', compact('ticket'));
    }

    private function updateFinancials(AirlineTicket $ticket)
    {
        $calculatedFare = (float)$ticket->base_fare + (float)$ticket->taxes + (float)$ticket->airline_charges + (float)$ticket->service_charges + (float)$ticket->other_charges - (float)$ticket->discount;
        $totalFare = (float)$ticket->total_fare > 0 ? (float)$ticket->total_fare : $calculatedFare;
        $totalPaid = (float)$ticket->payments()->sum('amount');
        $amountPending = max(0, $totalFare - $totalPaid);
        
        $status = 'Pending';
        if ($totalPaid > 0 && $totalPaid < $totalFare) {
            $status = 'Partial';
        } elseif ($totalPaid >= $totalFare && $totalFare > 0) {
            $status = 'Paid';
        }

        $ticket->update([
            'total_fare' => $totalFare,
            'amount_paid' => $totalPaid,
            'amount_pending' => $amountPending,
            'payment_status' => $status,
        ]);
    }

    private function syncClientsToCustomers(): void
    {
        foreach (\App\Models\Client::all() as $client) {
            $exists = Customer::where(function ($q) use ($client) {
                if (!empty($client->email)) {
                    $q->where('email', $client->email);
                } elseif (!empty($client->phone)) {
                    $q->where('phone', $client->phone);
                } else {
                    $q->where('name', $client->name);
                }
            })->exists();

            if (!$exists) {
                Customer::create([
                    'customer_code' => 'CUST-CL-' . str_pad($client->id, 4, '0', STR_PAD_LEFT),
                    'name' => $client->name ?: $client->company_name,
                    'phone' => $client->phone ?: $client->mobile,
                    'whatsapp' => $client->mobile ?: $client->phone,
                    'email' => $client->email,
                    'cnic' => $client->cnic,
                    'address' => $client->address,
                    'city' => $client->city,
                    'country' => $client->country,
                    'notes' => $client->company_name ? 'Company: ' . $client->company_name : null,
                ]);
            }
        }
    }
}
