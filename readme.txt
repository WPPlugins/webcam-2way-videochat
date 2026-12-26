=== 2Way VideoCalls and Random Chat - HTML5 Webcam Videochat ===
Contributors: videowhisper
Author: VideoWhisper.com
Author URI: https://videowhisper.com
Plugin Name: 2Way VideoCalls and Random Chat - WebRTC Webcam Videochat
Plugin URI: https://2wayvideochat.com/
Tags: video call, videochat, chatroulette, webrtc, speed dating
License: GPLv2
License URI: https://www.gnu.org/licenses/gpl-2.0.html
Requires at least: 6.9
Requires PHP: 8.2
Tested up to: 7.2
Stable tag: 7.0.0.17
Add private 1-to-1 video call rooms and random video chat to WordPress with browser-based WebRTC and shareable room links.

== Description ==

Add private one-to-one video calls and random chat to your WordPress site. Members can create a room, share its link and meet in their browsers. Use private rooms for office hours, community conversations or one-to-one support. Set up a separate random chat page for members who want to meet someone new.

* Create and manage rooms from the frontend. Choose who can create rooms and who can join.
* In CallChat, participants can join with video, microphone only or text. Text participation can receive the other person's media.
* Use RandomChat to match available users, offer configured country or gender filters and let users move to a new match.

[Try the guest call demo](https://demo.2wayvideochat.com/video-calls/). Open the shared test room in two browser profiles or on two devices to explore joining a call. Create your own room when you need an individual invitation.

With [VideoWhisper Appointment Booking](https://wordpress.org/plugins/videowhisper-appointment-booking/) 0.10.2 or later, room owners can use **Schedule a call** in the existing room dashboard. Create a **2Way scheduled video call** service in Booking, then select it and a published Booking page for one owned booth. Clients open the booking link and join from **My Bookings**. The scheduled video call uses a private, low-resolution relay on the same WordPress site. It opens for the two named participants while their booking is active and closes at the booked end. Use HTTPS and a database that supports MEMORY tables.

In the Appointment Booking 0.13.0, site admins can check or disable the 2Way connection under **VideoWhisper → Appointment Booking → Integrations**. This workflow offers free private call appointments.

Live calls require a compatible WebRTC or streaming server. Configure it under **VideoCalls → Settings**, then create a room and try its invitation in a second browser.

= Live demos =

* [2Way VideoCalls demo](https://demo.2wayvideochat.com/) — choose a workflow.
* [Video and audio calls](https://demo.2wayvideochat.com/video-calls/) — try the shared test room as a guest or sign in to create your own room.
* [Random video chat](https://demo.2wayvideochat.com/random-videochat/) — join the guest matching queue. Use two browser profiles or devices to test a match.
* [Booked video calls](https://demo.2wayvideochat.com/book-a-call/) — explore a sample calendar and try booking with a test partner.


= HTML5 2 Way Videochat : Video Calls =
* 100% web based HTML5, no downloads, no app store approval required
* 1 to 1, 2 way private video chat
* Send video/audio/screen recordings, emoticons in text chat
* Next button in Random Videochat to move to next match without page reload

= Webcam App Alternative =
* React-based Webcam App interface powered by the VideoWhisper WebRTC signaling server
* [Webcam App source and WordPress build instructions](https://github.com/videowhisper/Webcam-Streaming-WebRTC/tree/v2.0.3)
* `CallChat` view for private 2-way rooms with picture-in-picture local preview
* `RandomChat` view with queue-based matching, Next button, and configurable filter form
* Reuses Gender/Country random matching settings from the plugin backend when matchmaking is enabled

= Random Videochat (Roulette) =
* Random videochat page, to get matched with other user online
* Next button in app to move to next match, without reloading page
* Matchmaking by Gender, Country (example: I am Male from US looking for Female from any country.)
* Custom Gender options (plugin settings)
* AJAX filter dropdowns, updating without page reload
* Automatically select own country by GeoIP if available

= WordPress 2Way VideoCalls and Random Chat - HTML5 Webcam Videocha Plugin =
* Quickly add 2 way video call rooms and random chat to WP site
* Access permissions (everybody, members, list)
* Members can create and manage rooms
* Menus in admin bar
* Access list per room
* Widget with active rooms list and entry
* Pages for room management, random videochat
* Option to redirect user to videochat setup page after login
* Option to automatically create a video call room for each user
* Easy translation with .po file and settings
* Integrates Mobile App (if available for iOS/Android)

Setup web based HTML5 videocalls on a WordPress site using [VideoWhisper HTML5 Videochat](https://paidvideochat.com/html5-videochat/ "100% Web Based HTML5 Videochat"). 
A Video Chat page is added to the website where members can create and manage their rooms and also a page for random videochat. Can be disabled from settings. Functionality can be implemented as shortcode.

There is a settings page with multiple parameters and permissions. Who can setup rooms and access application can be configured (everybody, members, list of members/roles).


= Hosting Requirements =

This plugin has requirements beyond regular WordPress hosting specifications: specific live streaming servers, certificates, licensing, tools and configuration for HTML5 live camera streaming.

This implementation supports 2 options for WebRTC live streaming servers: 

* P2P via [VideoWhisper WebRTC](https://github.com/videowhisper/videowhisper-webrtc "VideoWhisper WebRTC signaling server on GitHub") with STUN/TURN - recommend for optimal latency
* Relayed streaming via [Wowza SE live streaming](https://videowhisper.com/?p=Requirements "HTML5 Live Streaming Requirements")

When using the new Webcam App alternative, go to `VideoCalls > Server`, set `VideoCall App` to `Webcam App`, then configure the `Webcam App` tab and the VideoWhisper WebRTC server/token fields.

Use the optional account setup screen to connect a compatible streaming provider. Review its current service terms and account policy.

== External Services ==

See the FAQ for the optional VideoWhisper Remote Connect service, including what it sends, its terms and its privacy policy.

== Installation ==

Connect is optional. Use your own server settings or approve an email or Updater connection. Loading registration sends the site URL to VideoWhisper. Email verification stores a masked contact label. The original administrator can resend once per minute for 15 minutes using a temporary record of the email, request type and registration name when required. Pick a separate account for each streaming plugin. Check the plan, verify the site if required and sync after a plan change. Review callbacks before testing in two browsers.


* This plugin requires a specific HTML5 WebRTC live streaming relay for the live streaming features. Before installing this make sure all hosting requirements are met: 
https://videowhisper.com/?p=Requirements
* Enable the plugin from Wordpress admin area and fill the "Settings", including live streaming configuration
* Setup Video Calls page from Pages settings tab and add to your menu.
* Optionally, enable the widget to show online rooms.

== Screenshots ==
1. Video Call (Webcam App)
2. Copy a room invitation from the frontend Video Calls dashboard.
3. Join a private call with microphone and chat
4. Join a private call with text only; no device permission needed
5. Random Videochat (Webcam App)
6. Random Videochat (Match Roulette) with Filters (HTML5 videochat)
7. HTML5 Videochat Call in Dark Mode
8. HTML5 Videochat Call in Light Mode
9. Select a scheduled video call service and a published Appointment Booking page for an owned booth.

== Product documentation ==
* [2Way VideoCalls product site](https://2wayvideochat.com/)
* [WordPress setup and requirements](https://2wayvideochat.com/start-own-site/)


== Extra ==
More information, the latest updates, other plugins and non-WordPress editions can be found at https://videowhisper.com/ .

== Frequently Asked Questions ==

= Where are the source, build and rollback instructions? =

See the included VIDEOCHAT-SOURCES.txt for the app source repositories, build instructions and the previous combined-app release. Back up your site and finish any active calls before replacing the plugin.


= Do visitors need cookies? =

The plugin sets an essential HttpOnly browser-session cookie on frontend visits to protect guest HTML5 videochat sessions. It expires when the browser session ends. Guests need cookies to start or resume a session.
= Where do I report security bugs found in this plugin? =
Please report security bugs found in the source code of the plugin through the [Patchstack Vulnerability Disclosure Program](https://patchstack.com/database/vdp/a2760d60-5b56-4fdc-82f0-4c625826c9b3). The Patchstack team will assist you with verification, CVE assignment, and notify the developers of this plugin.

For an account already connected through Remote Connect, an administrator visit
after upgrading automatically sends this site's generated callback URLs and
account credential to the configured CRM Remote Connect settings/push endpoints
(default https://consult.videowhisper.com). This maintains streaming login and
source-inventory callbacks. Failed setup retries no more than hourly on admin
visits; the relevant settings section provides status, retry and provider instructions. It
does not rotate the provider's streaming account token. No new account is
registered by this migration.

= Which languages are included? =

The plugin includes these translations: Romanian (ro_RO), Spanish (es_ES), German (de_DE), French (fr_FR), Brazilian Portuguese (pt_BR), Japanese (ja), Italian (it_IT), Dutch (nl_NL), Polish (pl_PL), Turkish (tr_TR) and Arabic (ar). WordPress selects the site language for visitors and each user’s chosen language for the dashboard. WordPress.org language packs take precedence when installed.

**Translation disclaimer:** bundled translations may be generated or reviewed by AI agents and are provided as a starting point. Review them for your site, especially billing, access and consent wording. Corrections and new languages are welcome through the support channels. Some setup diagnostics and the new Wowza compatibility notice are currently available in English.



= Optional CRM trial status =
The native account connection can show trial deadlines, verification requirements and paused-account guidance from the configured VideoWhisper CRM. This requires explicit consent in Account / trial status. The CRM and service administrator separately configure and activate any trial policy. Existing Free plugin functionality does not require this optional status connection.

After consent, status/verification requests send the existing private account credential in the HTTPS body to https://consult.videowhisper.com/ . A public proof endpoint returns only a fresh, site-bound HMAC; support links prefill the public site URL and plugin name. Status refresh can run at most hourly when WordPress cron runs. Notice snooze/hide preferences apply only to the current administrator and account; service enforcement remains on the server. Service terms: https://www.videowhisper.com/view.php?p=Terms+of+Use . Privacy: https://www.videowhisper.com/view.php?p=Privacy+Policy . New trial-status strings currently use English fallback; existing bundled locales need those new entries translated/reviewed for these additions.

= How do I use VideoWhisper Remote Connect? =

This plugin can optionally connect to VideoWhisper Remote Connect when an administrator clicks Connect in the VideoWhisper account settings. The default service URL is `https://consult.videowhisper.com`.

Remote Connect is a free registration-based onboarding service for testing and low-friction setup. It can register or log in a VideoWhisper contact, create/select a free WebRTC streaming account, import socket/account/token configuration, and push this site's Webcam App login URL so the plugin can be tested without manual server configuration.

Data sent to the service can include the plugin identifier, WordPress site URL/domain, administrator-entered contact name/email, registration form answers, confirmation PINs, selected account token, and generated login URL needed for automated configuration.

Using Remote Connect is optional. Administrators can instead enter compatible WebRTC server settings manually or configure a separate compatible CRM/streaming service URL.

Terms of Use: https://consult.videowhisper.com/terms-of-use/
Privacy Policy: https://consult.videowhisper.com/privacy-policy/

== Changelog ==

= 7.0.0.17 =
* Clarify how to choose an eligible trial account in a participating plugin when several accounts share a site.

= 7.0.0.16 =
* Start with a new contact or a connected Updater. Request an email code or enter an existing code in separate tabs.
* Review streaming accounts, refresh service status, sync settings and switch accounts without reconnecting. Check verification and callbacks before a first live test.

= 7.0.0.15 =
* Use the account name returned by the provider. Refresh the account list for the current suggestion before creating another account.

= 7.0.0.14 =
* Give clear guidance when registration needs a different name, an existing contact login or a retry.
* Show domain verification after connecting the account and saving consent. Hide it on active trials.

= 7.0.0.13 =
* Keep existing recordings when filenames repeat in a call and post chat links only after a recording is saved.

= 7.0.0.12 =
* Match the width of standalone HTML5 and Webcam App booths to the phone screen. Controls remain at their intended size and browser zoom stays available.

= 7.0.0.11 =
* Load the HTML5 videochat screen with WordPress React and React DOM. Verify the selected script and stylesheet before loading them so old files left by an update are ignored.
* Use the same verified app for embedded calls and standalone videochat pages.
* See static/BUILD.txt for instructions to reproduce the WordPress build from the [HTML5 Videochat Free source](https://github.com/videowhisper/HTML5-Videochat-Free/tree/c8aa644125e594816ba406235e1f0003753745c7).

= 7.0.0.10 =
* Move the guest call demo above booking and organize the gallery around the call, the invitation and joining choices.

= 7.0.0.9 =
* Move optional VideoWhisper account connection details to the FAQ.

= 7.0.0.8 =
* Use the WordPress build of Webcam Streaming WebRTC 2.0.3 with core React. The existing room and call options continue to work.

= 7.0.0.7 =
* Use the current Free Webcam App build and respect lower host bitrate limits.
* Connect an eligible streaming account using an existing VideoWhisper Updater contact.

= 7.0.0.6 =
* Generated booth invitations now open on Plain and Post name permalink settings.

= 7.0.0.5 =
* Point the documentation to the standalone WordPress demo and set the plugin homepage to the product site.

= 7.0.0.4 =
* Add a published Booking page selector to 2Way booth setup.

= 7.0.0.3 =
* Add optional free scheduled video calls in the existing room dashboard with VideoWhisper Appointment Booking.

= 7.0.0.2 =
* Apply existing private-room access rules to Webcam App setup.
* Fix playback when a camera starts as soon as a room opens.

= 7.0.0.1 =
* Load the registration form before submitting and retain the declared plugin, site, and answers.

= 7.0.0 =
* Bundle the GPL videochat apps.
* Use the fixed Developers capture profile for outgoing Free media.
* Preserve the current host permissions, settings, and session behavior.


= 6.1.20 =
* Restore the bundled default Webcam App watermark. Saved custom watermark images and links are preserved.

= 6.1.19 =
* Fix false “Call is Busy” errors when opening a Webcam App booth or following its invite link.
* Show Webcam App presence inside the call and exclude expired HTML5 Videochat sessions from the room dashboard.

= 6.1.18 =
* Standardize frameRate with legacy framerate compatibility and conservative conflicting plan ceilings.
* Keep saved options and old installed clients compatible. Coordinated server update must precede stored-plan migration.

= 6.1.17 =
* Include the companion integration API guide in the published package as VIDEOCHAT-HOST-API.txt. Runtime behavior is unchanged.


= 6.1.16 =
* Refresh the HTML5 Videochat runtime using the maintained Vite build chain, preserving existing license checks and app behavior. Complete dependency audit: zero known findings on 2026-11-17.
* Load only actual JavaScript and CSS entries; preserve matching third-party notices.
* Add versioned local app-provider, settings and default hooks for companion plugins; no companion is required. Refresh WebRTC app assets and audio-mode screenshot descriptions.


= 6.1.15 =
* Adds consented private account-status checks, remaining trial time, domain verification and administrator notice controls. Service trial limits apply only after the provider enables an opted-in plan; updates do not activate restrictions.


= 6.1.14 =
* Keeps status attempts five seconds apart during private calls, including fast HTTP failures, to avoid retrying every second.


= 6.1.13 =
* Adds audio/text participation and device-free text joining in the bundled Webcam App.
* Updates the shared HTML5 client with audio controls, explicit ending and serialized status updates.
* Adds translated app/configuration messages; bundled locale catalogs need updating for these new messages.


= 6.1.12 =
* Adds optional account trial status, domain verification and per-user notice controls. Trial enforcement requires a separately configured CRM and compatible service server; existing accounts remain unchanged by this plugin update.


= 6.1.11 =
* Security: replace missing or factory-default streaming web keys with a site-specific key while preserving custom keys.
* Compatibility: Wowza module and server configuration compatibility is unverified; contact support for assistance.

= 6.1.10 =
* Security: protect guest videochat sessions with a browser-held session cookie, restrict participant metadata and bind room activity to the validated session. Existing guest sessions need to reload.
* Platform: requires WordPress 6.9 or newer and PHP 8.2 or newer.
* Webcam App: improve connection diagnostics and report unsuccessful account setup saves.

= 6.1.9 =
* Translations: make registration, consent, login, matchmaking, room and requirements texts and the Connect wizard translatable (full sentences, numbered placeholders); load the plugin text domain; add translations in 11 languages (Romanian, Spanish, German, French, Brazilian Portuguese, Japanese, Italian, Dutch, Polish, Turkish and Arabic; machine-assisted) and a new translation template that replaces the unused legacy one.
* Fix: corrected the "Missing parameters" error text.

= 6.1.8 =
* Serve bundled Fomantic UI components locally, including installations with the legacy CDN option enabled.
* Security: disable PHP object instantiation while reading serialized session and room metadata.

= 6.1.7 =
* HTML5 Videochat 2026.10.17: refresh socket identity on private/session changes, ignore stale renewal results, preserve selected collaboration streams use the authenticated session peer name and stop automatic retry loops after session rejection.
* Fix: pass the authenticated session to HTML5 playback panels in playback, audio, two-way and collaboration layouts so peer PIN renewal can complete.
* Setup: manual Update Settings applies this plugin’s callbacks even after another plugin/site was selected. Sync Account imports account settings first; automatic updates keep conflict protection. Show retrieved/imported/pushed setting names or counts.
* Security setup: automatically migrate callback URLs for connected accounts on an administrator visit and after account import. Show normal status in the relevant settings sections and warnings only for setup failures or required actions.
* Security: replace browser account tokens with short-lived peer PINs. Configure the streaming account loginURL to the plugin login validation endpoint.
* Fix: renew session-bound HTML5 peer PINs before each connection/reconnect, including after the initial five-minute PIN expires.

= 6.1.6 =
* Security: Require the configured VideoWhisper account token for Webcam App login callbacks.
* Security: Replace legacy persistent five-digit user and guest PINs with expiring high-entropy credentials and rate-limit failed callback attempts.

= 6.1.5 =
* Security: Protect HTML5 Videochat and random-match sessions with per-session credentials and logged-in account binding.
* Fix: Use the public WordPress AJAX endpoint and prevent page caches from reusing app sessions.

= 6.1 =
* Integrated new Webcam Streaming WebRTC App interface for CallChat and RandomChat, powered by the VideoWhisper WebRTC signaling server
* Improved admin settings, including Automated configuration with VideoWhisper streaming services
* Improved interface
* Updated Fomantic UI to 2.9.4
* Moved screenshots to SVN assets and updated WordPress.org support metadata.
* Code improvements

= 5.4 = 
* P2P WebRTC is now supported with the new VideoWhisper WebRTC server + STUN/TURN: [VideoWhisper WebRTC Signaling Server](https://github.com/videowhisper/videowhisper-webrtc "VideoWhisper WebRTC Signaling Server")

= 5.3 = 
* Matchmaking Country / Gender for Random Videochat

= 5.2 = 
* Random Videochat mode with shortcode and next button
* Removed Flash 
* PHP8 support

= 5.1 =
* Integrates HTML5 Videochat instead of Flash 2 Way Videochat

= 4.41.19 =
* Auto Room: Automatically create a room for each user on registration or when user accesses management page

= 4.41.3 =
* WP plugin translation with .po files in languages.
* Application translation with setting.
* New settings for extra parameters.

= 4.41 =
* Integrates VideoWhisper 2 Way Video Chat 4.41
* Video Chat room management page in frontend: users can create room, access, obtain link, delete
* Plugin settings including permissions for videochat room setup, videochat access

== Upgrade Notice ==

= 7.0.0.12 =
Clear cached booth pages after updating so mobile visitors receive the new viewport settings. Existing rooms and call settings carry over.

= 7.0.0.11 =
Finish active calls before updating. Clear page and asset caches, then test a booth invitation and an embedded call.

= 7.0.0 =
Includes updated browser videochat apps. Verify your streaming connection and test an existing room or channel after updating.


= 6.1.9 =
Adds translations in 11 languages and makes more interface text translatable. No settings or content changes.

= 6.1.8 =
Security hardening for legacy room and session data.


= 6.1.7 =
Security update: connected accounts update streaming callbacks automatically. Check the VideoWhisper settings section if setup needs attention. HTML5 connections now require account/user/PIN support.

= Trial status translation coverage =

The English template includes the new account-status and consent text. Bundled locale catalogs do not yet cover all these additions and use English fallback. Translations may be generated/reviewed by AI agents; review billing, access and consent wording for your site.
