# Doko Ina Mafita — PWA Phase 1 (additive)

## New files
manifest.json, service-worker.js, offline.html
assets/pwa/*            (icons, maskable icons, apple-touch-icon, favicons)
assets/css/pwa.css, assets/js/pwa.js
includes/pwa_head.php   (one include per page <head>)

## Modified (additive only)
index.php, login.php, faq.php, forgot_password.php, reset_password.php,
includes/dash_header.php   -> one include line each
languages/en.php, ha.php   -> 11 `pwa_*` keys each
.htaccess                  -> no-cache headers for SW/manifest
assets/css/style.css       -> section 31 (mobile hardening) appended
No database changes. No existing file renamed or removed.

## Path handling
All URLs are relative, and the manifest uses start_url "index.php?source=pwa"
and scope "./", so it works in htdocs/ root or in a sub-folder unchanged.

## Deploy / test
1. Upload everything (keep .htaccess). Site must be served over HTTPS.
2. Chrome DevTools > Application > Manifest / Service Workers: no errors.
3. Android Chrome: install banner appears after ~2.5s; iOS Safari: instructions banner.
4. Airplane mode, open a page: branded offline page; reconnect: auto-recovers.
5. Deploy a change, bump CACHE_VERSION in service-worker.js: "Update now" toast appears.
