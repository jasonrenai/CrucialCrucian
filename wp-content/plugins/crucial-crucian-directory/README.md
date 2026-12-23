# Crucial Crucian Directory

WordPress plugin for Crucial Crucian. It adds the site footer, restyles Related Listings on single listing pages as the same horizontal scrollers used on the homepage, seeds Virgin Islands locations, and creates a listing for each shopping center.

## What it does

- Replaces the default Related Listings grid with a homepage-style scroller: cards, previous/next arrows, and View All.
- Adds location terms for the U.S. Virgin Islands and British Virgin Islands, each island, neighborhoods, and shopping centers.
- Creates a published listing for each shopping center. That listing shows the other business listings assigned to the same location.
- Assigns existing listings to the most specific matching location from the listing address.
- Picture scrollers and directory grids show a listing only when it has a featured image WordPress can render. Homepage category rows, related listings, shopping-center business rows, featured carousels, and listing grids all use that rule. Text-only event cards and member avatars stay as they are.
- Restores featured images whose files are still in uploads but whose attachment records were missing, so those photos show instead of a broken image.
- Prints a compact site footer on every public page: a light island directory, a category-link row, grouped columns for Support, Discover, Terms, and Partners, then a closing bar with copyright and the Spokencode wordmark. Discover includes Market at `/market/`. Articles links open the articles archive. Neighborhoods stay in search and the map.
- Location archives use the same side-by-side map as the other directory archives. An area with no pins opens on that island instead of the default New York map.

## Install

1. Copy `crucial-crucian-directory` into `wp-content/plugins/`.
2. Activate **Crucial Crucian Directory**. Activation seeds locations and shopping-center listings.
3. To run the seed again: `wp cc-directory seed`.

Listora must be active. The homepage scroller styles stay in the child theme; this plugin reuses the same card markup and scroller controls on listing pages.
