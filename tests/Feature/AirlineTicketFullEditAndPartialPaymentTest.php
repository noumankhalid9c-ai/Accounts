<?php

namespace Tests\Feature;

use App\Models\Airline;
use App\Models\AirlineTicket;
use App\Models\Airport;
use App\Models\B2bAgent;
use App\Models\Customer;
use App\Models\TicketPayment;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class AirlineTicketFullEditAndPartialPaymentTest extends TestCase
{
    use DatabaseTransactions;

    protected User $admin;
    protected int $airlineId;
    protected int $depAirportId;
    protected int $arrAirportId;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::where('email', 'admin@madinashareef.com')->first() ?: User::first();
        $this->airlineId = (int) Airline::first()->id;
        $airports = Airport::take(2)->get();
        $this->depAirportId = (int) $airports[0]->id;
        $this->arrAirportId = (int) ($airports[1]->id ?? $airports[0]->id);
    }

    public function test_full_ticket_edit_updates_all_fields_segments_and_passengers(): void
    {
        $customer = Customer::create([
            'customer_code' => 'CUST-TEST-1',
            'name' => 'Muhammad Ali',
            'phone' => '+92 300 1112233',
        ]);

        $agent = B2bAgent::create([
            'name' => 'Al-Haram Travel Partner',
            'company_name' => 'Al-Haram B2B Agency',
            'contact' => '+92 321 7778899',
            'status' => 'active',
        ]);

        // Create ticket via POST /airline-tickets
        $createResp = $this->actingAs($this->admin)->post(route('airline-tickets.store'), [
            'customer_id' => $customer->id,
            'ticket_number' => '214-1111111111',
            'pnr' => 'ABC123',
            'booking_reference' => 'REF-OLD',
            'ticket_date' => '2026-12-14',
            'ticket_type' => 'one_way',
            'route_type' => 'international',
            'ticket_status' => 'Reserved',
            'base_fare' => 40000,
            'taxes' => 10000,
            'total_fare' => 50000,
            'amount_paid' => 20000,
            'payment_method' => 'Cash',
            'segments' => [
                [
                    'airline_id' => $this->airlineId,
                    'flight_number' => 'PK-701',
                    'departure_airport_id' => $this->depAirportId,
                    'arrival_airport_id' => $this->arrAirportId,
                    'departure_date' => '2026-12-20',
                    'departure_time' => '10:00',
                    'arrival_date' => '2026-12-20',
                    'arrival_time' => '14:00',
                ],
            ],
            'passengers' => [
                [
                    'passenger_name' => 'ALI MUHAMMAD',
                    'passenger_type' => 'Adult',
                    'ticket_number' => '214-1111111111',
                ],
            ],
        ]);

        $ticket = AirlineTicket::where('pnr', 'ABC123')->firstOrFail();
        $createResp->assertRedirect(route('airline-tickets.show', $ticket->id));

        // Verify edit page loads all sections
        $this->actingAs($this->admin)
            ->get(route('airline-tickets.edit', $ticket->id))
            ->assertOk()
            ->assertSee('Edit Airline Ticket #' . $ticket->id)
            ->assertSee('Flight Segments')
            ->assertSee('Passengers')
            ->assertSee('ABC123');

        // Submit full ticket update: switch to B2B Agent, update all charges, 2 segments, 2 passengers
        $updateResp = $this->actingAs($this->admin)->put(route('airline-tickets.update', $ticket->id), [
            'client_type' => 'b2b',
            'b2b_agent_id' => $agent->id,
            'ticket_number' => '214-9999999999',
            'pnr' => 'XYZ999',
            'booking_reference' => 'REF-UPDATED',
            'ticket_date' => '2026-12-15',
            'ticket_type' => 'return',
            'route_type' => 'domestic',
            'ticket_status' => 'Issued',
            'notes' => 'Updated return itinerary with VIP seat',
            'base_fare' => 45000,
            'taxes' => 8000,
            'airline_charges' => 2000,
            'service_charges' => 5000,
            'other_charges' => 1000,
            'discount' => 1000,
            'total_fare' => 60000,
            'segments_submitted' => '1',
            'passengers_submitted' => '1',
            'segments' => [
                [
                    'airline_id' => $this->airlineId,
                    'flight_number' => 'PK-702',
                    'departure_airport_id' => $this->depAirportId,
                    'arrival_airport_id' => $this->arrAirportId,
                    'departure_date' => '2026-12-22',
                    'departure_time' => '09:30',
                    'arrival_date' => '2026-12-22',
                    'arrival_time' => '13:30',
                    'cabin_class' => 'Business',
                    'baggage_allowance' => '40 KG',
                    'terminal' => 'T1',
                    'seat' => '2A',
                    'meal' => 'VIP Meal',
                    'flight_status' => 'confirmed',
                ],
                [
                    'airline_id' => $this->airlineId,
                    'flight_number' => 'PK-703',
                    'departure_airport_id' => $this->arrAirportId,
                    'arrival_airport_id' => $this->depAirportId,
                    'departure_date' => '2026-12-30',
                    'departure_time' => '16:00',
                    'arrival_date' => '2026-12-30',
                    'arrival_time' => '20:00',
                    'cabin_class' => 'Business',
                    'baggage_allowance' => '40 KG',
                    'flight_status' => 'confirmed',
                ],
            ],
            'passengers' => [
                [
                    'passenger_name' => 'ALI MUHAMMAD',
                    'passenger_type' => 'Adult',
                    'ticket_number' => '214-9999999999',
                    'passport_number' => 'PK112233',
                    'gender' => 'male',
                    'nationality' => 'Pakistani',
                    'seat' => '2A',
                ],
                [
                    'passenger_name' => 'FATIMA ALI',
                    'passenger_type' => 'Child',
                    'ticket_number' => '214-9999999998',
                    'passport_number' => 'PK445566',
                    'gender' => 'female',
                    'nationality' => 'Pakistani',
                    'seat' => '2B',
                ],
            ],
        ]);

        $updateResp->assertRedirect(route('airline-tickets.show', $ticket->id));

        $ticket->refresh();
        $this->assertNull($ticket->customer_id);
        $this->assertSame($agent->id, (int) $ticket->b2b_agent_id);
        $this->assertSame('214-9999999999', $ticket->ticket_number);
        $this->assertSame('XYZ999', $ticket->pnr);
        $this->assertSame('REF-UPDATED', $ticket->booking_reference);
        $this->assertSame('return', $ticket->ticket_type);
        $this->assertSame('domestic', $ticket->route_type);
        $this->assertSame('Issued', $ticket->ticket_status);
        $this->assertSame('Updated return itinerary with VIP seat', $ticket->notes);
        $this->assertEquals(60000.00, (float) $ticket->total_fare);
        $this->assertEquals(20000.00, (float) $ticket->amount_paid);
        $this->assertEquals(40000.00, (float) $ticket->amount_pending);
        $this->assertSame('Partial', $ticket->payment_status);

        $this->assertCount(2, $ticket->segments);
        $this->assertSame('PK-702', $ticket->segments[0]->flight_number);
        $this->assertSame('Business', $ticket->segments[0]->cabin_class);
        $this->assertSame('PK-703', $ticket->segments[1]->flight_number);

        $this->assertCount(2, $ticket->passengers);
        $this->assertSame('FATIMA ALI', $ticket->passengers[1]->passenger_name);
        $this->assertSame('PK445566', $ticket->passengers[1]->passport_number);
    }

    public function test_partial_payment_logic_50000_minus_20000_equals_30000_pending_on_invoice(): void
    {
        $customer = Customer::create([
            'customer_code' => 'CUST-PAY-1',
            'name' => 'Haji Bilal',
            'phone' => '+92 300 4445566',
        ]);

        // Create a Rs 50,000 ticket with Rs 20,000 initial payment
        $this->actingAs($this->admin)->post(route('airline-tickets.store'), [
            'customer_id' => $customer->id,
            'pnr' => 'PART50K',
            'ticket_date' => '2026-12-14',
            'ticket_status' => 'Issued',
            'base_fare' => 40000,
            'taxes' => 10000,
            'total_fare' => 50000,
            'amount_paid' => 20000,
            'payment_method' => 'Cash',
        ]);

        $ticket = AirlineTicket::where('pnr', 'PART50K')->firstOrFail();

        $this->assertEquals(50000.00, (float) $ticket->total_fare);
        $this->assertEquals(20000.00, (float) $ticket->amount_paid);
        $this->assertEquals(30000.00, (float) $ticket->amount_pending);
        $this->assertSame('Partial', $ticket->payment_status);

        // Ticket Invoice must accurately show Paid 20,000, Pending 30,000 & PARTIAL PAYMENT
        $this->actingAs($this->admin)
            ->get(route('airline-tickets.invoice', $ticket->id))
            ->assertOk()
            ->assertSee('PARTIAL PAYMENT')
            ->assertSee('50,000.00')
            ->assertSee('20,000.00')
            ->assertSee('30,000.00')
            ->assertSee('Add Partial Payment');

        // Overpaying (> 30,000 pending) must fail validation and NOT corrupt balances
        $this->actingAs($this->admin)
            ->post(route('airline-tickets.payments.store', $ticket->id), [
                'amount' => 35000,
                'payment_date' => '2026-12-14',
                'payment_method' => 'Cash',
            ])
            ->assertSessionHasErrors('amount');

        $ticket->refresh();
        $this->assertEquals(30000.00, (float) $ticket->amount_pending);

        // Pay remaining Rs 30,000 from invoice
        $this->actingAs($this->admin)
            ->post(route('airline-tickets.payments.store', $ticket->id), [
                'amount' => 30000,
                'payment_date' => '2026-12-14',
                'payment_method' => 'Bank Transfer',
                'reference_number' => 'IBFT-9988',
            ])
            ->assertSessionHas('success');

        $ticket->refresh();
        $this->assertEquals(50000.00, (float) $ticket->amount_paid);
        $this->assertEquals(0.00, (float) $ticket->amount_pending);
        $this->assertSame('Paid', $ticket->payment_status);

        $this->actingAs($this->admin)
            ->get(route('airline-tickets.invoice', $ticket->id))
            ->assertOk()
            ->assertSee('PAID IN FULL')
            ->assertSee('IBFT-9988');

        // Delete the 2nd installment -> reverts cleanly back to Paid 20,000 / Pending 30,000
        $secondPayment = TicketPayment::where('ticket_id', $ticket->id)
            ->where('reference_number', 'IBFT-9988')
            ->firstOrFail();

        $this->actingAs($this->admin)
            ->delete(route('airline-tickets.payments.destroy', [$ticket->id, $secondPayment->id]))
            ->assertSessionHas('success');

        $ticket->refresh();
        $this->assertEquals(20000.00, (float) $ticket->amount_paid);
        $this->assertEquals(30000.00, (float) $ticket->amount_pending);
        $this->assertSame('Partial', $ticket->payment_status);
    }
}
