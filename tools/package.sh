#!/bin/sh
# Build a release tarball from a tag: tools/package.sh v1.0.0 [output-dir]
#
# Produces iopnBranding-<tag>.tar.gz and its .sha256. The tarball holds a
# single top-level iopnBranding/ directory of runtime files.
#
# The directory is lowerCamel and does NOT match the PHP namespace
# (IopnBranding). That is deliberate: the module's getAutoloaderConfig points
# at __DIR__ . '/src', so it loads from whatever directory it sits in, and
# iopnBranding is the name it has always been installed under. A package
# prefixed IopnBranding/ installs to a different directory, which Omeka treats
# as a different module, and module:install then fails with
# "Class "IopnBranding\Settings" not found".
#
# tests/, tools/ and .github/ are left out through .gitattributes.
#
# Built with git archive from the tagged commit, so the same tag always gives
# the same tar stream.
set -eu

tag=${1:?usage: tools/package.sh <tag> [output-dir]}
outdir=${2:-dist}
module=iopnBranding

case "$tag" in
    v[0-9]*.[0-9]*.[0-9]*) ;;
    *) echo "error: tag must look like v1.0.0, got '$tag'" >&2; exit 1 ;;
esac

cd "$(git rev-parse --show-toplevel)"
commit=$(git rev-parse --verify --quiet "refs/tags/$tag^{commit}") || {
    echo "error: tag '$tag' not found" >&2
    exit 1
}

# The tag must agree with config/module.ini, which is what Omeka shows and
# what ansible-nix pins. Both are plain `key = "value"` lines.
ini=$(git show "$commit:config/module.ini")
want=$(printf '%s\n' "$tag" | sed 's/^v//')
have=$(printf '%s\n' "$ini" | sed -n 's/^[[:space:]]*version[[:space:]]*=[[:space:]]*"\{0,1\}\([^"]*\)"\{0,1\}[[:space:]]*$/\1/p')
if [ "$have" != "$want" ]; then
    echo "error: config/module.ini version is '$have' but tag '$tag' expects '$want'" >&2
    exit 1
fi

name=$(printf '%s\n' "$ini" | sed -n 's/^[[:space:]]*name[[:space:]]*=[[:space:]]*"\{0,1\}\([^"]*\)"\{0,1\}[[:space:]]*$/\1/p')
if [ "$name" != "IOPN Branding" ]; then
    echo "error: module.ini name is '$name', expected 'IOPN Branding'" >&2
    exit 1
fi

mkdir -p "$outdir"
file="$module-$tag.tar.gz"
git archive --format=tar --prefix="$module/" "$commit" | gzip -n -9 > "$outdir/$file"
if command -v sha256sum >/dev/null 2>&1; then
    (cd "$outdir" && sha256sum "$file" > "$file.sha256")
else
    (cd "$outdir" && shasum -a 256 "$file" > "$file.sha256")
fi

echo "$outdir/$file"
cat "$outdir/$file.sha256"
