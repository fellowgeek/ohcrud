#!/usr/bin/env bash
set -euo pipefail

usage() {
    printf 'Usage: %s [--docker] USERNAME EMAIL\n' "${0##*/}"
    printf '%s\n' 'Create the first administrator in a database with no users.' \
        'Use --docker for Docker Compose. The default uses native PHP.'
}

if [[ "${1:-}" == '--help' ]]; then
    usage
    exit 0
fi

useDocker=false
if [[ "${1:-}" == '--docker' ]]; then
    useDocker=true
    shift
fi
if [[ "$#" -ne 2 ]]; then
    usage >&2
    exit 1
fi

# Resolve configuration and Docker mounts from the installation directory.
CDPATH= cd -- "$(dirname -- "${BASH_SOURCE[0]}")/.."
export OHCRUD_ADMIN_USERNAME="$1" OHCRUD_ADMIN_EMAIL="$2"
OHCRUD_ADMIN_PASSWORD=$(openssl rand -hex 16)
export OHCRUD_ADMIN_PASSWORD

# Check before migrating, then check again under a transaction before creating the user.
if [[ "$useDocker" == true ]]; then
    docker compose run --rm --no-deps -T \
        -v "$PWD/private:/workspace/private:ro" \
        -v "$PWD/public:/workspace/public:ro" \
        -e OHCRUD_PUBLIC_PATH=/workspace/public \
        -e OHCRUD_ADMIN_USERNAME -e OHCRUD_ADMIN_EMAIL -e OHCRUD_ADMIN_PASSWORD \
        php sh -c 'php /workspace/private/migrate.php --require-empty-users &&
            php /workspace/private/create-admin.php --require-empty-users'
else
    OHCRUD_PUBLIC_PATH="$PWD/public" php private/migrate.php --require-empty-users
    php private/create-admin.php --require-empty-users
fi

printf '\nUsername: %s\nInitial password: %s\n' "$OHCRUD_ADMIN_USERNAME" "$OHCRUD_ADMIN_PASSWORD"
printf '%s\n' 'Sign in at /login/ on your site.' \
    'After signing in, open Admin → Users (/?action=users), edit your account, and replace the initial password.' \
    'Choose at least 8 characters with an uppercase letter, a lowercase letter, and a number.'
