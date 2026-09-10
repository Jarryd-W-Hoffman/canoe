<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'Billing') }} &mdash; Billing</title>

    <style>
        :root {
            --payable-brand: {{ $portal['brandColor'] ?? '#10b981' }};
        }
    </style>

<link rel="stylesheet" href="{{ asset('vendor/payable/payable.css') }}">

    @paddleJS
</head>
<body class="min-h-screen bg-gray-50 font-sans text-gray-900 antialiased">

    @yield('payable_body')

    <script src="https://cdn.jsdelivr.net/npm/@paddle/paddle-js"></script>
    <script>
        window.Payable = @json($portal);
        Paddle.Initialize({
            token: @json($portal['paddle']['token'] ?? null),
            environment: @json($portal['paddle']['environment'] ?? 'sandbox'),
            eventCallback: function (event, data) {
                window.dispatchEvent(new CustomEvent('paddle-event', { detail: { event, data } }));
            }
        });
    </script>
    <script src="{{ asset('vendor/payable/payable.js') }}"></script>
</body>
</html>