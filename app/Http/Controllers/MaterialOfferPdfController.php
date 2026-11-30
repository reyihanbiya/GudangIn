<?php

namespace App\Http\Controllers;

use App\Models\Penawaran;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;

class MaterialOfferPdfController extends Controller
{
    public function __invoke(Penawaran $penawaran): Response
    {
        $penawaran->load(['items.barang', 'items.jenisPekerjaan']);

        return Pdf::loadView('materials.offer-pdf', compact('penawaran'))
            ->setPaper('a4', 'portrait')
            ->stream($penawaran->kode.'.pdf');
    }
}
