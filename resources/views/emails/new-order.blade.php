<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nuevo pedido</title>
</head>
<body style="margin:0;padding:0;background-color:#f4f4f5;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;">
    <table width="100%" cellpadding="0" cellspacing="0" role="presentation" style="background-color:#f4f4f5;padding:40px 16px;">
        <tr>
            <td align="center">
                <table width="600" cellpadding="0" cellspacing="0" role="presentation" style="max-width:600px;width:100%;background-color:#ffffff;border-radius:12px;overflow:hidden;box-shadow:0 1px 4px rgba(0,0,0,0.08);">

                    {{-- Header --}}
                    <tr>
                        <td style="background-color:#18181b;padding:32px;text-align:center;">
                            @if($logoUrl)
                                <img src="{{ $logoUrl }}" alt="{{ $companyName }}" style="height:52px;width:auto;object-fit:contain;display:inline-block;">
                            @else
                                <span style="color:#ffffff;font-size:22px;font-weight:700;letter-spacing:-0.5px;">{{ $companyName }}</span>
                            @endif
                        </td>
                    </tr>

                    {{-- Body --}}
                    <tr>
                        <td style="padding:40px 48px 32px;">
                            <h1 style="margin:0 0 6px;font-size:22px;font-weight:700;color:#18181b;letter-spacing:-0.5px;">
                                Nuevo pedido recibido
                            </h1>
                            <p style="margin:0 0 28px;font-size:14px;color:#71717a;">
                                Pedido #{{ $order->id }} · {{ $order->created_at->format('d/m/Y H:i') }}
                            </p>

                            {{-- Customer info --}}
                            <table width="100%" cellpadding="0" cellspacing="0" role="presentation" style="margin-bottom:28px;border:1px solid #e4e4e7;border-radius:8px;overflow:hidden;">
                                <tr>
                                    <td style="padding:16px 20px;background-color:#fafafa;border-bottom:1px solid #e4e4e7;">
                                        <p style="margin:0;font-size:11px;font-weight:600;color:#a1a1aa;text-transform:uppercase;letter-spacing:0.6px;">Cliente</p>
                                    </td>
                                </tr>
                                <tr>
                                    <td style="padding:16px 20px;">
                                        <p style="margin:0 0 4px;font-size:15px;font-weight:600;color:#18181b;">{{ $order->customer_name }}</p>
                                        @if($order->customer_phone)
                                            <p style="margin:0 0 2px;font-size:14px;color:#52525b;">{{ $order->customer_phone }}</p>
                                        @endif
                                        @if($order->customer_email)
                                            <p style="margin:0;font-size:14px;color:#52525b;">{{ $order->customer_email }}</p>
                                        @endif
                                        @if($order->fulfillment_type)
                                            <p style="margin:6px 0 0;font-size:13px;color:#71717a;">{{ $order->fulfillment_type->label() }}</p>
                                        @endif
                                    </td>
                                </tr>
                            </table>

                            {{-- Items --}}
                            <table width="100%" cellpadding="0" cellspacing="0" role="presentation" style="margin-bottom:28px;border:1px solid #e4e4e7;border-radius:8px;overflow:hidden;">
                                <tr>
                                    <td style="padding:16px 20px;background-color:#fafafa;border-bottom:1px solid #e4e4e7;">
                                        <p style="margin:0;font-size:11px;font-weight:600;color:#a1a1aa;text-transform:uppercase;letter-spacing:0.6px;">Productos</p>
                                    </td>
                                </tr>
                                @foreach($order->items as $item)
                                    <tr>
                                        <td style="padding:12px 20px;border-bottom:{{ $loop->last ? 'none' : '1px solid #f4f4f5' }};">
                                            <table width="100%" cellpadding="0" cellspacing="0" role="presentation">
                                                <tr>
                                                    <td style="font-size:14px;color:#18181b;">{{ $item->name }}</td>
                                                    <td align="right" style="font-size:14px;color:#52525b;white-space:nowrap;">× {{ $item->quantity }}</td>
                                                </tr>
                                            </table>
                                        </td>
                                    </tr>
                                @endforeach
                                <tr>
                                    <td style="padding:14px 20px;background-color:#fafafa;border-top:1px solid #e4e4e7;">
                                        <table width="100%" cellpadding="0" cellspacing="0" role="presentation">
                                            <tr>
                                                <td style="font-size:14px;font-weight:600;color:#18181b;">Total</td>
                                                <td align="right" style="font-size:16px;font-weight:700;color:#18181b;">Q{{ number_format((float) $order->total, 2) }}</td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                            </table>

                            {{-- CTA --}}
                            <table cellpadding="0" cellspacing="0" role="presentation" style="margin:0 0 8px;">
                                <tr>
                                    <td style="border-radius:8px;background-color:#18181b;">
                                        <a href="{{ $ordersUrl }}"
                                           style="display:inline-block;padding:14px 32px;font-size:15px;font-weight:600;color:#ffffff;text-decoration:none;border-radius:8px;letter-spacing:0.1px;">
                                            Ver pedidos
                                        </a>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    {{-- Footer --}}
                    <tr>
                        <td style="background-color:#fafafa;border-top:1px solid #e4e4e7;padding:20px 48px;text-align:center;">
                            <p style="margin:0;font-size:12px;color:#a1a1aa;">
                                &copy; {{ date('Y') }} {{ $companyName }}. Todos los derechos reservados.
                            </p>
                        </td>
                    </tr>

                </table>
            </td>
        </tr>
    </table>
</body>
</html>
