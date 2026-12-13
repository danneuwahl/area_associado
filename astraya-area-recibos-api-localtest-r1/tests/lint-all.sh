#!/bin/sh
set -eu

ROOT_DIR=$(CDPATH= cd -- "$(dirname -- "$0")/.." && pwd)
find "$ROOT_DIR" -type f -name '*.php' -print0 | xargs -0 -n1 php -l
