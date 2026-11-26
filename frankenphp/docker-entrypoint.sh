#!/bin/sh
set -e

if [ "$1" = 'frankenphp' ] || [ "$1" = 'php' ] || [ "$1" = 'bin/console' ]; then
	# Dev: install dependencies on first start (vendor/ comes from the bind mount)
	if [ ! -f vendor/autoload_runtime.php ]; then
		composer install --prefer-dist --no-progress --no-interaction
	fi

	# Run pending migrations (database is guaranteed healthy via depends_on)
	if [ -d migrations ] && [ -n "$(find migrations -iname '*.php' -print -quit)" ]; then
		php bin/console doctrine:migrations:migrate --no-interaction --all-or-nothing
	fi

	echo 'App ready'
fi

exec docker-php-entrypoint "$@"
