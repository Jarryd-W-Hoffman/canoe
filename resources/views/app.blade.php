<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title inertia>{{ config('app.name', 'Billing') }} &mdash; {{ __('billkit::portal.title') }}</title>

    <style>
        :root { --billkit-brand: {{ \BillKit\BillKit::brandColor() }}; }
    </style>

    <link rel="stylesheet" href="{{ \BillKit\BillKit::asset('billkit.css') }}">

    @inertiaHead
</head>
<body class="min-h-screen bg-gray-50 font-sans text-gray-900 antialiased dark:bg-gray-950 dark:text-gray-100">
    @inertia

    {{--
        Paddle.js is initialized here rather than through Cashier's @paddleJS
        directive, because the portal needs an event callback: Paddle reports
        a completed checkout through it, and the page has to hear about that
        to start waiting on the subscription webhook.

        The environment is set separately and before Initialize, which is the
        only way Paddle.js reads it — passing it to Initialize does nothing,
        leaving a sandbox token pointed at production, which Paddle answers
        with a 403 when the checkout opens.
    --}}
    <script src="https://cdn.paddle.com/paddle/v2/paddle.js"></script>
    <script>
        @if (\BillKit\BillKit::paddleConfiguration()['environment'] === 'sandbox')
            Paddle.Environment.set('sandbox');
        @endif

        Paddle.Initialize({
            token: @json(\BillKit\BillKit::paddleConfiguration()['token']),
            // Paddle calls this with a single { name, data } object.
            eventCallback: function (event) {
                window.dispatchEvent(
                    new CustomEvent('paddle-event', { detail: event })
                );
            },
        });
    </script>

    <script type="module" src="{{ \BillKit\BillKit::asset('billkit.js') }}"></script>
</body>
</html>
