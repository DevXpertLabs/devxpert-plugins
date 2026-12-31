# Devxpert MCP user guide

Devxpert MCP lets an AI assistant such as Claude, ChatGPT, Gemini, Grok or Cursor work on your WordPress site. The assistant connects over MCP (Model Context Protocol) and can then read and change your site, but only in the ways you allow.

This guide takes you from installing the plugin to your first request, then shows how to control and review what the AI does.

**Contents**

1. [Before you start](#1-before-you-start)
2. [Install the plugin](#2-install-the-plugin)
3. [Run the setup wizard](#3-run-the-setup-wizard)
4. [Connect your AI assistant](#4-connect-your-ai-assistant)
5. [Try it](#5-try-it)
6. [Choose who and what is allowed](#6-choose-who-and-what-is-allowed)
7. [See what the AI did](#7-see-what-the-ai-did)
8. [Settings](#8-settings)
9. [Take access away](#9-take-access-away)
10. [Troubleshooting](#10-troubleshooting)

---

## 1. Before you start

You need:

- WordPress 6.9 or newer and PHP 8.1 or newer.
- An administrator account on the site.
- An account with the AI assistant you want to use. Some assistants only allow custom connectors on paid plans; the setup screen says which.

**Live site or local site?** Claude, ChatGPT, Gemini and Grok run on their makers' servers, so they can only reach a site with a public `https://` address. If your site only runs on your computer (for example `localhost` or `127.0.0.1`), either:

- use an assistant that runs on your computer, such as Cursor, Claude Desktop or Claude Code, or
- give the site a temporary public address with a tunnel (ngrok or Cloudflare Tunnel), or
- connect once the site is live.

---

## 2. Install the plugin

1. Download `devxpert-mcp-<version>.zip` from the GitHub **Releases** page, or build it yourself with `npm run release` (see the main README).
2. In WordPress, go to **Plugins → Add New Plugin → Upload Plugin**.
3. Choose the ZIP, click **Install Now**, then **Activate**.

Everything is in this one plugin: the MCP server, the Abilities Manager and the advanced features. Nothing else needs installing.

> If the separate **Devxpert Abilities Manager** plugin is installed, Devxpert MCP switches it off and keeps all its abilities and settings. You can delete the old plugin from the Plugins screen afterwards.

After activation, a **Devxpert** item appears in the admin menu.

![The Devxpert home screen in WordPress admin](images/01-home.png)

---

## 3. Run the setup wizard

On the Devxpert screen, click **Start setup**. The wizard has six steps. You can leave at any time with **Exit setup** and come back later from the same screen.

### Step 1: Choose a server

A server is the address your AI assistant connects to. Each server has its own address, its own rules and its own list of what the AI may do. Pick **Devxpert** (recommended), or create a new server, then click **Continue**.

![Step 1: choose a server](images/02-wizard-step1.png)

### Step 2: Who can reach it

By default only administrators can use the server. That is the safe choice for a first connection. To let other users connect, pick them in **Who can access** and click **Save and Continue**. Otherwise click **Continue**.

![Step 2: who can reach the server](images/03-wizard-step2.png)

### Step 3: What AI can do

An ability is one action the AI can take, such as "list posts" or "update a page". This step shows how many are turned on for this server.

- **Enable all and continue** turns every ability on. Each one still checks the user's own WordPress permissions.
- **Choose abilities one by one** lets you pick.
- **Continue** keeps the current selection.

![Step 3: what the AI can do](images/04-wizard-step3.png)

### Step 4: Turn it on

Every new server starts switched off, so you can review it first. Click **Enable and continue** to let AI clients connect.

![Step 4: turn the server on](images/05-wizard-step4.png)

### Step 5: How to connect

Choose how your assistant will sign in:

| Option | Use it for |
|---|---|
| **Paste a link** (recommended) | Claude, ChatGPT, Gemini, Grok and Cursor. You approve the connection on a WordPress screen. No password to copy. |
| **Config file** | Desktop apps and code editors (Claude Desktop, Claude Code, VS Code, Cursor and others). Uses a WordPress Application Password. |
| **WP-CLI** | An AI client running on the same machine as the site. No password needed. |

![Step 5: choose how to connect](images/06-wizard-step5.png)

### Step 6: Connect your client

The last step shows your server's address and the exact steps for the assistant you pick. The next section explains each one.

![Step 6: the link to paste, with steps for each assistant](images/07-wizard-step6-link.png)

Click **Finish**. The summary shows what you set up. **Open the server** takes you to its settings.

![Setup is finished](images/08-after-finish.png)

---

## 4. Connect your AI assistant

### Find your server address

Open **Devxpert → Servers** and click your server. The **Overview** tab shows whether the server is on, and its **Server address** with a **Copy URL** button.

![A server's Overview tab with its address](images/09-server.png)

The address looks like `https://your-site.com/wp-json/devxpert/mcp`. On a site with plain permalinks it looks like `https://your-site.com/index.php?rest_route=/devxpert/mcp`; both work.

### Claude (claude.ai)

1. In claude.ai, go to **Settings → Connectors**.
2. Click **Add custom connector**.
3. Give the connector a name. Anything works; it is only so you recognise it.
4. Paste your server address as the server URL.
5. Click **Add**, then **Connect**, and approve the consent screen on your WordPress site.

Works on Free, Pro and Max accounts. On Team and Enterprise, only Owners can add connectors.

### ChatGPT

1. In ChatGPT, open **Settings → Plugins**. Custom MCP servers need **Developer Mode**, which you turn on under **Settings → Security and login**. On Business and Enterprise an admin turns it on for the workspace first.
2. Click **Add**, then choose **Add custom MCP server**.
3. Fill in a **Name**. Icon and Description are optional.
4. Leave **Connection** set to **Server URL** (not Tunnel) and paste your server address.
5. Set **Authentication** to **OAuth** and leave the advanced OAuth settings alone. ChatGPT registers itself; there is no client ID or secret to enter.
6. Tick **I understand and want to continue**, click **Create as a plugin**, then approve the consent screen on your site.

Available on paid ChatGPT plans.

### Gemini

1. In Gemini, open **Settings → Personal Intelligence**.
2. Open **Connected Apps**, then the **Connectors** tab.
3. Click **+ Custom** to open "Connect to an MCP server".
4. Paste your server address into **MCP Server URL**.
5. Leave **Additional settings** empty.
6. Click **Next**, then approve the consent screen.

### Grok

1. In Grok, open **Settings → Connectors**.
2. Click **New Connector**, then choose **Custom**.
3. Fill in a **Name** and paste your server address into **Server URL**.
4. Click **Add Connector**, then **Connect**, and approve the consent screen.

### Cursor

1. In Cursor, open **Settings → MCP & Integrations**.
2. Click **New MCP Server**.
3. Fill in a **Name**, leave **Type** set to **URL**, and paste your server address into **Server URL**.
4. Leave **Headers** empty, click **Add MCP**, then approve the consent screen.

Cursor runs on your computer, so it can also reach a local site. Custom MCP servers need a paid Cursor plan.

### What the consent screen means

When you approve, WordPress gives that assistant access as **your** user, limited to this server's rules. You only approve once. You can take the access back at any time (see [section 9](#9-take-access-away)).

### Claude Desktop, Claude Code and code editors (config file)

Open your server's **Connect** tab and choose **Config file**, then pick your app from the list (Claude Desktop, Claude Code, VS Code, GitHub Copilot, Codex, Cursor, Gemini CLI, Windsurf, Zed, Cline and more).

![The Connect tab with the config file option](images/10-connect-tab.png)

1. Click **Generate New Application Password**. It is shown only once, so keep the page open until you have finished.
2. Choose how to add it:
   - **Let your AI client do it** (recommended): copy the prompt and paste it into your app. It edits its own config file.
   - **Set it up yourself**: the screen shows which file to open and what to paste.
3. Restart the app if it asks you to.

![Config file steps for Claude Code](images/11-config-claude-code.png)

> **Keep the password private.** An Application Password signs in as you across the whole site, not just this server. If you paste the prompt into an assistant that runs online, the password is sent to that provider and may stay in your chat history. Use **Set it up yourself** to avoid that.

### WP-CLI (same machine)

If your AI client runs on the same computer as the site, choose **WP-CLI** on the **Connect** tab and follow the command shown. No password is needed.

---

## 5. Try it

Start a new chat in your assistant and ask something about your site, for example:

- "What is the name and WordPress version of my site?"
- "List my five latest posts."
- "Which plugins are installed, and do any need an update?"
- "Draft a new post called 'Summer opening hours', but do not publish it."

The assistant first reads a short guide from the server, then picks the right tools. The first answer can take a few seconds.

---

## 6. Choose who and what is allowed

### Who can connect

On a server, open the **Access** tab. **Who can access** sets which users may use this server. Administrators always can. Click **Save Access Control** after changing it.

![A server's Access tab](images/13-access.png)

### What the AI can do

**Devxpert → Abilities** lists every ability on the site, grouped into toolsets on the left (Content, Appearance, Users and so on). For each ability you can:

- allow or disallow it,
- edit its label and description, which is what the AI reads,
- change whether it counts as read-only or destructive,
- choose which servers offer it.

Select several abilities to change them together with **Bulk Actions**.

![The Abilities screen](images/14-abilities.png)

A good habit: give each assistant its own server. For example, a read-only server for a client's AI and a full-access server for yourself.

---

## 7. See what the AI did

**Devxpert → Activity** shows every request an assistant made: when, which server, which client, what it asked for, whether it worked, how long it took and how much it sent back. Switch to **Abilities** to see each action that ran behind a request. Click the menu at the end of a row for details.

![The Activity screen](images/15-activity.png)

Passwords and other secrets are blanked out before anything is saved.

---

## 8. Settings

**Devxpert → Settings** has site-wide options:

- **MCP**: how long activity is kept (30 days for requests and 7 for ability runs by default), CLI connections, and whether uninstalling deletes all data.
- **Abilities**: options for the ability library, such as which file types uploads accept.
- **Import / Export**: copy a server's setup to another site. Files never contain passwords or tokens.
- **Advanced features**, **File Manager** and **Database**: options for those tools.

![The Settings screen](images/16-settings.png)

---

## 9. Take access away

- **One assistant or app**: open **Devxpert → Clients**, find it, and click **Revoke**. This works however it connected: it withdraws the approval for a link connection, or deletes the Application Password for a config-file app. A client appears here after its first request.
- **A password you never used**: go to **Users → Profile → Application Passwords** and revoke the one named after Devxpert MCP and your server.
- **Everyone at once**: open the server's **Overview** tab and click **Disable**. Every request is refused until you enable it again.

Each of these takes effect immediately.

---

## 10. Troubleshooting

**The assistant says it cannot reach the site.** Claude, ChatGPT, Gemini and Grok need a public `https://` address. A local site needs a tunnel, or use Cursor or a config-file app instead.

**401 error.** The password or approval is not accepted. Check that the user is allowed on the server's **Access** tab, that the server is on, and that the Application Password was not revoked. Application Passwords only work over `https://` unless the site is marked as a local development site.

**404 error.** The address is wrong or the server is off. Copy the address again from the server's **Overview** tab.

**The assistant connects but cannot do something.** The ability may be off for that server, or your WordPress user may not have permission for it. Check **Devxpert → Abilities** and the server's **Access** tab.

**Still stuck?** **Devxpert → Troubleshoot** runs checks on your site and explains what it finds. **Devxpert → Activity** shows the exact error the assistant received.
