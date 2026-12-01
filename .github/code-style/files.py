import os
import stat
import subprocess
import sys
from pathlib import Path
from zipfile import ZIP_DEFLATED, ZipFile


FORMATTERS = ("composer", "rector", "pint", "lint", "format")


def git_records(*args):
    output = subprocess.check_output(["git", *args])
    return os.fsdecode(output).rstrip("\0").split("\0") if output else []


def tracked_files():
    files = set()
    for entry in git_records("ls-files", "--stage", "-z"):
        metadata, path = entry.split("\t", 1)
        mode, _, stage = metadata.split()
        if mode in {"100644", "100755"} and stage == "0":
            files.add(path)
    return files


def allowed_path(formatter, path):
    parts = path.split("/")
    if "\\" in path or any(not part or part.startswith(".") for part in parts):
        return False
    if formatter == "composer":
        return path == "composer.json"
    if formatter in {"rector", "pint"}:
        return path == "rector.php" or (
            parts[0] in {"src", "tests", "workbench"} and path.endswith(".php")
        )
    return path == "biome.json" or (
        parts[0] in {"resources", "src", "workbench"}
        and parts[-1] != "composer.json"
        and path.endswith(".json")
    )


def checked_path(formatter, path, tracked):
    target = Path(path)
    if (
        path not in tracked
        or not allowed_path(formatter, path)
        or not target.is_file()
        or target.resolve() != Path.cwd() / target
    ):
        raise ValueError(f"{formatter}: unexpected file {path!r}")
    return target


def collect(formatter, directory, tracked):
    paths = git_records("diff", "--name-only", "--no-renames", "--diff-filter=M", "-z", "HEAD")
    files = [checked_path(formatter, path, tracked) for path in paths if allowed_path(formatter, path)]
    if files:
        with ZipFile(directory / f"fixes-{formatter}.zip", "w", ZIP_DEFLATED) as archive:
            for path in files:
                archive.write(path)
    print(f"[FIX] {formatter}: collected {len(files)} file(s), excluded {len(paths) - len(files)}")


def apply(directory, tracked):
    archives = {f"fixes-{formatter}.zip": formatter for formatter in FORMATTERS}
    for path in directory.iterdir():
        if path.name not in archives or path.is_symlink() or not path.is_file():
            raise ValueError(f"unexpected artifact {path.name!r}")

    changes = {}
    # Apply Pint after Rector and formatting after lint when both changed a file.
    for name, formatter in archives.items():
        if not (directory / name).is_file():
            continue
        with ZipFile(directory / name) as archive:
            seen = set()
            for entry in archive.infolist():
                path = entry.orig_filename
                if path in seen or not stat.S_ISREG(entry.external_attr >> 16):
                    raise ValueError(f"{name}: invalid ZIP entry {path!r}")
                seen.add(path)
                target = checked_path(formatter, path, tracked)
                changes[target] = archive.read(entry)
            print(f"[FIX] {name}: validated {len(seen)} file(s)")

    for target, contents in changes.items():
        target.write_bytes(contents)
    print(f"[FIX] Applied {len(changes)} file(s)")


if __name__ == "__main__":
    try:
        operation, directory, *formatters = sys.argv[1:]
        if operation == "apply" and not formatters:
            apply(Path(directory), tracked_files())
        elif operation == "collect" and len(formatters) == 1 and formatters[0] in FORMATTERS:
            collect(formatters[0], Path(directory), tracked_files())
        else:
            raise ValueError("expected apply <directory> or collect <directory> <formatter>")
    except Exception as error:
        sys.exit(f"[FIX] {error}")
