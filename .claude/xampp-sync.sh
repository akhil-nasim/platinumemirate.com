#!/bin/sh
# Copy the project into XAMPP: http://localhost/platinumemirate.com/
# Run again after editing. Images uploaded through the local admin stay in the copy.
set -e
src="$(cd "$(dirname "$0")/.." && pwd)"
dest="/Applications/XAMPP/xamppfiles/htdocs/platinumemirate.com"
[ -f "$src/.env.local.php" ] || cp "$src/.claude/env.local.example.php" "$src/.env.local.php"
mkdir -p "$dest"
rsync -a --exclude .git --exclude .claude --exclude .DS_Store "$src/" "$dest/"
find "$dest/assets/img" -user "$(id -un)" -type d -exec chmod 777 {} +   # Apache runs as "daemon" and must save uploads
echo "Ready: http://localhost/platinumemirate.com/"
