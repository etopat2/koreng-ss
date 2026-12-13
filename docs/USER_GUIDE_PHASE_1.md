# Koreng portal: Phase 1 guide

This guide covers the school website and the first portal setup. The portal address is `/portal/`. Sign in with the administrator account configured in `.env` (`ADMIN_NAME`, `ADMIN_EMAIL`, `ADMIN_PHONE`, `ADMIN_PASSWORD`). Change the temporary password if the account asks you to. Do not share passwords in a group chat.

## Set up the school

1. Open `/portal/setup` and follow the steps in order.
2. Enter the school profile and confirm the name, contacts and address.
3. Choose the brand settings and preview them before saving.
4. Check the academic year, terms, levels, subjects, grading and report format.
5. Add the first staff accounts. You can leave SMS off until the school has tested and approved the provider details.
6. Review the summary and finish. The wizard remembers your place if you leave and return later.

## Change the logo or school colours

Open `/portal/settings/brand`. Set the logo or crest URL, tagline and approved colour slots. Check the contrast warning and the light/dark previews. Save while online; the public site and portal theme use the saved brand settings without rebuilding the application. Image upload/cropping is still being completed, so use an approved hosted image URL for now.

## Publish a news story

Open `/portal/website`, choose News, then add a story. Save a draft while offline if needed. The sync badge shows when the change is waiting to upload. When the device is online, sync the change and confirm the published story at `/news`. A story only appears publicly after it is published and available to the server.

## Create a staff account

Open `/portal/settings/users`, choose Add user, enter the name and username or phone number, and assign the smallest suitable role. Save, then provide the temporary credentials directly to the staff member. Ask them to change the password after sign-in. Use the spreadsheet template and preview for a larger group. Review the preview before importing.

## Read the sync badge

- **Online:** this device can reach the service.
- **Offline:** changes stay on this phone until it reconnects.
- **Syncing:** saved changes are being exchanged.
- **Pending:** one or more changes still need to upload.

Open `/portal/sync` to see queued items and retry a sync. Keep the app open until an important change is no longer pending. Do not reset local data while the page shows unsynced work.

## If you need help

Use the portal Help tips for the current page. If an error continues, copy the support details and send them to the school administrator without including a password, PIN or learner information.
