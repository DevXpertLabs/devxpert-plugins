=== Devxpert MCP advanced features ===

The advanced features are a module inside Devxpert MCP (this `advanced/` folder). They are free for everyone: there is no licence, key or password. An administrator turns them on or off from the Devxpert screen ("Turn on advanced features"). Their settings and data are kept while they are off.

This file is for developers. It is not shipped in the release zip.

== What they add ==

* **Fleet.** Another WordPress site you pair with can look after this one. The Fleet server is off by default; nothing can reach your site until you turn it on and pair it yourself.
* **n8n.** A way to connect n8n workflows to an MCP server. It has its own on/off switch and appears on a server's connect screen once that is on.
* **MCP embeds.** The `[devxpert_mcp_servers]` shortcode and block, which list the MCP servers a signed-in visitor can reach.
* **Membership access rules.** Gate an MCP server by membership or enrolment, not only by WordPress role: BuddyBoss profile type, MemberPress, LearnDash group, LifterLMS, Paid Memberships Pro, Restrict Content Pro, WooCommerce Memberships, s2Member, WishList Member and Memberium.
* **Extra integration abilities**, each active only when its host plugin is: MailerPress, LearnDash, BuddyBoss and GeoDirectory. They need the Devxpert Abilities Manager plugin for the toolset layer they register into.

== How it loads ==

The main plugin file loads `advanced/devxpert-advanced.php` only while the `devxpert_pro_active` option is set. `admin/Partials/ProActivation.php` sets and clears that option; it checks `manage_options` and a nonce, and nothing else.

== Caches and firewalls ==

The module adds no endpoints of its own. The MCP and OAuth endpoints belong to Devxpert MCP; if you run a full-page cache or per-IP rate limiting, exclude `/wp-json/*` and `/.well-known/*`.

== Uninstall ==

Data is deleted on uninstall only if "Delete all data on uninstall" is switched on under Devxpert settings. It is off by default.
