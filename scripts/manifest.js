import { createHash } from "node:crypto";
import { mkdirSync, readFileSync, writeFileSync } from "node:fs";

/**
 * Record the version of the compiled portal.
 *
 * Inertia forces a full page load when this changes, so it must change
 * only when the assets do. A hash of what was built does that, and every
 * server that publishes the same bundle reports the same version.
 * BillKit::assetVersion() reads it, and ShippedAssetsTest recomputes it.
 */
const directory = "public/vendor/billkit";

const version = createHash("sha256")
  .update(readFileSync(`${directory}/billkit.js`))
  .update(readFileSync(`${directory}/billkit.css`))
  .digest("hex")
  .slice(0, 16);

mkdirSync(directory, { recursive: true });

writeFileSync(`${directory}/manifest.json`, JSON.stringify({ version }) + "\n");
