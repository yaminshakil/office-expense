<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Expense Report</title>
    <style>
        * { font-family: DejaVu Sans, sans-serif; }
        body { font-size: 10px; color: #222; }
        h1 { font-size: 18px; margin: 0; }
        .muted { color: #666; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        th, td { border: 1px solid #ccc; padding: 4px 6px; text-align: left; }
        th { background: #eef; }
        .r { text-align: right; }
        .total td { font-weight: bold; background: #f5f5f5; }
        .summary { width: 100%; margin-top: 10px; }
        .summary td { border: none; vertical-align: top; padding: 0 6px 0 0; width: 33%; }
        h3 { font-size: 12px; margin: 14px 0 0; }
    </style>
</head>
<body>
    <img src="{{ public_path('images/ruvanta-logo.png') }}" alt="Ruvanta Holdings Ltd." style="height: 38px; margin-bottom: 6px;">
    <h1>{{ config('app.name') }} — Expense Report</h1>
    <div class="muted">
        Period: {{ \Illuminate\Support\Carbon::parse($filters['from'])->format('d M Y') }}
        to {{ \Illuminate\Support\Carbon::parse($filters['to'])->format('d M Y') }}
        @if ($categoryName) · Category: {{ $categoryName }} @endif
        @if ($userName) · Entered by: {{ $userName }} @endif
        @if ($vendorName) · Vendor: {{ $vendorName }} @endif
        @if (!empty($filters['payment_method'])) · Payment: {{ \App\Models\Expense::PAYMENT_METHODS[$filters['payment_method']] ?? '' }} @endif
        <br>Approved expenses only. Generated: {{ now()->format('d M Y h:i A') }}
    </div>

    <table class="summary">
        <tr>
            <td>
                <table>
                    <tr><th>Total Expense</th><td class="r"><b>{{ taka($total, false) }}</b></td></tr>
                    <tr><th>Fund Received</th><td class="r">{{ taka($fundIn, false) }}</td></tr>
                    <tr><th>Net</th><td class="r">{{ taka($fundIn - $total, false) }}</td></tr>
                    <tr><th>Entries</th><td class="r">{{ $expenses->count() }}</td></tr>
                </table>
            </td>
            <td>
                <table>
                    <tr><th>Category</th><th class="r">Amount</th></tr>
                    @foreach ($byCategory as $name => $r)
                        <tr><td>{{ $name }}</td><td class="r">{{ taka($r['total'], false) }}</td></tr>
                    @endforeach
                </table>
            </td>
            <td>
                <table>
                    <tr><th>Payment Method</th><th class="r">Amount</th></tr>
                    @foreach ($byMethod as $name => $r)
                        <tr><td>{{ $name }}</td><td class="r">{{ taka($r['total'], false) }}</td></tr>
                    @endforeach
                </table>
            </td>
        </tr>
    </table>

    <h3>Details (amounts in BDT)</h3>
    <table>
        <thead>
            <tr><th>#</th><th>Date</th><th>Category</th><th>Description</th><th>Paid To</th><th>Payment</th><th>By</th><th class="r">Amount</th></tr>
        </thead>
        <tbody>
            @foreach ($expenses as $i => $e)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td>{{ $e->expense_date->format('d-m-Y') }}</td>
                    <td>{{ $e->category->name }}</td>
                    <td>{{ $e->description }}</td>
                    <td>{{ $e->paid_to }}</td>
                    <td>{{ $e->payment_method_label }}</td>
                    <td>{{ $e->user->name }}</td>
                    <td class="r">{{ taka($e->amount, false) }}</td>
                </tr>
            @endforeach
            <tr class="total"><td colspan="7" class="r">Total</td><td class="r">{{ taka($total, false) }}</td></tr>
        </tbody>
    </table>
</body>
</html>
