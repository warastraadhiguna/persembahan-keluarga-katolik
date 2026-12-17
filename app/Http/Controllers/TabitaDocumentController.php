<?php

namespace App\Http\Controllers;

use App\Exports\TabitaRekapExport;
use App\Models\ChurchSetting;
use App\Models\Tabita\Collection;
use App\Models\Tabita\Payment;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class TabitaDocumentController extends Controller
{
    public function kwitansi(Payment $payment)
    {
        $payment->load(['membership.family.lingkungan.wilayah', 'periods', 'petugas', 'collection']);

        return view('tabita.kwitansi', [
            'payment' => $payment,
            'gereja'  => ChurchSetting::current(),
        ]);
    }

    public function setoran(Collection $collection)
    {
        $collection->load(['payments.membership.family', 'lingkungan.wilayah', 'petugas']);

        return view('tabita.setoran', [
            'collection' => $collection,
            'gereja'     => ChurchSetting::current(),
        ]);
    }

    public function rekapExcel(Request $request)
    {
        $tahun = (int) $request->query('tahun', now()->year);
        $bulan = (int) $request->query('bulan', now()->month);

        return Excel::download(
            new TabitaRekapExport($tahun, $bulan),
            sprintf('rekap-tabita-%04d-%02d.xlsx', $tahun, $bulan)
        );
    }
}
