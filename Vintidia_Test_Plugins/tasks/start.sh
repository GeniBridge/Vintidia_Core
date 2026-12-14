#!/bin/sh
# Runs the plugin with Docker, because PHP is not installed on this server.
#   ./start.sh         connect to the test system (stop with Ctrl+C)
#   ./start.sh test    run the tests
#   ./start.sh check   look for mistakes
cd "$(dirname "$0")" || exit 1
[ -t 0 ] && T=-it || T=
exec docker run --rm --init $T --entrypoint php -v "$PWD":/plugin -w /plugin intellnix-php:8.4 vintidia "${1:-dev}"
