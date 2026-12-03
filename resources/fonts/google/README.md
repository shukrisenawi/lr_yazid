# Self-hosted Google Fonts

These unmodified WOFF2 Latin subsets were downloaded from the Google Fonts CSS2
API and `fonts.gstatic.com`. Each family's SIL Open Font License is included
alongside the files, sourced from `https://github.com/google/fonts/tree/main/ofl`.

Families: Poppins, Roboto, Open Sans, Montserrat, Nunito, DM Sans, Raleway, Lato,
Playfair Display and Lora. Normal weights 400–700 are supported; Lato supplies
400 and 700 with browser weight matching. Other scripts use the CSS fallback.

Source request pattern (modern browser user agent required for WOFF2):

`https://fonts.googleapis.com/css2?family=DM+Sans:wght@400..700&display=swap`

Poppins uses `wght@400;500;600;700`; Lato uses `wght@400;700`. The Latin-subset
files are referenced in `resources/css/google-fonts.css` with `font-display: swap`.
Vite publishes cache-versioned copies under `public/build/assets` during a build.
No Google API key, external stylesheet or visitor request to Google is needed.
