#!/usr/bin/env bash
# Prints how this repository releases: gitflow, bump or manual, followed by the evidence.
set -uo pipefail

git rev-parse --git-dir >/dev/null 2>&1 || { echo "unknown"; echo "not a git repository"; exit 1; }

git fetch --quiet --tags origin 2>/dev/null || echo "warning: could not fetch from origin, using local refs" >&2

has_develop=no
git show-ref --verify --quiet refs/remotes/origin/develop && has_develop=yes

latest_tag=$(git tag --sort=-creatordate | grep -E '^v?[0-9]+\.[0-9]+\.[0-9]+$' | head -1)
tag_has_v=no
[[ $latest_tag == v* ]] && tag_has_v=yes

default_branch=$(git symbolic-ref -q --short refs/remotes/origin/HEAD 2>/dev/null | sed 's#^origin/##')
log_ref=${default_branch:+origin/$default_branch}
bump_commits=$(git log "${log_ref:-HEAD}" -n 300 --format=%s 2>/dev/null | grep -cE '^release v[0-9]+\.[0-9]+\.[0-9]+$')
gitflow_merges=$(git log --all -n 500 --merges --format=%s 2>/dev/null | grep -cE "^Merge branch '(release|hotfix)/v?[0-9]+\.[0-9]+\.[0-9]+'")

composer_version=$(grep -m1 -E '^[[:space:]]*"version"[[:space:]]*:' composer.json 2>/dev/null | sed -E 's/.*"version"[[:space:]]*:[[:space:]]*"([^"]+)".*/\1/')
package_version=$(grep -m1 -E '^[[:space:]]*"version"[[:space:]]*:' package.json 2>/dev/null | sed -E 's/.*"version"[[:space:]]*:[[:space:]]*"([^"]+)".*/\1/')

is_gitflow=no
if [[ $has_develop == yes && ( $gitflow_merges -gt 0 || ( -n $latest_tag && $tag_has_v == no ) ) ]]; then
    is_gitflow=yes
fi

is_bump=no
if [[ $bump_commits -gt 0 && $tag_has_v == yes ]]; then
    is_bump=yes
fi

method=manual
[[ $is_gitflow == yes ]] && method=gitflow
[[ $is_bump == yes ]] && method=bump

conflicts=()
[[ $is_gitflow == yes && $is_bump == yes ]] && conflicts+=("signals for both git flow and bump") && method=manual
[[ $method == manual && $has_develop == yes ]] && conflicts+=("origin/develop exists, but there is no git flow release yet")
[[ $method == gitflow && $tag_has_v == yes ]] && conflicts+=("latest tag has a v prefix, git flow tags have none")
[[ $method == gitflow && -z $composer_version ]] && conflicts+=("composer.json has no version")
[[ $method == bump && -z $package_version ]] && conflicts+=("package.json has no version")

echo "$method"
echo "origin/develop:        $has_develop"
echo "default branch:        ${default_branch:-unknown}"
echo "latest tag:            ${latest_tag:-none}"
echo "'release vX' commits:  $bump_commits"
echo "git flow merges:       $gitflow_merges"
echo "composer.json version: ${composer_version:-none}"
echo "package.json version:  ${package_version:-none}"
echo "git flow initialised:  $(git config --get gitflow.branch.develop >/dev/null && echo yes || echo no)"
for conflict in "${conflicts[@]}"; do
    echo "conflict: $conflict"
done
