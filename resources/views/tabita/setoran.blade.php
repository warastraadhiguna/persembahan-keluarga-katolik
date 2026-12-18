@php($fmt = \App\Services\Tabita\Format::class)
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Setoran {{ $collection->nomor }}</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: Arial, Helvetica, sans-serif; color: #111; margin: 0; padding: 24px; background: #f3f4f6; }
        .sheet { max-width: 800px; margin: 0 auto; background: #fff; padding: 28px 32px; border: 1px solid #e5e7eb; }
        h1 { font-size: 18px; margin: 0; }
        .muted { color: #555; font-size: 12px; }
        .head { display: flex; justify-content: space-between; border-bottom: 2px solid #111; padding-bottom: 10px; margin-bottom: 14px; }
        table { width: 100%; border-collapse: collapse; font-size: 13px; }
        th, td { padding: 5px 4px; border-bottom: 1px solid #e5e7eb; text-align: left; }
        td.num, th.num { text-align: right; }
        .strike td { color: #999; text-decoration: line-through; }
        .sign { display: flex; justify-content: space-between; margin-top: 36px; font-size: 13px; }
        .sign > div { width: 45%; text-align: center; }
        .sign .line { width: 70%; margin: 56px auto 0; border-top: 1px solid #111; padding-top: 4px; }
        .actions { max-width: 800px; margin: 12px auto 0; text-align: right; }
        @media print { body { background: #fff; padding: 0; } .sheet { border: 0; } .actions { display: none; } }
    </style>
</head>
<body>
    <div class="sheet">
        <div class="head">
            <div>
                <h1>TANDA TERIMA SETORAN KOLEKTIF TABITA</h1>
                <div class="muted">{{ $gereja->nama ?: config('app.name') }}</div>
            </div>
            <div style="text-align:right">
                <div style="font-weight:bold">{{ $collection->nomor }}</div>
                <div class="muted">{{ $collection->tanggal_bayar->day }} {{ $fmt::BULAN[$collection->tanggal_bayar->month] }} {{ $collection->tanggal_bayar->year }}</div>
            </div>
        </div>
        <p style="font-size:13px">Diterima dari <b>{{ $collection->nama_penyetor }}</b>
            ({{ $collection->lingkungan?->wilayah?->nama ?? '-' }} / {{ $collection->lingkungan?->nama ?? 'tanpa lingkungan' }}), metode {{ $collection->metode }}.</p>

        <table>
            <thead><tr><th>Kwitansi</th><th>No. anggota</th><th>Nama</th><th>Periode</th><th class="num">Nominal</th></tr></thead>
            <tbody>
                @foreach ($collection->payments as $p)
                    <tr class="{{ $p->isSah() ? '' : 'strike' }}">
                        <td>{{ $p->nomor }}</td><td>{{ $p->membership?->nomor_anggota }}</td><td>{{ $p->membership?->family?->nama_kepala_keluarga }}</td>
                        <td>{{ $p->periode_label }}</td><td class="num">{{ $fmt::rupiah($p->total) }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr><th colspan="4">Total ({{ $collection->payments->where('status', 'sah')->count() }} peserta)</th>
                    <th class="num">{{ $fmt::rupiah($collection->payments->where('status', 'sah')->sum('total')) }}</th></tr>
            </tfoot>
        </table>

        <div class="sign">
            <div>Penyetor<div class="line">{{ $collection->nama_penyetor }}</div></div>
            <div>Petugas<div class="line">{{ $collection->petugas?->name }}</div></div>
        </div>
    </div>
    <div class="actions"><button onclick="window.print()">Cetak</button></div>
</body>
</html>
