# truonggiang.dev

Personal site on WordPress. The theme and plugins live in git. Every merge to `main` checks the PHP,
builds a Docker image and deploys it to a Hostinger VPS.

## Layout

```
wordpress/                          build context for the image
  wp-content/themes/truonggiang     the theme (classic PHP templates, no build step). The design follows the life-work-portrait site
  wp-content/mu-plugins/            must-use plugins, loaded on every request: security rules and the Cloudflare R2 image uploads (truonggiang-r2/)
  wp-content/plugins/               add plugins here, not through wp-admin
  site/                             files for the site root, such as a search engine verification file
  truonggiang-entrypoint.sh         copies the code into place on each container start
deploy/
  Dockerfile                        official wordpress:7-apache + wp-content
  docker-compose.yml                the one compose file, used on Hostinger and locally
  docker-compose.local.yml          local only: opens a host port
.github/workflows/
  deploy-hostinger.yml              PHP lint, build image to GHCR, then ask Hostinger to deploy
docs/vps-docker-setup.md            one-time Hostinger and GitHub setup
```

WordPress core comes from the official image. Uploads, cache and `wp-config.php` are not in git.

## Run locally

Needs Docker. Run from the repository root:

```sh
docker build -f deploy/Dockerfile -t ghcr.io/kingkong0905/truonggiang.dev-wordpress:local wordpress

DB_PASSWORD=wordpress DB_ROOT_PASSWORD=root WP_IMAGE_TAG=local WP_HTTP_PORT=8080 \
  docker compose -f deploy/docker-compose.yml -f deploy/docker-compose.local.yml -p truonggiang-local up -d
```

Open http://localhost:8080 and finish the WordPress install. Then:

1. Activate the **Truonggiang** theme under **Appearance > Themes**.
2. Create three pages: **Home**, **Posts** and **Contact**. On **Contact**, choose the **Contact** template under
   Page Attributes.
3. Under **Settings > Reading**, set the homepage to **A static page: Home** and the posts page to **Posts**.
4. Under **Appearance > Menus**, add Projects (`/projects/`), Blog (a custom link to `/blog/`) and Contact to the
   Primary menu.
5. Under **Appearance > Customize**, fill in **Profile and contact** (skills, email, LinkedIn, GitHub, TikTok,
   YouTube, Facebook). Projects are added under **Projects** in the admin; work history under **Experience**. The
   Customize experience field is only a fallback until a role is added.
   Under **Posts > Add new** you choose **Post** or **Blog entry**. A blog entry is written the same way, and can
   also carry one YouTube or TikTok link, shown above its text. Blog entries are listed at `/blog/`, and posts on the Posts page.
   They are not shared to LinkedIn.
6. Save **Settings > Permalinks**.

Use another `WP_HTTP_PORT` if 8080 is taken.

Analytics (GA4, Google Ads, Tag Manager) is set under **Appearance > Customize > Analytics**. Every field is
empty by default, and nothing is loaded while they are.

Cloudflare R2 (optional) is set under **Settings > Cloudflare R2**. When it is on, every image added to the media library
is uploaded to the bucket when it is added, including images added from the editor's toolbar or shortcut. The featured
photo of each project and post, and the Site Icon, are uploaded when they are saved. Images added before it was turned
on are not uploaded, except those featured photos and the Site Icon.

- Theme or plugin change: rebuild the image (the `docker build` line above), then run the `up -d`
  command again. Compose recreates the container and keeps the database and uploads.
- Stop: add `down` in place of `up -d`, with the same `-f` and `-p` flags.
- Delete local data as well: add `-v` to `down`.

The same `docker-compose.yml` runs on the VPS. The local override only adds the host port.

## Deploy

Merge to `main`, or run **Actions > Deploy to Hostinger > Run workflow** on `main`. The workflow
checks the PHP syntax, builds the image, pushes it to `ghcr.io/kingkong0905/truonggiang.dev-wordpress`
with the commit SHA as tag, and asks Hostinger to run `deploy/docker-compose.yml` at that commit.

The one-time setup (Hostinger API key, VM ID, database passwords, and access for Hostinger) is in
[docs/vps-docker-setup.md](docs/vps-docker-setup.md).
