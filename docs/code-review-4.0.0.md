# Code review and quality follow-up: Aquila 4.0.0

Reviewed locally on **30 November 2026**. Scope: the loaded bootstrap, all runtime PHP modules and JavaScript, settings storage, imports/history, network policy, preference persistence, integration hooks and toolbar actions. The legacy compiler/styles are not loaded or packaged and were left intact in the checkout. Version remains 4.0.0; nothing has been published.

## Findings addressed

| Priority | Finding | Resolution |
|---|---|---|
| P1 | A failed multi-section update rolled back every snapshot group, including unrelated changes made after the snapshot. | Roll back only attempted writes, in reverse order. Preserve later values that no longer match this operation, and report that recovery may require the retained backup. |
| P1 | Preference saves passed unslashed extension strings into a metadata API that removes slashes. | Apply the inverse native escaping recursively before storage; preserve paths, JSON, arrays and object extension values. |
| P1 | Analytics provider callbacks could read Aquila settings while the schema was still being constructed, causing recursion. | Cache complete stable definitions before resolving providers; keep integration lookups out of ordinary reads and guard recursive provider resolution. |
| P2 | Provider choices cached before late registration could be displayed or validated incorrectly. | Resolve current choices for form/validation metadata. Unavailable selections have a safe read-time fallback without rewriting stored values. Optional provider exceptions retain available built-in providers. |
| P2 | Site import previews did not become stale when network defaults/locks changed. | Bind previews to both site state and network policy. Earlier pending previews must be generated again; saved settings are retained. |
| P2 | Cached preview token/hash/change types could cause fatal errors or bypass normal field validation. | Share validation between display and apply; validate structure, token, hashes, changed fields and allowed groups. Merge partial cached rows with saved data and preserve unchanged legacy/extension values. Network previews receive the same shared validation treatment. |
| P2 | Persistence verification compared PHP object identities rather than stored contents. | Centralise type-preserving value comparison and use it for storage verification, no-op detection and rollback ownership checks. |
| P2 | Preference save/reset displayed success even when storage rejected the operation. | Verify the resulting metadata, distinguish a successful no-op from failure, and show a controlled error on failed writes. |
| P2 | A later validation/AJAX submit handler could cancel a form after the dirty warning had been cleared. | Retain the submit event and inspect its final state at navigation time. New edits invalidate the pending submission. Native successful saves still navigate without a warning. |
| P2 | Notice grouping could try to move an ancestor that contained its own panel. | Reject self/ancestor moves using actual DOM containment. Preserve native notice nodes and handlers. |
| P2 | Grouped notices promoted to errors could disappear if their original wrapper/placeholder had been removed. | Restore them to a connected original position or the main notice area; keep critical messages visible. |
| P2 | Toolbar pin resizing assumed its original menu/markers still existed and could restore actions removed by another script. | Ignore disconnected or externally moved nodes and stop when the owning toolbar disappears. |
| P2 | Shortcut checks accepted same-host public paths, alternate ports, credentials and non-HTTP schemes. | Accept canonical current-site/current-user admin origins and paths only, including legitimate self/network admin links; retain capability and menu-policy checks. |
| P2 | Re-entrant compound updates could interfere with the shared writing/rollback state. | Reject nested compound writes with a controlled busy result. |
| P2 | Loading a second copy of the bootstrap could redefine constants/runtime classes. | Return when an Aquila runtime has already defined its bootstrap constant. |
| P3 | Import review reported unchanged checkbox/latent values as changes and nested another settings wrapper/main heading. | Compare normalised values, skip unchanged raw fields, and render a labelled review section inside the existing settings page. |
| P3 | Palette/token and More-menu definitions were duplicated; preset construction repeated on colour reads. | Use one colour-token mapping and More-node definition, memoise immutable built-in presets without references, and reuse the computed RGB value. |
| P3 | Asking the settings reader for an unknown `brand_name` could dereference a missing definition. | Require a known field before applying that field's special fallback. |

## Verification approach

`tests/review.php` covers rejected persistence, no-op saves/resets, escaped and object extension values, partial/corrupt cached previews, stale hashes, network locks, rollback with later/unrelated edits, nested writes, canonical URLs, dynamic/recursive/failed providers, bootstrap re-entry and palette value ownership. It runs only on explicitly disposable local sites and restores its fixture state.

`tests/review.cjs` uses real browser forms to check early and late cancelled submissions, native saves, JSON upload/review/apply, stale HTTP 409 rejection notice containment/critical restoration, and toolbar DOM removal. Existing release workflows are rerun separately, including media selection, native editor actions, password reset/authentication and recovery. The CI definition includes the new PHP and browser regressions; remote CI has not been run.

Brand, light, dark and system CSS variable output was captured before the review and compared afterwards using the same saved configuration. All four outputs are byte-identical. No visual redesign, option-name migration or settings reset is part of this review.

Final counts, exact ZIP verification, runtime compatibility and cleanup are recorded in [current release verification](release-verification-4.0.0.md). Evidence lives in `build/aquila-review-400/` outside the runtime package.

## Practical limits

Rollback protects values observed when recovery runs; it does not provide a database-wide transaction spanning arbitrary WordPress or third-party writes. Settings history is not a full site/database backup. Tests simulate the identified interleavings and storage failures, rather than claiming every possible hosting/database race has been eliminated. Previously documented integration and connected-service limits remain outside this review’s verification scope.


## Final results

The exact 53-file 4.0.0 package passes **585 PHP assertions** across current, minimum and multisite environments, and **69 browser checks** across Chromium, Firefox and WebKit. All four pre-review palette outputs match, working-site state is preserved, runtime standards/compatibility checks pass, and Plugin Check has zero errors with one reviewed existing translation-loader warning. The review does not rerun every earlier visual or licensed-plugin scenario. Source, package, staged SVN tree and all three test installations were verified byte for byte before cleanup.

The later same-day [quality follow-up](quality-improvements-4.0.0.md) extends this earlier review. Use [current release verification](release-verification-4.0.0.md) for the latest package and totals.
