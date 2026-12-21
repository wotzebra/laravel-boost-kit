# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [0.10.1] - 2026-12-21

### Fixed
- The description of the wotz-laravel-simplifier skill is quoted, so its frontmatter is valid YAML again and Boost installs the skill instead of skipping it

## [0.10.0] - 2026-12-21

### Added
- Add fuzzing-api-endpoints skill: fuzzes an endpoint against its OpenAPI specification with Schemathesis and turns every finding into a regression test, with fuzz vectors for input without a specification
- Add interface-foundations skill: rules for accessibility, color and dark mode, layout and typography, right-to-left, interface text, icons, images, motion, privacy and humane design, based on Apple's Human Interface Guidelines foundations and the Humane by Design principles, translated to web apps
- A contrast script in that skill that checks a pair of colors against the minimum ratios
- A pull request that changes the interface needs visual proof: a video for a flow, screenshots for a static change

### Changed
- Input of a user never leads to a server error; every field is limited to what the app can store
- API development ends with fuzzing the endpoint

## [0.9.0] - 2026-12-08

### Added
- Add releasing skill: detects whether a project releases with git flow or with `bump`, then runs that flow

### Changed
- Run the simplifier when a feature is finished and when code becomes convoluted

## [0.8.0] - 2026-12-08

### Added
- One class per type: an enum returns the class of each case, and that class decides what differs per type
- Claude Code plugin, so the skills can be installed without a Laravel project or Boost

### Changed
- No comments at all, apart from one line with a link above a workaround; docblocks hold types only
- The simplifier removes the comments and docblock descriptions that a change added

## [0.7.0] - 2026-12-01

### Added
- Add writing-actions skill
- Add authorization-policies skill

### Changed
- Redundant comments are not allowed; code must explain itself
- No class constants for values that are used once
- Form requests: no shared rule traits, no generated rules, no attribute-array methods, never pass `validated()` on
- No actions for a few lines that are used once, and no near-duplicate actions
- No business logic methods on models
- No columns that only repeat other data for searching
- No classes with only static methods; use a facade
- Policies are not invoked with `->can()` on a route; state-based rules belong in the policy
- Test data comes from factories and faker; one test file per endpoint
- Use `propaganistas/laravel-phone` for phone numbers
- Ask whether a widely used package should be used before building a feature yourself

### Fixed
- Action classes use the `execute` method and are run with `run()`, not a `create` method
- Controller method for a single resource is `show`, not `view`
- DTO is built with a static `from{FormRequestName}()` method on the DTO and a `DTO()` method on the form request
- Policies may be invoked in the controller when a route has no form request
- Syntax of the `#[CurrentUser]` attribute
- PHPUnit guidelines were also shown in projects that use Pest
- References to skills that do not exist in the simplifier skill

## [0.6.0] - 2026-11-09

### Added
- Add speeding-up-laravel-tests skill

## [0.5.0] - 2026-03-24

### Changed
- Added Laravel 13 compatibility (`^12.0|^13.0`)

## [0.4.0] - 2026-03-20

### Added
- Refactored guidelines and skills

## [0.3.1] - 2026-03-20

### Added
- Add agent-browser skill

### Fixed
- Folder name of userback skill

## [0.3.0] - 2026-02-20

### Added
- Add Userback skill

## [0.2.0] - 2026-02-20

### Changed
- Renamed package to `wotz/laravel-boost-kit`
- Updated PHP namespace from `Wotzebra\BoostWotzGuidelines` to `Wotz\LaravelBoostKit`
- Renamed service provider to `LaravelBoostKitServiceProvider`

## [0.2.0] - 2026-02-20

### Changed
- Renamed package to `wotz/laravel-boost-kit`
- Updated PHP namespace from `Wotzebra\BoostWotzGuidelines` to `Wotz\LaravelBoostKit`
- Renamed service provider to `LaravelBoostKitServiceProvider`

## [0.1.1] - 2026-02-19

### Added
- Added the `wotz-laravel-simplifier` Boost skill at `resources/boost/skills/wotz-laravel-simplifier/SKILL.md`
- Added guideline routing in `resources/boost/guidelines/core.blade.php` to activate the simplifier skill for cleanup/refinement tasks

## [0.1.0] - 2026-02-19

### Added
- Initial release of `boost-wotz-guidelines`
- Laravel and PHP coding guidelines optimized for AI assistants
