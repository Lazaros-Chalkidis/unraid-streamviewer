# Stream Viewer for Unraid

A real time media stream monitor and statistics tracker for Unraid. View active streams from your Plex, Jellyfin, Emby, Tofa and Silo servers directly from the dashboard, and track watch history, library content and user activity through a dedicated statistics page. Tofa and Silo support is in beta.

<p align="center">
  <img src="https://img.shields.io/github/v/release/Lazaros-Chalkidis/unraid-streamviewer?label=Latest%20Version&color=blue" style="margin: 4px;" />&nbsp;
  <img src="https://img.shields.io/github/last-commit/Lazaros-Chalkidis/unraid-streamviewer?label=Last%20Update" style="margin: 4px;" />&nbsp;
  <img src="https://img.shields.io/github/issues/Lazaros-Chalkidis/unraid-streamviewer?label=Issues" style="margin: 4px;" />&nbsp;
  <img src="https://img.shields.io/github/downloads/Lazaros-Chalkidis/unraid-streamviewer/total?label=Downloads&color=brightgreen" style="margin: 4px;" />&nbsp;
  <img src="https://img.shields.io/github/license/Lazaros-Chalkidis/unraid-streamviewer?label=License" style="margin: 4px;" />
</p>

## Features

**Dashboard Widget**
- Monitor active streams in real-time from the Unraid dashboard
- Multi-server support for up to 10 Plex, Jellyfin, Emby, Tofa and Silo servers simultaneously
- Stream details including user, device, IP address, playback progress, resolution and bitrate
- Custom SVG media type icons for movies, series, music and photos
- Visual indicators for Direct Play, Direct Stream, Transcode and Paused sessions, with transcodes listed first
- Technical details row per stream (video codec, bit depth, HDR, audio codec and channels, spatial audio, container, subtitles, hardware or software transcoding)
- Transcode speed for Plex and Tofa, transcode reasons for Jellyfin, Emby, Tofa and Silo, and transcode buffer for Jellyfin and Emby
- Bandwidth per stream with a mini live chart
- Collapsible Synopsis section with thumbnail, description and dominant color tinting from cover art
- Footer with the total CPU and RAM of the media server containers on this Unraid and the total bandwidth of all streams
- Warning badge that names the servers that did not answer, each with the reason
- Stream count icon in the Unraid header bar while something is playing. A click opens a popup with the streams, a few totals and buttons to the full pages
- Last stream shown when nothing is playing (needs watch history)
- Optional stop button to end a stream directly from the widget
- Badge Color Theme picker with 12 color options for server name badges
- Configurable auto-refresh with adjustable polling interval
- Follows the Unraid theme, light and dark
- Mobile responsive layout

**Statistics Tool Page**

Under Tools > Viewers Suite > Stream Viewer. Every tab except Active Stream/s needs watch history, which is off by default.

- Dashboard tab with totals for the selected period, a daily streams chart, most watched titles, top users and recent history
- Libraries tab with server overview, collapsible sections, watched share and recently added items
- Users tab with per-user play counts, watch time, content breakdown, downloads and play type distribution
- History tab with full watch history, filters, search, pagination and CSV export
- Downloads tab with offline downloads from Jellyfin and Emby, most downloaded titles and top downloaders
- Graphs tab with 17 charts, from watch time and peak hours to bandwidth, resolutions and viewer locations
- Insights tab with buffering warnings, inactive users and transcode ratio
- Active Stream/s tab, the live view with larger cards and totals for streams, users, bitrate, buffering, CPU, RAM and bandwidth
- Recorder that checks the servers once a minute while the array is started, with or without a browser open
- SQLite database with automatic schema migration system
- Configurable data retention, merging of paused sessions and IP anonymization
- Optional lookup of viewer locations, off by default

**Server Integration**
- Plex sign-in at plex.tv with automatic server discovery. The account token is never stored
- Jellyfin and Emby by server URL and API key, with Test Connection before adding
- Tofa (beta) by direct server URL and API key, with live streams, watch history recording and library counts
- Silo (beta) by server URL and a scoped API key, with live streams, watch history recording and library counts
- A server that moved is found again after three failed checks: Plex through plex.tv, whatever name you gave it here, Jellyfin and Emby among the Docker containers on the same Unraid
- Detection of a local Plex container that is reached through a remote address, with a one-click switch to the local one

**Languages**
- The interface follows the language of Unraid: English, Chinese (Simplified and Traditional), French, German, Greek, Italian, Portuguese (Portugal and Brazil), Russian, Spanish or Swedish. Any other language shows English

## Guide

A short walkthrough of the parts that are not obvious the first time, from adding a server to what counts as a play, is in [GUIDE.md](GUIDE.md).

## Installation

Requires Unraid 7.2.0 or later.

**Via Community Applications (recommended)**
1. Open Community Applications in Unraid
2. Search for Stream Viewer
3. Click Install

**Manual Installation**
1. Go to Plugins in Unraid
2. Click Install Plugin
3. Paste the following URL:

```
https://raw.githubusercontent.com/Lazaros-Chalkidis/unraid-streamviewer/main/streamviewer.plg
```

## Configuration

After installation, go to Settings > Stream Viewer Settings, in the User Utilities group. The six tabs are Settings, Plex, Jellyfin, Emby, Tofa and Silo. Nothing is saved until you press Apply. Reset to Defaults puts every setting of the Settings tab back, the Database path included, and leaves your servers alone. On the other tabs the same button is Clear Form, for the fields of a server you have not added yet. On the Plex tab it stops the sign-in and takes away the servers it listed. The ones you added stay.

**Servers**

| Tab | How a server is added |
| --- | --- |
| Plex | Connect with Plex opens plex.tv in a small window. Sign in and allow Stream Viewer, then pick an address for each server that is listed and press Add |
| Jellyfin | Display Name, Server URL and an API Key made in the server dashboard under API Keys. Test Connection tries them, Add Server adds the server |
| Emby | Same as Jellyfin |
| Tofa | Display Name, direct server URL (default port 33333) and an API key from Admin > Settings > API. Choose **Read only** to monitor streams or **Read only, can stop streams** to use the Stop button. Run Test Connection, then Add Server and Apply. |
| Silo | Display Name, server URL (default port 8090) and an API key made on an admin account with the **admin:monitor:read** scope. Two more scopes are optional: **catalog:read** shows the Synopsis and **admin:sessions:control** enables the Stop button. Run Test Connection, then Add Server and Apply. |

Up to 10 servers in total. A configured server can be renamed, switched off or removed.

The Settings tab has four sections. Click a heading to open it.

**Widget settings**

| Setting | Default | Description |
| --- | --- | --- |
| Automatic refresh | Enabled | Poll the servers for new stream data |
| Refresh interval | 30s | How often to poll, from 5s to 300s |
| Max streams shown | 10 | All, 5, 10, 20 or 50 |
| Media summary default state | Collapsed | Whether the Synopsis of a stream starts open |
| Allow killing sessions | Disabled | Adds a stop button to the streams. It forcibly disconnects the viewer |
| Show device | Show | Client device name |
| Show IP address | Show | Viewer IP address. Hide it on shared screens |
| Show progress bar | Show | Playback position bar |
| Show quality / bitrate | Show | Resolution and live bitrate |
| Show transcode info | Show | Direct play, direct stream or transcode |
| Show technical details | Show | Codec, HDR, audio, container, subtitles, hardware |
| Show media summary | Show | Thumbnail and description |
| Show bandwidth chart | Show | Mini bandwidth chart in each stream |
| Show Docker stats | Show | Total bandwidth in the footer, with CPU and RAM when a media server runs in a container on this Unraid |
| Network bandwidth capacity | 1000 Mbps | Ceiling for the TOTAL BW bar: 50, 100, 200, 500 or 1000 Mbps. Needs Docker stats on |
| Header stream badge | Show | Stream count icon in the Unraid header bar |
| Header icon popup | Enabled | Clicking the header icon opens the active streams in a popup. Disabled, the click opens the statistics page |
| Badge color theme | Default | Server name badge colors, 12 themes |

**Active Stream/s**

The same options for the Active Stream/s tab of the statistics page, kept separately from the widget: Automatic refresh, Refresh interval (default 5s), Max streams shown (default All), Allow killing sessions, the switches from Show device to Show bandwidth chart, and Badge color theme.

**Statistics settings**

| Setting | Default | Description |
| --- | --- | --- |
| Enable watch history | Disabled | Record plays and downloads to a local SQLite database |
| Database path | /mnt/user/appdata/Stream-Viewer | Folder of the database. Must be on a share or pool under /mnt/ |
| Data retention | 90 days | Older records are pruned once a day: 7, 30, 90, 180 or 365 days, or Unlimited |
| Merge paused sessions | 60 minutes | Count pause and resume as one play within this window: Off, 15, 30 or 60 minutes, 2 or 4 hours |
| Library sections | Collapsed | Default state of the server sections on the Libraries tab |
| Anonymize IPs | Disabled | Mask the last part of the IP before storing it |
| Viewer locations | Disabled | Look up the country and city of remote viewers. When on, their public IP addresses are sent to ip-api.com over plain HTTP |
| Erase data on uninstall | Disabled | Delete database and settings when the plugin is removed. Off keeps both for a reinstall |
| Wipe statistics database | | Wipe now permanently deletes all collected history and keeps the settings |

**Connection settings**

| Setting | Default | Description |
| --- | --- | --- |
| Verify SSL certificates | Disabled | Certificate check for HTTPS server addresses. Leave off for self-signed certificates |

## Supported Servers

| Server | Active streams | Stop stream | Transcode detail | Downloads tab | Setup |
| --- | --- | --- | --- | --- | --- |
| Plex | Yes | Yes, with Plex Pass | Speed | No | Sign in at plex.tv |
| Jellyfin | Yes | Yes | Reasons, buffer | Yes | URL and API key |
| Emby | Yes | Yes | Reasons, buffer | Yes | URL and API key |
| Tofa (beta) | Yes | Yes, with stop permission | Reasons, speed | No | Direct URL and API key |
| Silo (beta) | Yes | Yes, with stop scope | Reasons | No | URL and scoped API key |

Tofa and Silo are beta. Neither server has a stable release yet, so their API can change and something here may stop working after a server update. If it does, please report it on GitHub Issues. Recently added items and finding a server that moved are not available for them.

## Security

- CSRF token (nonce) protection on all API requests with a 4 hour sliding expiration. The header popup gets its token through a POST that the webGUI checks with its own CSRF token. The number on the header icon comes from a file of its own, which returns nothing else and takes no token
- Rate limiting (120 requests per minute per IP, the Docker stats poll is not counted)
- Origin validation blocks cross-origin requests
- HTTP method restriction (GET/POST only). Stopping a stream, wiping the database, switching a Plex address and testing a connection with a key need POST
- AJAX-only enforcement (X-Requested-With check) on every API request except the image proxy
- Request values are validated before use: fixed lists for period, server type, play type and media type, clamped ranges for numbers
- SQLite queries get request values only as bound parameters of prepared statements, never as part of the SQL text
- LIKE wildcard escaping with explicit ESCAPE clause
- Docker container ID hex-only validation before it is used on the Docker socket
- URL validation on outbound HTTP requests
- Security headers on all JSON responses (X-Frame-Options, X-Content-Type-Options, CSP, X-XSS-Protection, Referrer-Policy) with Cache-Control: no-cache, must-revalidate
- Image proxy limited to poster images of the configured servers, or of a plex.direct name that stands for a private address. The access key of a configured server is added on the server side. Silo posters use signed links and get no key. For Tofa and Silo the proxy follows one redirect, only to an image path on the same server
- Proxied images must be JPEG, PNG, GIF or WebP, with a 5 MB size cap
- Plex account token never stored, only per-server access keys are saved
- Saved access keys are not printed back into the settings page
- Database file permissions restricted to owner only (0600)
- Cache directory created with restricted permissions (0700)
- Outbound connections go to your media servers, to plex.tv for Plex sign-in and discovery and, only with Viewer locations on, to ip-api.com. Opening the settings page also asks the Plex containers on this Unraid for their identity, to offer a local address
- The access keys of your servers are kept in the settings file on the flash drive, `/boot/config/plugins/streamviewer/streamviewer.cfg`. Treat a flash backup accordingly

## Screenshots

The pictures below were taken in December 2026 with sample data: invented titles and posters, user names and addresses partly blurred.

**Dashboard Widget**

<p><img src="screenshots/pc/widget1.png" alt="Dashboard tile, collapsed" width="635"></p>

<p><img src="screenshots/pc/widget2.png" alt="Dashboard tile, one stream" width="635"></p>

<p><img src="screenshots/pc/widget3.png" alt="Dashboard tile, Synopsis open" width="635"></p>

<p><img src="screenshots/pc/widget4.png" alt="Dashboard tile, two streams" width="635"></p>

**Header Popup**

While something is playing, a play icon with the number of streams sits in the header bar of every webGUI page. A click opens this popup on the page you are on: the streams, the number of users, transcodes and remote viewers, the total bandwidth, and buttons to Active Stream/s and the statistics page. On the Dashboard the click goes to the tile instead, and on the statistics page to Active Stream/s. The Header icon popup setting turns the popup off, and the click then opens the statistics page.

<p><img src="screenshots/pc/header-popup.png" alt="Header popup with three streams" width="569"></p>

**Statistics Tool**

<p><img src="screenshots/pc/statistics-dashboard.png" alt="Statistics, Dashboard tab" width="980"></p>

<p><img src="screenshots/pc/statistics-libraries.png" alt="Statistics, Libraries tab" width="980"></p>

<p><img src="screenshots/pc/statistics-users.png" alt="Statistics, Users tab" width="980"></p>

<p><img src="screenshots/pc/statistics-history.png" alt="Statistics, History tab" width="980"></p>

<p><img src="screenshots/pc/statistics-downloads.png" alt="Statistics, Downloads tab" width="980"></p>

<p><img src="screenshots/pc/statistics-graphs.png" alt="Statistics, Graphs tab, upper half" width="980"></p>

<p><img src="screenshots/pc/statistics-graphs2.png" alt="Statistics, Graphs tab, lower half" width="980"></p>

<p><img src="screenshots/pc/statistics-alerts.png" alt="Statistics, Insights tab" width="980"></p>

<p><img src="screenshots/pc/statistics-active.png" alt="Statistics, Active Stream/s tab" width="980"></p>

**Settings Page**

<p><img src="screenshots/pc/settings1.png" alt="Settings tab" width="836"></p>

<p><img src="screenshots/pc/settings2.png" alt="Plex tab, waiting for the sign-in" width="836"></p>

<p><img src="screenshots/pc/settings3.png" alt="Plex tab, servers found" width="836"></p>

<p><img src="screenshots/pc/settings4.png" alt="Emby tab, connection test" width="836"></p>

## Development

**Requirements**
- Unraid 7.2.0 or later
- Bash, tar with xz, md5sum or md5, and base64 for the local build (for build script)
- xmllint is optional and checks the generated plg

**Build**

```bash
# Release build
./build.sh

# Dev build
./build.sh "" dev

# Local build (embedded package, no internet required)
./build.sh "" "" local

# Release with letter suffix (e.g. 2026.03.13a)
./build.sh a
```

The version is the build date. The build writes `packages/streamviewer-<version>.txz` and `streamviewer.plg`. A build stops when the title of CHANGELOG.md is not `Stream Viewer`, the package cannot be written or xmllint finds a fault in the plg, and a release build also stops unless the top entry of CHANGELOG.md is the version being built.

**Project Structure**

```
unraid-streamviewer/
├── source/
│   ├── css/
│   │   ├── colors.css
│   │   ├── widget.css
│   │   ├── settings.css
│   │   └── tool.css
│   ├── js/
│   │   ├── streamviewer-core.js
│   │   ├── streamviewer-widget.js
│   │   ├── streamviewer-live.js
│   │   ├── streamviewer-tool.js
│   │   ├── streamviewer-header.js
│   │   ├── streamviewer-popup.js
│   │   ├── streamviewer-i18n.js
│   │   └── chart.min.js
│   ├── include/
│   │   ├── streamviewer_api.php
│   │   ├── streamviewer_cron.php
│   │   ├── streamviewer_header.php
│   │   ├── streamviewer_i18n.php
│   │   └── streamviewer_poll.sh
│   ├── languages/
│   │   ├── de_DE.js
│   │   ├── el_GR.js
│   │   ├── es_ES.js
│   │   ├── fr_FR.js
│   │   ├── it_IT.js
│   │   ├── pt_BR.js
│   │   ├── pt_PT.js
│   │   ├── ru_RU.js
│   │   ├── sv_SE.js
│   │   ├── zh_CN.js
│   │   └── zh_TW.js
│   ├── img/
│   │   ├── streamviewer.png
│   │   ├── streamviewerplugin.png
│   │   ├── avatar.png
│   │   ├── jjermany.png
│   │   └── pompls.png
│   ├── icons/
│   │   └── cast.svg
│   ├── event/
│   │   ├── started
│   │   └── stopped
│   ├── StreamViewer.page
│   ├── StreamViewerButton.page
│   ├── StreamViewerSettings.page
│   ├── StreamViewerTool.page
│   ├── ViewersSuite.page
│   └── README.md
├── screenshots/
│   └── pc/
├── mockups/
├── tools/
│   └── make_mockups.py
├── tests/
│   ├── i18n.test.js
│   └── popup-position.test.js
├── build.sh
├── ca_profile.xml
├── CHANGELOG.md
├── GUIDE.md
├── README.md
├── streamviewer.plg
├── streamviewer.xml
└── LICENSE
```

| Path | What it is |
| --- | --- |
| `StreamViewer.page` | Dashboard tile |
| `StreamViewerButton.page`, `streamviewer-header.js`, `streamviewer-popup.js`, `streamviewer_header.php` | Stream count icon in the header bar and its popup |
| `StreamViewerSettings.page` | Settings page |
| `StreamViewerTool.page`, `streamviewer-tool.js` | Statistics page |
| `ViewersSuite.page` | Viewers Suite group in the Tools menu |
| `streamviewer-core.js` | Stream list shared by the tile (`streamviewer-widget.js`) and the Active Stream/s tab (`streamviewer-live.js`) |
| `streamviewer_api.php` | API for the pages and the recorder |
| `streamviewer_poll.sh`, `streamviewer_cron.php`, `event/` | Recorder for watch history, started and stopped with the array |
| `streamviewer_i18n.php`, `streamviewer-i18n.js`, `languages/` | Translations of the interface, one file per language |
| `mockups/`, `tools/make_mockups.py` | Drawings of the guide and the script that makes them |
| `tests/` | Checks for the translation files and the position of the header popup |

**Translations**

The interface follows the language set in Unraid. A language or a message without a translation shows the English text. To add a language, copy `source/languages/es_ES.js` to the code of the new locale, for example `nl_NL.js`, and translate the values. Keep the English keys and the placeholders in braces, such as `{server}`, as they are. A placeholder can move to another place in the text, which is how a date gets the order of its language. `build.sh` packs the file with the rest.

In PHP a message goes through `sv_e`, or through `sv_t` where the text is escaped later. In JavaScript the same pair is `SVI18n.e` and `SVI18n.t`. `sv_h` and `SVI18n.h` are for a message that takes markup in a placeholder. `SVI18n.n` takes a count and two messages, the first for a count of 1. Only text that is shown goes through them, never an element id or a value the code compares. Names of servers, users and media are not translated.

`node --test tests/*.test.js` checks the translation files and the position of the header popup.

## Changelog

See [CHANGELOG.md](https://github.com/Lazaros-Chalkidis/unraid-streamviewer/blob/main/CHANGELOG.md) for version history.

## Issues and Support

To suggest features, report bugs or share feedback, open an issue on [GitHub](https://github.com/Lazaros-Chalkidis/unraid-streamviewer/issues).

## Author

Lazaros Chalkidis
[GitHub](https://github.com/Lazaros-Chalkidis)

## License

Copyright (C) 2026-27 Stream Viewer Unraid Plugin, Lazaros Chalkidis

Licensed under the GNU General Public License v3.0 or later (GPL-3.0-or-later).
See the LICENSE file for the full license text.
