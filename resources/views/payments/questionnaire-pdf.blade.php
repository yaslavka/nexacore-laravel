<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Service configuration questionnaire - {{ $service->title }}</title>
    {{-- DejaVu Sans ships with dompdf and carries the Cyrillic glyphs. --}}
    <style>
        @page { margin: 0; }
        body { font-family: 'DejaVu Sans', Arial, Helvetica, sans-serif; margin: 0; }
        .card { background: #ffffff; border: 1px solid #e5e7eb; margin: 18px 20px; padding: 26px 32px 30px; }
        .logo-cell { border-bottom: 1px solid #e5e7eb; padding-bottom: 18px; }
        h1 { font-size: 19px; color: #111827; margin: 20px 0 4px; line-height: 1.3; }
        .intro { font-size: 12px; color: #374151; line-height: 1.6; margin: 0; }
        .section { font-size: 12px; font-weight: 700; letter-spacing: 0.5px; text-transform: uppercase;
                   color: #1a3a6e; margin: 20px 0 0; padding-bottom: 6px; border-bottom: 2px solid #1a3a6e; }
        table.info { width: 100%; border-collapse: collapse; margin-top: 8px; }
        table.info td { padding: 7px 0; font-size: 12px; color: #374151; vertical-align: bottom; }
        table.info td.lab { width: 24%; color: #6b7280; }
        table.info td.line { border-bottom: 1px solid #9ca3af; width: 26%; padding: 7px 4px; }
        .question { page-break-inside: avoid; margin-top: 12px; }
        .question .q { font-size: 12px; color: #111827; font-weight: 700; line-height: 1.5; }
        .question .q .num { color: #1a3a6e; }
        .answer { border-bottom: 1px dotted #9ca3af; height: 20px; margin-top: 10px; }
        .hint { font-size: 10px; color: #6b7280; margin: 3px 0 0; font-weight: normal; }
        .footnote { font-size: 10px; color: #6b7280; line-height: 1.6; margin: 22px 0 0;
                    border-top: 1px solid #e5e7eb; padding-top: 12px; }
    </style>
</head>
<body style="margin:0;padding:0;background-color:#f3f4f6;">

    <div class="card">

        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
            <tr>
                <td class="logo-cell">
                    @if ($logoUri)
                        <img src="{{ $logoUri }}" width="150" style="display:block;border:0;outline:none;height:auto;">
                    @else
                        <span style="font-size:18px;font-weight:700;color:#1a3a6e;">{{ $brand }}</span>
                    @endif
                </td>
            </tr>
        </table>

        <h1>Service configuration questionnaire</h1>
        <p class="intro">
            Service: <strong>{{ $service->title }}</strong>
            @if ($categoryTitle) · category: {{ $categoryTitle }} @endif<br>
            Please fill in this questionnaire so our team can configure the service exactly
            the way your business needs it. Answer every point - attach files where asked.
            Return the completed form by replying to the e-mail with your payment receipt.
        </p>

        {{-- Client information: identical for every questionnaire. --}}
        <div class="section">Your contact details</div>
        <table class="info">
            <tr>
                <td class="lab">Company</td>
                <td class="line"></td>
                <td class="lab">Contact person &amp; role</td>
                <td class="line"></td>
            </tr>
            <tr>
                <td class="lab">E-mail</td>
                <td class="line"></td>
                <td class="lab">Phone / messenger</td>
                <td class="line"></td>
            </tr>
            <tr>
                <td class="lab">Website / socials</td>
                <td class="line"></td>
                <td class="lab">Preferred language (EN/RU/KY/TR)</td>
                <td class="line"></td>
            </tr>
        </table>

        {{-- Per-service sections from resources/questionnaires/catalog-part*.json. --}}
        @foreach ($sections as $sIndex => $section)
            <div class="section">{{ $section['title'] }}</div>
            @foreach ($section['questions'] as $qIndex => $question)
                <div class="question">
                    <div class="q"><span class="num">{{ $sIndex + 1 }}.{{ $qIndex + 1 }}.</span> {{ $question }}</div>
                    <div class="answer"></div>
                    <div class="answer"></div>
                    <div class="answer"></div>
                </div>
            @endforeach
        @endforeach

        <div class="footnote">
            This questionnaire is part of your service package and was attached automatically
            to the payment receipt e-mail from {{ $support['team'] }}.
            Questions? Write to <a href="mailto:{{ $support['email'] }}" style="color:#1a3a6e;">{{ $support['email'] }}</a>
            or call {{ $support['phone'] }}.
            <br>
            Document: questionnaire-{{ $service->id }} · generated {{ now()->format('d.m.Y') }}
        </div>

    </div>

</body>
</html>
