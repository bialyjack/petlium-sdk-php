"""Publish only explicitly approved, checksum-verified Petlium PHP releases."""
import hashlib
import json
import re
import shutil
import subprocess
import sys
import tempfile
import zipfile
from pathlib import Path

REPO = "bialyjack/petlium-sdk"
ZIP = "petlium-php.zip"
MARKER = "php-publish.sha256"


def output(*args):
    return subprocess.check_output(args, text=True).strip()


def extract(work, tag, check=False):
    args = ["gh", "release", "download", "php/" + tag, "-R", REPO, "-D", work,
            "-p", ZIP, "-p", "SHA256SUMS"]
    if not check:
        args.extend(["-p", MARKER])
    subprocess.run(args, check=True)
    digest = hashlib.sha256((work / ZIP).read_bytes()).hexdigest()
    for file in (["SHA256SUMS"] if check else ["SHA256SUMS", MARKER]):
        if (work / file).read_text().strip() != digest + "  artifacts/" + ZIP:
            raise ValueError(f"{tag}: {file} mismatch")
    with zipfile.ZipFile(work / ZIP) as archive:
        for name in archive.namelist():
            if name not in ("LICENSE", "composer.json", "README.md", "src/") and not re.fullmatch(
                r"src/(?:[A-Za-z0-9_]+/)*(?:[A-Za-z0-9_]+\.php)?", name
            ):
                raise ValueError("Unexpected archive path")
        archive.extractall(work / "pkg")
    pkg = work / "pkg"
    if json.loads((pkg / "composer.json").read_text())["name"] != "petlium/sdk":
        raise ValueError("Wrong package")
    return pkg


def publish(tag, check):
    with tempfile.TemporaryDirectory() as folder:
        pkg = extract(Path(folder), tag, check)
        if check:
            print("Verified archive", tag)
            return
        shutil.rmtree("src")
        shutil.copytree(pkg, ".", dirs_exist_ok=True)
        subprocess.run(["git", "add", "src", "composer.json", "README.md", "LICENSE"], check=True)
        subprocess.run(["git", "-c", "user.name=github-actions", "-c",
                        "user.email=github-actions[bot]@users.noreply.github.com",
                        "commit", "--allow-empty", "-m", "Petlium PHP SDK " + tag], check=True)
        subprocess.run(["git", "tag", tag], check=True)
        subprocess.run(["git", "push", "--atomic", "origin", "HEAD:main", "refs/tags/" + tag], check=True)


def main():
    if len(sys.argv) == 2:
        if not re.fullmatch(r"v\d+\.\d+\.\d+", sys.argv[1]):
            raise ValueError("Invalid check tag")
        return publish(sys.argv[1], True)
    pages = json.loads(output("gh", "api", "--paginate", "--slurp", f"repos/{REPO}/releases?per_page=100"))
    existing = set(output("git", "tag").splitlines())
    pending = []
    for page in pages:
        for release in page:
            name = release["tag_name"]
            if release["draft"] or release["prerelease"] or not re.fullmatch(r"php/v[0-9]+\.[0-9]+\.[0-9]+", name):
                continue
            tag = name.removeprefix("php/")
            if tag not in existing and MARKER in {a["name"] for a in release["assets"]}:
                pending.append(tag)
    for tag in sorted(pending, key=lambda value: tuple(map(int, value[1:].split(".")))):
        publish(tag, False)


if __name__ == "__main__":
    main()
