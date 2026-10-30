/*
 * The rest of Premium's menu, locked in Free the way Redirects is: each screen is Premium's, described
 * rather than shown. None of it runs here — these only say what the screen does and where to get it.
 */
import React from 'react';
import PremiumUpsell from './PremiumUpsell';

export const PostsGenerator = () => (
  <PremiumUpsell
    title="Posts Generator"
    sub="Draft whole posts from a topic and a few keywords, on a schedule or on demand."
    features={[
      ['Write a post from a topic', 'Give it a subject and keywords; it drafts the post, with a featured image if you want one.'],
      ['Queue several posts at once', 'Line them up and let them run in the background while you work.'],
      ['Publish on a schedule', 'Daily, twice a day or weekly, at the time you choose.'],
      ['Retry or cancel any job', 'See what is running, what finished and what failed.'],
    ]}
  />
);

export const ImageSeo = () => (
  <PremiumUpsell
    title="Image SEO"
    sub="Make the images on your site easier for search engines to find, read and show."
    features={[
      ['An image XML sitemap', 'Lists the images on your pages so Google can find them.'],
      ['Alt text for images that have none', 'Written from the page or product they appear on, and never over good alt text you already have.'],
      ['A filename audit', 'Finds images named IMG_0042.jpg and helps you name new uploads properly.'],
      ['Product images in structured data', 'Every photo in a product gallery goes to Google, not just the first.'],
    ]}
  />
);

export const SeoAudit = () => (
  <PremiumUpsell
    title="SEO Audit"
    sub="What is missing across your published content, and the quickest way to fix it."
    features={[
      ['A score for the whole site', 'One number, and the list of what is holding it back.'],
      ['Posts without an SEO title or description', 'Found in one pass, across every post type.'],
      ['Duplicate descriptions and thin content', 'Pages that repeat each other, or say too little.'],
      ['Pages nothing links to, and images without alt text', 'The gaps that are easy to miss one post at a time.'],
      ['Fix them from the audit', 'Edit a row in place, or write the missing ones with AI.'],
    ]}
  />
);

export const Tokens = () => (
  <PremiumUpsell
    title="Tokens"
    sub="Premium's AI features run on tokens. This is where you see what you have left and where it went."
    features={[
      ['Your balance, always in view', 'Shown in the plugin, so a long run never surprises you.'],
      ['A record of what each job used', 'Titles, descriptions, alt text and generated posts, listed by date.'],
      ['Top up when you need to', 'Buy more tokens from the same screen. No plan change needed.'],
    ]}
  />
);
