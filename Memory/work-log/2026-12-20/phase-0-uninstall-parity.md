# Phase 0 session: opt-in uninstall parity

- Date: 2026-12-20 (Asia/Dhaka). Scope: Phase 0, Step 0.5 only.
- Repository: `Wordpressistic/seoistic`; clean starting revision `59235cdc6058ed7312f86ecc15e12b6289892e28`.
- Environment: an isolated working copy; no site or WordPress database.
- Code: use the installer-owned table inventory for opt-in uninstall. The two uptime tables are now included. The existing behavior for settings, credentials, schedules and deleting or keeping content was not changed.
- Before: the real uninstall entry point, recorded by a query spy, issued six of eight expected table drops in explicit-delete mode.
- After (PHP 8.4): preserve mode issued zero table drops and no post-meta deletion; explicit-delete mode issued all eight drops and the expected post-meta deletion. All 32 standalone license entitlement checks passed. CI runs both uninstall modes; existing WordPress clean-install / 1.5.2 upgrade smoke workflow is unchanged.
- This does not complete Phase 0 or change the source version, any published archive or any installed version. No real uninstall was performed. Review the draft PR before merge or release.
