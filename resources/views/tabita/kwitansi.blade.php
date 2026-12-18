@php($fmt = \App\Services\Tabita\Format::class)
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kwitansi {{ $payment->nomor }}</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: Arial, Helvetica, sans-serif; color: #111; margin: 0; padding: 24px; background: #f3f4f6; }
        .sheet { max-width: 640px; margin: 0 auto; background: #fff; padding: 28px 32px; border: 1px solid #e5e7eb; }
        h1 { font-size: 18px; margin: 0; }
        .muted { color: #555; font-size: 12px; }
        .head { display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 2px solid #111; padding-bottom: 10px; margin-bottom: 14px; }
        table { width: 100%; border-collapse: collapse; font-size: 13px; }
        td, th { padding: 5px 4px; vertical-align: top; }
        .grid td:first-child { width: 150px; color: #444; }
        .periods th, .periods td { border-bottom: 1px solid #e5e7eb; text-align: left; }
        .periods td:last-child, .periods th:last-child { text-align: right; }
        .total { font-size: 16px; font-weight: bold; text-align: right; margin-top: 10px; }
        .void { color: #b91c1c; font-weight: bold; font-size: 16px; border: 2px solid #b91c1c; padding: 6px; text-align: center; margin-bottom: 12px; }
        .sign { display: flex; justify-content: space-between; margin-top: 36px; font-size: 13px; }
        .sign > div { width: 45%; text-align: center; }
        .sign .line { width: 70%; margin: 56px auto 0; border-top: 1px solid #111; padding-top: 4px; }
        .actions { max-width: 640px; margin: 12px auto 0; text-align: right; }
        .actions button { padding: 8px 16px; font-size: 14px; cursor: pointer; }
        @media print { body { background: #fff; padding: 0; } .sheet { border: 0; } .actions { display: none; } }
    </style>
</head>
<body>
    <div class="sheet">
        <div class="head">
            <div>
                <h1>KWITANSI IURAN TABITA</h1>
                <div class="muted">{{ $gereja->nama ?: config('app.name') }}</div>
                @if ($gereja->alamat) <div class="muted">{{ $gereja->alamat }}</div> @endif
            </div>
            <div style="text-align:right">
                <div style="font-weight:bold">{{ $payment->nomor }}</div>
                <div class="muted">{{ $payment->tanggal_bayar->day }} {{ $fmt::BULAN[$payment->tanggal_bayar->month] }} {{ $payment->tanggal_bayar->year }}</div>
            </div>
        </div>

        @unless ($payment->isSah())
            <div class="void">DIBATALKAN — {{ $payment->batal_alasan }}</div>
        @endunless

        <table class="grid">
            <tr><td>No. anggota</td><td>{{ $payment->membership?->nomor_anggota }}</td></tr>
            <tr><td>Diterima dari</td><td>{{ $payment->membership?->family?->nama_kepala_keluarga }}</td></tr>
            <tr><td>Wilayah / lingkungan</td><td>{{ $payment->membership?->family?->lingkungan?->wilayah?->nama ?? '-' }} / {{ $payment->membership?->family?->lingkungan?->nama ?? '-' }}</td></tr>
            <tr><td>Cara / metode</td><td>{{ $payment->caraLabel() }} &bull; {{ $payment->metodeLabel() }}@if ($payment->collection) (setoran {{ $payment->collection->nomor }})@endif</td></tr>
            <tr><td>Untuk pembayaran</td><td>Iuran Tabita periode <b>{{ $payment->periode_label }}</b></td></tr>
        </table>

        <table class="periods" style="margin-top:12px">
            <thead><tr><th>Periode</th><th>Nominal</th></tr></thead>
            <tbody>
                @foreach ($payment->periode_snapshot ?? [] as $row)
                    <tr><td>{{ $row['label'] }}</td><td>{{ $fmt::rupiah($row['nominal']) }}</td></tr>
                @endforeach
            </tbody>
        </table>
        <div class="total">Total {{ $fmt::rupiah($payment->total) }}</div>

        <div class="sign">
            <div>Penyetor<div class="line">&nbsp;</div></div>
            <div>Petugas<div class="line">{{ $payment->petugas?->name }}</div></div>
        </div>
        <p class="muted" style="margin-top:20px">Dicetak {{ now()->format('d/m/Y H:i') }}. Simpan kwitansi ini sebagai bukti pembayaran iuran.</p>
    </div>
    <div class="actions"><button onclick="window.print()">Cetak</button></div>
</body>
</html>
