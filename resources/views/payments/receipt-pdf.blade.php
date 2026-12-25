<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Your order has been successfully completed</title>
    {{-- DejaVu Sans ships with dompdf and carries the Cyrillic glyphs;
         Arial first in the stack is a no-op here but keeps parity with
         the e-mail version of the same body. --}}
    <style>
        @page { margin: 0; }
        body { font-family: 'DejaVu Sans', Arial, Helvetica, sans-serif; }
    </style>
</head>
<body style="margin:0;padding:0;background-color:#f3f4f6;font-family:'DejaVu Sans',Arial,Helvetica,sans-serif;">
    @include('payments.receipt-body', ['logoSrc' => $data['logoUri']])
</body>
</html>
