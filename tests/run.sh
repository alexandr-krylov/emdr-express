#!/bin/sh
set -eu
cd "$(dirname "$0")/.."
work=$(mktemp -d)
trap 'rm -rf "$work"' EXIT
mkdir "$work/db"
cp -R api bin lib "$work/"
cp -R db/migrations "$work/db/"
cp tests/migrations.php "$work/"
cd "$work"
unset SQLITE_PATH
php migrations.php
