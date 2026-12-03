<?php
namespace App\Http\Controllers;
use App\Models\CustomerPayment;
use App\Models\Penjualan;
use App\Models\OrderEvent;
use App\Services\CustomerOrderService;
use App\Services\JournalAutoPostingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Illuminate\Validation\ValidationException;

class PaymentReviewController extends Controller
{
    public function index(): View
    {
        $payments = CustomerPayment::query()
            ->with(['penjualan.pelanggan'])
            ->where(function ($query): void {
                $query->activeOnlineOrders()
                    ->orWhere(function ($query): void {
                        $query->needsCodSettlement();
                    });
            })
            ->orderByRaw("CASE status WHEN 'AWAITING_VERIFICATION' THEN 0 WHEN 'AWAITING_PAYMENT' THEN 1 WHEN 'PENDING' THEN 2 ELSE 3 END")
            ->orderByDesc('created_at')
            ->paginate(20);

        $activeOnlineOrdersCount = CustomerPayment::query()->activeOnlineOrders()->count();
        $pendingCodPaymentCount = CustomerPayment::query()->needsCodSettlement()->count();

        $pickupOrders = Penjualan::query()
            ->with(['pelanggan', 'payments'])
            ->where('jenis_pengiriman', 'ambil_di_toko')
            ->where('status_pengiriman', 'SIAP_DIAMBIL')
            ->orderBy('tanggal')
            ->get();

        return view('payments.review', compact(
            'payments',
            'pickupOrders',
            'activeOnlineOrdersCount',
            'pendingCodPaymentCount'
        ));
    }

    public function completePickup(Penjualan $penjualan, JournalAutoPostingService $journals): RedirectResponse
    {
        if (
            $penjualan->jenis_pengiriman !== 'ambil_di_toko'
            || $penjualan->status_pengiriman !== 'SIAP_DIAMBIL'
            || $penjualan->status_pembayaran !== 'TERBAYAR'
        ) {
            throw ValidationException::withMessages([
                'order' => 'Pesanan harus berstatus siap diambil dan pembayarannya lunas.',
            ]);
        }

        \Illuminate\Support\Facades\DB::transaction(function () use ($penjualan, $journals): void {
            $sale = Penjualan::query()
                ->whereKey($penjualan->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (
                $sale->jenis_pengiriman !== 'ambil_di_toko'
                || $sale->status_pengiriman !== 'SIAP_DIAMBIL'
                || $sale->status_pembayaran !== 'TERBAYAR'
            ) {
                throw ValidationException::withMessages([
                    'order' => 'Status pesanan sudah berubah. Muat ulang halaman.',
                ]);
            }

            $sale->update(['status_pengiriman' => 'SELESAI']);

            OrderEvent::query()->create([
                'id_penjualan' => $sale->id_penjualan,
                'event_type' => 'DELIVERY_STATUS',
                'status' => 'SELESAI',
                'message' => 'Pesanan telah diambil di toko.',
                'actor_type' => Auth::guard('employee')->check() ? 'employee' : 'owner',
                'actor_id' => (string) (Auth::guard('employee')->id() ?? Auth::guard('owner')->id()),
                'created_at' => now(),
            ]);

            \Illuminate\Support\Facades\DB::afterCommit(
                fn () => $journals->postCompletedSale($sale)
            );
        });

        return back()->with('status', 'Pesanan ditandai selesai diambil.');
    }

    public function proof(CustomerPayment $payment)
    {
        abort_unless($payment->proof_path, 404);
        abort_unless(Storage::disk('local')->exists($payment->proof_path), 404);

        return Storage::disk('local')->download($payment->proof_path);
    }

    public function update(
        Request $request,
        CustomerPayment $payment,
        CustomerOrderService $orders
    ): RedirectResponse {
        $data = $request->validate([
            'action' => ['required', 'in:approve,reject'],
            'rejection_reason' => ['nullable', 'required_if:action,reject', 'string', 'max:255'],
        ]);

        if (Auth::guard('employee')->check()) {
            $reviewerType = 'employee';
            $reviewerId = (string) Auth::guard('employee')->id();
        } else {
            $reviewerType = 'owner';
            $reviewerId = (string) Auth::guard('owner')->id();
        }

        $prepareForShipping = false;
        $paymentWasPaid = $payment->status === 'PAID';

        if ($data['action'] === 'approve') {
            $sale = $payment->penjualan()->firstOrFail();

            $canVerifyTransfer = $payment->method === 'bank_transfer'
                && $payment->status === 'AWAITING_VERIFICATION';

            $canVerifyCash = $payment->status === 'PENDING'
                && (
                    $payment->method === 'store_cash'
                    || ($payment->method === 'cod' && $sale->status_pengiriman === 'SELESAI')
                );

            $canVerifyCodOrder = $payment->method === 'cod'
                && $payment->status === 'PENDING'
                && $sale->jenis_pengiriman === 'pengiriman'
                && $sale->status_pengiriman === 'DIPROSES';

            $canVerifyPaidOrder = $payment->status === 'PAID'
                && $sale->jenis_pengiriman === 'pengiriman'
                && $sale->status_pengiriman === 'DIPROSES';

            if (! $canVerifyTransfer && ! $canVerifyCash && ! $canVerifyCodOrder && ! $canVerifyPaidOrder) {
                throw ValidationException::withMessages([
                    'payment' => 'Pesanan atau pembayaran ini tidak dapat diverifikasi pada status saat ini.',
                ]);
            }

            $prepareForShipping = $sale->jenis_pengiriman === 'pengiriman'
                && ($canVerifyTransfer || $canVerifyCodOrder || $canVerifyPaidOrder);
            $orders->markPaid($payment, null, $reviewerType, $reviewerId, $prepareForShipping);
        } else {
            $orders->rejectManualPayment(
                $payment,
                $reviewerType,
                $reviewerId,
                $data['rejection_reason'] ?? null
            );
        }

        return redirect()
            ->back()
            ->with('status', $data['action'] === 'approve'
                ? ($prepareForShipping
                    ? ($payment->method === 'cod' && ! $paymentWasPaid
                        ? 'Pesanan berhasil diverifikasi dan siap dikirim. Pembayaran COD dicatat setelah pesanan diterima.'
                        : 'Pesanan berhasil diverifikasi dan siap dikirim. Cetak surat jalan untuk memulai pengiriman.')
                    : 'Pembayaran berhasil diverifikasi.')
                : 'Bukti pembayaran ditolak.');
    }
}
