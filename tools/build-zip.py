#!/usr/bin/env python3
"""Build and verify the CAPTCHA distribution ZIP from the checkout."""

import argparse
import hashlib
import json
from pathlib import Path
import re
import stat
import zipfile


ROOT = Path(__file__).resolve().parent.parent
PLUGIN = "captcha"
REQUIRED = {
    "autoinstall.php",
    "configuration_validation.php",
    "functions.inc",
    "install_defaults.php",
    "language/english.php",
    "language/french_france_utf-8.php",
    "plugin.json",
    "public_html/captcha.png",
    "sql/mysql_install.php",
}
ROOT_FILES = REQUIRED | {
    "README.md", "CHANGELOG.md", "LICENSE", "LICENSE.md", "COPYING",
}
DIRECTORIES = {
    "admin", "classes", "docs", "include", "language",
    "public_html", "sql", "templates",
}


def package_metadata():
    """Return the version pair and public icon after validating consistency."""
    installer = (ROOT / "autoinstall.php").read_text(encoding="utf-8-sig")
    manifest = json.loads((ROOT / "plugin.json").read_text(encoding="utf-8-sig"))
    versions = {}
    for field in ("pi_version", "pi_gl_version"):
        matches = re.findall(
            r"""['"]%s['"]\s*=>\s*['"](\d+\.\d+\.\d+)['"]""" % field,
            installer,
        )
        if len(matches) != 1:
            raise ValueError("Missing or ambiguous installer field: " + field)
        versions[field] = matches[0]
    version = versions["pi_version"]
    min_geeklog = versions["pi_gl_version"]
    if manifest.get("schema") != 1 or manifest.get("id") != PLUGIN:
        raise ValueError("Invalid plugin.json schema or plugin id")
    if manifest.get("requires", {}).get("geeklog") != min_geeklog:
        raise ValueError("Installer and manifest minimum Geeklog versions differ")
    if "version" in manifest and manifest["version"] != version:
        raise ValueError("Installer and manifest plugin versions differ")
    icon = manifest.get("icon")
    if not isinstance(icon, str) or not icon.startswith("public_html/"):
        raise ValueError("Invalid public icon path")
    return version, min_geeklog, icon


def package_payload(icon):
    """Collect only distributable source files, rejecting symlinks."""
    candidates = {ROOT / name for name in ROOT_FILES if (ROOT / name).exists()}
    for directory in sorted(DIRECTORIES):
        base = ROOT / directory
        if base.is_symlink():
            raise ValueError("Refusing linked directory: " + directory)
        if base.is_dir():
            candidates.update(base.rglob("*"))
    payload = {}
    for candidate in sorted(candidates):
        relative = candidate.relative_to(ROOT)
        if any(part.startswith(".") for part in relative.parts):
            continue
        if candidate.is_symlink():
            raise ValueError("Refusing linked source: " + relative.as_posix())
        if not candidate.is_file() or candidate.suffix in {".bak", ".swp", ".tmp"}:
            continue
        if candidate.name.endswith("~"):
            continue
        payload[relative.as_posix()] = candidate.read_bytes()
    missing = (REQUIRED | {icon}) - payload.keys()
    if missing:
        raise ValueError("Required package files missing: " + ", ".join(sorted(missing)))
    return {f"{PLUGIN}/{name}": data for name, data in sorted(payload.items())}


def validate(archive, payload):
    """Verify CRC, one-root layout, and byte identity of every payload file."""
    with zipfile.ZipFile(archive, "r") as current:
        if current.namelist() != [PLUGIN + "/", *payload]:
            raise ValueError("Unexpected archive layout, extra/missing files or duplicate entries")
        if current.testzip() is not None:
            raise ValueError("ZIP integrity check failed")
        for name, source in payload.items():
            if current.read(name) != source:
                raise ValueError("Archive content differs from checkout: " + name)


def build(archive, payload):
    """Use sorted members, fixed metadata and locale-independent paths."""
    with zipfile.ZipFile(archive, "w") as output:
        for name, data in [(PLUGIN + "/", b""), *payload.items()]:
            entry = zipfile.ZipInfo(name, (1980, 1, 1, 0, 0, 0))
            entry.create_system = 3
            is_dir = name.endswith("/")
            entry.external_attr = ((stat.S_IFDIR | 0o755) if is_dir else
                                   (stat.S_IFREG | 0o644)) << 16
            if is_dir:
                entry.external_attr |= 0x10
            output.writestr(entry, data, compress_type=zipfile.ZIP_DEFLATED, compresslevel=9)


def main():
    """Build or verify the named archive and print its SHA-256."""
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--output", type=Path, default=ROOT / "dist")
    parser.add_argument("--check", action="store_true", help="verify existing ZIP and SHA-256")
    args = parser.parse_args()
    version, min_geeklog, icon = package_metadata()
    payload = package_payload(icon)
    archive = args.output / f"{PLUGIN}_{version}_{min_geeklog}.zip"
    checksum = archive.with_name(archive.name + ".sha256")
    if not args.check:
        args.output.mkdir(parents=True, exist_ok=True)
        pending = archive.with_suffix(".zip.tmp")
        build(pending, payload)
        validate(pending, payload)
        pending.replace(archive)
    validate(archive, payload)
    digest = f"{hashlib.sha256(archive.read_bytes()).hexdigest()}  {archive.name}\n"
    if args.check:
        if checksum.read_text(encoding="ascii") != digest:
            raise ValueError("Archive SHA-256 sidecar differs")
    else:
        checksum.write_text(digest, encoding="ascii")
    print(digest, end="")


if __name__ == "__main__":
    main()
