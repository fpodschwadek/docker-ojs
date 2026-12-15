#!/bin/sh
# Prints a config.inc.php for a new OJS installation in this Docker application. It is the
# template from OJS with a few changes. The OJS installer adds the remaining settings.
#
# Usage: create-config > config.inc.php
set -eu

config=$(cat /var/www/html/config.TEMPLATE.inc.php)

# Change a setting: <section> <name> <value>. Also works if it is commented out.
set_value() {
    config=$(echo "$config" | awk -v section="[$1]" -v name="$2" -v value="$3" '
        /^\[/ { in_section = ($0 == section) }
        in_section && !done && $0 ~ "^(; *)?" name " *=" { $0 = name " = " value; done = 1 }
        { print }
        END { if (!done) exit 1 }
    ') || {
        echo "ERROR: there is no setting \"$2\" in section [$1] of the OJS template" >&2
        exit 1
    }
}

set_value database host mariadb
set_value files files_dir /var/www/files
set_value cache default opcache

echo "$config"
