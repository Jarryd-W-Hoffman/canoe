# Contributing to BillKit

## Sign off your commits

BillKit uses the [Developer Certificate of Origin](https://developercertificate.org/).
Every commit in a pull request must carry a sign-off certifying that you wrote
it, or otherwise have the right to submit it under the project's license:

```
Signed-off-by: Your Name <you@example.com>
```

`git commit -s` adds it for you, using the name and email in your git config,
which must match the commit's author. The DCO check fails a pull request with
any commit missing it. To sign off commits you have already made on a branch:

```bash
git rebase --signoff main
git push --force-with-lease
```

## Before you open a pull request

```bash
composer check     # Pint, PHPStan and the Pest suite
npm run typecheck  # TypeScript, across the portal and its tests
npm run lint       # Oxlint, with the type-aware rules
npm test           # the React component tests
```

If you changed anything under `resources/js` or `resources/css`, rebuild the
portal and commit the result:

```bash
npm ci
npm run build
```

The compiled bundle in `public/vendor/billkit` is what applications serve, so
CI rebuilds it and fails if the committed one does not match its source.

## What CI checks

- the suite on PHP 8.4 and 8.5, against both the newest and the lowest
  dependency versions `composer.json` allows;
- that BillKit installs on PHP 8.3 and every class loads there;
- formatting and static analysis;
- the portal's types and lint, the component tests, the bundle, and the smoke test
  between the server and the portal;
- the DCO sign-off on every commit.

Dependabot opens a pull request a week per ecosystem for minor and patch
updates, and one for each new major version. They go through the same checks.
