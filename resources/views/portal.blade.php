@extends('payable::layouts.app')

@section('payable_body')
<div class="min-h-screen" x-data="payablePortal" @paddle-event.window="handlePaddleEvent($event)">

    {{-- Toast --}}
    <div x-show="error" x-transition.opacity x-cloak class="fixed inset-x-0 top-0 z-50 p-4">
        <div class="mx-auto flex max-w-md items-start gap-3 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 shadow-sm">
            <svg class="mt-0.5 h-5 w-5 shrink-0 text-red-500" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
            </svg>
            <div class="flex-1">
                <span x-text="error"></span>
                <button class="ml-1 text-red-400 hover:text-red-600" @click="error = null">&times;</button>
            </div>
        </div>
    </div>

    @if (session('payable_error'))
        <div class="fixed inset-x-0 top-0 z-50 p-4">
            <div class="mx-auto flex max-w-md items-start gap-3 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 shadow-sm">
                <svg class="mt-0.5 h-5 w-5 shrink-0 text-red-500" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
                </svg>
                <div class="flex-1">
                    <span>{{ session('payable_error') }}</span>
                    <button class="ml-1 text-red-400 hover:text-red-600" onclick="this.closest('.fixed').remove()">&times;</button>
                </div>
            </div>
        </div>
    @endif

    {{-- Pending checkout notice --}}
    <div x-show="pending" x-cloak class="border-b border-amber-200 bg-amber-50">
        <div class="mx-auto flex max-w-6xl items-center gap-3 px-4 py-4 text-sm text-amber-800 sm:px-6 lg:px-8">
            <svg class="h-5 w-5 animate-spin text-amber-600" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
            </svg>
            <span>We are confirming your payment. Your subscription will appear here shortly.</span>
        </div>
    </div>

    {{-- Header --}}
    <header class="border-b border-gray-200 bg-white">
        <div class="mx-auto flex max-w-6xl items-center justify-between px-4 py-5 sm:px-6 lg:px-8">
            <a href="{{ $portal['dashboardUrl'] }}" class="flex items-center gap-3 text-base font-semibold text-gray-900">
                @if ($portal['brandLogo'])
                    <img src="{{ $portal['brandLogo'] }}" alt="" class="h-7 w-7">
                @endif
                <span>{{ config('app.name', 'Your App') }}</span>
            </a>

            <nav class="flex items-center gap-2 text-sm">
                <a href="{{ $portal['dashboardUrl'] }}" class="text-gray-500 hover:text-gray-900">Dashboard</a>
                <span class="text-gray-300">/</span>
                <span class="font-medium text-gray-900">Billing</span>
            </nav>
        </div>
    </header>

    <main class="mx-auto max-w-6xl px-4 py-10 sm:px-6 lg:px-8">
        <h1 class="text-2xl font-bold tracking-tight text-gray-900">Billing</h1>
        <p class="mt-2 text-sm text-gray-500">Manage your subscription and payment information.</p>

        {{-- Current subscription status --}}
        <div x-cloak class="mt-8 overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm">
            <div class="px-6 py-6 sm:px-8">
                <div class="flex flex-col gap-6 sm:flex-row sm:items-start sm:justify-between">
                    <div>
                        <p class="text-sm font-medium text-gray-500">Current plan</p>

                        <template x-if="currentPlan">
                            <div class="mt-2">
                                <span class="text-2xl font-bold text-gray-900" x-text="currentPlan.name"></span>
                                <span class="ml-2 text-sm text-gray-500" x-text="currentInterval === 'yearly' ? '(yearly)' : '(monthly)'"></span>
                            </div>
                        </template>

                        <template x-if="!currentPlan && state === 'none'">
                            <p class="mt-2 text-base text-gray-700">You are not subscribed yet.</p>
                        </template>

                        <template x-if="!currentPlan && state === 'pending'">
                            <p class="mt-2 text-base text-gray-700">Your subscription is being activated.</p>
                        </template>

                        <div class="mt-4 space-y-2 text-sm text-gray-600">
                            <template x-if="nextPayment">
                                <p>Next payment: <span class="font-medium text-gray-900" x-text="nextPayment.amount"></span> <span x-text="new Date(nextPayment.date).toLocaleDateString()"></span></p>
                            </template>
                            <template x-if="lastPayment && !nextPayment">
                                <p>Last payment: <span class="font-medium text-gray-900" x-text="lastPayment.amount"></span> <span x-text="new Date(lastPayment.date).toLocaleDateString()"></span></p>
                            </template>
                            <template x-if="seat.enabled && currentPlan">
                                <p><span class="font-medium text-gray-900" x-text="seat.count"></span> <span x-text="seat.label"></span><span x-text="seat.count === 1 ? '' : 's'"></span></p>
                            </template>
                        </div>
                    </div>

                    <div class="flex flex-col items-start gap-3 sm:items-end">
                        {{-- Cancel / Resume --}}
                        <template x-if="currentPlan && (state === 'active' || state === 'trialing')">
                            <button type="button" @click="confirmCancel()" class="rounded-lg border border-red-200 bg-white px-4 py-2 text-sm font-semibold text-red-600 hover:bg-red-50">
                                Cancel subscription
                            </button>
                        </template>

                        <template x-if="currentPlan && state === 'onGracePeriod'">
                            <button type="button" @click="resumeSubscription()" class="rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50">
                                Resume subscription
                            </button>
                        </template>
                    </div>
                </div>

                {{-- Trial banner --}}
                <div x-show="trial.onTrial" class="mt-6 rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                    <template x-if="trial.endsAt">
                        <p>Your free trial ends on <span class="font-semibold" x-text="new Date(trial.endsAt).toLocaleDateString()"></span>.</p>
                    </template>
                    <template x-if="!trial.endsAt">
                        <p>You are currently on a free trial.</p>
                    </template>
                </div>

                {{-- Past-due banner --}}
                <div x-show="state === 'past_due'" class="mt-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                    <p>Your most recent payment failed. Update your payment method to avoid losing access.</p>
                </div>

                {{-- Cancellation banner --}}
                <div x-show="state === 'onGracePeriod'" class="mt-6 rounded-xl bg-amber-50 px-4 py-3 text-sm text-amber-800">
                    <template x-if="customer.cancelsAt">
                        <p>Your subscription has been canceled and will end on <span class="font-semibold" x-text="new Date(customer.cancelsAt).toLocaleDateString()"></span>.</p>
                    </template>
                    <template x-if="!customer.cancelsAt">
                        <p>Your subscription has been canceled.</p>
                    </template>
                </div>
            </div>
        </div>

        {{-- Plans --}}
        <section class="mt-12">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-lg font-semibold text-gray-900">Choose your plan</h2>
                    <p class="mt-1 text-sm text-gray-500">Switch plans at any time; we will prorate the difference.</p>
                </div>

                <div class="inline-flex rounded-lg border border-gray-300 bg-white p-1 text-sm font-medium">
                    <button type="button" @click="selectInterval('monthly')" :class="interval === 'monthly' ? 'bg-[color:var(--payable-brand)] text-white' : 'text-gray-600 hover:text-gray-900'" class="rounded-md px-4 py-1.5">
                        Monthly
                    </button>
                    <button type="button" @click="selectInterval('yearly')" :class="interval === 'yearly' ? 'bg-[color:var(--payable-brand)] text-white' : 'text-gray-600 hover:text-gray-900'" class="rounded-md px-4 py-1.5">
                        Yearly
                    </button>
                </div>
            </div>

            <div class="mt-6 grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                <template x-for="plan in planList()" :key="plan.name">
                    <div class="relative flex h-full flex-col overflow-hidden rounded-2xl border bg-white p-6 shadow-sm"
                         :class="current(plan) ? 'border-[color:var(--payable-brand)] ring-2 ring-[color:var(--payable-brand)]' : 'border-gray-200'">
                        <div class="flex items-start justify-between gap-4">
                            <div>
                                <h3 class="text-lg font-semibold text-gray-900" x-text="plan.name"></h3>
                                <p class="mt-1 text-sm text-gray-500" x-text="plan.shortDescription || ''"></p>
                            </div>

                            <span x-show="current(plan)" class="inline-flex items-center rounded-full bg-[color:var(--payable-brand)]/10 px-3 py-1 text-xs font-medium text-[color:var(--payable-brand)]">
                                Current
                            </span>
                        </div>

                        <div class="mt-6 flex items-baseline gap-1">
                            <template x-if="plan.price">
                                <div>
                                    <span class="text-3xl font-bold tracking-tight text-gray-900" x-text="plan.price"></span>
                                    <span class="text-sm text-gray-500"
                                          x-text="(seat.enabled ? ' / ' + seat.label + (seat.count === 1 ? '' : 's') + ' / ' : ' / ') + (interval === 'yearly' ? 'year' : 'month')"></span>
                                </div>
                            </template>
                            <template x-if="!plan.price">
                                <span class="text-sm text-gray-400">Price unavailable</span>
                            </template>
                        </div>

                        <div class="mt-3 flex flex-wrap gap-2">
                            <span x-show="plan.trial" class="inline-flex w-fit items-center rounded-full bg-emerald-50 px-3 py-1 text-xs font-medium text-emerald-700" x-text="plan.trial"></span>
                            <span x-show="plan.incentive" class="inline-flex w-fit items-center rounded-full bg-emerald-50 px-3 py-1 text-xs font-medium text-emerald-700" x-text="plan.incentive"></span>
                        </div>

                        <div class="mt-6 flex-1 space-y-3">
                            <template x-for="feature in plan.features" :key="feature">
                                <div class="flex items-start gap-2 text-sm text-gray-700">
                                    <svg class="mt-0.5 h-4 w-4 shrink-0 text-[color:var(--payable-brand)]" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                    <span x-text="feature"></span>
                                </div>
                            </template>
                            <template x-for="feature in plan.unavailableFeatures" :key="feature">
                                <div class="flex items-start gap-2 text-sm text-gray-400">
                                    <svg class="mt-0.5 h-4 w-4 shrink-0 text-gray-300" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9.75 9.75l4.5 4.5m0-4.5l-4.5 4.5M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                    <span class="line-through" x-text="feature"></span>
                                </div>
                            </template>
                        </div>

                        <div class="mt-6">
                            <button type="button" @click="state === 'past_due' ? updatePaymentMethod() : select(plan.name)"
                                    :disabled="current(plan) && state !== 'past_due'"
                                    class="w-full rounded-lg px-4 py-2.5 text-sm font-semibold transition-colors"
                                    :class="current(plan) && state !== 'past_due' ? 'cursor-default bg-gray-100 text-gray-400' : 'bg-[color:var(--payable-brand)] text-white hover:opacity-90'">
                                <template x-if="current(plan) && state !== 'past_due'"><span>Current plan</span></template>
                                <template x-if="!current(plan) && state === 'past_due'"><span>Update payment method</span></template>
                                <template x-if="!current(plan) && state !== 'past_due' && subscribed"><span>Change plan</span></template>
                                <template x-if="!current(plan) && state !== 'past_due' && !subscribed"><span>Subscribe</span></template>
                            </button>
                        </div>
                    </div>
                </template>
            </div>
        </section>

        {{-- Seat management --}}
        <section x-show="seat.enabled && currentPlan" x-cloak class="mt-12">
            <h2 class="text-lg font-semibold text-gray-900">Manage seats</h2>
            <p class="mt-1 text-sm text-gray-500">You are billed for each seat on your subscription.</p>

            <div class="mt-5 flex max-w-md flex-wrap items-center gap-3 rounded-2xl border border-gray-200 bg-white p-5 shadow-sm">
                <button type="button" @click="seats = Math.max(1, seats - 1)" class="flex h-9 w-9 items-center justify-center rounded-lg border border-gray-300 text-gray-600 hover:bg-gray-50">
                    &minus;
                </button>
                <span class="min-w-16 text-center text-lg font-semibold text-gray-900" x-text="seats"></span>
                <button type="button" @click="seats = Math.min(100, seats + 1)" class="flex h-9 w-9 items-center justify-center rounded-lg border border-gray-300 text-gray-600 hover:bg-gray-50">
                    +
                </button>
                <span class="flex-1 text-sm text-gray-500" x-text="seat.label + 's'"></span>
                <button type="button" @click="updateSeats()" :disabled="seats === seat.count" class="rounded-lg bg-[color:var(--payable-brand)] px-4 py-2 text-sm font-semibold text-white hover:opacity-90 disabled:cursor-default disabled:opacity-40">
                    Update seats
                </button>
            </div>
        </section>

        {{-- Payment method --}}
        <section x-show="currentPlan || state === 'past_due'" x-cloak class="mt-12">
            <h2 class="text-lg font-semibold text-gray-900">Payment method</h2>
            <p class="mt-1 text-sm text-gray-500">The payment method used to bill your subscription.</p>

            <div class="mt-5 rounded-2xl border border-gray-200 bg-white p-5 shadow-sm">
                <template x-if="paymentMethod.hasPaymentMethod">
                    <p class="text-sm text-gray-700" x-text="'Your current payment method is ' + paymentMethod.description + '.'"></p>
                </template>
                <template x-if="!paymentMethod.hasPaymentMethod">
                    <p class="text-sm text-gray-700">You do not have a payment method on file yet. Add one to make sure future payments go through.</p>
                </template>

                <div class="mt-4">
                    <button type="button" @click="updatePaymentMethod()" class="rounded-lg bg-[color:var(--payable-brand)] px-4 py-2 text-sm font-semibold text-white hover:opacity-90">
                        <template x-if="paymentMethod.hasPaymentMethod"><span>Update payment method</span></template>
                        <template x-if="!paymentMethod.hasPaymentMethod"><span>Add payment method</span></template>
                    </button>
                </div>
            </div>
        </section>

        {{-- Invoices --}}
        <section class="mt-12">
            <h2 class="text-lg font-semibold text-gray-900">Invoices</h2>

            @if ($portal['invoices']->isEmpty() && ! $portal['upcomingInvoice'])
                <div class="mt-5 rounded-2xl border border-gray-200 bg-white p-6 text-sm text-gray-500 shadow-sm">
                    You do not have any invoices yet.
                </div>
            @else
                <div class="mt-5 overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm">
                    <table class="min-w-full divide-y divide-gray-200 text-left text-sm">
                        <thead class="bg-gray-50 text-xs font-medium uppercase tracking-wide text-gray-500">
                            <tr>
                                <th class="px-6 py-3">Invoice</th>
                                <th class="px-6 py-3">Date</th>
                                <th class="px-6 py-3">Amount</th>
                                <th class="px-6 py-3 text-right">Download</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach ($portal['invoices']->items() as $invoice)
                                @if ($invoice['upcoming'] ?? false)
                                    <tr class="bg-emerald-50/50">
                                        <td class="px-6 py-4">
                                            <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-semibold text-emerald-700">Upcoming</span>
                                            <span class="mt-1 block text-xs text-gray-500">Billing period {{ \Illuminate\Support\Carbon::parse($portal['upcomingInvoice']['startsAt'])->toDateString() }} — {{ \Illuminate\Support\Carbon::parse($portal['upcomingInvoice']['endsAt'])->toDateString() }}</span>
                                        </td>
                                        <td class="px-6 py-4 text-gray-500">{{ \Illuminate\Support\Carbon::parse($invoice['startsAt'])->toDateString() }}</td>
                                        <td class="px-6 py-4 text-gray-700">{{ $invoice['due'] }}</td>
                                        <td class="px-6 py-4 text-right">
                                            <span class="inline-flex items-center gap-1.5 font-medium text-gray-400">
                                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 12h10.5m-10.5 0a5.25 5.25 0 106.75 5.04M6.75 12a5.25 5.25 0 01.768-6.536L9 8.25M15.75 12a5.25 5.25 0 01-6.75 5.04L9 15.75" /></svg>
                                                Scheduled
                                            </span>
                                        </td>
                                    </tr>
                                @else
                                    <tr class="hover:bg-gray-50">
                                        <td class="px-6 py-4 font-medium text-gray-900">{{ $invoice['number'] ?: $invoice['status'] }}</td>
                                        <td class="px-6 py-4 text-gray-500">{{ $invoice['billedAt'] }}</td>
                                        <td class="px-6 py-4 text-gray-700">{{ $invoice['total'] }}</td>
                                        <td class="px-6 py-4 text-right">
                                            <a href="{{ $invoice['downloadUrl'] }}" class="inline-flex items-center gap-1.5 font-semibold text-[color:var(--payable-brand,var(--payable-brand))] hover:opacity-80">
                                                View PDF
                                            </a>
                                        </td>
                                    </tr>
                                @endif
                            @endforeach
                        </tbody>
                    </table>

                    <div class="border-t border-gray-100 px-6 py-4">
                        <x-payable::pagination :paginator="$portal['invoices']" />
                    </div>
                </div>
            @endif
        </section>

        {{-- Footer --}}
        <footer class="mt-12 flex flex-col items-start justify-between gap-2 border-t border-gray-200 py-6 text-sm text-gray-500 sm:flex-row sm:items-center">
            <span>Questions? Email <a class="font-medium text-gray-700 underline" href="mailto:{{ config('payable.support_email', config('mail.from.address', 'support@example.com')) }}">{{ config('payable.support_email', config('mail.from.address', 'support@example.com')) }}</a>.</span>

            @if ($portal['termsUrl'] || $portal['privacyUrl'])
                <div class="flex items-center gap-2">
                    @if ($portal['termsUrl'])
                        <a href="{{ $portal['termsUrl'] }}" class="text-gray-500 hover:text-gray-900">Terms of Service</a>
                    @endif

                    @if ($portal['termsUrl'] && $portal['privacyUrl'])
                        <span class="text-gray-300">·</span>
                    @endif

                    @if ($portal['privacyUrl'])
                        <a href="{{ $portal['privacyUrl'] }}" class="text-gray-500 hover:text-gray-900">Privacy Policy</a>
                    @endif
                </div>
            @endif
        </footer>
    </main>

    {{-- Confirmation modal --}}
    <div x-show="confirmation" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div class="absolute inset-0 bg-gray-900/40" @click="closeConfirmation()"></div>

        <div class="relative w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">

            <template x-if="confirmation === 'cancel'">
                <div>
                    <h3 class="text-lg font-semibold text-gray-900" x-text="state === 'trialing' ? 'Cancel your trial?' : 'Cancel subscription?'"></h3>
                    <template x-if="state === 'trialing'">
                        <p class="mt-2 text-sm text-gray-500">Your free trial will end immediately and you will not be charged when it expires.</p>
                    </template>
                    <template x-if="state !== 'trialing'">
                        <p class="mt-2 text-sm text-gray-500">You will keep access until the end of your current billing period, after which your subscription will be canceled.</p>
                    </template>
                </div>
            </template>

            <template x-if="confirmation === 'change'">
                <div>
                    <h3 class="text-lg font-semibold text-gray-900">Change your plan?</h3>
                    <p class="mt-2 text-sm text-gray-500">You will be charged a prorated amount immediately when you change plans.</p>
                    <p class="mt-2 text-sm text-gray-500">
                        New plan: <span class="font-semibold text-gray-900" x-text="confirmedPlan ? confirmedPlan.name : ''"></span>
                        <span class="text-gray-400" x-text="interval === 'yearly' ? ' (yearly)' : ' (monthly)'"></span>
                    </p>
                </div>
            </template>

            <div class="mt-6 flex items-center justify-end gap-3">
                <button type="button" @click="closeConfirmation()" class="rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-semibold text-gray-600 hover:bg-gray-50">
                    Keep plan
                </button>
                <button type="button" @click="runConfirmation()" class="rounded-lg px-4 py-2 text-sm font-semibold text-white hover:opacity-90"
                        :class="confirmation === 'cancel' ? 'bg-red-600' : 'bg-[color:var(--payable-brand)]'">
                    <template x-if="confirmation === 'cancel'"><span>Cancel subscription</span></template>
                    <template x-if="confirmation === 'change'"><span>Change plan</span></template>
                </button>
            </div>
        </div>
    </div>

    <style>[x-cloak] { display: none !important; }</style>
</div>
@endsection