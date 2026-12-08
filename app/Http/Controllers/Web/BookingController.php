<?php

namespace App\Http\Controllers\Web;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\BookingRate;
use App\Models\SimulatedPayment;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\ShipmentOrder;
use App\Services\BookingService;
use App\Services\ShipmentService;
use App\Services\AuditLogService;
use Carbon\CarbonImmutable;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class BookingController extends Controller
{
    public function index(Request $request)
    {
        $query = ShipmentOrder::query();
        $summary = null;
        if ($request->user()->role === UserRole::CUSTOMER) {
            $query->where('customer_id', $request->user()->id);
        } else {
            $method = $request->validate(['method' => ['nullable', Rule::in(array_keys(SimulatedPayment::METHODS))]])['method'] ?? null;
            if ($method) {
                $query->whereHas('latestPayment', fn ($payment) => $payment->where('method', $method));
            }
            $summary = (clone $query)->selectRaw(
                "case when payment_status <> 'PAID' and payment_due_at < ? then 'EXPIRED' else payment_status end as state, count(*) as quantity, sum(total_idr) as amount",
                [now()]
            )->groupBy('state')->get()->keyBy('state');
        }
        $orders = $query->with(['customer', 'shipment', 'latestPayment'])->latest()->paginate(15)->withQueryString();
        return response()->view('bookings.index', compact('orders', 'summary'))->header('Cache-Control', 'private, no-store');
    }

    public function create(Request $request)
    {
        abort_unless($request->user()->role === UserRole::CUSTOMER, 403);
        $saved = $request->session()->get('booking_quote');
        $current = $saved && $request->query('quote') === $saved['token'] && $saved['expires'] >= now()->timestamp
            && ! $request->session()->has('errors');
        return response()->view('bookings.create', ['locations' => Location::where('is_active', true)->orderBy('country')->orderBy('city')->get(),
            'input' => $current ? $saved['input'] : $request->old(), 'preview' => $current ? $saved['quote'] : null,
            'token' => $current ? $saved['token'] : null])->header('Cache-Control', 'private, no-store');
    }

    public function quote(Request $request, BookingService $service)
    {
        abort_unless($request->user()->role === UserRole::CUSTOMER, 403);
        $data = $request->validate([
            'booking_rate_id' => ['nullable', 'integer', 'exists:booking_rates,id'],
            'origin_location_id' => ['required_without:booking_rate_id', 'integer', Rule::exists('locations', 'id')->where('is_active', true)],
            'destination_location_id' => ['required_without:booking_rate_id', 'different:origin_location_id', 'integer', Rule::exists('locations', 'id')->where('is_active', true)],
            'transport_mode' => ['required_without:booking_rate_id', Rule::in(['AIR', 'SEA', 'LAND'])],
            'sender_name' => ['required', 'string', 'max:100'], 'sender_phone' => ['required', 'string', 'max:30'],
            'pickup_address' => ['required', 'string', 'max:500'],
            'recipient_name' => ['required', 'string', 'max:100'], 'recipient_phone' => ['required', 'string', 'max:30'],
            'delivery_address' => ['required', 'string', 'max:500'], 'cargo' => ['required', 'string', 'max:255'],
            'weight_kg' => ['required', 'numeric', 'min:0.01', 'max:1000', 'decimal:0,2'],
            'length_cm' => ['required', 'integer', 'between:1,200'], 'width_cm' => ['required', 'integer', 'between:1,200'],
            'height_cm' => ['required', 'integer', 'between:1,200'], 'packing' => ['sometimes', 'boolean'],
        ]);
        $rate = ! empty($data['booking_rate_id']) ? BookingRate::findOrFail($data['booking_rate_id'])
            : $service->resolveRate(Location::findOrFail($data['origin_location_id']),
                Location::findOrFail($data['destination_location_id']), $data['transport_mode']);
        $data['booking_rate_id'] = $rate->id;
        $preview = $service->quote($rate, $data);
        $token = (string) Str::uuid();
        $request->session()->put('booking_quote', ['token' => $token, 'input' => $data, 'quote' => $preview, 'expires' => now()->addMinutes(30)->timestamp]);
        return redirect()->route('orders.create', ['quote' => $token]);
    }

    public function store(Request $request, BookingService $service)
    {
        abort_unless($request->user()->role === UserRole::CUSTOMER, 403);
        $data = $request->validate(['quote_token' => ['required', 'uuid']]);
        $existing = ShipmentOrder::where('customer_id', $request->user()->id)->where('quote_token', $data['quote_token'])->first();
        if ($existing) return redirect()->route('orders.show', $existing);
        $quote = $request->session()->get('booking_quote');
        if (! $quote || $quote['token'] !== $data['quote_token'] || $quote['expires'] < now()->timestamp) {
            throw ValidationException::withMessages(['quote' => 'Your quote expired or was replaced. Please calculate a new quote.']);
        }
        $order = $service->create($request->user(), $quote['token'], $quote['input'], $quote['quote']);
        $request->session()->forget('booking_quote');
        return redirect()->route('orders.show', $order)->with('notice', 'Order created. Choose a payment method to continue.');
    }

    private function authorizeOrder(Request $request, ShipmentOrder $order): void
    {
        abort_if($request->user()->role === UserRole::CUSTOMER && $order->customer_id !== $request->user()->id, 404);
    }

    public function show(Request $request, ShipmentOrder $order)
    {
        $this->authorizeOrder($request, $order);
        $order->load(['payments' => fn ($q) => $q->latest('id'), 'shipment', 'customer']);
        return response()->view('bookings.show', ['order' => $order,
            'carriers' => $request->user()->role === UserRole::CUSTOMER ? collect() : Carrier::where('is_active', true)->orderBy('name')->get(),
            'paymentToken' => (string) Str::uuid()])->header('Cache-Control', 'private, no-store');
    }

    public function pay(Request $request, ShipmentOrder $order, BookingService $service)
    {
        $this->authorizeOrder($request, $order);
        $data = $request->validate(['outcome' => ['sometimes', Rule::in(['PAID', 'FAILED', 'EXPIRED'])],
            'method' => ['required', Rule::in(array_keys(SimulatedPayment::METHODS))], 'idempotency_key' => ['required', 'uuid']]);
        $service->pay($order, $request->user(), $data + ['outcome' => 'PAID']);
        return redirect()->route('orders.show', $order);
    }

    public function fulfill(Request $request, ShipmentOrder $order, BookingService $service, ShipmentService $shipments)
    {
        abort_if($request->user()->role === UserRole::CUSTOMER, 403);
        $data = $request->validate(['carrier_id' => ['required', 'integer', 'exists:carriers,id'],
            'expected_departure_at' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'expected_arrival_at' => ['required', 'date_format:Y-m-d', 'after_or_equal:expected_departure_at']]);
        $data['expected_departure_at'] = CarbonImmutable::parse($data['expected_departure_at'], 'UTC')->startOfDay();
        $data['expected_arrival_at'] = CarbonImmutable::parse($data['expected_arrival_at'], 'UTC')->endOfDay();
        $service->fulfill($order, $request->user(), $data, $shipments);
        if (($order->quote['mode'] ?? null) === 'LAND') {
            $order->fresh()->shipment?->mapRoute(fetchRoad: true);
        }
        return redirect()->route('orders.show', $order)->with('notice', 'Shipment created. Continue its operational workflow in the workspace.');
    }

    public function invoice(Request $request, ShipmentOrder $order)
    {
        $this->authorizeOrder($request, $order);
        abort_unless($order->payment_status === 'PAID', 409, 'Complete a payment first.');
        $options = new Options();
        $options->set('isRemoteEnabled', false);
        $options->set('isPhpEnabled', false);
        $options->set('isJavascriptEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');
        $cache = storage_path('framework/cache/dompdf');
        if (! is_dir($cache)) mkdir($cache, 0755, true);
        $options->set('fontCache', $cache);
        $options->set('tempDir', $cache);
        $pdf = new Dompdf($options);
        $pdf->loadHtml(view('bookings.invoice', compact('order'))->render());
        $pdf->setPaper('A4');
        $pdf->render();
        return response($pdf->output(), 200, ['Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$order->number.'-invoice.pdf"',
            'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function tariffs(Request $request)
    {
        abort_if($request->user()->role === UserRole::CUSTOMER, 403);
        return view('bookings.tariffs', ['rates' => BookingRate::with(['origin', 'destination'])->latest()->paginate(20),
            'locations' => Location::where('is_active', true)->orderBy('country')->orderBy('city')->get()]);
    }

    public function saveTariff(Request $request, AuditLogService $audit)
    {
        abort_if($request->user()->role !== UserRole::ADMINISTRATOR, 403);
        $data = $request->validate([
            'origin_location_id' => ['required', 'integer', Rule::exists('locations', 'id')->where('is_active', true)],
            'destination_location_id' => ['required', 'different:origin_location_id', 'integer', Rule::exists('locations', 'id')->where('is_active', true)],
            'transport_mode' => ['required', Rule::in(['AIR', 'SEA', 'LAND'])], 'service' => ['required', 'string', 'max:80'],
            'base_idr' => ['required', 'integer', 'between:0,100000000'], 'per_kg_idr' => ['required', 'integer', 'between:1,1000000'],
            'volumetric_divisor' => ['required', 'integer', 'between:1000,10000'], 'packing_idr' => ['required', 'integer', 'between:0,10000000'],
        ]);
        DB::transaction(function () use ($data, $request, $audit) {
            $rate = BookingRate::create($data);
            $audit->record($rate, 'booking_rate.created', $request->user(), after: $data);
        });
        return redirect()->route('orders.tariffs')->with('notice', 'Tariff added.');
    }

    public function toggleTariff(Request $request, BookingRate $rate, AuditLogService $audit)
    {
        abort_if($request->user()->role !== UserRole::ADMINISTRATOR, 403);
        DB::transaction(function () use ($rate, $request, $audit) {
            $rate = BookingRate::lockForUpdate()->findOrFail($rate->id);
            $rate->update(['is_active' => ! $rate->is_active]);
            $audit->record($rate, 'booking_rate.toggled', $request->user(), after: ['is_active' => $rate->is_active]);
        });
        return redirect()->route('orders.tariffs');
    }
}
