/**
 * Takes the user manual's screenshots.
 *
 * The Manual test suite (tests/Manual/PortalStatesTest.php) renders the real
 * portal for a demo customer in each state, with Paddle faked, and writes
 * the pages to tests/Manual/__states__. This opens each page in Chromium
 * with the compiled bundle, does what the shot needs (opening a dialog,
 * switching to yearly) and saves the screenshot into docs/manual/images.
 *
 *     npm run build && npm run screenshots
 *
 * Nothing reaches the network: the bundle is served from public/, and
 * Paddle.js is replaced with a stand-in that does nothing.
 */
import { execFileSync } from "node:child_process";
import { existsSync, mkdirSync, readFileSync } from "node:fs";
import { resolve } from "node:path";

import { chromium } from "playwright";

const root = resolve(import.meta.dirname, "..");
const states = resolve(root, "tests/Manual/__states__");
const images = resolve(root, "docs/manual/images");

const PORTAL_URL = "http://localhost/billing";

const PADDLE_STUB = `window.Paddle = {
  Environment: { set() {} },
  Initialize() {},
  Checkout: { open() {} },
};`;

/** The parts of the page a shot can be cropped to. */
const parts = {
  currentPlan: "main > div:first-of-type",
  plans: 'main > section:has(h2:text-is("Choose your plan"))',
  seats: 'main > section:has(h2:text-is("Manage seats"))',
  paymentMethod: 'main > section:has(h2:text-is("Payment method"))',
  invoices: 'main > section:has(h2:text-is("Invoices"))',
};

/**
 * Every screenshot in the manual: the state it is taken of, what to do
 * first, and what to keep. Without `part` the visible window is kept, or
 * the whole page with `fullPage`.
 */
const shots = [
  { name: "portal", state: "subscribed", fullPage: true },
  { name: "portal-dark", state: "subscribed", dark: true },
  { name: "new-customer", state: "new-customer" },
  { name: "plans-yearly", state: "new-customer", click: "Yearly", part: "plans" },
  {
    name: "plans-seats",
    state: "new-customer-seats",
    click: ["Add one member", "Add one member"],
    part: "plans",
  },
  { name: "pending", state: "pending", height: 560 },
  { name: "current-plan", state: "subscribed", part: "currentPlan" },
  { name: "change-plan-dialog", state: "subscribed", click: "Change plan" },
  { name: "cancel-dialog", state: "subscribed", click: "Cancel subscription" },
  { name: "pause-dialog", state: "subscribed", click: "Pause subscription" },
  { name: "canceling", state: "canceling", part: "currentPlan" },
  { name: "pausing", state: "pausing", part: "currentPlan" },
  { name: "paused", state: "paused" },
  { name: "resume-dialog", state: "paused", click: "Resume subscription" },
  { name: "trialing", state: "trialing", part: "currentPlan" },
  { name: "cancel-trial-dialog", state: "trialing", click: "Cancel subscription" },
  { name: "past-due", state: "past-due" },
  { name: "seat-manager", state: "seats", part: "seats" },
  { name: "payment-method", state: "subscribed", part: "paymentMethod" },
  { name: "invoices", state: "subscribed", part: "invoices" },
  { name: "account-credit", state: "credit", part: "currentPlan" },
];

if (!existsSync(resolve(root, "public/vendor/canoe/canoe.js"))) {
  throw new Error("Build the portal first: npm run build");
}

// The states are rendered fresh each run, so they match the code.
execFileSync("vendor/bin/pest", ["--testsuite=Manual"], { cwd: root, stdio: "inherit" });

mkdirSync(images, { recursive: true });

const browser = await chromium.launch();

for (const shot of shots) {
  const context = await browser.newContext({
    viewport: { width: 1280, height: shot.height ?? 900 },
    deviceScaleFactor: 2,
    colorScheme: shot.dark ? "dark" : "light",
    reducedMotion: "reduce",
  });

  const page = await context.newPage();

  const html = readFileSync(resolve(states, `${shot.state}.html`), "utf8");

  await page.route("**/*", (route) => {
    const url = new URL(route.request().url());

    if (url.hostname === "cdn.paddle.com") {
      return route.fulfill({ contentType: "text/javascript", body: PADDLE_STUB });
    }

    if (url.pathname.startsWith("/vendor/canoe/")) {
      return route.fulfill({ path: resolve(root, "public", url.pathname.slice(1)) });
    }

    if (url.href === PORTAL_URL) {
      return route.fulfill({ contentType: "text/html", body: html });
    }

    return route.fulfill({ status: 404, body: "" });
  });

  await page.goto(PORTAL_URL);
  await page.locator("main h1").waitFor();

  for (const name of [shot.click ?? []].flat()) {
    await page.getByRole("button", { name, exact: true }).first().click();
  }

  // Let fades and the dialog's entrance finish.
  await page.waitForTimeout(400);

  const path = resolve(images, `${shot.name}.png`);

  if (shot.part) {
    // A margin around the part, so its border and shadow are kept.
    const box = await page.locator(parts[shot.part]).boundingBox();
    const margin = 24;

    await page.screenshot({
      path,
      fullPage: true,
      clip: {
        x: box.x - margin,
        y: box.y - margin,
        width: box.width + margin * 2,
        height: box.height + margin * 2,
      },
    });
  } else {
    await page.screenshot({ path, fullPage: shot.fullPage ?? false });
  }

  console.log(`  ✓ ${shot.name}.png`);

  await context.close();
}

await browser.close();
