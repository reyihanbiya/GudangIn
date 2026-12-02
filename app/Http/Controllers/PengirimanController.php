<?php

namespace App\Http\Controllers;

use App\Models\Penjualan;
use Barryvdh\DomPDF\PDF as DompdfDocument;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PengirimanController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
        ])['search'] ?? null;

        $transactions = Penjualan::query()
            ->where('dikirim', true)
            ->where('jenis_pengiriman', 'pengiriman')
            ->with('pelanggan')
            ->when($search, function ($query, string $search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('id_pengiriman', 'like', "%{$search}%")
                        ->orWhere('id_penjualan', 'like', "%{$search}%")
                        ->orWhereHas('pelanggan', function ($query) use ($search): void {
                            $query->where('nama_pelanggan', 'like', "%{$search}%")
                                ->orWhere('no_hp', 'like', "%{$search}%");
                        });
                });
            })
            ->orderByDesc('tanggal')
            ->orderByDesc('id_penjualan')
            ->paginate(10)
            ->withQueryString();

        return view('pengiriman.index', compact('transactions', 'search'));
    }

    public function exportPdf(Penjualan $penjualan)
    {
        return $this->makeDeliveryNote($penjualan)
            ->download('pengiriman-'.$penjualan->id_pengiriman.'.pdf');
    }

    public function printDeliveryNote(Penjualan $penjualan): Response
    {
        abort_unless($penjualan->dikirim && $penjualan->jenis_pengiriman === 'pengiriman', 404);

        $pdfContent = $this->makeDeliveryNote($penjualan)->output();

        DB::transaction(function () use ($penjualan): void {
            $sale = Penjualan::query()
                ->whereKey($penjualan->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless($sale->dikirim && $sale->jenis_pengiriman === 'pengiriman', 404);

            if ($sale->surat_jalan_dicetak_at === null) {
                $sale->update(['surat_jalan_dicetak_at' => now()]);
            }
        });

        return response($pdfContent, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="surat-jalan-'.($penjualan->id_pengiriman ?: $penjualan->id_penjualan).'.pdf"',
        ]);
    }

    private function makeDeliveryNote(Penjualan $penjualan): DompdfDocument
    {
        $penjualan->load(['pelanggan', 'detailPenjualan.persediaan']);

        return Pdf::loadView('transactions.delivery-note', [
            'penjualan' => $penjualan,
        ])->setPaper('a4', 'portrait');
    }
}
