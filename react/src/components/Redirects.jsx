/*
 * Redirects — the Premium screen, described rather than shown.
 *
 * Premium renders its redirect manager at this route inside the same shell.
 * Free cannot do redirects, but the page it opens should still be the plugin's
 * page: the WordPress menu entry pointed at a bare wp-admin panel with no
 * sidebar, so the one screen advertising Premium was the one screen that did
 * not look like the product.
 */
import React from 'react';
import PremiumUpsell from './PremiumUpsell';

const FEATURES = [
  ['Unlimited 301 and 302 redirects', 'No cap, and no per-rule cost.'],
  ['A visual redirect manager', 'Add, edit and search rules from one table.'],
  ['Import and export via CSV', 'Move a redirect map between sites in one file.'],
  ['Import redirects from Yoast SEO', 'Existing rules come across on the first run.'],
  ['Automatic redirect when a slug changes', 'Rename a post and the old URL keeps working.'],
  ['Generate with AI', 'Titles, descriptions, keywords and alt text, written from the post.'],
];

const Redirects = () => (
  <PremiumUpsell
    title="Redirects"
    sub="Send old URLs somewhere useful, so visitors and search engines stop landing on pages that no longer exist."
    features={FEATURES}
  />
);

export default Redirects;
