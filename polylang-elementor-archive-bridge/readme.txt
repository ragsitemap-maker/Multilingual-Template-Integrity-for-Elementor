=== Multilingual Template Integrity for Elementor ===
Contributors: site-development-team
Tags: elementor, templates, theme builder, polylang, acf
Requires at least: 6.5
Requires PHP: 7.4
Stable tag: 1.17.4
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Protects multilingual Elementor template integrity, Polylang language links and template editing.

== Description ==

Formerly Polylang Elementor Archive Bridge.
Previously named Template Integrity Bridge for Elementor.
Multilingual Template Integrity for Elementor is an independent compatibility plugin, not affiliated with or endorsed by Elementor or Polylang.

This product focuses on Polylang multilingual template and language-link integrity. ACF context correction and editor save protection retain their independent feature-specific dependencies.

The Settings > Multilingual Template has three tabs on one page:

* Multilingual Integrity: automatic Polylang taxonomy condition mapping, Conditions Cache Protection and existing Polylang language-switcher links fallback.
* Template Protection: Archive ACF term correction and Nested Loop Conditions Save Protection.
* Taxonomy Recovery: Rebuild Selected Taxonomy Archive Language Links through the existing guarded manual tool, plus automatic protection from known unsafe WP Fastest Cache cleanup modes.

Switching tabs does not reload the page and preserves unsaved inputs. Each settings tab saves only its own controls and returns to that tab. Mapping is always active when its required APIs exist. Conditions Cache Protection, switcher fallback and nested editor protection default off. Archive ACF correction defaults on but applies only to the exact taxonomy Archive > Template widget > directly selected Loop Item structure; an upstream correct value always wins.

Archive ACF correction preserves post identity during real Atomic Loop iterations, including those inside the same document. The nested editor guard suppresses only the known legacy empty conditions request without an explicit target; targeted saves, non-empty conditions and unknown payloads continue through Elementor.

Recovery uses current Polylang/WordPress evidence for public selected taxonomies, one lock and a verified transaction. It never guesses ambiguous groups, creates terms/languages, rewrites Elementor Display Conditions or repairs an external page cache. Category alone is selected by default; the selection is not persisted. Known unsafe all_warnings/orphaned_term_relationships cleanup modes and the known scheduled callback are blocked while active; unknown future entries are outside the claim.

Optional dependency/API failures preserve native behavior. No activation migration, background repair, telemetry or remote request.

Rendering optimization and Carousel initial display are now maintained by the separate Loop Rendering for Elementor product. This plugin no longer loads, registers, reads, saves or deletes their inherited options. Existing saved rendering choices are left untouched.

== Installation ==

1. Upload the plugin ZIP through Plugins > Add New > Upload Plugin, or copy polylang-elementor-archive-bridge to wp-content/plugins.
2. Open the Settings > Multilingual Template and choose Multilingual Integrity, Template Protection or Taxonomy Recovery.
3. Enable optional corrections only for their documented symptoms. Keep the exact ACF structure and supported integrations in mind.
4. Use the manual recovery tool only for explicitly selected public Polylang taxonomies; inspect unresolved terms separately.
5. Update this plugin to1.17.0 before activating standalone Loop Rendering for Elementor. Its new owner reads existing rendering choices without migration.

== Frequently Asked Questions ==

= Does the update change plugin installation identity? =
No. The original polylang-elementor-archive-bridge folder, main filename, Text Domain, base page slug and four integrity options remain unchanged.

= Does retiring rendering delete its saved choices? =
No. Both inherited tib_loop* options remain untouched and inert in this plugin. The independent Loop product owns their controls and runtime.

= What dependencies are needed? =
Elementor Pro supplies template-specific APIs; Polylang supplies multilingual mapping/navigation/recovery; ACF supplies the precise Archive field lookup. Each feature checks its own APIs and preserves native behavior when unavailable.

== Changelog ==

= 1.17.4 =
* Preserve explicitly targeted Theme Builder conditions saves, including clearing conditions, while retaining protection for the known legacy empty Loop Item request.
* Keep the native post identity during Atomic Loop iterations inside an embedded Loop Item; retain Archive term correction outside real iterations.

= 1.17.3 =
* Move Multilingual Template under Settings to reduce top-level sidebar entries.
* Keep all three in-page tabs, saved settings and feature behavior; update script scope, Settings link and recovery return URL.

= 1.17.2 =
* Rename the main menu to Multilingual Template and replace separate submenu pages with three tabs on one screen.
* Switch instantly without reloading or discarding unsaved inputs; support keyboard navigation and browser history.
* Preserve separate Settings API saves and guarded recovery, returning each action to its tab.

= 1.17.1 =
* Adopt the public name Multilingual Template Integrity for Elementor and clarify its Polylang integration and supporting template protections.
* Preserve the Template Integrity menu, three category pages, installation/settings identities and all feature behavior.
* No migration, rendering change, package or installation is performed by this source rename.

= 1.17.0 =
* Retire Loop rendering modules, page/settings and diagnostics into the independent Loop Rendering for Elementor product.
* Preserve Multilingual Integrity, Template Protection and Taxonomy Recovery, all existing integrity defaults and stored settings.
* Leave inherited rendering switches/template lists untouched for the new owner; no data migration or deletion.
* This source-only retirement does not install or publish either product.


= 1.16.6 =
* Classify existing features into Multilingual Integrity, Template Protection, Loop Rendering, and Taxonomy Recovery under the standalone Template Integrity menu.
* Save only the current page's options and return manual recovery results to Taxonomy Recovery; preserve feature behavior, defaults, and saved values.
* Local packaging does not establish installation or public-site acceptance. The verified Docker installation remains 1.16.3.

= 1.16.5 =
* Move Template Integrity to its own top-level WordPress admin menu with a native shield icon.
* Keep existing settings and administrator access; update direct links and recovery redirects, and retain save/validation notices.


= 1.16.4 =
* Match native zero flex spacing when the effective Carousel gap variable is absent, preventing an unwanted next-card fragment when offset preview is disabled.
* Preserve Elementor's configured/default/inherited responsive values, offset direction and width, single-card guard and native slider initialization.

= 1.16.3 =
* Keep native single-card sizing while the browser is still receiving the Carousel markup; apply the initial layout only when actual sibling slides exist.
* Preserve Elementor's responsive card count, gaps, offsets and native slider initialization. No added script, query, renderer or image policy.
* This corrects premature narrowing; it does not establish faster server rendering, network delivery or slider readiness.

= 1.16.2 =
* Honor native Carousel Offset Sides and responsive Offset Width in the initial layout.
* Expose the next-card preview through the offset area without expanding the flex wrapper or changing native initialization.
* Keep native slide duplication, queries, card content, Grid reuse and saved settings unchanged.

= 1.16.1 =
* Rewrite both experimental settings sections to explain the two Grid benefits and the Carousel startup-layout correction separately.
* Clarify supported versions, logged-out testing, Loop Item template IDs, independent selections and the limits of performance improvements.
* Preserve all rendering, preparation, caching, Carousel styles and saved settings.

= 1.16.0 =
* Add independent, disabled-by-default Loop Carousel Initial Display on the existing settings page.
* Correct selected native cards' responsive initial widths before Swiper initializes, preserving native rendering and slider behavior.
* Keep Loop Grid preparation sharing and result reuse unchanged; no Carousel render cache or additional slider is introduced.

= 1.15.2 =
* Rename the experimental feature to Loop Grid Render Reuse and clarify that Loop Carousel is outside its current scope.
* Preserve both Grid optimization layers, existing settings, default-off behavior and native rendering contracts.

= 1.15.1 =
* Add native control-default preparation sharing across distinct articles, alongside existing repeated-result reuse, under the same disabled-by-default setting.
* Use untouched constructor settings and independent native CSS/content schemas; preserve fresh article binding, native output and mutation invalidation.
* Validate preparation cost separately from result hits on the existing Apache site. Report measured limits rather than promising universal page speedups.

= 1.15.0 =
* Add an independent experimental request-local Loop Card Render Reuse module on the existing settings page, disabled by default.
* Preserve native Skin/query identities and common-style print-once behavior; support the inspected native/ACF/Wrapper Link card scope with bounded memo/asset replay and failure/context regression coverage.
* Keep replay-only template preparation behind successful admission, including malformed-ID fallback coverage.
* Record Loop minimality acceptance and real-data full-WordPress HTTP/browser/performance development evidence; installed-server acceptance and extraction remain pending.

= 1.14.0 =

* Retire Multilingual Integrity for Max Mega Menu from this plugin after moving the capability to a separate plugin.
* Remove its runtime owner, settings, revalidation action, current documentation, and feature-specific tests while leaving existing site data untouched.

= 1.13.9 =

* Rename the feature to Multilingual Integrity for Max Mega Menu in settings and current documentation.
* Preserve existing settings, menu/widget data, and runtime behavior.

= 1.13.8 =

* Explain the exact request-local Mega Menu reuse decision in the existing Shared Max Mega Menu Widgets settings section.
* Clarify that unchanged language, menu location, menu, page context, and output settings determine reuse, not placement or trigger method.

= 1.13.7 =

* Reuse the final HTML when the same validated translated Max Mega Menu is requested again during one anonymous frontend PHP request.
* Keep the first render unchanged so WordPress, Max Mega Menu, Elementor, Loop Grid, and frontend assets run through their normal pipeline once.
* Use WordPress's native pre/final menu filters, exact filtered arguments and query identity, and existing mutation invalidation without replacing widget callbacks or storing persistent HTML.

= 1.13.6 =

* Reuse a fully validated Max Mega Menu projection when the same translated menu pair is rendered again during one PHP request.
* Keep every Header and Sticky Header render pass isolated by reinstalling and removing its temporary metadata and widget-option filters.
* Clear the request-local projection memo after relevant menu, `_megamenu`, sidebar, widget-option, or theme-location changes.

= 1.13.5 =

* Reorganize Shared Max Mega Menu Widgets help into separate matching, manual-key, subtree-requirement, location, verification, and storage sections.
* Explain the manual mapping key with its Appearance > Menus field, fixed `peab-map--` prefix, and a complete `peab-map--products` example instead of an unexplained wildcard.

= 1.13.4 =

* Clarify the settings status and location counts by explicitly naming source and hidden duplicate items as Max Mega Menu widgets.

= 1.13.3 =

* Match shared Page, post type, and taxonomy items through Polylang translation identity instead of sibling position.
* Require a unique shared CSS class with the `peab-map--` prefix for Custom Links and other items without a provable Polylang content identity.
* Validate only participating Standard or Grid Mega Menu subtrees, allowing different sibling order and unrelated menu branches.

= 1.13.2 =

* Detect base menu locations by reading primary-language sources only and recommend locations that contain Standard or Grid widgets.
* Apply one saved location selection to both frontend projection and translated-pair management-index discovery.
* Keep the global widget-usage safety scan active and treat an explicit empty selection as a fresh zero-location scope.

= 1.13.1 =

* Add an administrator-only immediately revalidate action for the shared Max Mega Menu management index.
* Require capability, POST, and an action-specific nonce before rebuilding through the existing index owner.
* Keep revalidation non-destructive and report a bounded success, unavailable, or disabled result.

= 1.13.0 =

* Build a versioned management index when shared Max Mega Menu widgets are enabled and after relevant menu or widget changes.
* Use a fresh token-matched index on repeated Widgets-screen loads instead of rescanning every translated menu.
* Report valid, mismatched, stale, and unavailable management states while keeping stale data fail-open and non-destructive.

= 1.12.1 =

* Support primary-language Standard Layout, Grid Layout, and menus that mix both layouts.
* Project Standard widget parent and order values only during the current Max Mega Menu render pass, then remove every dynamic option filter.
* Include Standard parent bindings in the non-destructive translated-duplicate Widgets-screen guard.

= 1.12.0 =

* Add disabled-by-default primary-language Max Mega Menu Grid widget sharing for structurally identical Polylang menus.
* Remap source Grid menu-item references to translated item IDs only during the current Max Mega Menu render pass.
* Hide proven translated duplicate Grid widgets from Appearance > Widgets while preserving every stored assignment and metadata record.
* Fail open for different menu trees, malformed metadata, unpaired locations, Standard Layout, or missing dependencies.

= 1.11.0 =

* Detect public taxonomies currently translated by Polylang and render a per-run administrator checkbox list.
* Keep Categories as the only default selection without persisting the selection.
* Reject malformed, duplicate, unknown, or stale taxonomy input before recovery evidence reads or writes.
* Reconcile all selected taxonomies through the existing four-read analysis, one site-wide lock, and one transaction.
* Report aggregate and per-taxonomy recovery results while preserving the category-only no-argument API contract.

= 1.10.0 =

* Replace full-language-group preference with a structure-only forced resolver.
* Accept partial-language groups and leave any branch-only connected component entirely untouched.
* Use four bulk analysis reads, 200-row exact write batches, transactional fingerprint revalidation, and one targeted pre-commit verification read.
* Report fully shadowed zero-relationship groups as retained orphans; never delete translation groups.
* Cover the 924-category and 17-overlap shape within the 24-statement write budget.

= 1.9.0 =

* Fix canonical Polylang language mapping (`pll_en` versus `en`) that made 1.8.0 restore zero links.
* Rebuild every provable category language and translation-group link from current website data, including the default language.
* Resolve complete multilingual groups versus obsolete singleton maps and replace only disproven category edges transactionally.
* Verify all categories through Polylang APIs and show exact rebuilt, replaced, and unresolved counts.

= 1.8.0 =

* Replace derived-only Safe Rebuild with transactional Polylang relationship recovery.
* Restore only exact missing language/group edges proven by surviving translation maps.
* Preserve correct, stale, conflicting, duplicate, and unverifiable evidence without deletion.
* Leave the verified healthy Elementor Conditions Cache and external page caches unchanged.
* Block the currently known destructive WP Fastest Cache manual and scheduled cleanup entries.

= 1.7.0 =

* Add an administrator-only Archive Integrity Safe Rebuild button.
* Rebuild Elementor Theme Builder Conditions Cache across all Polylang languages.
* Recount existing terms in public taxonomies managed by Polylang.
* Never reconstruct deleted relationships, translations, Templates, or saved conditions.

= 1.6.0 =

* Add disabled-by-default Polylang Language Switcher Fallback Integrity.
* Keep empty translated taxonomy Archives on their linked term URLs.
* Use the public primary-language group member for missing singular translations.
* Preserve existing translations, SEO alternate URLs, redirects, queries, and Archive content.

= 1.5.0 =

* Rename the public product to Template Integrity Bridge for Elementor.
* Reorganize documentation around Template Selection, Render Context, and Editor State Integrity.
* Preserve WordPress technical identity, stored settings, protection defaults, hooks, matching rules, and runtime behavior from 1.4.4.
= 1.4.4 =

* Add an enabled-by-default, independent Archive ACF term correction setting.
* Shorten non-candidate ACF paths without changing the confirmed matcher.
* Fail open silently for correct upstream values and unknown Elementor APIs.
* Reorganize documentation around the four distinct problems and settings.

= 1.4.3 =

* Target the runtime-confirmed directly embedded Loop Item ACF path.
* Require an exact selected-Template/current-document ID match.
* Preserve real nested Loops and all correct upstream output.

= 1.4.2 =

* Attempt to handle a frontend null-preload Saved Template ACF path.
* Keep the preview bare-ID correction and preserve unrelated contexts.
* Later runtime evidence showed this path was still incomplete.

= 1.4.1 =

* Attempt to capture the Archive term through a Saved Template preview query.
* Preserve Loop and non-Template contexts and pass through corrected output.
* Later runtime evidence disproved that preview-query hook as the frontend cause.

= 1.4.0 =

* Correct the current taxonomy Archive term identity for ACF in Elementor previews.
* Preserve Post Loop, Taxonomy Loop, Options, User, Comment, and non-Archive contexts.
* Automatically pass through correct output after an upstream Elementor Pro fix.

= 1.3.0 =

* Add disabled-by-default Nested Loop Conditions Save Protection.
* Prevent Loop Items from queueing an invalid empty Theme Builder Conditions request.
* Keep Loop content saves and legitimate outer Template Conditions saves unchanged.
* Separate nested editor race protection from Polylang cache rebuild protection.

= 1.2.2 =

* Rewrite the Conditions Cache Protection setting around the visible failure symptom.
* Explain when to enable it, what it changes, and how to rebuild an already incomplete cache.

= 1.2.1 =

* Use the general Polylang language API as the Conditions Cache Protection capability boundary.
* Keep taxonomy translation API usage isolated to runtime term mapping.
* Preserve cache behavior and avoid calling the language-list API.

= 1.2.0 =

* Add an admin settings page under Settings > Archive Bridge.
* Add optional Conditions Cache Protection for Elementor cache regeneration.
* Keep the new feature disabled by default.
* Preserve all existing taxonomy mapping behavior independently of the setting.

= 1.1.0 =

* Add Direct Child taxonomy condition translation.
* Add Any Child taxonomy condition translation.
* Add request-local candidate and translation-group caches.
* Add malformed hierarchy cycle protection.

= 1.0.0 =

* Initial release.
