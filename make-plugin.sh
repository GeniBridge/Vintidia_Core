#!/usr/bin/env bash
# Create a new Vintidia Core plugin from the template (template/Projects).
#
#   ./make-plugin.sh Customers            -> plugins/Customers   (singular: Customer)
#   ./make-plugin.sh Categories Category  -> give the singular when it is not just "remove the s"
#
# Then copy plugins/<Name> into Vintidia Core's src/modules/ (see README.md).
set -euo pipefail

name="${1:-}"; one="${2:-}"
if [[ ! "$name" =~ ^[A-Z][A-Za-z]{2,30}$ ]]; then
  echo "Usage: ./make-plugin.sh <Name> [Singular]   (letters only, starting with a capital, plural: Customers)" >&2; exit 1
fi
[[ -z "$one" ]] && one="${name%s}"
if [[ ! "$one" =~ ^[A-Z][A-Za-z]{1,30}$ ]]; then echo "The singular must be letters only, starting with a capital: Customer" >&2; exit 1; fi

here="$(cd "$(dirname "$0")" && pwd)"
from="$here/template/Projects"; to="$here/plugins/$name"
lname="$(echo "$name" | tr '[:upper:]' '[:lower:]')"; lone="$(echo "$one" | tr '[:upper:]' '[:lower:]')"
[[ -d "$from" ]] || { echo "template/Projects is missing" >&2; exit 1; }
[[ -e "$to" ]] && { echo "plugins/$name already exists" >&2; exit 1; }

swap() { sed -e "s/Projects/$name/g" -e "s/projects/$lname/g" -e "s/Project/$one/g" -e "s/project/$lone/g"; }
stamp="$(date -u +%Y_%m_%d_%H%M%S)"

cd "$from"
find . -type f ! -path './lang/*' ! -name CHANGELOG.md | while read -r f; do
  rel="$(printf '%s' "${f#./}" | swap)"
  # migrations get a fresh timestamp so they run after the core's
  if [[ "$rel" == database/migrations/* ]]; then rel="database/migrations/${stamp}_$(basename "$rel" | sed -E 's/^[0-9]{4}_[0-9]{2}_[0-9]{2}_[0-9]{6}_//')"; fi
  mkdir -p "$to/$(dirname "$rel")"
  swap < "$f" > "$to/$rel"
done

# a new plugin starts at 0.1.0, with empty translations and its own change log
sed -E -e 's/"version": *"[^"]*"/"version": "0.1.0"/' -e 's/"description": *"[^"]*"/"description": ""/' "$to/module.json" > "$to/module.json.tmp" && mv "$to/module.json.tmp" "$to/module.json"
mkdir -p "$to/lang"; printf '{}\n' > "$to/lang/ar.json"; printf '{}\n' > "$to/lang/it.json"
printf '# %s plugin\n\n## 0.1.0\n- Created from the plugin template.\n' "$name" > "$to/CHANGELOG.md"

echo "Created plugins/$name (manifest name: $lname)."
echo "Next: copy it to <core>/src/modules/$name, then: composer dump-autoload && php artisan module:install $lname"
