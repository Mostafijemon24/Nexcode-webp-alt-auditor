# Release Checklist

## Code & standards
- [ ] `php -l` clean on all PHP files.
- [ ] `composer lint` (PHPCS, WordPress + PHPCompatibility) passes.
- [ ] `php tests/standalone.php` passes.
- [ ] `composer test` (PHPUnit on the WP test suite) passes on PHP 7.4 and 8.2.
- [ ] WordPress Plugin Check (PCP) run; blocking issues resolved.
- [ ] Version bumped consistently in `nexcode-webp-alt-auditor.php`, `readme.txt`,
      `CHANGELOG.md`, and `package`/tag.

## Security & data integrity
- [ ] Every AJAX action verifies nonce + capability.
- [ ] File operations stay within approved locations; originals never deleted.
- [ ] Malformed/oversized images handled safely.
- [ ] Prepared SQL throughout; no untrusted paths.
- [ ] No secrets, debug logs, or private data committed.

## Compatibility & data
- [ ] Activation creates tables; deactivation clears cron; uninstall removes DB
      state as documented.
- [ ] Migration path verified from a prior version (when applicable).
- [ ] Diagnostics reflects the test server accurately.

## Documentation
- [ ] `README.md`, `readme.txt`, and `docs/*` match implemented behavior.
- [ ] `CHANGELOG.md` updated.
- [ ] `COMPATIBILITY.md` "Tested up to" matches the latest tested WP.
- [ ] POT regenerated (`wp i18n make-pot . languages/nexcode-webp-alt-auditor.pot`).

## Packaging
- [ ] Build ZIP excludes `vendor/`, `node_modules/`, tests, CI, and dev configs
      per `.gitignore`/`.distignore` as appropriate.
- [ ] Install from the ZIP on a clean site; smoke-test all seven screens.
- [ ] GitHub release tagged; CI green.

## WordPress.org (separate submission)
- [ ] `readme.txt` validates in the readme validator.
- [ ] Assets (banner/icon/screenshots) prepared.
- [ ] SVN trunk/tags prepared.
- [ ] Do **not** claim approval or publication before it actually happens.
