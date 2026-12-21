# Verify Listing Phone Number

WordPress plugin for Crucial Crucian. It sends a one-time SMS through Twilio or Brevo and requires that code when a member creates or claims a Listora listing from the frontend.

## Install

1. Keep Listora installed and active.
2. Copy the `verify-listing-phone-number` folder into `wp-content/plugins/`.
3. Activate **Verify Listing Phone Number**.
4. Open **Phone Verify** in WP Admin.

You can also zip the folder and use **Plugins → Add New → Upload Plugin**.

## SMS provider

Choose **Brevo** or **Twilio**. The plugin does not include credentials.

### Brevo

The Crucial Crucian site already uses Brevo for email. SMS is a separate Brevo add-on.

1. In Brevo, buy SMS credits.
2. Register a Sender ID for each destination country. US and US Virgin Islands sending also needs the toll-free registration that comes with the USA Sender ID. That review can take several weeks.
3. Paste the Brevo API key, sender (`Crucial` by default), and organisation prefix (`Crucial Crucian`).
4. Save settings.

The plugin sends `POST https://api.brevo.com/v3/transactionalSMS/send` with `type: transactional` and no STOP wording.

### Twilio

1. Paste the Account SID and Auth Token.
2. Paste a From number in E.164, or a Messaging Service SID.
3. Save settings.
4. Enable the destination countries in Twilio geo permissions. US and USVI numbers use country code `+1`.
5. On a trial account, put a Twilio phone number in **From** and leave Messaging Service blank. Trial accounts have no Messaging Service, and they can text only numbers verified in the Twilio console.

## Test

On the settings screen, enter a mobile number and click **Send test SMS**. Landlines cannot receive these messages.

## What members see

- **Add Listing** and listing edit: after the phone field, the member sends a code, enters it, then submits. Changing the phone clears verification.
- **Claim**: the code goes to the listing’s published phone. If that listing has no phone, the claimant must enter a mobile number.

Admin listing edits, imports, and other non-frontend writes skip this check. A verified phone does not approve a claim and does not award the Listora Verified badge.

## REST API

Logged-in users call these routes with the WordPress REST nonce:

- `POST /wp-json/crucial-crucian/v1/phone-verify/send`
- `POST /wp-json/crucial-crucian/v1/phone-verify/check`
- `GET /wp-json/crucial-crucian/v1/phone-verify/status`

## Notes

- Numbers are normalized to E.164. A bare 7-digit number is treated as USVI `340`. A bare 10-digit number is treated as `+1`. Other countries need a `+` and country code.
- Any country can receive a verification text. The provider account still has to allow that destination.
- Codes are 6 digits, expire in 10 minutes, and are stored hashed.
- Uninstalling the plugin removes its settings and claim-proof table. Listora listings stay in the directory.
