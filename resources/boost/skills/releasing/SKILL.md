---
name: releasing
description: Use when the user asks to release, tag, publish or ship a new version, start or finish a release or hotfix, or bump the version number. Detects whether the project releases with git flow or with the bump command, then runs that flow.
---

# Releasing a new version

Projects release in one of two ways: **git flow** or the **`bump`** command (`@jsdevtools/version-bump-prompt`). They leave different traces, and mixing them breaks the version history. Never pick one from habit: detect it first.

## 1. Detect the release method

Run the detection script from this skill's folder in the project root:

```bash
bash <skill-folder>/scripts/detect-release-method.sh
```

The first line is `gitflow`, `bump` or `manual`, followed by the evidence. Without the script, check the same signals yourself after `git fetch --tags origin`:

| Signal | git flow | bump |
|---|---|---|
| `origin/develop` exists | always | never |
| Tag format | `1.4.3`, no `v` | `v1.4.3` |
| Release commit | `Bump version to X.Y.Z in composer.json ...` | `release vX.Y.Z` |
| Merges | `Merge branch 'release/X.Y.Z'`, `Merge branch 'hotfix/X.Y.Z'` | none of these |
| Version lives in | `composer.json`, plus config, swagger and changelog | `package.json` and `package-lock.json` |

Decide like this, with "latest tag" meaning the most recently created `X.Y.Z` or `vX.Y.Z` tag:

1. **git flow**: `origin/develop` exists, and there are `release/X.Y.Z` or `hotfix/X.Y.Z` merges or the latest tag has no `v`.
2. **bump**: the latest tag starts with `v` and the default branch has `release vX.Y.Z` commits.
3. **manual**: anything else. Packages are tagged by hand or through a GitHub release, and some projects have a develop branch but never released. Stop and ask the user how this project releases.

Do not rely on these, they mislead:

- `origin/develop` on its own: some projects have one without ever releasing with git flow.
- `git config gitflow.*`: it only exists after someone ran `git flow init` locally. Many git flow projects do not have it.
- A `release/...` branch on its own: bump projects sometimes have long-running branches such as `release/2.0`.
- Sorting tags by name: old tags such as `v1.2.1` sort above `2.3.3`. Sort by creation date.
- The version in `package.json` or `composer.json` before pulling: a local branch can be behind. Use the latest tag on origin.

When the script prints a `conflict:` line, or the signals disagree, show the evidence to the user and ask which method to use.

## 2. Agree on the version

- Start from the latest tag on origin.
- Propose the next version with semver: a patch for fixes, a minor for new features, a major for breaking changes. Base it on the `Unreleased` section of `CHANGELOG.md`, or on the commits since the latest tag when there is no changelog.
- A hotfix is always a patch on the latest tag.
- Releasing pushes to origin and often starts a deploy. Before you begin, tell the user the method and the version, and wait for their confirmation.

The working tree must be clean before you start. Stop if it is not.

## 3a. Release with git flow

### Prepare

```bash
git fetch origin --tags
git switch develop && git pull --ff-only
git switch master && git pull --ff-only
git switch develop
export GIT_MERGE_AUTOEDIT=no
```

Use the production branch the project has (`master` in most projects). If `git config gitflow.branch.develop` is empty, run `git flow init -d` and check that `gitflow.branch.master` is the production branch and `gitflow.prefix.versiontag` is empty, since these tags have no `v`.

### Start

```bash
git flow release start X.Y.Z
```

For a hotfix on production, use `git flow hotfix start X.Y.Z` instead, then commit the fix on the hotfix branch.

### Update the version

1. Find every place that holds the current version, then change the ones that are the app version:

    ```bash
    git grep -nF "<current version>" -- ':!*.lock' ':!CHANGELOG.md' ':!resources/changelog'
    ```

    This is usually `composer.json`, `config/sentry.php` (`'release' => 'app@X.Y.Z'`), `config/bugsnag.php` and every `resources/swagger/**/openapi.json`. Leave versions of dependencies alone.
2. Run `composer update --lock` so the `content-hash` in `composer.lock` matches.
3. In `CHANGELOG.md`, rename `## Unreleased` to `## X.Y.Z - YYYY-MM-DD`. When the section is empty, ask the user what goes in it.
4. When the project has a `resources/changelog` folder, add `X.Y.Z.md` in the same format as the previous file.
5. Commit with a message that names the files, as earlier releases do:

    ```
    Bump version to X.Y.Z in composer.json and sentry config and swagger files and update changelog
    ```

### Finish and push

```bash
git flow release finish -m "X.Y.Z" X.Y.Z
git push origin master develop X.Y.Z
```

For a hotfix: `git flow hotfix finish -m "X.Y.Z" X.Y.Z`, then the same push. Push the tag by name, not with `--tags`.

### Delete the merged branches

Once the push succeeded, the release or hotfix branch is merged and must be deleted, locally and on origin. First check that origin has both merges:

```bash
git fetch origin
git merge-base --is-ancestor release/X.Y.Z origin/master && git merge-base --is-ancestor release/X.Y.Z origin/develop && echo merged
```

Then delete the branch where it still exists:

```bash
git branch -d release/X.Y.Z
git push origin --delete release/X.Y.Z
```

- Use `hotfix/X.Y.Z` for a hotfix.
- `git flow ... finish` usually deletes the local branch already. When it is gone, run the check against `origin/release/X.Y.Z` instead, or skip it when that is gone too.
- The branch is only on origin when someone pushed it. When `git push origin --delete` says the ref does not exist, there is nothing to do.
- Use `git branch -d`, never `-D`: it refuses a branch that is not merged. When it refuses, or the check does not print `merged`, stop and tell the user.
- Only delete the branch of this release. Never delete `master`, `develop` or another branch.

## 3b. Release with bump

Bump projects release straight from the default branch (`master` in most projects). There is no develop branch.

```bash
git switch master && git pull --ff-only
bump patch --commit --tag --push
```

- Replace `patch` with `minor`, `major` or an exact version such as `1.4.0`.
- Always pass the release type. Without one, `bump` waits for an interactive prompt.
- Always pass `--commit --tag --push`. Without them `bump` only edits `package.json` and leaves the release uncommitted.
- This creates the commit `release vX.Y.Z` and the tag `vX.Y.Z`, and pushes both. No release branch is made, so there is nothing to delete afterwards.
- When `bump` is not installed, run `npx --yes @jsdevtools/version-bump-prompt` with the same arguments.
- When the version in `package.json` differs from the latest tag after pulling, stop and ask which one is right.

## Never

- Never use `bump` in a git flow project, or `git flow` in a bump project.
- Never add a `v` to a git flow tag, or leave it off a bump tag.
- Never pass `--all` to `bump`: it commits every pending change.
- Never force-push a release branch, tag or production branch.
