# Real-device QA checklist

Use an Android phone with mobile data and a school PC on the USB dongle. Record device model, Android/browser version, app version, connection type and date for each run. Avoid real learner information in test data.

## Before testing

- [ ] Install the production PWA from HTTPS and confirm the Koreng name, crest and maskable icon.
- [ ] Complete sign-in and create a PIN; lock, reopen and unlock the portal.
- [ ] Confirm theme, text sizing, keyboard focus and screen-reader labels are usable.
- [ ] Check storage permission and available device space before adding photos.

## Offline and sync

- [ ] Open the public homepage and one news page online, then enable airplane mode and revisit both.
- [ ] Make a harmless draft while offline; confirm it says it is saved on this phone.
- [ ] Queue at least 500 small test mutations, reconnect, and check progress and stuck-item recovery.
- [ ] Edit the same draft from two devices and confirm the conflict can be reviewed and resolved.
- [ ] Interrupt sync by toggling airplane mode; reconnect and confirm pending work resumes without duplicates.
- [ ] Confirm metered data pauses large uploads until Wi-Fi/dongle or a one-time override is selected.
- [ ] Fill storage close to the device warning threshold and confirm a clear message appears without losing queued work.

## Account and privacy

- [ ] Sign out remotely, observe the final-sync choice, acknowledge device removal and confirm local school data is wiped.
- [ ] Verify a teacher sees only assigned classes and a guardian sees only verified linked learners.
- [ ] Confirm PIN change keeps protected local records readable and rotates the storage key.
- [ ] Confirm offline login recovery clearly explains when a network connection is required.

## Updates and uploads

- [ ] Install an update and confirm the prompt waits until the user accepts before reloading.
- [ ] Start a large upload, interrupt it, reconnect, and verify it resumes from the last accepted chunk.
- [ ] Test low-data mode on a metered connection and check the session budget warning and override.

## Evidence

Capture screenshots at 360, 768 and 1280 px in light and dark themes for changed screens. Record issues with device, route, connection state, steps and expected/observed result. Production-only behaviors must also have a browser automation test or a clearly marked device-only limitation.
