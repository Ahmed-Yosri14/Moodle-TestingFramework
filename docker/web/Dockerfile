# Moodle web image: moodlehq/moodle-php-apache (PHP + Apache, maintained by Moodle HQ)
# with the pinned Moodle release built in. The code cannot change at runtime, so a
# site's state is exactly "database + moodledata", which is what snapshots capture.
ARG PHP_IMAGE
FROM ${PHP_IMAGE}

ARG MOODLE_TAG
ARG MOODLE_COMMIT

# Fetch exactly the pinned tag and refuse to build if it does not resolve to the
# expected commit. The base image already contains git.
# "cd /" first: the base image's WORKDIR is /var/www/html, which is about to be replaced.
RUN set -eux; \
    cd /; \
    rm -rf /var/www/html; \
    git clone --quiet --depth 1 --branch "${MOODLE_TAG}" https://github.com/moodle/moodle.git /var/www/html; \
    actual="$(git -C /var/www/html rev-parse HEAD)"; \
    if [ "${actual}" != "${MOODLE_COMMIT}" ]; then \
        echo "ERROR: ${MOODLE_TAG} resolved to ${actual}, expected ${MOODLE_COMMIT}" >&2; exit 1; \
    fi; \
    rm -rf /var/www/html/.git

# config.php reads everything from environment variables (no secrets in the image).
COPY config.php /var/www/html/config.php
# Mailpit web UI and API, proxied at /_/mail/ (same approach as moodlehq/moodle-docker).
COPY apache/mailpit.conf /etc/apache2/conf-enabled/moodle-mailpit.conf
# Helper scripts for the one-shot install service.
COPY bin/ /usr/local/bin/
RUN chmod 0755 /usr/local/bin/moodle-install /usr/local/bin/moodle-is-installed

WORKDIR /var/www/html
