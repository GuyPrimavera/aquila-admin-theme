# Settings hardening in Aquila 4.0.0

Site settings saves, network policy changes, imports, restores and resets use the same named database lock within a WordPress network. A competing request receives HTTP 409. Save, import, reset and restore compare the reviewed revision after acquiring the lock. Exports also acquire the lock so they read one complete configuration.

The lock belongs to the WordPress database connection. The release was tested with one MariaDB write connection per request and with Redis object caching. On an installation that routes database queries across servers, verify that named lock queries and option writes use the same write database.

Portable site and network JSON exports and uploads share a 2 MB limit. Site exports contain fields Aquila can import. Local backup history includes raw site settings, legacy keys and extension values so administrators can recover the same site configuration. A successful import consumes its preview. A rejected or failed write can be reviewed and retried.

The HTTP tests pause an authorised write and submit another from a second request. They check the winning value, the pre-change backup and rejection of the stale form. They also cover missing and expired nonces, lower roles, large custom CSS exports, and network writes while a site save is waiting. The fixtures require a disposable WordPress site. Run `tests/run-browser.sh /absolute/path/to/wordpress write-safety` with the usual test environment. Set `AQUILA_EXPECT_PERSISTENT_CACHE=1` when testing a site with a persistent cache.

The browser matrix covers WordPress 6.4 and 7.1.5. WordPress 6.4 required explicit alignment for pagination controls and compact logo inputs. The visual fixture sets the current shared palette and checks the rendered colour scheme before capturing light, dark and compact baselines.
