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
- `plugindocs.py`: how developers write plugins with the SDK: Academy course `academy/build/` (12 lessons) and reference `developers/sdk/`. Code, `vintidia-sdk.zip` and `bookings-plugin.zip` come from `/srv/vintidia_core/sdk`. (`sdkdocs.py` and `academy/Bookings` belong to the earlier way and are no longer built.)
- Academy courses (2026-12-14): `academy/use/` and `academy/build/` are course pages (`COURSE` in `lessons.py`: title, screen, stages); every lesson has its own address below them. Styles: `assets/course.css`, classes `cr-`, loaded only there.
- Founder decision: outside developers work only on a test system that we run. Never offer a download or a copy of Vintidia Core, and no commands that need it.
