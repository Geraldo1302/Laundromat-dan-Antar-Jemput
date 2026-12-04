<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Http\Requests\WeighOrderRequest;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Services\OrderWorkflow;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;

/** Dashboard Staff: melihat pesanan, konfirmasi, timbang, ubah status proses, konfirmasi bayar, serah terima. */
class QueueController extends Controller
{
    public const TABS = [
        'new' => 'Pesanan Baru',
        'pickup' => 'Jemput / Terima Cucian',
        'outlet' => 'Proses Outlet',
        'delivery' => 'Serah Terima',
    ];

    /** Tab yang tersedia: admin tidak memiliki tab "Pesanan Baru" (konfirmasi hanya oleh staff). */
    private function tabsFor(Request $request): array
    {
        return $request->user()->isAdmin() ? Arr::except(self::TABS, ['new']) : self::TABS;
    }

    public function index(Request $request)
    {
        $tabs = $this->tabsFor($request);
        $tab = array_key_exists((string) $request->query('tab'), $tabs) ? $request->query('tab') : array_key_first($tabs);

        $counts = collect($tabs)->map(fn ($label, $key) => Order::inTab($key)->count());

        $orders = Order::inTab($tab)
            ->with(['customer', 'items.service', 'zone', 'handler', 'pickupCourier', 'deliveryCourier'])
            ->orderBy('pickup_schedule')
            ->get();

        // Bukti pembayaran yang dikirim pelanggan dan belum diverifikasi.
        $pendingProofs = Order::where('payment_status', PaymentStatus::PendingVerification->value)->count();

        return view('staff.queue', compact('tab', 'counts', 'orders', 'pendingProofs'));
    }

    public function confirm(Order $order, Request $request, OrderWorkflow $workflow)
    {
        Gate::authorize('confirm', $order);
        $workflow->confirm($order, $request->user());

        return redirect()->route('staff.queue', ['tab' => 'pickup'])->with('success', "Pesanan {$order->order_code} dikonfirmasi.");
    }

    public function receive(Order $order, Request $request, OrderWorkflow $workflow)
    {
        Gate::authorize('operate', $order);
        $workflow->receiveAtOutlet($order, $request->user());

        return redirect()->route('staff.queue', ['tab' => 'pickup'])->with('success', "Cucian {$order->order_code} diterima di outlet. Silakan timbang.");
    }

    public function weigh(WeighOrderRequest $request, Order $order, OrderWorkflow $workflow)
    {
        $workflow->weigh($order, $request->validated('weights', []), $request->user());

        return redirect()->route('staff.queue', ['tab' => 'outlet'])->with('success', "Pesanan {$order->order_code} ditimbang. Tagihan telah dihitung.");
    }

    public function advance(Order $order, Request $request, OrderWorkflow $workflow)
    {
        Gate::authorize('operate', $order);
        $updated = $workflow->advance($order, $request->user());

        $tab = $updated->status->queueTab() ?? 'delivery';

        return redirect()->route('staff.queue', ['tab' => $tab])->with('success', "Status {$order->order_code}: {$updated->statusLabel()}.");
    }

    public function handover(Order $order, Request $request, OrderWorkflow $workflow)
    {
        Gate::authorize('operate', $order);
        $updated = $workflow->handover($order, $request->user());

        return redirect()->route('staff.queue', ['tab' => 'delivery'])->with('success', "Serah terima {$order->order_code}: {$updated->statusLabel()}.");
    }

    public function pay(Order $order, Request $request, OrderWorkflow $workflow)
    {
        Gate::authorize('verifyPayment', $order);
        // Satu jalur konfirmasi: wajib ada bukti pembayaran dari pelanggan.
        $workflow->approvePayment($order, $request->user());

        return back()->with('success', "Pembayaran {$order->order_code} dikonfirmasi lunas.");
    }
}