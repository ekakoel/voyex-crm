# Inquiry Communication Summary Input Focus Fix

Date: 2026-12-23

## Issue
On Inquiry Detail, clicking the Communication Summary textarea reportedly caused the page to jump to the top and prevented text entry.

## Change
- Replaced the wrapping `label` around the textarea with a neutral `div`.
- Associated a standalone label using `for="inquiry-communication-summary"` and a stable textarea `id`.
- Kept the existing `name="summary"`, required validation, 2,000-character limit, placeholder, old-input restoration, and backend contract unchanged.
- Added a feature regression assertion for the explicit label/control association.

## Scope
Presentation and input semantics only. No route, controller, SLA, communication persistence, permission, or database schema changes.

## Verification
The source and test assertion were updated on `main`. PHPUnit and interactive browser verification must be confirmed by CI/browser runtime; repository edits alone do not establish that the focus/scroll issue is resolved in a live browser.
