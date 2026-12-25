<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Your order has been successfully completed</title>
</head>
<body style="margin:0;padding:0;background-color:#f3f4f6;font-family:Arial,Helvetica,sans-serif;">
    {{-- Exactly the same body as the attached PDF receipt.
         Gmail strips data-URI images, so the logo goes as an absolute URL
         (RECEIPT_LOGO_URL) instead of the embedded copy used in the PDF. --}}
    @include('payments.receipt-body', ['logoSrc' => $data['logoUrl']])
</body>
</html>
