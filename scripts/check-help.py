#!/usr/bin/env python3
"""Validate help articles and fail when a staff screen has no article."""
from __future__ import annotations

import json
import pathlib
import re
import sys

root = pathlib.Path(__file__).resolve().parents[1]
help_dir = root / "docs/help"
schema_path = help_dir / "schema.json"
app_dir = root / "admin/apps/admin/app"
menu_path = root / "admin/apps/admin/lib/menu.ts"
id_pattern = re.compile(r"^[a-z0-9]+(?:-[a-z0-9]+)*$")
screen_pattern = re.compile(r"^/")


def fail(messages: list[str]) -> None:
    print("\n".join(messages))
    sys.exit(1)


def load_json(path: pathlib.Path) -> object:
    try:
        return json.loads(path.read_text())
    except json.JSONDecodeError as error:
        fail([f"{path.relative_to(root)}: invalid JSON ({error})"])
        raise


def validate_article(path: pathlib.Path, data: object) -> list[str]:
    relative = str(path.relative_to(root))
    errors: list[str] = []
    if not isinstance(data, dict):
        return [f"{relative}: article must be an object"]

    extra = sorted(set(data) - {"id", "title", "summary", "screens", "body"})
    if extra:
        errors.append(f"{relative}: unexpected fields {', '.join(extra)}")

    for key in ("id", "title", "summary", "body"):
        value = data.get(key)
        if not isinstance(value, str) or value.strip() == "":
            errors.append(f"{relative}: {key} must be a non-empty string")

    article_id = data.get("id")
    if isinstance(article_id, str) and not id_pattern.match(article_id):
        errors.append(f"{relative}: id must be lowercase words joined by hyphens")
    if isinstance(article_id, str) and path.stem != article_id:
        errors.append(f"{relative}: file name must match id")

    screens = data.get("screens")
    if not isinstance(screens, list) or not screens:
        errors.append(f"{relative}: screens must be a non-empty array")
    else:
        seen: set[str] = set()
        for screen in screens:
            if not isinstance(screen, str) or not screen_pattern.match(screen):
                errors.append(f"{relative}: each screen must be a path starting with /")
                continue
            if screen in seen:
                errors.append(f"{relative}: duplicate screen {screen}")
            seen.add(screen)

    return errors


def page_route(page: pathlib.Path) -> str:
    parts = [part for part in page.relative_to(app_dir).parts[:-1] if not (part.startswith("(") and part.endswith(")"))]
    if not parts:
        return "/"
    mapped = []
    for part in parts:
        if part == "[id]":
            mapped.append("{id}")
        elif part.startswith("[") and part.endswith("]"):
            mapped.append("{" + part[1:-1] + "}")
        else:
            mapped.append(part)
    return "/" + "/".join(mapped)


def discovered_screens() -> set[str]:
    screens: set[str] = set()
    section_route = False
    for page in app_dir.rglob("page.tsx"):
        route = page_route(page)
        if route == "/{section}":
            section_route = True
            continue
        screens.add(route)

    if section_route:
        menu = menu_path.read_text()
        for href in re.findall(r"href: '(/[^']*)'", menu):
            screens.add(href)

    return screens


def main() -> None:
    errors: list[str] = []
    if not schema_path.is_file():
        fail(["docs/help/schema.json is missing"])

    schema = load_json(schema_path)
    if not isinstance(schema, dict) or schema.get("type") != "object":
        errors.append("docs/help/schema.json: schema must describe an object")

    articles: dict[str, dict] = {}
    screen_owner: dict[str, str] = {}
    for path in sorted(help_dir.glob("*.json")):
        if path.name == "schema.json":
            continue
        data = load_json(path)
        errors.extend(validate_article(path, data))
        if not isinstance(data, dict) or not isinstance(data.get("id"), str):
            continue
        article_id = data["id"]
        if article_id in articles:
            errors.append(f"docs/help/{path.name}: duplicate article id {article_id}")
        articles[article_id] = data
        for screen in data.get("screens") or []:
            if not isinstance(screen, str):
                continue
            if screen in screen_owner:
                errors.append(f"{screen} is listed in both {screen_owner[screen]} and {article_id}")
            screen_owner[screen] = article_id

    if not articles:
        errors.append("docs/help has no articles")

    for locale in ("si", "ta"):
        locale_dir = help_dir / locale
        for article_id, english in articles.items():
            path = locale_dir / f"{article_id}.json"
            if not path.is_file():
                errors.append(f"docs/help/{locale}/{article_id}.json is missing")
                continue
            data = load_json(path)
            errors.extend(validate_article(path, data))
            if not isinstance(data, dict):
                continue
            if data.get("id") != article_id:
                errors.append(f"docs/help/{locale}/{article_id}.json: id must match the English article")
            if data.get("screens") != english.get("screens"):
                errors.append(f"docs/help/{locale}/{article_id}.json: screens must match the English article")

    for screen in sorted(discovered_screens()):
        if screen not in screen_owner:
            errors.append(f"{screen} has no help article")

    if errors:
        fail(errors)

    print("help ok")


if __name__ == "__main__":
    main()
