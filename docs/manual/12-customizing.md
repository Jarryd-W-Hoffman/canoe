# Customizing

Make the portal look and sound like your app: your brand color and logo, your language, your wording. And if you need more, the template and the React source are yours to change.

![The portal in dark mode, with the brand color on the buttons and the current plan.](images/portal-dark.png)

## Brand and dark mode

```dotenv
CANOE_BRAND_COLOR=#10b981           # buttons, links, the current plan
CANOE_BRAND_LOGO=/images/logo.svg
CANOE_BRAND_LOGO_DARK=/images/logo-light.svg
CANOE_BRAND_DISPLAY=both            # both, logo or name
```

- **The header** shows your logo beside your app's name by default. Set `CANOE_BRAND_DISPLAY` to `logo` to show the logo alone (it keeps its proportions, so a wide wordmark works) or to `name` for the name alone. Without a logo, the name is shown whatever the setting says.
- **Dark mode** follows the customer's system, and Paddle's checkout opens to match. A logo drawn for a light background can vanish on the dark header, so set `CANOE_BRAND_LOGO_DARK` to a version for dark backgrounds.
- **Check your brand color reads on both:** it colors links and buttons against dark surfaces as well as white ones.
- **Links:** `CANOE_DASHBOARD_URL` is where **Return to application** goes (a billable's own `dashboard_url` wins). `CANOE_TERMS_URL` and `CANOE_PRIVACY_URL` add links to the footer.

## Translate the portal

Canoe speaks your app's language. Everything it says is a Laravel package translation under `canoe::`, in two files:

- `lang/en/portal.php`: the portal itself, sent with the page;
- `lang/en/messages.php`: what the server says, such as why a request failed, why the `subscribed` middleware turned a customer away, and how their payment method is described.

1. Publish them:

   ```bash
   php artisan vendor:publish --tag="canoe-lang"
   ```

2. They land in `lang/vendor/canoe`. Add a folder beside `en` for each language, such as `lang/vendor/canoe/de/portal.php`. The portal speaks it whenever that's the app's locale.

A translation needs only the lines it changes: any it leaves out fall back to your fallback locale, then English. Edit the English files to change the wording.

```text
for each line the portal needs:
    use the app locale's line, if there is one
    else the fallback locale's
    else English
```

Lines use Laravel's `:name` placeholders. A line that depends on a count gives its forms separated by `|`, one for each plural category the language has, in the order `zero`, `one`, `two`, `few`, `many`, `other`. English has `one` and `other`. Dates, amounts and lists are formatted for the app's locale.

The seat name comes from the billable's `seat_name`, and its plural from Laravel's pluralizer, so set `seat_name` in your app's language. Plan names, descriptions, features and incentives are your own configuration, shown as you write them.

### The checkout's language

Paddle's checkout opens in the app's language too, as far as Paddle has it: `de_DE` opens it in German, `pt_BR` in Brazilian Portuguese and `zh_CN` in Simplified Chinese. Paddle's checkout comes in fewer languages than the portal can be translated into; for one it lacks, the checkout opens in your fallback locale's language.

Set `CANOE_CHECKOUT_LOCALE` to one of Paddle's codes to always use that language, or to `null` to let Paddle follow the customer's browser. A `config/canoe.php` published before this setting existed says `'en'`: change it to `'app'` to follow your locale.

## Edit the root template

The root template is where Paddle.js is started and the bundle is loaded:

```bash
php artisan vendor:publish --tag="canoe-views"
```

It's published to `resources/views/vendor/canoe/app.blade.php`. A published copy doesn't change when Canoe does, so compare it with the package's template after upgrading: the `<body>` classes, for one, carry the dark mode background.

## Why the portal ships compiled

Canoe ships `public/vendor/canoe/canoe.js` and `canoe.css` already built. Installing the package and running `canoe:install` is enough to serve the portal: your app needs no Node, no Vite, no React and no Inertia client setup of its own, and Canoe works the same whether your frontend is Blade, Livewire, Vue or nothing at all.

The alternative, publishing the raw components for your build to compile, would make the package depend on your app having React, the Inertia client, Tailwind and a page resolver already wired up. That's the right model for a scaffolding package like Breeze, which copies itself into your app and stops being a dependency. It's the wrong one here, where the point is that the portal arrives working.

### Keep the assets up to date

The compiled bundle is copied into your `public` folder, so updating the package doesn't update the copy your app serves. Republish it after every update:

```bash
php artisan vendor:publish --tag="canoe-assets" --force
```

Or make it automatic, in your app's `composer.json`:

```json
"post-update-cmd": [
    "@php artisan vendor:publish --tag=canoe-assets --force"
]
```

The asset URLs carry a hash of the bundle, so browsers and CDNs fetch the new files as soon as they're published.

### Build the portal yourself

If you'd rather compile the portal in your own build, publish its source:

```bash
php artisan vendor:publish --tag="canoe-source"
```

That puts the components in `resources/js/vendor/canoe`, and resolving and compiling them is up to you. They're TypeScript (`.ts` and `.tsx`), which Vite and esbuild compile without further setup; the props the server sends are typed in `types/portal.ts`. This is a fork: package updates won't reach the published copies.

### Change the portal in Canoe itself

To work on the portal in this repository, edit the React components under `resources/js` and rebuild:

```bash
npm ci
npm run typecheck
npm run build      # or npm run dev to rebuild on change
```

esbuild strips the types as it bundles without checking them, so `npm run typecheck` is what checks them. The build compiles the Tailwind CSS and the React bundle into `public/vendor/canoe/`. `npm ci` installs exactly the versions in `package-lock.json`, so the bundle you build is the one anyone else would build from the same source.

## Caching Paddle's answers

Drawing the portal costs several calls to Paddle. Set `CANOE_CACHE_TTL` to a number of seconds to cache the answers that can be slightly stale: plan pricing, the next scheduled payment and the upcoming invoice. `0`, the default, turns caching off. `CANOE_CACHE_STORE` picks a cache store other than the default.

| Answer | Cached? |
| --- | --- |
| Plan prices | Yes |
| Next payment, upcoming invoice | Yes, until the subscription changes |
| Payment method | Never: a customer always sees the one they just added |
| Account credit | Never |

A cached next payment or upcoming invoice stops being used the moment the subscription changes (a new plan or seat count, a cancellation, a resume or a pause), whether that's made in the portal or arrives by webhook. So the TTL only limits how stale an answer can get while nothing about the subscription moves.

## Rate limits

Every change a customer makes is a call to Paddle, and each payment method update creates a Paddle transaction, so the portal's endpoints are throttled per customer (per IP for a guest):

| Limiter | Limit | Endpoints |
| --- | --- | --- |
| `canoe` | 10 a minute | subscribe, change plan, cancel, pause, resume, payment method, pending checkout, invoice download |
| `canoe-status` | 60 a minute | the status endpoint the portal polls while it waits on a webhook |

To change either, define a limiter with the same name in one of your own service providers. Canoe only defines its own when you haven't:

```php
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

RateLimiter::for('canoe', fn (Request $request) => Limit::perMinute(30)->by($request->user()?->id ?: $request->ip()));
```

## See also

- [Configuration reference](13-configuration.md) · [How it works](14-how-it-works.md)
