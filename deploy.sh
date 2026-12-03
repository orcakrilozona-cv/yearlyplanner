#!/usr/bin/env bash

# Fast-forward the checkout and deploy a Laravel/Vite release.
#
# Safe defaults:
# - refuses to deploy over tracked or unexpected untracked changes;
# - only accepts a fast-forward update from the configured remote branch;
# - keeps the application in maintenance mode during the release;
# - restores normal mode even when a deployment command fails.
#
# Optional environment variables:
#   DEPLOY_REMOTE=origin
#   DEPLOY_BRANCH=main
#   DEPLOY_ALLOW_DIRTY=true       # bypass the clean-worktree guard
#   RUN_DB_SEED=false             # skip the idempotent application seeder
#   RUN_STORAGE_LINK=false        # skip Laravel's public/storage link step
#   RESTART_QUEUE_WORKERS=true    # restart queue workers after deployment
#   DEPLOY_HEALTHCHECK_URL=https://planner.example.com/up
#   RUN_SECURITY_AUDIT=true       # run Composer and npm audits before deployment

set -Eeuo pipefail

APP_ROOT="$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")" && pwd)"
cd -- "$APP_ROOT"

REMOTE="${DEPLOY_REMOTE:-origin}"
BRANCH="${DEPLOY_BRANCH:-main}"
ALLOW_DIRTY="${DEPLOY_ALLOW_DIRTY:-false}"
RUN_DB_SEED="${RUN_DB_SEED:-true}"
RUN_STORAGE_LINK="${RUN_STORAGE_LINK:-true}"
RESTART_QUEUE_WORKERS="${RESTART_QUEUE_WORKERS:-false}"
RUN_SECURITY_AUDIT="${RUN_SECURITY_AUDIT:-false}"
HEALTHCHECK_URL="${DEPLOY_HEALTHCHECK_URL:-}"
MAINTENANCE_STARTED=false

log() {
    printf '[deploy] %s\n' "$*"
}

fail() {
    printf '[deploy] ERROR: %s\n' "$*" >&2
    return 1
}

require_command() {
    command -v "$1" >/dev/null 2>&1 || fail "Required command not found: $1"
}

run() {
    log "Running: $*"
    "$@"
}

cleanup() {
    local status=$?

    trap - EXIT

    if [[ "$MAINTENANCE_STARTED" == true ]]; then
        log 'Leaving maintenance mode.'
        if ! php artisan up; then
            printf '[deploy] ERROR: Could not leave maintenance mode.\n' >&2
            status=1
        fi
    fi

    if [[ "$status" -eq 0 ]]; then
        log 'Deployment completed successfully.'
    else
        printf '[deploy] Deployment failed with status %s.\n' "$status" >&2
    fi

    exit "$status"
}

trap cleanup EXIT

require_command git
require_command php
require_command composer
require_command npm

[[ -f .env ]] || fail 'Missing .env. Provision the deployment environment before running this script.'
[[ -f composer.lock ]] || fail 'Missing composer.lock.'
[[ -f package-lock.json ]] || fail 'Missing package-lock.json.'

current_branch="$(git branch --show-current)"
[[ "$current_branch" == "$BRANCH" ]] || fail "Expected branch '$BRANCH', but the checkout is on '${current_branch:-detached HEAD}'."

git rev-parse --is-inside-work-tree >/dev/null || fail 'This directory is not a Git worktree.'

git_status="$(git status --porcelain=v1 --untracked-files=no)"
if [[ "$ALLOW_DIRTY" != true && -n "$git_status" ]]; then
    fail 'Tracked local changes detected. Commit or stash them, or set DEPLOY_ALLOW_DIRTY=true deliberately.'
fi

# The script can be run before it is committed. Reject every other unexpected
# untracked file so local-only files cannot become part of the deployed state.
if [[ "$ALLOW_DIRTY" != true ]]; then
    while IFS= read -r untracked_path; do
        [[ -z "$untracked_path" ]] && continue
        [[ "$untracked_path" == "deploy.sh" ]] && continue
        fail "Unexpected untracked file detected: $untracked_path"
    done < <(git ls-files --others --exclude-standard)
fi

run git fetch --prune "$REMOTE"
git show-ref --verify --quiet "refs/remotes/$REMOTE/$BRANCH" \
    || fail "Remote branch '$REMOTE/$BRANCH' was not found."
run git pull --ff-only "$REMOTE" "$BRANCH"

if [[ "$RUN_SECURITY_AUDIT" == true ]]; then
    run composer audit --no-interaction
    run npm audit --omit=dev --audit-level=high
fi

run php artisan down --retry=60 --refresh=15
MAINTENANCE_STARTED=true

run composer install \
    --no-dev \
    --no-interaction \
    --prefer-dist \
    --optimize-autoloader

# Development dependencies are needed to compile the production Vite bundle.
# Lifecycle scripts remain disabled; the required build is invoked explicitly.
run npm ci --include=dev --ignore-scripts
run npm run build

run php artisan optimize:clear
run php artisan migrate --force

if [[ "$RUN_DB_SEED" == true ]]; then
    run php artisan db:seed --force
else
    log 'Skipping database seeding because RUN_DB_SEED is not true.'
fi

if [[ "$RUN_STORAGE_LINK" == true ]]; then
    if [[ -e public/storage || -L public/storage ]]; then
        log 'public/storage already exists; skipping storage link.'
    else
        run php artisan storage:link
    fi
else
    log 'Skipping storage link because RUN_STORAGE_LINK is not true.'
fi

run php artisan optimize

if [[ "$RESTART_QUEUE_WORKERS" == true ]]; then
    run php artisan queue:restart
else
    log 'Skipping queue worker restart because RESTART_QUEUE_WORKERS is not true.'
fi

run php artisan up
MAINTENANCE_STARTED=false

if [[ -n "$HEALTHCHECK_URL" ]]; then
    require_command curl
    log "Checking deployment health at $HEALTHCHECK_URL"
    curl --fail --silent --show-error --max-time 15 "$HEALTHCHECK_URL" >/dev/null
fi
