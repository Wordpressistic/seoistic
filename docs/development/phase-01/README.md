# Phase 1 mock-only development slice

Baseline: Wordpressistic/seoistic main at `59235cdc6058ed7312f86ecc15e12b6289892e28`; plugin 1.7.5; DB 1.5.0. Prepared on 2026-12-19 UTC against the owner’s Phase 1 brief. This isolated folder is not autoloaded, activated, or packaged as a plugin.

Run from the folder: `php smoke.php` (PHP 8.1+; no WordPress, Composer, database, secrets, or network). The 10-keyword size is a demo guard, not a vendor allowance. “Managed” and “BYO” name two independent synthetic fixtures, not connections. Reported volumes are invented, location participates in the cache key but does not make fixture figures regional, and this memory cache has no persistence, TTL, usage ledger, billing, credit or budget logic. Do not use the implementation or numbers in production.

## Architecture decisions to ratify

- Treat the current `ProxyClient` as a contract reference only. It is final and currently merges payload into its license envelope and may sleep after HTTP 429. Before reuse, isolate trusted fields from caller input and respect client request latency; a managed provider should send allowlisted intent only. Never put owner credentials into the plugin.
- Evaluate capability before selection, with no automatic fallback from Managed to customer-billed BYO (or vice versa). GSC free coverage cannot supply vendor keyword volume. Execute authorization and budget checks before real paid transport; cache by entitlement/installation where necessary and distinguish null measurement from zero.
- Existing rank-tracker history stores a device/locale-specific comparison surface. Confirm the target uniqueness semantics against seeded data before deduplication. Run migration against an isolated 1.7.5 copy, snapshot first, and review query lock, idempotence, data preservation and rollback.
- Separately document node/Worker hosting decision and retry/charge leases; do not assume vendor quotas or prices. Keep provider endpoint allowlists, typed bounded inputs, capped retries and uncoupled postback/settlement designs in the eventual implementation.

## Objective acceptance still open

1. Phase 0 merged/green, owner Managed/BYO decision and proxy hosting separately recorded.
2. Real idempotent 1.6.0 migration, safe uninstall, legacy preservation, and upgrade CI on an isolated copy.
3. Definitive real provider contracts and recorded sanitized fixtures; fail-closed entitlements, budget/kill switch and protected settings; no live CI calls.
4. Owner-run isolated BYO and Managed tests: one real keyword metric and one SERP job each; cache hit plus zero-cost ledger record; zero cap blocks outbound calls; invalid/replayed postbacks rejected; logs, responses, and UI do not disclose credentials.
5. Persistent cache, usage ledger, metering/budget integration, job claim/backoff, Data Sources admin, proxy implementation and release approval are not delivered here.

Tests cover deterministic driver selection, fixture isolation, normalization, missing data, invalid inputs, malformed fixture and memory cache behavior. Do not enable `SEOISTIC_DATA_PLATFORM` from this slice.
