/**
 * SEO utilities for SPA route-level head management
 */

// Store the base values rendered by Blade so SPA navigation can restore
// them (and update them) without a full page load.
let baseSiteName = document.title || 'NavMate';
let baseDescription = document.querySelector('meta[name="description"]')?.content || '';
let baseUrl = document.querySelector('link[rel="canonical"]')?.href || window.location.origin;

export function setBaseSiteName(name) {
  if (name) baseSiteName = name;
}

function setMeta(selector, attribute, content) {
  const el = document.querySelector(selector);
  if (el) el.setAttribute(attribute, content);
}

/**
 * Update title + sharing metadata for a route. Canonical must follow the
 * in-app path — otherwise every SPA page claims to be the homepage.
 * @param {string|null} routeTitle - The page-specific title, or null for home
 * @param {string} [path] - Current route path (defaults to "/")
 */
export function updateTitle(routeTitle, path = '/') {
  const title = routeTitle ? `${routeTitle} - ${baseSiteName}` : baseSiteName;
  const description = routeTitle ? `${routeTitle} - ${baseDescription}` : baseDescription;
  const url = new URL(path, baseUrl).href;

  document.title = title;
  setMeta('meta[name="description"]', 'content', description);
  setMeta('meta[property="og:title"]', 'content', title);
  setMeta('meta[property="og:description"]', 'content', description);
  setMeta('meta[property="og:url"]', 'content', url);
  setMeta('meta[name="twitter:title"]', 'content', title);
  setMeta('meta[name="twitter:description"]', 'content', description);
  setMeta('link[rel="canonical"]', 'href', url);
}
