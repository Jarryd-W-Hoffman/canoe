import { existsSync, readFileSync } from "node:fs";
import { resolve } from "node:path";

import { fireEvent, waitFor, within } from "@testing-library/react";
import type { Page, PageProps } from "@inertiajs/core";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";

import { stubFetch } from "./fixtures";
import type { PaddleEvent } from "../../resources/js/types/paddle";
import type { PortalProps } from "../../resources/js/types/portal";

const FIXTURE = resolve(process.cwd(), "tests/js/__fixtures__/portal.html");

const DEFERRED = resolve(process.cwd(), "tests/js/__fixtures__/portal.deferred.json");

/**
 * The seam between what the server renders and what the frontend expects
 * of it.
 *
 * Both suites have been green while the portal was blank: an Inertia
 * client reading the page object from somewhere the server never wrote
 * it, a Paddle callback declared with two parameters when Paddle passes
 * one, an environment never set so a sandbox token hit production. None
 * of those are visible from either side alone, because each side was
 * behaving exactly as its own tests described.
 *
 * So this loads the markup the server really produced — written by the
 * PHP suite — and runs the real client against it.
 */
function fixture() {
  if (!existsSync(FIXTURE)) {
    throw new Error(
      "tests/js/__fixtures__/portal.html is missing. Run `composer test` " +
        "first: the PHP suite writes it from a real portal render."
    );
  }

  return readFileSync(FIXTURE, "utf8");
}

/** The page object the server rendered into the fixture. */
function renderedPage(): Page<PortalProps & PageProps> {
  const script = document.querySelector('script[data-page="app"]');

  if (!script?.textContent) {
    throw new Error("The fixture has no page object in it.");
  }

  return JSON.parse(script.textContent);
}

/** The element the portal mounts into. */
function mountPoint(): HTMLElement {
  const element = document.getElementById("app");

  if (!element) {
    throw new Error("The fixture has no #app element to mount into.");
  }

  return element;
}

/**
 * Answer the client's requests for deferred props with what the server
 * returned for them, recording which props each request asked for.
 */
async function serveDeferredProps(): Promise<string[][]> {
  const groups: Record<string, Record<string, unknown>> = JSON.parse(
    readFileSync(DEFERRED, "utf8")
  );

  const answers: Record<string, unknown> = Object.assign({}, ...Object.values(groups));

  const page = renderedPage();

  const requested: string[][] = [];

  const { http } = await import("@inertiajs/core");

  http.setClient({
    request: async (config) => {
      const partial = config.headers?.["X-Inertia-Partial-Data"];

      const only = (typeof partial === "string" ? partial : "")
        .split(",")
        .filter(Boolean);

      requested.push(only);

      return {
        status: 200,
        headers: { "x-inertia": "true" },
        data: JSON.stringify({
          component: page.component,
          url: page.url,
          version: page.version,
          props: Object.fromEntries(only.map((prop) => [prop, answers[prop]])),
        }),
      };
    },
  });

  return requested;
}

/** The inline script the root template uses to start Paddle.js. */
function paddleBootstrap(html: string): string {
  const scripts = [...html.matchAll(/<script>([\s\S]*?)<\/script>/g)].map(
    (match) => match[1]
  );

  const bootstrap = scripts.find((script) => script?.includes("Paddle.Initialize"));

  if (!bootstrap) {
    throw new Error("the portal did not render a Paddle bootstrap");
  }

  return bootstrap;
}

describe("the portal bootstrap the server renders", () => {
  it("starts Paddle in sandbox before initializing it", () => {
    const script = paddleBootstrap(fixture());

    const setEnvironment = script.indexOf("Paddle.Environment.set");
    const initialize = script.indexOf("Paddle.Initialize");

    // Paddle ignores an environment passed to Initialize, so ordering is
    // the whole contract: set it first, or a sandbox token reaches
    // production and every checkout is refused.
    expect(setEnvironment).toBeGreaterThan(-1);
    expect(setEnvironment).toBeLessThan(initialize);
  });

  it("forwards a Paddle event the way Paddle actually raises it", () => {
    const script = paddleBootstrap(fixture());

    let registered: ((event: PaddleEvent) => void) | undefined;

    const Paddle = {
      Environment: { set: vi.fn() },
      Initialize: (options: { eventCallback: (event: PaddleEvent) => void }) => {
        registered = options.eventCallback;
      },
    };

    // Running the script the server rendered is the point of this test.
    // oxlint-disable-next-line typescript/no-implied-eval
    new Function("Paddle", "window", script)(Paddle, window);

    if (!registered) {
      throw new Error("no eventCallback was registered");
    }

    const seen: (PaddleEvent | undefined)[] = [];

    window.addEventListener("paddle-event", (event) => seen.push(event.detail));

    // Paddle calls the callback with one { name, data } object.
    registered({ name: "checkout.completed", data: { id: "che_1" } });

    expect(seen).toHaveLength(1);
    expect(seen[0]).toEqual({
      name: "checkout.completed",
      data: { id: "che_1" },
    });
  });
});

describe("the portal the client mounts from it", () => {
  let requested: string[][];

  beforeEach(async () => {
    const html = fixture();

    document.documentElement.innerHTML = html
      .replace(/[\s\S]*?<body[^>]*>/, "")
      .replace(/<\/body>[\s\S]*/, "");

    vi.resetModules();

    // Every mount goes on to load its deferred props.
    requested = await serveDeferredProps();
  });

  afterEach(() => {
    document.documentElement.innerHTML = "";
  });

  it("mounts the page the server named", async () => {
    await import("../../resources/js/app");

    await waitFor(() =>
      expect(mountPoint().children.length).toBeGreaterThan(0)
    );
  });

  it("renders the plan the server sent, not a placeholder", async () => {
    await import("../../resources/js/app");

    await waitFor(() => {
      const text = mountPoint().textContent;

      expect(text).toContain("Billing");
      expect(text).toContain("Pro");
    });
  });

  it("shows the customer as subscribed rather than offering a first plan", async () => {
    await import("../../resources/js/app");

    await waitFor(() => {
      const text = mountPoint().textContent;

      expect(text).toContain("Current plan");
      expect(text).not.toContain("You are not subscribed yet.");
    });
  });

  it("paints before Paddle has answered, then loads the rest", async () => {
    const page = renderedPage();

    await import("../../resources/js/app");

    const app = within(mountPoint());

    // The first paint has the plans, and placeholders for the rest.
    await app.findByText("Choose your plan");

    expect(app.getByRole("status", { name: "Loading your invoices" })).toBeInTheDocument();

    await app.findByText(/You do not have a payment method on file yet/);

    await waitFor(() =>
      expect(app.queryByRole("status", { name: /Loading/ })).not.toBeInTheDocument()
    );

    // Every group the server deferred was asked for, and nothing else.
    expect(requested.flat().sort()).toEqual(
      Object.values(page.deferredProps ?? {}).flat().sort()
    );
  });

  it("calls the endpoints the server handed it rather than guessing them", async () => {
    const page = renderedPage();

    const fetchMock = stubFetch();

    await import("../../resources/js/app");

    // The page reloads itself after the action; that is not under test.
    const { router } = await import("@inertiajs/react");

    vi.spyOn(router, "reload").mockImplementation(() => {});

    // Mounting replaced the document's body, so query the app itself.
    const app = within(mountPoint());

    fireEvent.click(
      await app.findByRole("button", { name: "Cancel subscription" })
    );

    const dialog = await app.findByRole("dialog");

    fireEvent.click(
      [...dialog.querySelectorAll("button")].find(
        (button) => button.textContent === "Cancel subscription"
      )!
    );

    // A team's portal is only a team's portal if its actions say so: the
    // client must use the billable-scoped url the server rendered.
    await waitFor(() =>
      expect(fetchMock).toHaveBeenCalledWith(
        page.props.routes.cancel,
        expect.objectContaining({ method: "PUT" })
      )
    );
  });
});
