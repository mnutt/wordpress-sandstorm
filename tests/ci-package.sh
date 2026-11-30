#!/bin/bash
# Run in the disposable Debian container used by GitHub Actions.
set -euo pipefail
export DEBIAN_FRONTEND=noninteractive
apt-get update
apt-get install -y --no-install-recommends ca-certificates curl iproute2 python3 xz-utils
groupadd -f sandstorm
.sandstorm/setup.sh

work=$(mktemp -d)
trap 'rm -rf "$work"' EXIT
curl -fsSL --retry 3 https://dl.sandstorm.org/sandstorm-310.tar.xz -o "$work/tools.tar.xz"
echo "718e48f8f1b355479a109e2846eda50f11347f66bcb0dc438c7cb2ab329ee0b0  $work/tools.tar.xz" | sha256sum -c
tar -xJf "$work/tools.tar.xz" -C "$work" sandstorm-310/{sandstorm,bin/spk,bin/sandstorm-http-bridge,usr/include}
export PATH="$work/sandstorm-310/bin:$PATH"

.sandstorm/build.sh
# Sign a disposable test package. Embed paths are relative to the manifest.
install -m 600 /dev/null "$work/keyring"
app_id=$(spk keygen --quiet --keyring="$work/keyring")
cd .sandstorm
manifest=$(mktemp ./ci-pkgdef.XXXXXX.capnp)
trap 'rm -rf "$work"; rm -f "$manifest"' EXIT
sed -E "s/^  id = \"[^\"]+\"/  id = \"$app_id\"/; /pgp(Signature|Keyring) = embed/d" \
    sandstorm-pkgdef.capnp > "$manifest"
spk pack --keyring="$work/keyring" --pkg-def="$manifest:pkgdef" "$work/test.spk"
spk verify "$work/test.spk"

bash /opt/app/tests/grain-smoke.sh "$work/test.spk"
database="$work/legacy/wordpress/wp-content/database"
mkdir -p "$database"
sqlite3 -bail "$database/.ht.sqlite" < /opt/app/tests/fixtures/wordpress-4.sql
bash /opt/app/tests/grain-smoke.sh "$work/test.spk" "$work/legacy" --broken-legacy-theme
