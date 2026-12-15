#!/bin/sh
# Downloads the plugins listed in plugins.txt and unpacks them into the plugin folder of OJS.
# Runs while the image is built, and stops the build if anything is wrong with a plugin.
#
# Usage: install-plugins.sh <plugins.txt> <plugin folder>
set -eu

list=$1
target=$2

work=$(mktemp -d)
trap 'rm -rf "$work"' EXIT

fail() {
    echo "ERROR: $location: $1" >&2
    exit 1
}

# Print the content of an element in version.xml: <element> <file>
xml_value() {
    tr -d '\r\n' < "$2" | sed -n "s|.*<$1>[[:space:]]*\([^<[:space:]]*\)[[:space:]]*</$1>.*|\1|p"
}

# Remove comments and Windows line breaks. The last line may lack a line break.
sed -e 's/#.*//' -e 's/\r$//' "$list" > "$work/list"
echo >> "$work/list"

while read -r location url checksum rest; do
    [ -n "$location" ] || continue
    [ -n "$checksum" ] && [ -z "$rest" ] || fail 'expected "<category>/<name> <URL> <SHA-256 checksum>"'

    # OJS only loads plugins from folders with letters and digits.
    echo "$location" | grep -Eq '^[A-Za-z]+/[A-Za-z0-9]+$' || fail 'must be <category>/<name>, with letters and digits only'
    category=${location%/*}
    [ -d "$target/$category" ] || fail "OJS has no plugin category called \"$category\""

    echo "Adding $location from $url"
    wget -q -O "$work/package" "$url" || fail 'download failed'
    actual=$(sha256sum "$work/package" | cut -d ' ' -f 1)
    [ "$actual" = "$(echo "$checksum" | tr 'A-F' 'a-f')" ] || fail "wrong checksum, the package has $actual"

    rm -rf "$work/files"
    mkdir "$work/files"
    tar -xzf "$work/package" -C "$work/files" --no-same-owner || fail 'not a valid .tar.gz package'

    # The plugin is either directly in the package or in a folder, whose name doesn't matter.
    version_file=$(find "$work/files" -maxdepth 2 -type f -name version.xml)
    [ -n "$version_file" ] || fail 'the package has no version.xml'
    [ "$(echo "$version_file" | wc -l)" -eq 1 ] || fail 'the package has more than one version.xml'

    actual="$(xml_value type "$version_file")/$(xml_value application "$version_file")"
    [ "$actual" = "plugins.$location" ] || fail "version.xml says \"${actual#plugins.}\" instead"

    rm -rf "${target:?}/$location"
    mv "$(dirname "$version_file")" "$target/$location"
    # OJS runs as a different user, which needs to read the files.
    chmod -R u+rwX,go+rX,go-w "$target/$location"
done < "$work/list"
