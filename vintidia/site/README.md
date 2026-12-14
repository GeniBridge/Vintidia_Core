# vintidia.com website

Static site in English and Arabic. Brand: /srv/Vintidia-Brand-Kit_last.

- `layout.html`: header (menus) and footer. `pages/*.html`: one file per page (title, description, then the body). `parts/*.html`: blocks used with `{{>name}}`.
- Text is written as `[[English||العربية]]`, icons as `{{i:name}}` (Tabler, MIT, in `icons/`).
- `assets/photos`: CC0 photos, see LICENSE.md there. Never present the people as customers.
- `python3 build.py` builds the preview at https://vintidia.com/preview/ (not indexed). `python3 build.py --live` replaces the live site (old index.html goes to ../backup).
- Contact address: `CONTACT` in build.py. Sign up writes an email in the visitor's own app; Log in is switched off until customer accounts exist.
- The developers page describes the real engine in /srv/vintidia_core (docs/PLUGINS.md). Update both together.
- No invented customers, prices, numbers or reviews.

## Version 4 (2026-12-12)
- `content.py`: plugins, industries, menus. Change a name there and every page follows.
- `render/`: Blender scenes for the 3D images (Docker image built from `render/Dockerfile`); `pack.sh` turns them into `assets/3d/*.webp`.
- `python3 build.py --out DIR` builds a private copy for testing.
- `systems.py`: the business systems in the home hero window (example data, labelled on the page). Add one to `SYSTEMS` with a short name in `SHORT`, and it joins the switch above the window.
  Also `MINI` (the six industry cards) and `BILLS` (the payment demo) on the home page. The drawings in `assets/ind` are now used only on the industries and membership pages.
- `assets/home.css`, `assets/home.js`: loaded on the home page only; every class starts with `x-`. The founder wants no developer code on the home page.
- `sdkdocs.py`: the connection SDK in English and Arabic: Academy course "Connect other systems" (`academy/build/sdk/`, 9 lessons) and the reference page `developers/sdk/`. Both open with a developer account. The code and `Rates.zip` come from `/srv/vintidia_core/examples/Rates`; when `docs/SDK.md` there changes, change this file too.
