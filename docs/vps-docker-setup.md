# Hostinger VPS deploy with Docker

The site runs as Docker containers on a Hostinger VPS. A merge to `main` checks the PHP syntax, builds the
WordPress image and asks Hostinger to run the compose file. The workflow uses Hostinger's
[`hostinger/deploy-on-vps`](https://github.com/marketplace/actions/deploy-on-hostinger-vps) action.

## How a deploy works

1. **lint** (GitHub Actions) runs `php -l` on every PHP file under `wordpress/`.
2. **build-image** builds `deploy/Dockerfile` with `wordpress/` as the build context. The image is the
   official WordPress 7 image plus `wordpress/wp-content`. It is pushed to
   `ghcr.io/kingkong0905/truonggiang.dev-wordpress`, tagged with the commit SHA and `latest`.
3. **deploy** calls `hostinger/deploy-on-vps@v2`. The action sends Hostinger a GitHub link to
   `deploy/docker-compose.yml` at that commit, plus `DB_PASSWORD`, `DB_ROOT_PASSWORD` and `WP_IMAGE_TAG`
   (the commit SHA). Hostinger runs the compose file on the VPS.
4. **Containers:** the compose file starts MariaDB and WordPress. The WordPress container copies the
   theme and plugins from the image into place each time it starts. Uploads and the database live in
   named volumes (`uploads`, `db_data`), so they survive new deploys.

The action only confirms that Hostinger accepted the request. The containers start afterwards.

## One-time setup

**1. Check the VPS.** In hPanel, confirm the VPS was created from Hostinger's **Docker** template
(Docker Manager). The action calls `/api/vps/v1/virtual-machines/<id>/docker`, so it expects that kind
of VPS. A plain Ubuntu VPS with Docker installed by hand is not verified.

**2. Create the Hostinger API key.** In hPanel, open **API** and create a key. Store it as the
GitHub secret `HOSTINGER_API_KEY`.

**3. Get the VM ID.** For `srv123456.hstgr.cloud` the ID is `123456`. Store it as the GitHub
**variable** `HOSTINGER_VM_ID`. It is a variable, not a secret.

**4. Create the database passwords.** Use hex values only. The action puts these values into a shell
script, so quotes or `$` in a password would break it.

```sh
gh secret set HOSTINGER_API_KEY            # reads the key from the prompt
gh secret set DB_PASSWORD --body "$(openssl rand -hex 16)"
gh secret set DB_ROOT_PASSWORD --body "$(openssl rand -hex 16)"
gh variable set HOSTINGER_VM_ID --body "123456"
```

Save the two database passwords in a password manager. GitHub does not show secret values again. The
first deploy creates the database with these values. Changing the secrets later does not change an
existing database.

**5. Let Hostinger read `deploy/docker-compose.yml`.** The action passes Hostinger a GitHub link to
that file, not the file itself. If the repository is private, Hostinger needs access to it. The
action's Marketplace README points to an SSH deploy key and a Hostinger guide for private
repositories. This is not verified for this setup. Check it on the first deploy.

**6. Let Hostinger pull the image.** A new GHCR package is private, and the first workflow run creates
it. Hostinger needs one of these:

- make the package public: **GitHub > Packages > truonggiang.dev-wordpress > Package settings**. The
  theme code would then be public.
- give Hostinger registry credentials for `ghcr.io`, if its Docker Manager supports that.

**7. Run the first deploy.** Merge to `main`, or open **Actions > Deploy to Hostinger > Run workflow**
and choose `main`. The `build-image` job must succeed before `deploy` runs.

**8. Point the domain and finish WordPress.** Route `truonggiang.dev` and `www.truonggiang.dev` to the
VPS (the compose labels expect Traefik on the VPS network). When the site answers, open it in a browser
and complete the install. Then activate the **Truonggiang** theme, assign a menu to the Primary menu
location, and save **Settings > Permalinks**. Without saving permalinks, pages other than the front page
return Apache's 404.

**9. Purge the Cloudflare cache on deploy (optional).** The site sits behind Cloudflare, which caches static
files such as images for up to a year. Create an API token under **Cloudflare > My Profile > API Tokens** with
the permission **Zone > Cache Purge > Purge**, limited to the `truonggiang.dev` zone. Get the zone ID from the
zone's **Overview** page, in the right-hand panel.

```sh
gh secret set CLOUDFLARE_API_TOKEN       # reads the token from the prompt
gh secret set CLOUDFLARE_ZONE_ID         # reads the zone ID from the prompt
```

The deploy job purges the whole zone after the site starts serving the new version (it checks the
`X-Truonggiang-Version` header). Without these two settings the deploy still runs and logs a warning.

## Day-to-day

- **Deploy:** merge to `main`. Every merge builds a new image and deploys it.
- **Theme and plugins:** edit `wordpress/wp-content` in git and merge. Files WordPress writes outside
  `uploads` are not in git, for example plugins installed from wp-admin. Add plugins to
  `wordpress/wp-content/plugins` so they deploy from code.
- **Roll back:** revert the commit on `main`. The deploy always uses the tip of `main`.
- **Local testing:** see the README. The same compose file runs locally, with `docker-compose.local.yml`
  added to open a host port.
- **Backups:** back up the `uploads` and `db_data` volumes. Use the Hostinger panel, or ask Hostinger
  what backup options Docker Manager has.

## Open points to confirm with Hostinger

These are not verified against a real VPS. Check them on the first deploy:

- The VPS comes from the Docker template (step 1).
- Hostinger can read `deploy/docker-compose.yml` from this repository (step 5).
- Hostinger can pull `ghcr.io/kingkong0905/truonggiang.dev-wordpress` (step 6).
- Hostinger passes the `environment-variables` input to the compose file, so `${DB_PASSWORD}` and
  `${WP_IMAGE_TAG}` are set. The compose file fails to start without them.
- Traefik on the VPS picks up the labels and routes the domain to the container. The labels use the
  network name `truonggiang_default`, which follows from the project name `truonggiang`.
- Whether Hostinger terminates HTTPS. If it does, set the site address to `https://` in **Settings >
  General** after the install.
- A redeploy keeps the named volumes. Hostinger must keep the compose project name `truonggiang`. A
  different project name creates new, empty volumes, and the database and uploads would appear to be
  lost.

## Not tested yet

- The GitHub Actions workflow, the GHCR push and the Hostinger side of the deploy.
- The image build and the local run with `docker-compose.local.yml`.
