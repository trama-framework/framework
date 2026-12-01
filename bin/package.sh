#!/bin/sh
# Writes the package as it is installed with Composer into a folder:
# packages/trama without what only development needs, with the front-end
# files built. The trama-framework/trama repository is this folder.
#
# It is run by the Release workflow when a version is tagged. Running it by
# hand is for looking at the result, not for sending it:
#
#   make package TO=/tmp/trama-package
set -eu

target=${1:?"Usage: bin/package.sh <folder of the trama repository>"}
root=$(cd "$(dirname "$0")/.." && pwd)
source="$root/packages/trama"

test -f "$source/dist/panel.css" || { echo "The front-end files are not built. Run \"make assets\" first." >&2; exit 1; }

mkdir -p "$target"
target=$(cd "$target" && pwd)

# Everything but the history of the target is replaced.
find "$target" -mindepth 1 -maxdepth 1 ! -name .git -exec rm -rf {} +

for part in src resources inherited dist LICENSE.md README.md; do
    cp -R "$source/$part" "$target/$part"
done

# The manifest without what only development needs.
php -r '
    $manifest = json_decode(file_get_contents($argv[1]), true, flags: JSON_THROW_ON_ERROR);
    unset($manifest["require-dev"], $manifest["autoload-dev"], $manifest["scripts"], $manifest["config"]);
    file_put_contents($argv[2], json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)."\n");
' "$source/composer.json" "$target/composer.json"

echo "Package written to $target"
