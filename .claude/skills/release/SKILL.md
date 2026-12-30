---
name: release
description: Prepare a release of this module - changelog, checks, tag. Use when a version is to be released. Never pushes or publishes unless the owner asks for exactly that.
---

1. `master` is checked out and clean, CI is green.
2. Pick the version by Semantic Versioning from "Unreleased" in `CHANGELOG.md`. Dropping a Magento or PHP version, or
   changing what is hidden with the same settings, is a breaking change.
3. Read the README as a user: requirements, table, limits, upgrade.
4. `composer qa` is green on all versions. Upgrade a shop from the previous release (skill `magento-test`).
5. Rename "Unreleased" to `## x.y.z - YYYY-MM-DD`, commit as `chore: release x.y.z`.
6. Tag without a "v", like all tags here: `git tag -a x.y.z -m x.y.z`. Composer takes the version from the tag;
   `composer.json` contains none.
7. Stop and report. Push the branch and the tag, or create a release on GitHub, only when the owner asks for it.
