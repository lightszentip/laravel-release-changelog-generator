# Image for the standalone MCP server (bin/changelog-mcp).
# Mount a Laravel project to /project to manage its changelog.

FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --no-interaction --prefer-dist
COPY bin bin
COPY src src
RUN composer dump-autoload --no-dev --no-scripts --classmap-authoritative

FROM php:8.6-cli-alpine
# PHP messages must go to stderr, because stdout is reserved for the MCP protocol
RUN mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && echo 'display_errors = stderr' > "$PHP_INI_DIR/conf.d/mcp.ini" \
    && adduser -D -u 1000 mcp
COPY --from=vendor /app /app
# Empty changelog and version 1.0.0, so that the server also works without a mounted project
COPY --chown=mcp:mcp resources/.changes /project/resources/.changes
# Named version.yml (JSON is valid YAML), because a version.json would take precedence over a mounted version.yml
COPY --chown=mcp:mcp resources/.version/version.json /project/resources/.version/version.yml
WORKDIR /project
USER mcp
ENTRYPOINT ["php", "/app/bin/changelog-mcp"]
