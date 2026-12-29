# Changelog

## v9.8.1 (2026-12-29)

### What's fixed
- Batch URI lookups when indexing Runway models [#892](https://github.com/statamic-rad-pack/runway/pull/892) by @amadeann
- Bump actions/setup-node from 7.1.0 to 7.2.0 in the github-actions group [#890](https://github.com/statamic-rad-pack/runway/pull/890) by @dependabot
- Bump the github-actions group with 2 updates [#893](https://github.com/statamic-rad-pack/runway/pull/893) by @dependabot



## v9.8.0 (2026-12-10)

### What's new
- PHP 8.6 Compatibility [#879](https://github.com/statamic-rad-pack/runway/pull/879) by @duncanmcclean

### What's fixed
- Harden publish and revision routes [#884](https://github.com/statamic-rad-pack/runway/pull/884) by @duncanmcclean
- Harden GraphQL index queries [#885](https://github.com/statamic-rad-pack/runway/pull/885) by @duncanmcclean
- Bump the github-actions group with 2 updates [#883](https://github.com/statamic-rad-pack/runway/pull/883) by @dependabot



## v9.7.3 (2026-11-19)

### What's fixed
- Fix Publish/Unpublish actions replacing Statamic's entry actions [#878](https://github.com/statamic-rad-pack/runway/pull/878) by @jonasemde



## v9.7.2 (2026-11-10)

### What's fixed
- Fix Publish/Unpublish actions on models without a Runway resource [#872](https://github.com/statamic-rad-pack/runway/pull/872) by @christophstockinger
- Bump zizmorcore/zizmor-action from 0.6.4 to 0.7.1 in the github-actions group [#867](https://github.com/statamic-rad-pack/runway/pull/867) by @dependabot
- Bump zizmorcore/zizmor-action from 0.7.1 to 0.8.0 in the github-actions group [#869](https://github.com/statamic-rad-pack/runway/pull/869) by @dependabot
- Bump zizmorcore/zizmor-action from 0.8.0 to 0.8.1 in the github-actions group [#870](https://github.com/statamic-rad-pack/runway/pull/870) by @dependabot



## v9.7.1 (2026-10-26)

### What's fixed
- Fix toggle values for `published` columns in listing [#864](https://github.com/statamic-rad-pack/runway/pull/864) by @duncanmcclean
- Bump zizmorcore/zizmor-action from 0.6.2 to 0.6.3 in the github-actions group [#858](https://github.com/statamic-rad-pack/runway/pull/858) by @dependabot
- Bump zizmorcore/zizmor-action from 0.6.3 to 0.6.4 in the github-actions group [#859](https://github.com/statamic-rad-pack/runway/pull/859) by @dependabot
- Bump actions/setup-node from 7.0.0 to 7.1.0 in the github-actions group [#860](https://github.com/statamic-rad-pack/runway/pull/860) by @dependabot
- Bump the github-actions group with 2 updates [#861](https://github.com/statamic-rad-pack/runway/pull/861) by @dependabot



## v9.7.0 (2026-09-04)

### What's new
- Add config option to disable static cache warming of Runway URIs [#850](https://github.com/statamic-rad-pack/runway/pull/850) by @mefenlon
- Add support for orderable resources [#854](https://github.com/statamic-rad-pack/runway/pull/854) by @duncanmcclean

### What's fixed
- Fix nested JSON fields in `title_field` and `title_format` [#844](https://github.com/statamic-rad-pack/runway/pull/844) by @duncanmcclean



## v9.6.2 (2026-08-12)

### What's fixed
- Fix N+1 queries when augmenting relationships inside nested fields [#848](https://github.com/statamic-rad-pack/runway/pull/848) by @duncanmcclean
- Fix N+1 queries when augmenting relationships [#843](https://github.com/statamic-rad-pack/runway/pull/843) by @duncanmcclean
- Bump the github-actions group with 2 updates [#841](https://github.com/statamic-rad-pack/runway/pull/841) by @dependabot
- Bump zizmorcore/zizmor-action from 0.6.0 to 0.6.1 in the github-actions group [#845](https://github.com/statamic-rad-pack/runway/pull/845) by @dependabot
- Bump zizmorcore/zizmor-action from 0.6.1 to 0.6.2 in the github-actions group [#846](https://github.com/statamic-rad-pack/runway/pull/846) by @dependabot



## v9.6.1 (2026-07-23)

### What's fixed
- Batch relationship fieldtype augmentation into a single query [#840](https://github.com/statamic-rad-pack/runway/pull/840) by @ryanmitchell



## v9.6.0 (2026-07-22)

### What's new
- Add resources to the Link fieldtype [#838](https://github.com/statamic-rad-pack/runway/pull/838) by @duncanmcclean



## v9.5.3 (2026-07-16)

### What's fixed
- Fix: default `initialItemActions` prop so PublishForm renders inside stacks [#837](https://github.com/statamic-rad-pack/runway/pull/837) by @firescript
- Bump the github-actions group with 2 updates [#836](https://github.com/statamic-rad-pack/runway/pull/836) by @dependabot



## v9.5.2 (2026-06-29)

### What's fixed
- Fix styling in revision history [#835](https://github.com/statamic-rad-pack/runway/pull/835) by @duncanmcclean



## v9.5.1 (2026-06-24)

### What's fixed
- Fix console warnings [#832](https://github.com/statamic-rad-pack/runway/pull/832) by @duncanmcclean
- Fix revision publishing [#831](https://github.com/statamic-rad-pack/runway/pull/831) by @edalzell
- Fix view-only permission not allowing read-only access to records [#833](https://github.com/statamic-rad-pack/runway/pull/833) by @duncanmcclean
- Bump actions/checkout from 6.0.2 to 6.0.3 in the github-actions group [#828](https://github.com/statamic-rad-pack/runway/pull/828) by @dependabot
- Bump shivammathur/setup-php from 2.37.1 to 2.37.2 in the github-actions group [#829](https://github.com/statamic-rad-pack/runway/pull/829) by @dependabot



## v9.5.0 (2026-05-28)

### What's new
- Implement `Data::find()` support for Runway models [#825](https://github.com/statamic-rad-pack/runway/pull/825) by @duncanmcclean
- Invalidate REST API cache when Runway models are saved or deleted [#826](https://github.com/statamic-rad-pack/runway/pull/826) by @duncanmcclean

### What's fixed
- Fix belongs_to not being populated during inline has_many creation [#823](https://github.com/statamic-rad-pack/runway/pull/823) by @macaws



## v9.4.7 (2026-05-26)

### What's fixed
- Fix date filter `between` operator not working in runway listing [#822](https://github.com/statamic-rad-pack/runway/pull/822) by @albinameti00



## v9.4.6 (2026-05-26)

### What's fixed
- Fix failing date tests [#814](https://github.com/statamic-rad-pack/runway/pull/814) by @duncanmcclean
- Fix perPage limit in relationship stack listings [#813](https://github.com/statamic-rad-pack/runway/pull/813) by @duncanmcclean
- Authorize relationship fieldtype data [#821](https://github.com/statamic-rad-pack/runway/pull/821) by @duncanmcclean
- Add `.npmrc` file [#815](https://github.com/statamic-rad-pack/runway/pull/815) by @duncanmcclean
- Pin GitHub Actions to commit SHAs and add Dependabot config [#816](https://github.com/statamic-rad-pack/runway/pull/816) by @duncanmcclean
- Harden GitHub Actions workflows [#819](https://github.com/statamic-rad-pack/runway/pull/819) by @duncanmcclean
- Bump the github-actions group with 3 updates [#817](https://github.com/statamic-rad-pack/runway/pull/817) by @dependabot
- Bump aglipanci/laravel-pint-action from 2.3.1 to 2.6 in the github-actions group [#818](https://github.com/statamic-rad-pack/runway/pull/818) by @dependabot
- Bump zizmorcore/zizmor-action from 0.5.3 to 0.5.6 in the github-actions group [#820](https://github.com/statamic-rad-pack/runway/pull/820) by @dependabot



## v9.4.5 (2026-05-08)

### What's fixed
- Publish form tweaks [#811](https://github.com/statamic-rad-pack/runway/pull/811) by @duncanmcclean
- Fix toggle field filter [#812](https://github.com/statamic-rad-pack/runway/pull/812) by @duncanmcclean



## v9.4.4 (2026-04-17)

### What's fixed
- Fix updated_at timestamp not updating when field is read-only [#807](https://github.com/statamic-rad-pack/runway/pull/807) by @duncanmcclean



## v9.4.3 (2026-04-13)

### What's fixed
- Qualify the primary key in queries [#806](https://github.com/statamic-rad-pack/runway/pull/806) by @Jade-GG



## v9.4.2 (2026-04-13)

### What's fixed
- Upgrade to Vite 8 [#804](https://github.com/statamic-rad-pack/runway/pull/804) by @duncanmcclean



## v9.4.1 (2026-04-13)

### What's fixed
- Replace spatie/ignition with spatie/error-solutions [#803](https://github.com/statamic-rad-pack/runway/pull/803) by @duncanmcclean



## v9.4.0 (2026-04-09)

### What's new
- Add disable duplicate action option [#801](https://github.com/statamic-rad-pack/runway/pull/801) by @AlexanderFalkenberg



## v9.3.3 (2026-04-03)

### What's fixed
- Hardened OrderBys [#798](https://github.com/statamic-rad-pack/runway/pull/798) by @duncanmcclean



## v9.3.2 (2026-03-27)

### What's fixed
- Fix Runway searchables in CP command palette search [#797](https://github.com/statamic-rad-pack/runway/issues/797) by @duncanmcclean



## v9.3.1 (2026-03-26)

### What's fixed
- Fix publish toggle for custom published columns [#794](https://github.com/statamic-rad-pack/runway/issues/794) by @sebabal
- Fix error on listing page when using model attribute as first column in blueprint [#793](https://github.com/statamic-rad-pack/runway/issues/793) by @andjsch



## v9.3.0 (2026-03-25)

### What's new
- Add live preview token support to GraphQL and REST API [#791](https://github.com/doublethreedigital/runway/issues/791) by @duncanmcclean

### What's fixed
- Fix validation on `published` field [#792](https://github.com/doublethreedigital/runway/issues/792) by @duncanmcclean



## v9.2.0 (2026-03-17)

### What's new
- Supports Laravel 13 [#781](https://github.com/doublethreedigital/runway/issues/781) by @duncanmcclean



## v9.1.1 (2026-03-13)

### What's fixed
- Fix error when duplicating model with "computed" title [#788](https://github.com/doublethreedigital/runway/issues/788) by @duncanmcclean



## v9.1.0 (2026-03-10)

### What's new
- Provide `isWorkingCopy` and `revisionsEnabled` to publish container context [#782](https://github.com/doublethreedigital/runway/issues/782) by @duncanmcclean
- Performance: prevent routingModel reinit [#785](https://github.com/doublethreedigital/runway/issues/785) by @macaws

### What's fixed
- Adopt `RunsUpdateScripts` trait [#778](https://github.com/doublethreedigital/runway/issues/778) by @duncanmcclean



## v9.0.0 (2026-01-27)

> Please review the [upgrade guide](https://runway.duncanmcclean.com/upgrade-guides/v8-to-v9) before upgrading.

### What's new
- Updated for Statamic 6 #658 by @duncanmcclean
- Live Preview support #721 by @duncanmcclean
- The Runway tag now uses the `runway` query scope #722 by @duncanmcclean
- Added `runway_resource` widget
- Update asset & term references in models #754 by @duncanmcclean

### What's changed
- Dropped support for PHP 8.2 and Laravel 10
- Runway now uses route-model binding for Control Panel routes #719 by @duncanmcclean
- `runway:rebuild-uri-cache` command no longer uses `withoutGlobalScopes` when querying resources #717 by @duncanmcclean



## v9.0.0-alpha.10 (2026-01-16)

### What's fixed
- Stop loading views from `resources/views` #771 by @duncanmcclean



## v9.0.0-alpha.9 (2026-01-12)

### What's fixed
- Use parent publish form values when populating BelongsTo relationship #767 by @duncanmcclean



## v9.0.0-alpha.8 (2026-01-09)

### What's fixed
- Sort out temporary JS imports #762 by @duncanmcclean
- Update revision history stack #763 by @duncanmcclean



## v9.0.0-alpha.7 (2026-01-05)

### What's new
- Update asset & term references in models #754 by @duncanmcclean

### What's fixed
- Avoid persisting active tab in URL hash when publish form is inline by @duncanmcclean
- Make the tests pass for now by @duncanmcclean
- Use class name to add content searchable by @duncanmcclean



## v9.0.0-alpha.6 (2025-12-04)

### What's improved
- Updated Runway searchable to go alongside changes in Statamic #748 by @duncanmcclean

### What's fixed
- Fixed issue with saving and errors state on publish forms

### What's breaking
- Dropped support for Laravel 11 #750 by @duncanmcclean



## v9.0.0-alpha.5 (2025-11-07)

### What's improved
- Converted widget to `VueComponent::render()` approach #735 by @duncanmcclean
- Moved listing into index page component #743 by @duncanmcclean
- Revision changes #744 by @duncanmcclean

### What's fixed
- Fix re-used state in publish forms #742 by @duncanmcclean

### What's breaking
- Renamed `scope` parameter on Runway tag #741 by @duncanmcclean



## v9.0.0-alpha.4 (2025-10-21)

### What's new
- All pages have been converted to Inertia #731 by @duncanmcclean

### What's fixed
- Corrected path to `@statamic/cms` npm package by @duncanmcclean



## v9.0.0-alpha.3 (2025-09-09)

### What's new
- Live Preview support #721 by @duncanmcclean
- The Runway tag now uses the `runway` query scope #722 by @duncanmcclean



## v9.0.0-alpha.2 (2025-09-01)

### What's changed
- Publish form optimisations #720 by @duncanmcclean
- Runway now uses route-model binding for Control Panel routes #719 by @duncanmcclean
- "Statamic Rad Pack" is now listed as the developer on the addon listing by @duncanmcclean
- Adopted the `#[Scope]` attribute for query scope examples in the docs #718 by @duncanmcclean
- `runway:rebuild-uri-cache` command no longer uses `withoutGlobalScopes` when querying resources #717 by @duncanmcclean



## v9.0.0-alpha.1 (2025-08-21)

> Please review the [upgrade guide](https://github.com/statamic-rad-pack/runway/blob/master/docs/upgrade-guides/v8-to-v9.md) before upgrading.

### What's new
- Updated for Statamic 6 #658 by @duncanmcclean
- Added `runway_resource` widget

### What's changed
- Dropped support for PHP 8.2 and Laravel 10
