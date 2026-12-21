# Itinerary Module Standard

Last Updated: 2026-12-21

## Create and Edit Wizard

- Keep the four-step flow in order: Basic Info, Day Planner, Additional Info, and Review.
- Keep the Inquiry Detail card visible in the right sidebar while the user moves through every wizard step. It is the source context for the customer/agent request and must not be hidden by step changes.
- If no inquiry is selected, retain the card's empty state. When the inquiry selection changes, refresh the existing preview without changing the active wizard step or clearing itinerary inputs.
- Step-specific sidebar content (map, Additional Info tips, and final checks) stays tied to its matching step. The persistent Inquiry Detail card must not replace or overlap those panels.
- Keep the inquiry preview derived from the same eligible inquiries supplied to the form. Sanitize rich-text notes before rendering and continue using text assignment for plain-text fields.
- Keep wizard validation, day-planner recalculation, Review summaries, and submit behavior synchronized when changing sidebar visibility.

## Verification

- Compile the shared Itinerary form with Laravel's Blade compiler after changing wizard markup.
- Verify the persistent Inquiry Detail marker is outside step panels and the step-switch logic does not hide it.
- Preserve create/edit compatibility because both pages use the shared `modules.itineraries._form` partial.

## Lifecycle

- Newly created and duplicated itineraries start in `draft`. `pending` is not an Itinerary status in the current model.
- Submit for review moves `draft` to `in_review`; approval and publication follow the transitions defined by `App\\Models\\Itinerary::canTransition()`.
- Keep persisted statuses within `Itinerary::STATUS_OPTIONS`. Do not introduce a controller-only status constant or bypass the model transition contract.
- Itinerary and Inquiry assignment notifications use Laravel's database notification channel. The standard `notifications` table must be present before assignment flows run, and notification IDs use UUIDs.
