# Tailwind build

The frontend no longer loads Tailwind from a CDN. Styles are compiled to
`assets/css/tailwind.css`, which is committed so Docker, CI and plain PHP
hosting work without Node installed.

## Files

| File | Purpose | Load order |
| --- | --- | --- |
| `assets/css/tokens.css` | Design tokens + `.fs-*` components | first |
| `assets/css/style.css` | App shell + graphite dark overrides | second |
| `assets/css/tailwind.css` | Compiled Tailwind (preflight + utilities) | last |

Loading utilities last keeps things like `pl-9` and `text-right` able to adjust
a component class.

## Rebuilding

Run this after changing any `class="..."` in PHP/JS:

```bash
cd frontend
npm ci          # first time
npm run build:css
```

Commit both the source change and the regenerated `assets/css/tailwind.css`.
`npm run watch:css` keeps the build running while developing.

## Why the artifact is committed

- `Dockerfile` copies the repo straight into Apache; there is no Node stage.
- CI (`frontend-ci.yml`) only runs PHP lint; it also verifies the compiled CSS
  is up to date so the artifact cannot silently drift.
- No runtime dependency on `cdn.tailwindcss.com`.