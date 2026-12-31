# Devxpert MCP

One WordPress plugin that connects AI assistants (Claude, ChatGPT, Gemini, Grok, Cursor and others) to a WordPress site over MCP.

| Folder | What it is |
|---|---|
| `devxpert-mcp/` | The plugin: MCP servers, connectors (OAuth), access control, logs and the Quick Connect wizard. |
| `devxpert-mcp/abilities-manager/` | The Abilities Manager, built in: the library of WordPress abilities the MCP servers expose, with per-ability controls. It used to be the separate Devxpert Abilities Manager plugin. |
| `devxpert-mcp/advanced/` | The advanced features, always on and free: Fleet, n8n, MCP embeds, membership access rules and extra integrations. |

## User guide

Step-by-step, with screenshots: installing, the setup wizard, connecting Claude, ChatGPT, Gemini, Grok, Cursor and desktop apps, controlling access and reading the activity log. See [devxpert-mcp/docs/user-guide](devxpert-mcp/docs/user-guide/README.md).

## Install

1. Copy `devxpert-mcp/` into `wp-content/plugins/`.
2. Activate **Devxpert MCP**.
3. Open **Devxpert → Connect** to link an AI assistant.

If the separate Devxpert Abilities Manager is installed, Devxpert MCP switches it off and keeps its abilities and settings. Delete it from the Plugins screen afterwards.

`vendor/` (Composer) and `build/` (compiled JS/CSS) are committed so the plugins run as-is. To rebuild: `composer install` and `npm install --legacy-peer-deps && npm run build` inside `devxpert-mcp/` and inside `devxpert-mcp/abilities-manager/`.

Requires WordPress 6.9+ and PHP 8.1+.

## Releases (production ZIPs)

The release branch `release/devxpert-mcp` holds only the production files (no specs, tests, docs, source or `node_modules`); the ZIP is on GitHub Releases as `devxpert-mcp-v<version>`. The old `release/devxpert-abilities-manager` branch and its releases are no longer updated.

How it works: every push to `main` that changes a plugin runs **Actions → Release plugins**, which packages that plugin, updates its release branch, and attaches `<plugin>-<version>.zip` to a GitHub Release. To ship a new version, bump `Version:` in the plugin's main PHP file (and its `*_VERSION` constant) and push. Without a version bump the ZIP on the current release is refreshed. You can also run the workflow by hand from the Actions tab.

Use the ZIP from **Releases**, not GitHub's "Download ZIP" button on a branch: that one names the folder after the repo and branch, and WordPress would install it under the wrong folder name.

Build a ZIP locally, ready for **Plugins → Add New Plugin → Upload Plugin**:

```bash
cd devxpert-mcp
npm run release         # package the committed vendor/ and build/
npm run release:fresh   # rebuild Composer and all scripts first
# → dist/devxpert-mcp-<version>.zip (in the repo root)
```

The ZIP is about 6 MB. If the upload is refused as too large, raise the host's `upload_max_filesize` and `post_max_size`, or unzip it into `wp-content/plugins/` instead. Uploading it over an installed copy offers "Replace current with uploaded".

Files left out of a package are listed in each plugin's `.distignore`.

## Credits

Based on AcrossAI MCP Manager, AcrossAI Abilities Manager and AcrossAI Pro by AcrossAI, licensed GPL-2.0-or-later. These modified versions are distributed under the same licence.
