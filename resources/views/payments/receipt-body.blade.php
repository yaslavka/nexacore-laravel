{{-- Shared receipt body: rendered BOTH as the PDF document and as the
     e-mail HTML body, so the two are always identical. The wrapping
     templates (receipt-pdf.blade.php / emails/payment-receipt.blade.php)
     provide $logoSrc: a data URI for dompdf, an absolute URL for e-mail. --}}
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#f3f4f6;">
    <tr>
        <td align="center" style="padding:24px 12px;">

            <table role="presentation" align="center" width="600" cellpadding="0" cellspacing="0" border="0" style="max-width:600px;width:100%;background-color:#ffffff;border:1px solid #e5e7eb;margin:0 auto;">

                <!-- Logo -->
                <tr>
                    <td style="padding:28px 32px 20px 32px;border-bottom:1px solid #e5e7eb;">
                        @if ($logoSrc)
                            <img src="{{ $logoSrc }}" width="150" style="display:block;border:0;outline:none;height:auto;">
                        @else
                            <span style="font-size:20px;font-weight:700;color:#1a3a6e;">{{ $data['brand'] }}</span>
                        @endif
                    </td>
                </tr>

                <!-- Title & greeting -->
                <tr>
                    <td style="padding:28px 32px 8px 32px;">
                        <h1 style="margin:0 0 16px 0;font-size:22px;line-height:1.3;color:#111827;font-weight:700;">Your order has been successfully completed</h1>
                        <p style="margin:0 0 8px 0;font-size:15px;line-height:1.6;color:#374151;">Hello {{ strtoupper($data['cardHolder']) }},</p>
                        <p style="margin:0;font-size:15px;line-height:1.6;color:#374151;">Your order has been successfully placed and paid.</p>
                    </td>
                </tr>

                <!-- Payment details -->
                <tr>
                    <td style="padding:24px 32px 8px 32px;">
                        <p style="margin:0 0 8px 0;font-size:13px;font-weight:700;letter-spacing:0.5px;text-transform:uppercase;color:#1a3a6e;">Payment details</p>
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border-top:2px solid #1a3a6e;">
                            <tr>
                                <td style="padding:10px 0;border-bottom:1px solid #e5e7eb;font-size:14px;color:#6b7280;width:38%;vertical-align:top;">Payment No.</td>
                                <td style="padding:10px 0;border-bottom:1px solid #e5e7eb;font-size:14px;color:#111827;font-weight:600;word-break:break-all;vertical-align:top;">{{ $data['payment']->id }}</td>
                            </tr>
                            <tr>
                                <td style="padding:10px 0;border-bottom:1px solid #e5e7eb;font-size:14px;color:#6b7280;width:38%;vertical-align:top;">Amount</td>
                                <td style="padding:10px 0;border-bottom:1px solid #e5e7eb;font-size:14px;color:#111827;font-weight:600;word-break:break-all;vertical-align:top;">{{ $data['amountNumber'] }} {{ $data['receiptCurrency'] }}</td>
                            </tr>
                            <tr>
                                <td style="padding:10px 0;border-bottom:1px solid #e5e7eb;font-size:14px;color:#6b7280;width:38%;vertical-align:top;">Product Name</td>
                                <td style="padding:10px 0;border-bottom:1px solid #e5e7eb;font-size:14px;color:#111827;font-weight:600;word-break:break-all;vertical-align:top;">{{ $data['product'] }}</td>
                            </tr>
                            <tr>
                                <td style="padding:10px 0;border-bottom:1px solid #e5e7eb;font-size:14px;color:#6b7280;width:38%;vertical-align:top;">Status</td>
                                <td style="padding:10px 0;border-bottom:1px solid #e5e7eb;font-size:14px;color:#111827;font-weight:600;word-break:break-all;vertical-align:top;">{{ $data['statusText'] }}</td>
                            </tr>
                            <tr>
                                <td style="padding:10px 0;border-bottom:1px solid #e5e7eb;font-size:14px;color:#6b7280;width:38%;vertical-align:top;">Date</td>
                                <td style="padding:10px 0;border-bottom:1px solid #e5e7eb;font-size:14px;color:#111827;font-weight:600;word-break:break-all;vertical-align:top;">{{ $data['dateText'] }}</td>
                            </tr>
                            <tr>
                                <td style="padding:10px 0;border-bottom:1px solid #e5e7eb;font-size:14px;color:#6b7280;width:38%;vertical-align:top;">Card</td>
                                <td style="padding:10px 0;border-bottom:1px solid #e5e7eb;font-size:14px;color:#111827;font-weight:600;word-break:break-all;vertical-align:top;">{{ $data['cardMasked'] ?: '—' }}@if ($data['cardBank']) ({{ $data['cardBank'] }})@endif</td>
                            </tr>
                            <tr>
                                <td style="padding:10px 0;border-bottom:1px solid #e5e7eb;font-size:14px;color:#6b7280;width:38%;vertical-align:top;">Cardholder</td>
                                <td style="padding:10px 0;border-bottom:1px solid #e5e7eb;font-size:14px;color:#111827;font-weight:600;word-break:break-all;vertical-align:top;">{{ strtoupper($data['cardHolder']) }}</td>
                            </tr>
                            <tr>
                                <td style="padding:10px 0;border-bottom:1px solid #e5e7eb;font-size:14px;color:#6b7280;width:38%;vertical-align:top;">Authorization code</td>
                                <td style="padding:10px 0;border-bottom:1px solid #e5e7eb;font-size:14px;color:#111827;font-weight:600;word-break:break-all;vertical-align:top;">{{ $data['authCode'] ?: '—' }}</td>
                            </tr>
                            <tr>
                                <td style="padding:10px 0;border-bottom:1px solid #e5e7eb;font-size:14px;color:#6b7280;width:38%;vertical-align:top;">Reference</td>
                                <td style="padding:10px 0;border-bottom:1px solid #e5e7eb;font-size:14px;color:#111827;font-weight:600;word-break:break-all;vertical-align:top;">{{ $data['gatewayReference'] ?: '—' }}</td>
                            </tr>
                            <tr>
                                <td style="padding:10px 0;font-size:14px;color:#6b7280;width:38%;vertical-align:top;">Description</td>
                                <td style="padding:10px 0;font-size:14px;color:#111827;font-weight:600;word-break:break-all;vertical-align:top;">{{ $data['number'] }}</td>
                            </tr>
                        </table>
                    </td>
                </tr>

                <!-- Closing -->
                <tr>
                    <td style="padding:24px 32px 32px 32px;">
                        <p style="margin:0 0 20px 0;font-size:15px;line-height:1.6;color:#374151;">Thank you for your purchase!</p>
                        <p style="margin:0;font-size:15px;line-height:1.6;color:#374151;">Best regards,<br>
                            <strong style="color:#111827;">{{ $data['support']['team'] }}</strong><br>
                            <a href="mailto:{{ $data['support']['email'] }}" style="color:#1a3a6e;text-decoration:none;">{{ $data['support']['email'] }}</a></p>
                    </td>
                </tr>

            </table>

            <!-- Footer -->
            <table role="presentation" align="center" width="600" cellpadding="0" cellspacing="0" border="0" style="max-width:600px;width:100%;margin:0 auto;">
                <tr>
                    <td align="center" style="padding:16px 12px 0 12px;font-size:12px;line-height:1.5;color:#9ca3af;">
                        This is an automated message. Please keep it as proof of payment.
                    </td>
                </tr>
            </table>

        </td>
    </tr>
</table>
