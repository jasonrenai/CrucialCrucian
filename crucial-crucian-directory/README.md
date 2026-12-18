# Crucial Crucian Directory

WordPress plugin for Crucial Crucian. It restyles Related Listings on single listing pages as the same horizontal scrollers used on the homepage, seeds Virgin Islands locations, and creates a listing for each shopping center.

## What it does

- Replaces the default Related Listings grid with a homepage-style scroller: cards, previous/next arrows, and View All.
- Adds location terms for the U.S. Virgin Islands and British Virgin Islands, each island, neighborhoods, and shopping centers.
- Creates a published listing for each shopping center. That listing shows the other business listings assigned to the same location.
- Assigns existing listings to the most specific matching location from the listing address.

## Install

1. Copy `crucial-crucian-directory` into `wp-content/plugins/`.
2. Activate **Crucial Crucian Directory**. Activation seeds locations and shopping-center listings.
3. To run the seed again: `wp cc-directory seed`.

Listora must be active. The homepage scroller styles stay in the child theme; this plugin reuses the same card markup and scroller controls on listing pages.
