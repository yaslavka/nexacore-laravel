<?php

use App\Modules\Payments\Drivers\DemoModule;
use App\Modules\Payments\Drivers\PaylerModule;

/*
 * Payment module configuration.
 *
 * Every payment system (Payler, future ones) is a separate module class
 * implementing App\Modules\Payments\Contracts\PaymentModule. Modules are
 * registered here and can be enabled per payment provider record in the
 * admin panel.
 */

return [

    /*
     * Shared API token. When set (PAYMENTS_API_TOKEN), every charge API
     * request must carry it in the X-Api-Key header.
     */
    'api_token' => env('PAYMENTS_API_TOKEN'),

    /*
     * Default currency for API charges when the request omits it.
     */
    'default_currency' => env('PAYMENTS_DEFAULT_CURRENCY', 'KGS'),

    /*
     * Payment module registry: code => module class.
     */
    'drivers' => [
        'payler' => PaylerModule::class,
        'demo' => DemoModule::class,
    ],

    /*
     * Payler defaults (docs: https://docs.payler.com/ru-api).
     * The Gate scheme: StartSession -> gpay/{session_id} -> callback
     * (order_id) -> GetStatus.
     */
    'payler' => [
        'host' => env('PAYLER_HOST', 'secure.payler.com'),
        'sandbox_host' => env('PAYLER_SANDBOX_HOST', 'sandbox.payler.com'),
        'lifetime_minutes' => (int) env('PAYLER_LIFETIME_MINUTES', 60),
    ],

    /*
     * Automatic PDF receipt (invoice) emailed to the customer right after
     * a payment becomes paid. Amount ranges are in MAJOR units (whole
     * dollars): min and max are inclusive. The last matching range wins.
     */
    'receipt' => [
        'enabled' => env('PAYMENTS_RECEIPT_ENABLED', true),

        // Brand name printed next to the logo in the PDF header.
        'brand' => env('RECEIPT_BRAND', 'NexaCore'),

        /*
         * Logo: public/nexacore-logo.png is embedded into the PDF as a
         * data URI. E-mail clients (Gmail) strip data URIs, so the HTML
         * letter references this absolute URL instead.
         */
        'logo_url' => env('RECEIPT_LOGO_URL',
            'https://img.mailinblue.com/13198892/images/content_library/original/6b2e701fd81a09aadc74ae0c.png'),

        // Display timezone for the payment date in the receipt.
        'timezone' => env('RECEIPT_TIMEZONE', 'Asia/Bishkek'),

        /*
         * The receipt amount is ALWAYS shown in KGS. Payments recorded in
         * another currency (e.g. USD) are converted with this rate
         * (KGS per 1 unit of the payment currency). Keep it current.
         */
        'kgs_rate' => (float) env('PAYMENTS_KGS_RATE', 87.5),

        // Signature block at the bottom of the receipt and questionnaires.
        'support' => [
            'team' => env('RECEIPT_SUPPORT_TEAM', 'NexaCore Support Team'),
            'email' => env('RECEIPT_SUPPORT_EMAIL', 'nexacore.tech.support@gmail.com'),
            'phone' => env('RECEIPT_SUPPORT_PHONE', '+996 501 750 774'),
        ],

        'categories' => [
            ['min' => 1, 'max' => 50, 'label' => 'Подписка на программное обеспечение', 'label_en' => 'Software subscription'],
            ['min' => 51, 'max' => 100, 'label' => 'Коммерческая документация', 'label_en' => 'Commercial documentation'],
            ['min' => 101, 'max' => 300, 'label' => 'Мониторинг проекта', 'label_en' => 'Project monitoring'],
            ['min' => 301, 'max' => 500, 'label' => 'API-интеграции', 'label_en' => 'API integrations'],
        ],

        'fallback_category' => 'Прочие услуги',
        'fallback_category_en' => 'Other services',
    ],

];
