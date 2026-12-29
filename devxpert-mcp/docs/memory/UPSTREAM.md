# Upstream tracking

Devxpert MCP and Devxpert Abilities Manager started as copies of two public GPL-2.0-or-later plugins, renamed and then changed heavily. Their fixes don't reach us on their own: each one has to be read and ported by hand into the renamed code. This file records where each plugin forked, and what has been ported since. It isn't shipped (`/docs` is in `.distignore`).

## Fork points

- devxpert-mcp: from https://github.com/acrossaico/acrossai-mcp-manager at release 0.4.9, commit `2f3246b`.
- devxpert-abilities-manager: from https://github.com/acrossaico/acrossai-abilities-manager at 0.0.46, commit `7274306`.

The advanced features (`devxpert-mcp/pro/`) came from a paid upstream plugin with no public repository, so there is nothing to track for them.

## Last reviewed

2026-12-29, up to MCP Manager 0.4.10 (`13f3874`) and Abilities Manager 0.0.47 (`8bb2b9f`). Nothing is waiting to be ported.

## Ported

- MCP Manager 0.4.10 (`13f3874`), ported in feature 114: Quick Connect "Enable all and continue" clears per-ability rules that kept it from advancing, and a throwing activation hook is reported as "Activation failed" instead of "not a valid JSON response". `includes/REST/QuickConnectController.php`, with upstream's two regression tests.
- Abilities Manager 0.0.47 (`8bb2b9f`): we already had this fix (activation loads the autoloader first), added in the rebrand. Feature 114 added upstream's two tests that pin it.

## How to review

Run `bin/upstream-diff.sh` from the `devxpert-mcp` folder. For each upstream, it lists the commits since the last reviewed commit and writes their diff with our names substituted in, so a fix can be read against our code. Then:

1. Port security fixes first, each with a regression test that fails without it, through the same checks as any other change.
2. Port bug fixes that apply to code we still share. Skip what we've replaced.
3. Update "Last reviewed" above and the commit ids in the script.

Review monthly, and as soon as an upstream publishes a security release. Watch both repositories on GitHub (Watch > Custom > Releases and Security advisories).

## Risk

The further our code drifts, the less of each upstream diff applies, and the more each port is a rewrite. That is most dangerous here, because these plugins can edit files, users and the database. A security fix that lands upstream and is never ported stays open in ours.
