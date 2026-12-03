# Twenty colour presets

The library contains 20 schemes. Existing IDs and all values for Aquila purple (`light`), Ocean, Forest and Dark are unchanged. New light schemes: Sapphire, Sky, Teal, Mint, Olive, Amber, Coral, Rose, Magenta and Slate. New dark schemes: Midnight, Deep ocean, Pine, Burgundy, Aubergine and Graphite.

Both Colours and Dark colours offer every scheme. Choosing one fills a complete palette in the preview, including inherited icon colours. Revert preview restores the original values, including blank inherited colours. Only Save Changes writes settings. Individual colours remain editable. No saved configuration, default display mode or upgrade profile is changed by discovering or previewing a preset.

Validation:

- `tests/presets.php` checks exactly 20 unique schemes and matching translated labels, complete valid hex roles, inherited icon colours, and byte-for-byte legacy palette identity against the pre-change definitions. Ten text pairs per scheme have contrast of at least 4.5:1; new schemes also have at least 3:1 control-border contrast against their input surface. These checks do not certify every rendered component or a user's later custom colours.
- `tests/presets.cjs` passes 44 workflows per browser in Chromium, Firefox and WebKit (132 total): every scheme previews on both tabs, preview does not save, revert restores original colours, and selected light/dark palettes save and reload.
- Existing integration (81), release (66) and code-review (58) assertions pass on the disposable WordPress 7.1.5/PHP 8.3 site. The palette definitions also load under PHP 7.4; runtime standards/compatibility and static checks pass.
- The translation template includes all 16 new names. No em dashes were introduced. Version remains 4.0.0.

The runtime ZIP and prepared SVN trunk/tag match source; repeat builds are identical. Evidence is in `build/aquila-presets-400/`. Earlier broad release totals are historical, not reruns for this change. Remote CI, manual accessibility/language acceptance and unavailable licensed integrations remain unverified. Nothing has been published.
