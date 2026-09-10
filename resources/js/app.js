import Alpine from "alpinejs";

window.Alpine = Alpine;

const csrfToken = () =>
  (document.querySelector('meta[name="csrf-token"]') || {}).content || "";

const request = async (url, options = {}) => {
  const body =
    options.body !== undefined
      ? typeof options.body === "string"
        ? options.body
        : JSON.stringify(options.body)
      : undefined;

  const response = await fetch(url, {
    method: options.method || "GET",
    credentials: "same-origin",
    headers: {
      Accept: "application/json",
      "X-Requested-With": "XMLHttpRequest",
      "X-CSRF-TOKEN": csrfToken(),
      ...(body !== undefined && typeof options.body !== "string"
        ? { "Content-Type": "application/json" }
        : {}),
    },
    body,
  });

  const payload = await response.json().catch(() => ({}));

  if (!response.ok) {
    throw new Error(payload.message || "Something went wrong.");
  }

  return payload;
};

const sleep = (ms) => new Promise((resolve) => setTimeout(resolve, ms));

const waitFor = async (predicate, timeout = 5000) => {
  const started = Date.now();

  while (!predicate()) {
    if (Date.now() - started > timeout) {
      throw new Error("Checkout is taking longer than expected to load.");
    }

    await sleep(100);
  }
};

Alpine.data("payablePortal", () => {
  const portal = window.Payable || {};

  return {
    path: portal.portalPath || "billing",
    interval: portal.defaultInterval || "monthly",
    state: portal.state || "none",
    subscribed: Boolean(portal.subscribed),
    plans: portal.plans || { monthly: [], yearly: [] },
    currentPlan: portal.currentPlan,
    currentInterval: portal.currentInterval,
    seat: portal.seat || { enabled: false, count: 1, label: "seat" },
    seats: (portal.seat && portal.seat.count) || 1,
    trial: portal.trial || {},
    customer: portal.customer || {},
    paymentMethod: portal.paymentMethod || {
      hasPaymentMethod: false,
      description: null,
    },
    updatingPaymentMethod: false,
    invoices: portal.invoices,
    lastPayment: portal.lastPayment,
    nextPayment: portal.nextPayment,
    pending: Boolean(portal.pendingCheckoutId),
    busy: {},
    error: null,
    confirmation: null,
    confirmedPlan: null,

    init() {
      if (this.pending) {
        this.pollStatus();
      }
    },

    planList() {
      return this.plans[this.interval] || [];
    },

    isCurrentPlan(plan) {
      return this.current(plan);
    },

    current(plan) {
      return (
        this.currentPlan &&
        this.currentPlan.name === plan.name &&
        this.currentInterval === plan.interval
      );
    },

    currentPlanFor(interval) {
      if (!this.currentPlan || this.currentInterval !== interval) {
        return null;
      }

      return this.plans[interval]?.find(
        (plan) => plan.name === this.currentPlan.name
      );
    },

    selectInterval(interval) {
      this.interval = interval;
    },

    async subscribe(plan) {
      await this.withoutError(async () => {
        const payload = await request(`/${this.path}/subscription`, {
          method: "POST",
          body: {
            plan: plan.name,
            interval: this.interval,
            seats: this.seat.enabled ? this.seats : 1,
          },
        });

        if (payload.checkout) {
          await this.openCheckout(payload.checkout);
        }
      });
    },

    select(name) {
      const plan = this.findPlan(name);

      if (!plan) {
        return;
      }

      if (this.subscribed) {
        this.confirmChange(plan);
      } else {
        this.subscribe(plan);
      }
    },

    findPlan(name) {
      return this.plans[this.interval]?.find((plan) => plan.name === name);
    },

    async changePlan(plan) {
      if (this.isCurrentPlan(plan)) {
        return;
      }

      await this.withoutError(async () => {
        const payload = await request(`/${this.path}/subscription`, {
          method: "PUT",
          body: {
            plan: plan.name,
            interval: this.interval,
            seats: this.seat.enabled ? this.seats : null,
          },
        });

        if (payload.status === "ok") {
          window.location.reload();
        }
      });
    },

    async updateSeats() {
      if (!this.currentPlan) {
        return;
      }

      await this.withoutError(async () => {
        const payload = await request(`/${this.path}/subscription`, {
          method: "PUT",
          body: {
            plan: this.currentPlan.name,
            interval: this.currentInterval || this.interval,
            seats: this.seats,
          },
        });

        if (payload.status === "ok") {
          window.location.reload();
        }
      });
    },

    async cancelSubscription() {
      await this.withoutError(async () => {
        const payload = await request(`/${this.path}/subscription/cancel`, {
          method: "PUT",
        });

        if (payload.status === "ok") {
          this.confirmation = null;
          window.location.reload();
        }
      });
    },

    async resumeSubscription() {
      await this.withoutError(async () => {
        const payload = await request(`/${this.path}/subscription/resume`, {
          method: "PUT",
        });

        if (payload.status === "ok") {
          window.location.reload();
        }
      });
    },

    async updatePaymentMethod() {
      await this.withoutError(async () => {
        const payload = await request(`/${this.path}/subscription/payment-method`, {
          method: "PUT",
        });

        this.updatingPaymentMethod = true;

        await this.openCheckout(payload.checkout);
      });
    },

    confirmCancel() {
      this.confirmation = "cancel";
    },

    confirmChange(plan) {
      this.confirmation = "change";
      this.confirmedPlan = plan;
    },

    runConfirmation() {
      if (this.confirmation === "cancel") {
        return this.cancelSubscription();
      }

      if (this.confirmation === "change") {
        const plan = this.confirmedPlan;
        this.confirmation = null;
        this.confirmedPlan = null;
        return this.changePlan(plan);
      }
    },

    closeConfirmation() {
      this.confirmation = null;
      this.confirmedPlan = null;
    },

    async openCheckout(checkout) {
      await waitFor(() => window.Paddle && window.Paddle.Checkout);

      try {
        window.Paddle.Checkout.open(checkout);
      } catch (error) {
        this.setError(error);
      }
    },

    handlePaddleEvent(event) {
      const { event: name, data } = event.detail;

      if (name !== "checkout.closed" || !data) {
        return;
      }

      // A payment-method update never creates a subscription, so there is
      // nothing to sync. Reload once Paddle has saved the new method so the
      // portal re-renders it from the Paddle API.
      if (this.updatingPaymentMethod) {
        this.updatingPaymentMethod = false;

        if (data.completed) {
          window.location.reload();
        }

        return;
      }

      if (data.completed) {
        const checkoutId = data.checkout && data.checkout.id;

        if (checkoutId) {
          this.recordPendingCheckout(checkoutId);
        }
      }
    },

    async recordPendingCheckout(checkoutId) {
      this.pending = true;

      await this.withoutError(async () => {
        const payload = await request(`/${this.path}/pending-checkout`, {
          method: "POST",
          body: { checkout_id: checkoutId },
        });

        if (payload.status === "ok") {
          this.pollStatus();
        }
      });
    },

    async pollStatus() {
      this.state = "pending";

      for (let attempt = 0; attempt < 20; attempt++) {
        await sleep(3000);

        try {
          const payload = await request(`/${this.path}/status`);

          if (!payload.pending && payload.subscribed) {
            window.location.reload();
            return;
          }
        } catch (error) {
          // Keep polling; the checkout may not have synced yet.
        }
      }

      window.location.reload();
    },

    async withoutError(callback) {
      this.error = null;

      try {
        await callback();
      } catch (error) {
        this.setError(error);
      }
    },

    setError(error) {
      this.error =
        error && error.message ? error.message : "Something went wrong.";
    },
  };
});

Alpine.start();