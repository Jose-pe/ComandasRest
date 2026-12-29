<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Ticket 80mm - {{ $collection->collection_code }}</title>
    <style>
        @page {
            size: 80mm auto;
            margin: 2mm;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 16px;
            background: #e2e8f0;
            font-family: 'Courier New', Courier, monospace;
            color: #000000;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 12px;
        }

        .no-print-toolbar {
            width: 80mm;
            display: flex;
            gap: 8px;
            justify-content: space-between;
            font-family: system-ui, -apple-system, sans-serif;
        }

        .btn {
            flex: 1;
            padding: 10px 12px;
            border-radius: 10px;
            border: none;
            font-size: 13px;
            font-weight: 800;
            cursor: pointer;
            text-decoration: none;
            text-align: center;
        }

        .btn-print {
            background: #0f172a;
            color: #ffffff;
        }

        .btn-back {
            background: #ffffff;
            color: #0f172a;
            border: 1px solid #cbd5e1;
        }

        .ticket-80mm {
            width: 80mm;
            max-width: 80mm;
            background: #ffffff;
            padding: 4mm 3.5mm;
            box-shadow: 0 10px 25px rgba(15, 23, 42, 0.15);
            font-size: 12px;
            line-height: 1.35;
            height: auto;
        }

        .center { text-align: center; }
        .right { text-align: right; }
        .bold { font-weight: 700; }
        .upper { text-transform: uppercase; }
        .small { font-size: 10.5px; }
        .title { font-size: 16px; font-weight: 800; margin: 0 0 2px; }
        .divider {
            border-top: 1px dashed #000000;
            margin: 6px 0;
        }
        .divider-solid {
            border-top: 1.5px solid #000000;
            margin: 6px 0;
        }

        .meta-row {
            display: flex;
            justify-content: space-between;
            gap: 6px;
            font-size: 11px;
        }

        table.items {
            width: 100%;
            border-collapse: collapse;
            font-size: 11px;
        }

        table.items th {
            text-align: left;
            border-bottom: 1px dashed #000000;
            padding: 3px 0;
            font-size: 10px;
            text-transform: uppercase;
        }

        table.items th.num,
        table.items td.num {
            text-align: right;
            white-space: nowrap;
        }

        table.items td {
            padding: 3px 0;
            vertical-align: top;
        }

        .totals-row {
            display: flex;
            justify-content: space-between;
            font-size: 12px;
            padding: 1.5px 0;
        }

        .grand-total {
            font-size: 15px;
            font-weight: 800;
            padding-top: 3px;
        }

        @media print {
            body {
                background: #ffffff;
                padding: 0;
                margin: 0;
                display: block;
            }

            .no-print-toolbar {
                display: none !important;
            }

            .ticket-80mm {
                width: 76mm;
                max-width: 76mm;
                padding: 0;
                margin: 0 auto;
                box-shadow: none;
            }
        }
    </style>
</head>
<body>
    <div class="no-print-toolbar">
        <a href="{{ route('cashier.index') }}" class="btn btn-back">&larr; Volver a Caja</a>
        <button type="button" onclick="window.print()" class="btn btn-print">🖨️ Imprimir 80mm</button>
    </div>

    <main class="ticket-80mm" aria-label="Comprobante térmico de 80mm">
        <div class="center">
            <h1 class="title upper">{{ $settings->restaurant_name ?? 'ComandasRest' }}</h1>
            <div class="small bold">COMPROBANTE DE PAGO - CAJA</div>
            <div class="small">Moneda: Soles Peruanos (S/.)</div>
        </div>

        <div class="divider-solid"></div>

        <div class="meta-row">
            <span class="bold">Ticket:</span>
            <span class="bold">{{ $collection->collection_code }}</span>
        </div>
        <div class="meta-row">
            <span>Mesa:</span>
            <span class="bold">{{ $collection->table_name }}</span>
        </div>
        <div class="meta-row">
            <span>Fecha/Hora:</span>
            <span>{{ ($collection->received_at ?? $collection->collected_at)->format('d/m/Y H:i:s') }}</span>
        </div>
        <div class="meta-row">
            <span>Mozo:</span>
            <span>{{ $collection->waiter?->name ?? $collection->waiter_name }}</span>
        </div>
        <div class="meta-row">
            <span>Cajero:</span>
            <span>{{ $collection->cashier?->name ?? ($collection->cashier_name ?: 'Caja') }}</span>
        </div>
        <div class="meta-row">
            <span>Método:</span>
            <span class="bold">{{ $collection->payment_method_label }}{{ $collection->posTerminal ? ' (' . $collection->posTerminal->name . ')' : '' }}</span>
        </div>
        <div class="meta-row">
            <span>Comandas:</span>
            <span>{{ $collection->order_numbers }}</span>
        </div>

        <div class="divider"></div>

        <table class="items">
            <thead>
                <tr>
                    <th style="width: 14%;">Cant</th>
                    <th style="width: 56%;">Descripción</th>
                    <th class="num" style="width: 30%;">Importe</th>
                </tr>
            </thead>
            <tbody>
                @forelse($collection->consolidated_items ?? [] as $item)
                    <tr>
                        <td class="bold">{{ $item['quantity'] ?? 1 }}x</td>
                        <td>
                            {{ $item['dish_name'] ?? 'Consumo' }}
                            <div class="small">P.U. S/. {{ number_format((float) ($item['price'] ?? 0), 2) }}</div>
                        </td>
                        <td class="num bold">S/. {{ number_format((float) ($item['subtotal'] ?? 0), 2) }}</td>
                    </tr>
                @empty
                    <tr>
                        <td>1x</td>
                        <td>Consumo de mesa</td>
                        <td class="num bold">S/. {{ number_format((float) $collection->amount, 2) }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <div class="divider"></div>

        <div class="totals-row">
            <span>Subtotal Consumo:</span>
            <span class="bold">S/. {{ number_format((float) $collection->amount, 2) }}</span>
        </div>
        @if((float) $collection->tip_amount > 0)
            <div class="totals-row">
                <span>Propina / Tip:</span>
                <span>S/. {{ number_format((float) $collection->tip_amount, 2) }}</span>
            </div>
        @endif

        <div class="divider-solid"></div>

        <div class="totals-row grand-total">
            <span>TOTAL COBRADO:</span>
            <span>S/. {{ number_format((float) $collection->amount + (float) $collection->tip_amount, 2) }}</span>
        </div>

        @if($collection->cashier_notes)
            <div class="divider"></div>
            <div class="small"><strong>Obs.:</strong> {{ $collection->cashier_notes }}</div>
        @endif

        <div class="divider"></div>

        <div class="center small">
            <div>¡Gracias por su preferencia!</div>
            <div>Formato Térmico 80mm &bull; {{ now()->format('d/m/Y H:i') }}</div>
        </div>
    </main>

    @if(request()->boolean('autoprint'))
        <script>
            window.addEventListener('load', function () {
                setTimeout(function () { window.print(); }, 250);
            });
        </script>
    @endif
</body>
</html>
