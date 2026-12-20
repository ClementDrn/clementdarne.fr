#!/usr/bin/env bash
set -euo pipefail

cd -- "$(dirname -- "${BASH_SOURCE[0]}")/.."
if [[ ! -x node_modules/.bin/postcss || ! -f vendor/autoload.php ]]; then
    echo "Install the build dependencies with npm ci and composer install." >&2
    exit 1
fi

# Stage at the same depth as public/ so relative CSS source maps stay valid.
build_dir=$(mktemp -d .build.XXXXXXXX)
trap 'rm -rf -- "$build_dir"' EXIT
mkdir -p "$build_dir"/{en,fr,assets/css}

for lang in en fr; do
    # Build page
    php -d display_errors=stderr scripts/build-page.php "$lang" > "$build_dir/$lang/index.php"
    # Validate PHP syntax
    php -l "$build_dir/$lang/index.php"
done

node_modules/.bin/postcss src/assets/css/*.css --dir "$build_dir/assets/css" \
    --use postcss-easing-gradients postcss-nesting

mkdir -p public/{en,fr,assets/css}
for lang in en fr; do
    mv -- "$build_dir/$lang/index.php" "public/$lang/index.php"
done
mv -- "$build_dir"/assets/css/* public/assets/css/

echo "Build completed successfully."
