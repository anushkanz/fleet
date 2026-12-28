#!/usr/bin/env python3
"""Wrap staff-app UI strings with t() so they can be translated."""
from __future__ import annotations

import pathlib
import re

root = pathlib.Path(__file__).resolve().parents[1]
skip = {"layout.tsx", "i18n-provider.tsx"}
attr = re.compile(r"\b(label|title|placeholder|aria-label)=(['\"])([^'\"]+)\2")
jsx = re.compile(r">([A-Za-z][^<>{}]*)<")


def quote(text: str) -> str:
    return "'" + text.replace("\\", "\\\\").replace("'", "\\'") + "'"


def wrap_file(path: pathlib.Path) -> bool:
    if path.name in skip:
        return False
    original = path.read_text()
    text = original
    client = "'use client'" in text

    def jsx_repl(match: re.Match[str]) -> str:
        body = match.group(1)
        compact = " ".join(body.split())
        if compact.startswith("t("):
            return match.group(0)
        return ">{t(" + quote(compact) + ")}<"

    def attr_repl(match: re.Match[str]) -> str:
        name, value = match.group(1), match.group(3)
        if value.startswith("t(") or not re.search(r"[A-Za-z]", value):
            return match.group(0)
        return name + "={t(" + quote(value) + ")}"

    text = jsx.sub(jsx_repl, text)
    text = attr.sub(attr_repl, text)
    if "{t(" not in text:
        return False

    if client:
        if "useT" not in text:
            text = text.replace(
                "'use client';\n",
                "'use client';\n\nimport { useT } from '@/app/i18n-provider';\n",
                1,
            )
        text = inject_client(text)
    else:
        if "getTranslator" not in text:
            text = "import { getTranslator } from '@/lib/i18n';\n" + text
        text = inject_server(text)

    path.write_text(text)
    return True


def inject_client(text: str) -> str:
    def repl(match: re.Match[str]) -> str:
        start = match.end()
        window = text[start : start + 80]
        if "const t = useT()" in window:
            return match.group(0)
        return match.group(0) + "\n  const t = useT();"

    return re.sub(
        r"export (?:default )?function \w+\([^)]*\) \{",
        repl,
        text,
    )


def inject_server(text: str) -> str:
    text = text.replace("export default function ", "export default async function ")
    text = text.replace("export function ", "export async function ")

    def repl(match: re.Match[str]) -> str:
        start = match.end()
        window = text[start : start + 120]
        if "const t = await getTranslator()" in window:
            return match.group(0)
        return match.group(0) + "\n  const t = await getTranslator();"

    return re.sub(
        r"export (?:default )?async function \w+\([^)]*\) \{",
        repl,
        text,
    )


def main() -> None:
    changed = 0
    for path in sorted((root / "app").rglob("*.tsx")):
        if wrap_file(path):
            changed += 1
            print(path.relative_to(root))
    print(f"updated {changed} files")


if __name__ == "__main__":
    main()
