#!/usr/bin/env python3
"""Сборка выпуска плагинов PetGo.

Для каждого плагина из order.txt читает «Version:» из главного файла, считает отпечаток файлов и
сравнивает с прошлым выпуском (manifest.json):
  * файлы изменились, а версия та же — ОШИБКА (поднимите версию), чтобы на сайте не было каши;
  * версия стала меньше — ОШИБКА;
  * ничего не изменилось — выпуск не создаётся.
Собирает архивы <slug>-<version>.zip (внутри — папка <slug>/), manifest.json и notes.md.
"""
import argparse, datetime, hashlib, json, os, re, sys, zipfile

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
SKIP = {".DS_Store", "Thumbs.db"}


def vkey(v):
    return [int(x) if x.isdigit() else x for x in re.split(r"[.\-]", v)]


def header(path, name):
    with open(path, encoding="utf-8") as f:
        head = f.read(8192)
    m = re.search(r"^[ \t/*#@]*" + name + r":\s*(.+)$", head, re.M)
    return m.group(1).strip() if m else ""


def files_of(d):
    out = []
    for base, dirs, files in os.walk(d):
        dirs[:] = sorted(x for x in dirs if not x.startswith("."))
        for f in sorted(files):
            if f in SKIP or f.startswith("."):
                continue
            full = os.path.join(base, f)
            out.append((os.path.relpath(full, d).replace(os.sep, "/"), full))
    return out


def tree_hash(d):
    h = hashlib.sha256()
    for rel, full in files_of(d):
        with open(full, "rb") as f:
            h.update(rel.encode() + b"\0" + hashlib.sha256(f.read()).digest())
    return h.hexdigest()


def changes_of(d):
    for n in ("CHANGES.txt", "CHANGES.md"):
        p = os.path.join(d, n)
        if os.path.exists(p):
            text = open(p, encoding="utf-8").read().strip()
            # первый блок: до следующего заголовка версии (строка без отступа после пустой строки, с номером версии)
            blocks = re.split(r"\n\s*\n(?=[^\s-].*\d+\.\d+)", text, maxsplit=1)
            return blocks[0].strip()[:4000]
    return ""


def main():
    ap = argparse.ArgumentParser()
    ap.add_argument("--prev", default="")
    ap.add_argument("--out", default="dist")
    ap.add_argument("--check", action="store_true", help="только проверить, без сборки")
    a = ap.parse_args()

    order = [l.strip() for l in open(os.path.join(ROOT, "order.txt"), encoding="utf-8") if l.strip() and not l.startswith("#")]
    prev = {}
    if a.prev and os.path.exists(a.prev):
        for p in json.load(open(a.prev, encoding="utf-8")).get("plugins", []):
            prev[p["slug"]] = p

    errors, plugins, changed = [], [], []
    for slug in order:
        d = os.path.join(ROOT, "plugins", slug)
        main_file = os.path.join(d, slug + ".php")
        if not os.path.exists(main_file):
            errors.append(f"{slug}: нет файла plugins/{slug}/{slug}.php")
            continue
        ver, name = header(main_file, "Version"), header(main_file, "Plugin Name") or slug
        if not re.match(r"^\d+(\.\d+){1,3}$", ver):
            errors.append(f"{slug}: в {slug}.php нет понятной строки «Version: 1.2.3»")
            continue
        th = tree_hash(d)
        old = prev.get(slug)
        if old:
            if vkey(ver) < vkey(old["version"]):
                errors.append(f"{name}: версия {ver} меньше уже выпущенной {old['version']}")
            elif ver == old["version"] and th != old.get("tree"):
                errors.append(f"{name}: файлы изменились, а версия осталась {ver} — поднимите Version в {slug}.php")
            elif ver != old["version"]:
                changed.append(f"{name} {old['version']} → {ver}")
        else:
            changed.append(f"{name} {ver} (новый)")
        plugins.append({"slug": slug, "dir": d, "file": f"{slug}/{slug}.php", "name": name, "version": ver, "tree": th})

    if errors:
        print("Выпуск остановлен:\n  - " + "\n  - ".join(errors), file=sys.stderr)
        sys.exit(1)

    gh_out = os.environ.get("GITHUB_OUTPUT")
    def put(k, v):
        if gh_out:
            with open(gh_out, "a", encoding="utf-8") as f:
                f.write(f"{k}={v}\n")

    if not changed:
        print("Новых версий нет — выпуск не нужен.")
        put("changed", "false")
        return
    print("Новые версии:\n  " + "\n  ".join(changed))
    if a.check:
        return

    os.makedirs(a.out, exist_ok=True)
    out_plugins = []
    for p in plugins:
        asset = f"{p['slug']}-{p['version']}.zip"
        zp = os.path.join(a.out, asset)
        with zipfile.ZipFile(zp, "w", zipfile.ZIP_DEFLATED) as z:
            for rel, full in files_of(p["dir"]):
                info = zipfile.ZipInfo(p["slug"] + "/" + rel, date_time=(2020, 1, 1, 0, 0, 0))
                info.external_attr = 0o644 << 16
                info.compress_type = zipfile.ZIP_DEFLATED
                z.writestr(info, open(full, "rb").read())
        sha = hashlib.sha256(open(zp, "rb").read()).hexdigest()
        out_plugins.append({"slug": p["slug"], "file": p["file"], "name": p["name"], "version": p["version"],
                            "asset": asset, "sha256": sha, "tree": p["tree"], "changes": changes_of(p["dir"])})

    now = datetime.datetime.now(datetime.timezone.utc) + datetime.timedelta(hours=5)  # Алматы
    tag = "petgo-" + now.strftime("%Y.%m.%d-%H%M%S")
    msg = (os.environ.get("COMMIT_MSG") or "").strip()
    notes = "Обновлено:\n" + "\n".join("• " + c for c in changed) + ("\n\n" + msg if msg else "")
    manifest = {"release": tag, "date": now.strftime("%Y-%m-%d %H:%M"), "notes": notes, "plugins": out_plugins}
    json.dump(manifest, open(os.path.join(a.out, "manifest.json"), "w", encoding="utf-8"), ensure_ascii=False, indent=1)
    open(os.path.join(a.out, "notes.md"), "w", encoding="utf-8").write(notes + "\n")
    title = "PetGo · " + ", ".join(changed)
    put("changed", "true")
    put("tag", tag)
    put("title", title[:200].replace("\n", " "))
    print("Выпуск", tag, "готов в", a.out)


if __name__ == "__main__":
    main()
