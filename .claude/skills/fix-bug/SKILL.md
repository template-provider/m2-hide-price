---
name: fix-bug
description: Fix wrong behaviour of this module, starting with a failing test. Use for a bug report, a visible price that should be hidden, or a failure found on the way.
---

`AGENTS.md` holds the rules. This is the order of work.

1. Is it a way to see a hidden price or to buy without permission? Then it is a security problem: no public issue and no
   details in a public branch before the owner has decided. Check "Limits" in the README first.
2. Reproduce it with a test and see it fail for the expected reason. Logic: `Test/Unit`. A page or an API answer:
   `Test/Http`, see the skill `magento-test`. Only visible after a script ran: `Test/Browser`.
3. Find the cause. Look for the same mistake in the other product types, in GraphQL and in REST.
4. Fix it with the smallest change. The decision itself belongs into `Model/Access.php`.
5. `composer check` is green, and the HTTP tests on the newest and the oldest supported version:
   `dev/magento test 2.4.9` and `dev/magento test 2.4.7`.
6. Add it to `CHANGELOG.md`, commit as `fix: …` with the cause in the body.
