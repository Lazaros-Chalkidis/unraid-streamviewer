
# Stream Viewer

## v2026.12.28

### New
- Languages. The interface is now also in Chinese (Simplified and Traditional), Portuguese (Portugal and Brazil), Russian and Swedish.

### Bug Fixes
- Statistics page: the letters next to the hours and minutes, such as 16.6h, stayed the English ones in every language. They are now translated too.
- History tab: just under a full hour the average duration read 60m, or 1h 60m. It now reads 1h 0m and 2h 0m.

## v2026.12.26

### New
- Languages. The interface follows the language of Unraid: French, German, Greek, Italian or Spanish. Other languages show English as before.

### Improvements
- Credits box: the contributors have their own section under the links, in alphabetical order.
- The pale grey texts, such as the descriptions on the settings page, the time and the address on a stream and the figures along the charts, are easier to read in every theme.
- The coloured texts, such as the badges on a stream, the buttons and links of the settings page, the figures on the statistics page and the number on the header icon, are easier to read too, most of all in the White and Azure themes.
- Test Connection: a server that cannot be reached now gets a short message in your language instead of the raw text of the network library.

### Bug Fixes
- Statistics settings: "Wipe now" still ended in "Wipe failed" and deleted nothing, because Unraid refused the request. It now deletes the collected history and keeps your settings. The question names the database file, a changed path has to be applied first, and when there is no database or its disk is not mounted the message says so.
- Statistics settings: "Erase data on uninstall" turned on without showing its warning. The warning now opens first, and the switch turns on only after you confirm. Removing the plugin then says whether a database was found and deleted.
- Streams on an open page: the time left and the tooltip of the progress bar stayed at their first value while the stream went on, and so did the audio, subtitle and HW boxes when something changed. They now follow the stream.
- Plex: a stream showed the first audio track and the first subtitle of the file. It now shows the ones in use, and of two versions of a title the one that plays.
- A 1440p file converted to a lower resolution was shown as 1080p. It now says 1440p.
- Anonymize IPs: a stream that was already playing when the switch was turned on kept its whole address, also in the history. With Viewer locations on as well, whole addresses from before the switch were still sent to ip-api.com. Both are now masked. Addresses already in the history stay as they are.
- Watch history: one title on two devices of the same account at the same time counted as one play with twice the time. It is now two plays.
- Watch history: when the recorder had not run for more than ten minutes and found the same stream again, the time in between counted as watched. It no longer does.
- Watch history: a play that ended during a pause was saved with a bandwidth of 0, which lowered the average of the day. It now keeps the bandwidth it had before the pause.
- Watch history: when the database refuses a write, the play now stays open and is saved on the next check.
- Watch history: renaming a server cut a running play in two and left the older ones under the old name. Plays and downloads now follow their server to its new name.
- Watch history: when another user went on with the same title in the same player, the whole time counted for the first one. Each now has a play of their own.
- Busiest moment and concurrent streams: the time between the two halves of a merged play counted as a stream. It no longer does, for plays recorded from this version on.
- Data retention: on a server where nothing was playing, old plays and downloads were not deleted. They now go once a day.
- Periods: the numbers reached up to a day further back than the charts below them, so the two could disagree. Both now cover whole days, 7 days being today and the six before it.
- Graphs tab: a stream that played past midnight was missing from the concurrent streams of the next day.
- History tab: after a change of period the user filter still listed the users of the first one.
- Stop on Jellyfin and Emby: when the player went on to the next title while the question was open, that title was stopped. Now nothing is stopped and a message says why.
- After a Stop the tile could stop refreshing if an answer was still on its way.
- When a Stop failed the browser opened its own box. The message now shows in the box of the plugin.
- Numbers: a count of one was written as many, such as "1 plays" or "last 1 days ago". It now says 1 play and 1 day.
- Jellyfin and Emby: an MP4 file with the ending .m4v was shown as MOV. It now says MP4.
- Tile footer: the total bandwidth was missing when none of the media servers runs in a container on this Unraid. It is now shown there too.
- A page that was put in the background before its first answer kept asking the servers. It now waits until you come back, and a late answer no longer replaces a newer one.
- An answer from something else at the address of a Plex, Jellyfin or Emby server, such as an error from a proxy, closed the running plays. The server now counts as not answering, and its plays stay open for up to 10 minutes.
- Downloads: when a server failed halfway through its log the older downloads were never read, and when it could not give the names a download stayed as Unknown. Both are now tried again.
- Downloads: with two Jellyfin or two Emby servers, a download could be taken for one of the other server and left out.
- Libraries tab: what was watched on a server was spread over its libraries of the same kind by size, so a film from Movies could count in Kids as well. Each play now counts in its own library. Plays from before this version do not name theirs. They are still shared out, and the number is marked as an estimate.
- Libraries tab: the libraries of a Silo server always said 0 played. They now show how many of their titles were watched, as Silo counts them.
- Libraries tab: Recently added called a film watched when only another film of that name was, or the copy in another library, and an episode or a season never got the mark.
- Libraries tab: when a server answered only in part, or something else answered at its address, its numbers fell to 0 or its libraries and Recently added were emptied until the next sync. The last good ones now stay. After a change of the database path the libraries are read at once.
- Libraries tab: on Jellyfin and Emby the number of shows included their seasons and episodes, and the number of albums the artists and tracks. On Plex the albums were counted by artist and the photos by album. Each number, and Total items, now counts what it says.
- Libraries tab: on Jellyfin 12 a new film that belongs to a collection was missing from Recently added, and the collection could show up in its place. The film is now listed.
- Viewer locations: addresses beyond the first hundred, and those of a failed lookup, waited for the next play to end. They are now looked up on their own. The place of an address is deleted with its last play.
- An IPv6 viewer reported together with a port counted as local.
- Jellyfin and Emby: when the server lists several versions of a title, the one that plays is shown instead of the first, and a converted stream shows the bandwidth of the conversion.
- Export CSV: a play that ended during the export could put another one into the file twice.
- White and Azure themes: the question and message boxes of the settings page were drawn dark. They now follow the theme.
- White and Azure themes: the Mono badge colour could not be seen, on the settings page and on a stream. It now has the grey of the theme.
- White and Azure themes: the letters of some buttons could not be read under the mouse, such as Connect with Plex, Stop, OK and the page numbers of History and Downloads. They now can.
- Azure and Gray themes: the page numbers of History and Downloads did not show which page you are on. It is now marked, as in the other themes.
- Azure and Gray themes: the number of streams on the header icon only showed while the mouse was on the icon. It now always shows, as in the other themes.
- Azure and Gray themes: the outline of the header icon stayed grey while the mouse was on it. It now changes with the icon.
- Settings page: a name, address, key or switch you had changed on a server went back to its old value when you added or removed another server before Apply. It now stays.
- Settings page: after "Switch to local" the next Apply put the old address of the Plex server back. The local address now stays.
- Plex: a server that got a new address was looked up at plex.tv by its name. One you had renamed was never found, and of two with the same name one could be given the address of the other. A server is now recognised by its own identity, and its name does not matter.
- When a server was removed in the settings while a check was running, the address of the removed one could be saved on the server that took its place. It no longer is.
- Plex sign-in: the list told servers apart by name. A second server with the name of one you already have was marked as added and could not be added, and one you had renamed looked new. The mark now follows the server itself, and a server you remove can be added again without another sign-in.
- Plex sign-in: Clear Form while waiting for the sign-in left the button locked at Connecting until the time ran out. It now stops the sign-in, and also takes away the list of servers it found.
- Plex sign-in: when the browser blocked the window the page only said that it was waiting. It now says what happened and has a link that opens the window. It also no longer calls that window a new tab.
- Plex sign-in: the name of a server without connections ran into the message next to it. The two are now apart.
- Plex sign-in: when plex.tv could not be reached the message was in English whatever your language. It is now in yours.
- Azure and Gray themes: the address list in the Plex sign-in was too narrow and cut the end of the address. It now has the full width, as in the other themes.
- Header popup: in a very low or narrow window, such as a phone held sideways, the popup ran out of the window and its buttons could not be reached. It now always ends inside it.
- Header popup: with many streams, or in a short browser window, the bottom of the popup could slide behind the page footer and cut its two buttons. It now stops above the footer and the list of streams scrolls.
- The language support, the Spanish translation and this fix were contributed by PoMpls. Thank you.

## v2026.12.19

### New
- Header icon popup. Clicking the stream icon in the Unraid header bar now opens a popup on the page you are on: the active streams, how many users, transcodes and remote viewers there are, the total bandwidth, and buttons to Active Stream/s and the statistics page. On the Dashboard the click takes you to the tile. The setting "Header icon popup" under Widget settings turns it off, and the click then opens the statistics page as before.

### Improvements
- The settings page has a Forum Thread link at the bottom, between Guide and Credits. It opens the plugin's thread in the Unraid forum.
- The Credits box has two more links, Guide and Forum Thread.

### Bug Fixes
- Active Stream/s: the Remote bar always showed 0%. It now counts the streams that come from outside your network.
- Active Stream/s: after you left the tab, the page kept asking for the container figures every 5 seconds, and every return to the tab made each later refresh ask one more time. Leaving the tab now stops all of it.
- Active Stream/s: after a return to the tab while something was playing, "No active streams" did not appear when the streams ended.
- Azure and Gray themes: the Stop button on a stream was drawn as a grey box. It now looks the same as in the other themes.
- A viewer whose address the media server reports in the form ::ffff:192.168.1.5 was counted on the wrong side: depending on the Unraid version, a local viewer as remote or a remote viewer as local. This affected the statistics and the Remote bar.
- Viewer locations: a remote viewer whose address is reported in the form ::ffff:8.8.8.8 got no location. The lookup now uses the IPv4 address inside it.
- Anonymize IPs: an IPv6 address in short form, such as 2001:db8::1, or an address in the form ::ffff:8.8.8.8 was stored as a value that is not an address, so that viewer counted as local and got no location. These are now masked like the others. Plays stored before the update keep the old value.
- Libraries tab: Recently added was empty the first time the tab was opened, and later it could show the list of the previous sync. It now waits for the sync to finish.
- Libraries tab: in Recently added the Library column was empty for Jellyfin and Emby items. It now shows the library.
- Jellyfin and Emby: the resolution of the file is shown as 4k, 1080, 720 and so on, as for Plex, instead of the height of the picture such as 2160 or 800. The Source resolution chart no longer splits one resolution into several slices, also for plays already in the history.
- Jellyfin and Emby: the subtitle of a stream shows the plain name of the language, Greek, instead of its code, gre, or a long form such as Greek, Modern (1453-).
- Jellyfin and Emby: a stream showed the first audio track and the first subtitle of the file, even with subtitles turned off. It now shows the audio track and the subtitle the player reports as in use. A player that does not report its choice is shown as before.
- Libraries tab: a media server that answered with unexpected values could put rows named Array into the libraries and the Recently added list. Such entries are now left out.
- Two or more Plex servers: two streams could share one bandwidth graph, the same title playing on two servers showed as one row, and opening the Synopsis of one stream could open another as well. Streams are now told apart by their server.
- A media server, plex.tv or Docker that answered with unexpected values could show the word Array as the version in Test connection, as a server name after the Plex sign-in or as a container name, and could make Stop fail on a Plex stream. Such values are now left out.
- When a local Jellyfin or Emby stops answering, its address is looked up from its Docker container. That address is now used only when it is an IP address.

## v2026.12.11

### New
- Tofa servers (beta). Add one on the new Tofa tab with its direct address and an API key. Live streams and live TV, posters, synopsis, stop stream, libraries, history and charts.
- Silo servers (beta). Add one on the new Silo tab with its address and a scoped API key. Live streams, posters, synopsis, stop stream, libraries, history and charts.
- Both are marked Beta because neither server has a stable release yet, so their API can change. Recently added items and finding a server that moved are not available for them.
- Both were contributed by jjermany. Thank you.

## v2026.11.27

### Improvements
- New setting "Viewer locations" under Settings, Statistics settings. Finding the country and city of remote viewers sends their public IP to ip-api.com without encryption, so this is now off until you turn it on. After the update the "Plays by country" and "Top locations" charts keep what they already have and get nothing new while the setting is off.
- The settings page has a Guide link at the bottom, between Support and Credits. It opens the plugin's guide on GitHub.

### Bug Fixes
- Settings page: removing a server that was not the last in the list left the servers below it with the wrong token, and the last token was lost. Every server now keeps its own token.
- Settings page: a server name containing an angle bracket, for example a heart typed with the less-than sign, made every server disappear, and the next Apply saved the empty list. Angle brackets are now left out of server names. The server URL, API key and database path are checked the same way.
- When a server stopped answering, the plugin could replace its URL with an address it had not tested. For Jellyfin and Emby that could even be another container using the same port, and the server stayed broken after it came back. A new address is now saved only after the server has answered on it.
- When several requests ran at the same moment, some of them were refused by mistake. A panel on the Tools page then stayed empty, and the Dashboard or the Live tab reloaded by itself. This no longer happens.
- If requests kept being refused, the page reloaded every few seconds without end. It now repeats the request once, reloads at most one time, and then stops.
- A damaged or empty statistics database file also stopped the live streams from showing. The live view now keeps working, and an empty file is set up as a new database.
- When the array was stopped while a poll was running, the plugin could create its database folder in RAM under /mnt/user. It now writes only to a share or pool that is mounted.
- With nothing playing, the plugin still touched the statistics database every minute, which kept its disk awake. An idle server no longer writes there.
- The Settings and Tools pages used the dark look with the Azure theme and the light look with the Gray theme. Both now follow the Unraid theme.
- Charts set to "All time" started in 1970, so the real data was squeezed into the right edge. They now start at the first recorded day.
- Widget: when it could not load the streams it kept showing "Fetching streams..." or the old streams for about two minutes. It now says so right away and shows when it will try again.
- Time spent on pause was counted as watch time. It no longer is.
- One failed answer from a media server closed its running streams in the history, which could turn one play into two. A stream now stays open until the server answers again, for up to 10 minutes.
- The "buffering" insight never appeared with the default "Merge paused sessions" setting. It now counts repeated short attempts on the same title.
- "Peak concurrent" counted plays that started in the same hour. It now shows how many streams really ran at the same time.
- Downloads: after a server was removed, downloads from the remaining servers were recorded a second time.
- Downloads: all Emby users were counted as one user in the totals.
- Libraries and Recently added: after a server was removed, the remaining servers showed each other's libraries for a few minutes, and entries of the removed server never went away.
- Libraries: a server was always shown as ONLINE, even when it had stopped answering. The watched percentage of a series library compared episodes with the number of shows. It now compares episodes with episodes, and music libraries show a play count.
- Stop stream: with two servers that had the same name, the command could go to the wrong one. Two servers can no longer share a name, the second one gets a number added.
- Docker CPU and RAM: when Jellyfin and Emby used the same port inside their containers, the figures of one were shown under the other.
- Updates left the old package file on the flash drive every time, and the settings file was rewritten on every boot. Both are fixed. The package also no longer changes the owner of system folders.
- Settings page: a server URL or database path that was not valid was dropped without a word. Apply now says what is wrong and saves nothing until it is fixed. A URL typed without http:// is completed, and IPv6 addresses are accepted.
- Settings page: a value that is not in a dropdown, for example a refresh interval kept from an older version, was replaced by the first option on the next Apply. It is now kept.
- Settings page: switching tabs and pressing Apply no longer writes to the flash drive, and messages use the plugin's own dialog instead of the browser's.
- Header button: it flashed with an empty icon on every page load and could show a stream count that was hours old. It now stays hidden until there are streams, and an old count is checked again.
- Widget: a media server that could not be reached was only shown as "HTTP 0". The warning badge now names the server and the reason when you hover over it. A server that does not answer no longer slows down every refresh either, it is asked again after 30 seconds.
- Widget: on a narrow tile, for example on a phone or a tablet, the stream count under the title was drawn over the tile icon. It now stays next to the icon, as on a wide screen.
- Tools page: when a request failed, its panel stayed empty or on "Loading...". Every panel now says that it could not load, and gives the reason when there is one.
- Viewer locations: an address that could not be located was sent to the lookup service again every minute. Each address is now looked up once, and addresses that have no location, such as Tailscale addresses, are no longer sent.
- Without user shares the background recorder did nothing, so statistics were only recorded while a Stream Viewer page was open. It now also works when the database is on a pool or a disk.
- Jellyfin and Emby: a stream that only changes the container (remux) was counted as Direct Play. It now counts as Direct Stream.
- Plex and Emby: a transcode always showed "HW: SW", also when the server was transcoding with hardware. The label now shows the hardware the server reports, and says SW only for a software transcode.
- Jellyfin: the "HW" label also appeared on streams that only convert the audio or change the container. It now shows only when the video is transcoded.
- Jellyfin and Emby: the HDR, audio and subtitle labels showed the server's internal names, for example "DOVIWithHDR10", "DolbyAtmos" or "SUBRIP". They now read "Dolby Vision", "Dolby Atmos" and "SRT", like on Plex, and a stream with an unknown video range no longer gets an "Unknown" label.
- Jellyfin: the container label of an MP4 file read "MOV,MP4,M4A,3GP,3G2,MJ2". It now reads "MP4".
- Plex: DTS audio was labelled "DCA". It now reads "DTS".
- Jellyfin and Emby: a stream in direct play showed "0 kbps". It was missing from the total bandwidth and counted as zero in the "Bandwidth usage" chart. It now shows the bitrate of the file. Plays recorded before this version keep the zero.
- A media server that answered with unexpected data could stop the streams of all servers from showing, and nothing was recorded while it lasted. Such values are now left out, and if an answer cannot be read at all, only that server gets the warning badge while the others keep working.
- Wipe statistics made the other open Stream Viewer pages show errors or reload. They now keep working.
- Daily charts had one day too many, the first of them only half filled, and "All time" ended on tomorrow's date. A 7 day chart now shows 7 full days ending today.
- Light themes: the time of the last refresh on the Active Stream/s tab was white on a white background. It is now dark like the rest of the text.
- Light themes: the Support, Guide and Credits links at the bottom of the settings page turned paler under the pointer and were hard to read. They now turn darker.
- Install and update: an old PID file left behind could make the installer stop a process that was not the plugin's. The installer now checks first.
- Install: the message at the end named the settings page "Stream Viewer". It now uses the name the menu shows, "Stream Viewer Settings".
- Requests with a list where a single value belongs wrote warnings to the PHP log, and on Apply they could change a few options. Such values are now ignored.

### Security
- A title or user name containing a double quote could run code in the browser when the Stream Viewer tool page was opened. Names coming from Plex, Jellyfin and Emby are now always shown as plain text. This also fixes tooltips that were cut at the first quote and the Downloads user filter, which found nothing for such names.
- The Plex token was part of every poster address, so it was visible in the browser. It now stays on the server, the way the Jellyfin and Emby keys already did.
- The poster loader accepted any address on a configured media server and returned whatever came back, using that server's key. A logged in user could read more than posters this way. It now loads poster images only.

### Cleanup
- Removed code that never ran and nine settings that were saved but never used. They disappear from the settings file the next time you press Apply.
- Empty tiles show a plain hyphen, and the source files carry no comments apart from their header.
- Build script: one plugin template instead of two, and the text of the changelog can no longer break the plugin file.

## v2026.10.27

### Improvements
- Users tab now includes downloads. Each user card has a Downloads count, and users who only download, without ever streaming, now get a card too. Last seen and Device also take downloads into account. Plex has no download log, so Plex-only users show a dash and Plex-only setups do not get the extra tile at all. (GitHub #6)

## v2026.10.15

### New
- Downloads tab in the Stream Viewer tool: who downloaded what from Jellyfin and Emby, with totals, most downloaded titles, top downloaders and a paged list with server and user filters. Read from the server activity log once a minute, kept for as long as your watch history. Plex has no download log and is not included. Needs "Enable watch history".

### Bug Fixes
- Settings page: collapsed sections and server lists stayed open after leaving and coming back. The browser now remembers your choice.
- Settings page: added space between "Sign in with Plex" and its info box.
- Statistics: the IP column was smaller than the rest of the table. Now the same size.
- Uninstall rewrote the root crontab even when it had nothing of ours in it. It is only touched if an entry from an old version is actually there. Other cron jobs were never affected.

## v2026.09.10

### Bug Fixes
- Jellyfin 12 broke every connection with "Authentication failed - check your token". Jellyfin turned off the older login methods the plugin was using. It now uses the method Jellyfin recommends, which also works on 10.8 and later, so there is nothing to change on your side. Your existing API key is fine. Emby is unaffected.
- Uninstalling always deleted your servers and your statistics, even with "Erase data on uninstall" turned off. That setting is now respected, and off is the default. Note that this only applies from the next uninstall onward, since Unraid runs the removal script from the version you already have installed.
- After an update the pages could keep using the old stylesheet from the browser cache, which made parts of the settings page and the credits box look misaligned. Files are now versioned so the browser picks up the new ones on its own.
- Your saved servers were hidden behind a closed panel on the Plex, Jellyfin and Emby tabs, so they looked like they were gone. The panel now opens when you have servers of that type, and opens by itself right after you add one.
- Adding a server you already had gave you a second copy of it. The URL is now checked before it is added.
- Server names with an apostrophe or quote were shown as `&#039;` and similar. A name containing a backslash before a quote could also make the whole settings file unreadable, resetting everything on the next page load.
- Searching the watch history for a title containing `%` or `_` always came back empty.
- The Database path field was drawn as a bare underline instead of a box, and the hint under it now sits beside it like every other setting.
- The background job that records history could be killed off in passing when the plugin was updated, and nothing brought it back until the array was restarted. Meanwhile live streams kept working normally, so there was no sign anything was wrong while history, Last stream and the graphs quietly stayed empty. It now runs detached from whatever started it.
- Several setting descriptions were wrong. "Verify SSL certificates" said to turn it on for self-signed certificates when it is the opposite, "Show transcode info" and "Show technical details" did not match what they actually display, and "Anonymize IPs" only mentioned IPv4 although IPv6 is handled too.

### Security
- Stopping a stream was only blocked in the interface. "Allow killing sessions" is now enforced by the server as well.
- Media server tokens no longer travel inside URLs, where they ended up in the browser and in the web server log.
- Wiping statistics and switching a server to its local address can no longer be triggered by a plain link.
- Several checks around image loading, request limits and the database path were tightened.

### Improvements
- Stream Viewer moved under the new Viewers Suite menu.
- The stream counter in the Unraid header no longer polls in background tabs.
- The Statistics page is faster on a long history.
- The dashboard widget can no longer widen its column, whatever the stream titles or server names contain.
- The Plex sign-in notice is now shown as a proper notice box.

## v2026.07.25

### Bug Fixes
- A long "Last stream" title in the dashboard widget stretched the whole tile and left the dashboard with a horizontal scrollbar. The title is now truncated with an ellipsis, and the full text is shown on hover.

### Improvements
- The dashboard widget now sizes its layout from the width of its own tile instead of the width of the browser window. On wide screens a narrow tile previously kept the full-width layout, since the old breakpoints only reacted to the window.
- The stream progress bar now shrinks when space is tight instead of being cut off.

## v2026.07.22

### Bug Fixes
- Music played on Jellyfin and Emby was recorded but never counted in Statistics (Music chart, user breakdowns and the Music history filter always showed zero). New plays are now counted correctly and a one-time cleanup on upgrade repairs the existing history.
- The "Wipe statistics database" button always failed with "Wipe failed". It now works as intended.

### Improvements
- The cover image proxy now requires the same security token as every other plugin request, closing a gap where images could be requested without one.

## 2026.07.21

### Fixed
- Support links now point to GitHub Issues, and the README wording was tightened

## v2026.05.28

### Bug Fixes
- Statistics time-range dropdowns now go up to All time (previously capped at 90 days) to match the retention options in Statistics settings.
- Movies in Recently Added now show "Movie" in the Type column instead of "-".
- Stats charts, legends, tooltips and Server filter dropdowns now only show the server types you actually use, instead of always showing Plex, Jellyfin and Emby.

## v2026.05.23

### Bug Fixes
- Pause/resume of a stream was recorded as multiple separate plays in Recent history, inflating the play count in Most Watched.

### New Features
- New "Merge paused sessions" setting in Statistics settings. Stream sessions for the same user and title on the same server that end within this window are merged into a single play.
- One-time cleanup on upgrade collapses existing pause/resume duplicates in the watch history using the 60 minute default window.

## v2026.05.20a

### Bug Fixes
- Fix width on settings and statistics pages

## v2026.05.20

### Bug Fixes
- Statistics page was being constrained by Unraid's main content container width, leaving large gutters on 2K and 4K monitors.

### New Features
- New Active Stream/s tab in statistic page 
- Bandwidth chart per stream card.
- New "Network bandwidth capacity" setting in Widget settings controls the ceiling of the Total BW bar in the footer
- Statistics retention dropdown gains an "Unlimited" option (sentinel value 0) that disables the daily prune entirely
- New "Erase data on uninstall" toggle in Statistics settings (default off).
- New "Wipe statistics database" button in Statistics settings

### Improvements
- "Show Docker stats" description changed from "CPU/RAM in footer" to "CPU/RAM/Total BW in footer"

## v2026.05.14

### Bug Fixes
- Plex local plex.direct hostnames were being treated as remote, breaking the auto-rediscover logic for OAuth-configured servers
- Widget RAM stat for media containers was inflated by file cache; now reports real working-set memory matching the Unraid dashboard
- Emby/Jellyfin transcode reason badges showed garbled text like "Audio $2odec $2ot $2upported" instead of "Audio Codec Not Supported"
- Light/dark theme detection treated Azure as light and forgot Gray entirely. All four official Unraid themes (Black, White, Azure, Gray) now render with the correct contrast

### New Features
- OAuth discovery detects Plex containers running on the same Unraid host and offers their direct LAN address as a top-priority "Local Container" option in the connection dropdown
- Settings page shows a one-click "Switch to local" banner when a configured Plex server is reachable as a local container but stored with a non-local URL
- Stop stream confirmation and Reset to defaults notification now use styled in-plugin modals instead of the native browser dialogs

### Improvements
- Credits modal redesigned to match the Logs Viewer layout

## v2026.04.16

### Bug Fixes
- Widened the stream progress bar (fixed flex ratio so it claims available space instead of being squeezed)
- Reduced progress bar height from 5px to 4px for a cleaner look
- Fixed file permissions (.page files 644, .sh files 755)
- Reorganized source files into subfolders (include/, img/, icons/, event/)
- Added section headers and table of contents to CSS and JS files
- Removed unused PHP functions (plexResFormat, plexResToHeight, httpPost)
- Removed unused CSS classes (svt-beta-badge, svt-btn, svt-page-info, svt-lib-status--partial)

## v2026.04.12

### Bug Fixes
- Fixed poll daemon not restarting after a live plugin update. The daemon now auto-starts if the array is already running, so a reboot is no longer needed after updating.

### New Features
- Dashboard Widget:
- Time remaining indicator next to progress bar (e.g. "47m left", "1h 12m left")
- Resolution conversion in transcode badge (e.g. "TRANSCODE 1080p > 720p 2.4x")
- Last activity display when no streams are active (e.g. "Last stream 2h ago by user - Movie Title")
- Statistics - Graphs tab (10 new charts):
- Plays by day of week
- Monthly plays (always displays all 12 months)
- Top devices and platforms
- Library activity (plays per server and content type)
- Concurrent streams per day (peak simultaneous streams)
- Source resolution distribution
- Stream resolution distribution
- Watch completion histogram (0-25%, 25-50%, 50-75%, 75-100%)
- Plays by country (GeoIP lookup via ip-api.com)
- Top locations by city

### Improvements
- Standardized bar chart thickness across all graphs to match Peak viewing hours
- Improved footer timestamp styling and readability
- Increased progress bar width by 20%
- Fixed Cancel button sizing and alignment in Plex OAuth sign-in flow

## v2026.04.10

### Bug Fixes
- Fixed poll daemon starting before array is fully mounted, which could prevent user shares from initializing on boot
- Daemon now starts via Unraid event system after array is fully ready instead of during plugin installation
- Added mountpoint verification before each poll cycle
- Web API no longer creates database directories (only the daemon does), preventing filesystem access during early boot
- Added automatic cleanup of orphaned mount directories from failed boots
- Added event/stopped script to properly stop daemon when array stops

## v2026.04.09

### Bug Fixes
- Fixed statistics database not being created on systems with custom storage pools (e.g. /mnt/cache/, /mnt/app_data/) where PHP's realpath resolved /mnt/user/ to the underlying mount point

## v2026.04.06

### Bug Fixes
- Fixed multiple crond processes spawning on settings save
- Fixed syslog spam from cron entries
- Fixed Jellyfin/Emby autoplay recording: each episode now gets its own history entry instead of only the last one
- Fixed user activity chart not showing all usernames by calculating container height dynamically based on number of users
- Fixed horizontal page scroll on mobile dashboard widget (overflow containment on widget wrapper, fallback tbody, and td elements; header meta changed from inline-flex/margin-left to flex/padding-left; progressive margin reduction across breakpoints; flex-wrap on stream info row at 480px)
- Fixed horizontal page scroll on mobile statistics page (wrapped history tables in scrollable containers, made tab bar horizontally scrollable, added overflow containment to page wrapper)
- Server side session recording via background poll daemon (replaces browser dependent JS polling). Statistics now record even when no browser tab is open
- Old cron entry self cleanup for users upgrading from previous versions
- Poll daemon starts/stops automatically when statistics are toggled on/off in settings. Existing users with statistics enabled get the daemon automatically on update

### New Features
- Live streaming indicator in the navigation bar with cast icon and purple badge. Shows number of active streams, hidden when nothing is playing. Click navigates to Statistics page
- Header stream badge show/hide toggle in settings

### Improvements
- Header indicator works independently of statistics setting (widget poll also updates the count)
- Header indicator icon color adapts to current theme
- Replaced native Unraid buttons with custom styled (Settings page)
- Reorganized widget settings order: Media summary default state and Allow killing sessions moved below Max streams shown, Badge color theme moved below Allow killing sessions

## v2026.04.01a

### Bug Fixes
- Removed containOverflow() that was modifying Unraid parent DOM elements and breaking the dashboard layout for some users

## v2026.04.01

### Bug Fixes
- Fixed horizontal scrolling on mobile devices with JS overflow containment
- Fixed progress bar, server badge and transcode badge not shrinking properly on small screens
- Fixed CPU and RAM labels not visible in the footer on mobile
- Fixed synopsis toggle arrow direction (down when collapsed, up when open)

### New Features
- Codecs displayed as a standalone row below User/Device/IP instead of a collapsible section
- Synopsis moved below codecs as a simplified toggle without background bar

### Improvements
- Toggle switches resized to match LogsViewer (23x13px)
- Removed "Technical details default state" option from settings
- Removed Beta label from statistics page title
- Alerts tab renamed to Insights with new icon

## Version 2026.03.30

### Bug Fixes
- Fixed browser password save prompt on Apply and Credits modal (masked text inputs, type="button" on Credits OK)
- Fixed play icon losing green color after media icon update
- Fixed play and pause icons inheriting wrong size from media type icons

### New Features 
- Badge Color Theme picker with 12 color options (Default, Blue, Lime, Green, Purple, Unraid, Red, Cyan, Pink, Gold, Teal, Mono) for server name badges
- Custom SVG media type icons (film strip, TV screen, music note, picture frame) replacing Font Awesome icons for consistent cross-browser rendering
- Refresh Interval changed from free input to select dropdown with fixed options, 5s to 300s
- Dominant color extraction from cover art applied as tinted background to Synopsis section, with matching colored vertical dividers at 20% opacity

### Improvements
- Settings page redesigned with table-cell layout, fixed label column, zebra striping, and collapsible sections with pill tags
- All on/off select dropdowns replaced with compact toggle switches
- Styled select dropdowns with custom arrow and auto-width sizing
- Color palette harmonized with Statistics page using neutral greys
- Short descriptions added to all settings fields
- Version number displayed as styled badge below Support link
- Footer buttons use native Unraid styling with centered layout
- Credits modal updated with harmonized colors
- Dropdown labels now use dash format, 30s - Default, instead of parentheses
- Synopsis section tinted border opacity increased from 12% to 20% for better visibility
- Statistics settings pill label changed to "History and more.."
- Full responsive support for tablets and mobile devices
- Footer Docker stats redesigned with CPU/RAM text labels and animated micro-bars replacing Font Awesome icons
- CPU micro-bar changes color at usage thresholds (orange at 50%, red at 70%)
- RAM micro-bar fills based on container memory limit from Docker
- Footer timestamp changed from "Last Refresh:" text to compact clock SVG icon

## Version 2026.03.25

### Bug Fixes
- Fixed stream duration being cut off in widget, seconds now fully visible
- Fixed widget freeze after ~1 hour (automatic CSRF token renewal with sliding expiration)
- Fixed Jellyfin and Emby API session endpoint corrections

### New Features
- Statistics Tool page (Beta) with Dashboard, Libraries, Users, History, Graphs and Alerts tabs
- Transcode speed badge on active transcodes
- Docker CPU and RAM stats in widget footer with color thresholds (orange 50%, red 70%)

### Improvements
- Widget badges uniform height and styling across all types
- All transcode badges now uppercase (DIRECT STREAM, DIRECT PLAY, TRANSCODE)
- STOP button text-only, matching other badge sizes
- Settings page restructured into Widget Settings
- Statistics Settings sections
- Incremental database migration system for seamless future upgrades

## Version 2026.03.19a

### Bug Fixes
- Plex: Auto rediscover no longer switches from local to remote URL (or vice versa) after server restart
- Plex: Auto rediscover sort order fixed, was preferring remote over local connections

### New Features
- Credits modal: Widget and Settings adaptive to Dynamix color theme: Black - Light - Gray - Azure
- Smart rediscover: Retries 3 times before triggering URL rediscovery
- Smart rediscover: Respects URL type, local stays local, remote stays remote
- Jellyfin/Emby: Local container IP auto discovery via Docker Engine API

## Version 2026.03.18

### Bug Fixes
- Emby: Add Server button now works was silently failing due to undefined variable
- Emby: Kill Session now works fixed Content Type mismatch and added fallback endpoint
- Jellyfin/Emby: Test Connection now validates the API key, previously only checked server reachability
- Jellyfin/Emby: Play type (Direct Play / Direct Stream / Transcode) now detects correctly was stuck on Direct Stream due to wrong API field name
- Transcode speed: No longer disappears between polls, keeps last known value until updated
- Transcode speed: Badge no longer jumps in width, fixed width speed display
- Transcode speed: Live updates now work, was frozen after first render
- Details panel: No longer collapses when play type changes mid stream

### New Features
- Technical Details: New collapsible row per stream showing video codec, audio codec + channels, audio spatial format (Dolby Atmos), container, subtitles, HW acceleration type, transcode reasons, and transcode buffer % (where available)
- Transcode speed now visible in widget inside the TRANSCODE badge (Plex only, Jellyfin/Emby APIs don't provide this)
- Show technical details toggle in Settings → Dashboard Widget → Display

### Cleanup
- Removed all orphan Tool page code (JS, CSS), the feature was never implemented
- Renumbered JS sections (1–15) and CSS sections (1–14)

## Version 2026.03.17

### Bug Fixes
- Jellyfin: Fixed "Please select a server type" error when adding or testing a Jellyfin server
- Jellyfin: Quality (e.g. 1080p) now displays correctly in the widget was showing only bitrate
- Emby: Test Connection no longer freezes on "Testing…" missing result handler added
- Emby: 401 error now shows "Invalid API key" instead of incorrectly saying "Invalid Jellyfin API key"
- Plex: Quality badge now shows "1080p" instead of "1080" for consistency across all server types
- Test Connection: Re-clicking the button now visually flashes the result so the user sees it responded
- Test Connection: Now works for unsaved servers, previously required the server to be saved first
- Reset button: Now works on all tabs clears form fields on Plex/Jellyfin/Emby, resets defaults on Dashboard Widget
- Reset button: No longer hidden on server tabs shows "Clear Form" on Plex/Jellyfin/Emby

### Security
- TLS: Added configurable "Verify SSL certificates" toggle (Settings → Dashboard Widget → Connection)
- TLS: Connections to plex.tv (OAuth, discovery) always verify SSL regardless of toggle
- Thumb Proxy: Tightened URL validation, now matches host+port instead of prefix string
- Thumb Proxy: Disabled redirect following to prevent open-redirect SSRF
- Thumb Proxy: Added 5 MB response size cap

### Performance
- API: Server sessions are now fetched in parallel via curl_multi instead of sequentially
- API: Plugin config file is now read once per request instead of up to 5 times
- Cache: Micro cache window increased from 500 ms to 2000 ms to reduce redundant fetches

### Cleanup
- Removed server type filter tabs from widget (server type already shown per stream in badges)
- Removed all orphan code related to filter tabs (PHP, JS, CSS)
- Renumbered all section headers in JS and CSS after tab removal

### UX
- Network hint: Connection errors now show a helpful message about enabling "Host access to custom networks" for ipvlan/macvlan Docker setups

## Version 2026.03.15

### Bug Fixes

- Kill Session: Stopping a stream on Plex now correctly disconnects the user in all cases
- Kill Session: Stopped stream no longer reappears on the dashboard after being terminated
- Kill Session: Added a short delay after stopping a stream before refreshing, so the server has time to fully close the session
- Auto Refresh: The "Last Refresh" timer no longer freezes when the server is temporarily unreachable, it now shows how many seconds until the next retry
- Auto Refresh: Fixed rare issue where the widget could send two overlapping refresh requests at the same time
- Auto Refresh: Widget now recovers automatically if the browser has slowed down background timers
- Credits popup: OK button is now correctly centered

## Version 2026.03.14

### First release

- Dashboard Widget: Monitor active streams in real-time from the Unraid dashboard
- Multi-Server Support: Monitor up to 10 Plex, Jellyfin, and Emby servers simultaneously
- Stream Details: User, device, IP address, playback progress, quality and codec info per stream
- Transcode Monitoring: Visual indicators for Direct Play, Direct Stream, and Transcode sessions
- Kill Session: Terminate active streams directly from the UI (configurable)
- Plex OAuth: Secure Plex server setup via OAuth, no password ever stored
- Auto-Rediscover: Automatically recovers Plex server URLs after IP changes
- Server Filter: Filter streams by server type (Plex / Jellyfin / Emby)
- Auto Refresh: Configurable polling interval for live updates
- Mobile Responsive: Works on all screen sizes
- Performance Friendly: Micro-cache, backoff on errors, lightweight polling