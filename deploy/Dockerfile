# WordPress image with the truonggiang theme and the must-use plugins.
# The build context is the wordpress/ folder. WordPress core comes from the official image.
#
# Built and pushed to GHCR by .github/workflows/deploy-hostinger.yml on every merge to main.
# Local builds use this same file. See README.md.
FROM wordpress:7-apache

# WordPress (www-data) must be able to write to wp-content, for example for uploads and cache.
# --chown sets the owner in the same layer. A separate "RUN chown -R" would copy the whole folder again.
COPY --chown=www-data:www-data wp-content/ /usr/src/truonggiang/wp-content/

# Files for the site root, such as a search engine verification file. Put them in wordpress/site/.
# The entrypoint copies them to /var/www/html on each start.
COPY --chown=www-data:www-data site/ /usr/src/truonggiang/site/

# The code goes outside /var/www/html. The official image declares that path as a volume, and Docker
# keeps the first copy of a volume. truonggiang-entrypoint.sh copies the code into place on each start.
COPY truonggiang-entrypoint.sh /usr/local/bin/truonggiang-entrypoint.sh
RUN chmod +x /usr/local/bin/truonggiang-entrypoint.sh

# Apache cache lifetimes and compression for the theme and the uploads (see truonggiang-cache.conf).
COPY truonggiang-cache.conf /etc/apache2/conf-enabled/truonggiang-cache.conf

# Setting ENTRYPOINT clears the base image's CMD, so CMD is set again here.
ENTRYPOINT ["truonggiang-entrypoint.sh"]
CMD ["apache2-foreground"]
