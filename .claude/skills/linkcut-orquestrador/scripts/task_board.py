#!/usr/bin/env python3
"""Build the linkcut task board from the plan files.

Sources (read only):
  docs/decisoes/README.md        decisions table (number, title, status, plan link)
  docs/planos/README.md          "Fila da rotina" line (queue order) and the backlog table (modules without spec)
  docs/planos/<module>/03-tarefas.md   task headings "## Tn ..." with a status mark
  docs/decisoes/NNNN-*.md        "- [ ] **Pn — ...**" steps when the decision has no 03-tarefas.md

Task status marks in a heading: ✅ done · 🔄 in progress · ⛔ blocked · anything else = to do.

Outputs: docs/planos/quadro.md (read on GitHub) and docs/planos/quadro.html (published as the board artifact).
Run from the repository root: python3 .claude/skills/linkcut-orquestrador/scripts/task_board.py
"""
from __future__ import annotations

import html
import json
import re
from datetime import datetime, timezone, timedelta
from pathlib import Path

ROOT = Path(__file__).resolve().parents[4]
DECISIONS = ROOT / "docs/decisoes"
PLANS = ROOT / "docs/planos"
TEMPLATE = Path(__file__).with_name("task_board.html")

ROW = re.compile(r"^\| \[(\d{4})\]\(([^)]+)\) \| (.+?) \| ([^|]+?) \| (.*)\|\s*$")
PLAN_LINK = re.compile(r"\(\.\./planos/([^/)]+)/03-tarefas\.md\)")
TASK_HEAD = re.compile(r"^## (T\d+[a-z]?)\b[\s.—:-]*(.*)$")
STEP = re.compile(r"^- \[( |x)\] \*\*(P\d+) — (.+?)\*\*")
DAYS = re.compile(r"~?(\d+(?:,\d+)?) dias?")
DONE_INFO = re.compile(r"✅\s*\(([^)]*)\)")


def clean(text: str) -> str:
    text = DONE_INFO.sub("", text)
    text = re.sub(r"\s*·?\s*🤖\s*Cursor(?:\s*\([^)]*\))?", "", text)
    text = re.sub(r"[✅🔄⛔⏳🤖]", "", text)
    text = re.sub(r"\s*·\s*~?\d+(?:,\d+)? dias?\b.*$", "", text)
    text = re.sub(r"\s*\((?:backend|frontend|orquestrador)[^)]*\)\s*$", "", text)
    text = text.replace("`", "").strip(" ·.-—")
    return re.sub(r"\s{2,}", " ", text)


def status_of(text: str) -> str:
    if "✅" in text:
        return "done"
    if "🔄" in text:
        return "doing"
    if "⛔" in text:
        return "blocked"
    if "🤖" in text:
        return "cursor"
    return "todo"


def parse_tasks(path: Path) -> list[dict]:
    tasks = []
    for line in path.read_text(encoding="utf-8").splitlines():
        m = TASK_HEAD.match(line)
        if not m:
            continue
        rest = m.group(2)
        days = DAYS.search(rest)
        info = DONE_INFO.search(rest)
        tasks.append({
            "id": m.group(1),
            "title": clean(rest),
            "status": status_of(rest),
            "days": float(days.group(1).replace(",", ".")) if days else None,
            "info": info.group(1).replace("`", "") if info else "",
        })
    return tasks


def parse_steps(path: Path) -> list[dict]:
    steps = []
    for line in path.read_text(encoding="utf-8").splitlines():
        m = STEP.match(line)
        if m:
            steps.append({"id": m.group(2), "title": clean(m.group(3)),
                          "status": "done" if m.group(1) == "x" else "todo", "days": None, "info": ""})
    return steps


def short_title(text: str) -> str:
    text = re.sub(r"\s*\(\[plano\].*?\)", "", text)
    text = re.sub(r"\[([^\]]+)\]\([^)]+\)", r"\1", text).replace("`", "")
    text = re.split(r"[:;(]", text)[0].strip()
    return text if len(text) <= 64 else text[:61].rsplit(" ", 1)[0] + "…"


def load() -> dict:
    panel = (PLANS / "README.md").read_text(encoding="utf-8")
    queue_match = re.search(r"\*\*Fila da rotina:\*\*\s*([0-9 →]+)", panel)
    queue = re.findall(r"\d{4}", queue_match.group(1)) if queue_match else []

    decisions = []
    for line in (DECISIONS / "README.md").read_text(encoding="utf-8").splitlines():
        m = ROW.match(line)
        if not m:
            continue
        number, file, title, status = m.group(1), m.group(2), m.group(3), m.group(4).strip()
        plan = PLAN_LINK.search(title)
        if plan and (PLANS / plan.group(1) / "03-tarefas.md").exists():
            tasks, source = parse_tasks(PLANS / plan.group(1) / "03-tarefas.md"), f"docs/planos/{plan.group(1)}/03-tarefas.md"
        else:
            tasks, source = parse_steps(DECISIONS / file), f"docs/decisoes/{file}"
        if status.startswith("Aplicado"):
            for task in tasks:
                task["status"] = "done"
            if not tasks:
                tasks = [{"id": "—", "title": "decisão aplicada", "status": "done", "days": None, "info": ""}]
        decisions.append({
            "number": number, "title": short_title(title), "status": status, "source": source,
            "queue": queue.index(number) if number in queue else (-1 if status.startswith("Aplicado") else 99),
            "tasks": tasks,
        })

    ideas = []
    for line in panel.splitlines():
        cells = [c.strip() for c in line.strip().strip("|").split("|")]
        if len(cells) >= 8 and cells[0].isdigit() and "ideia" in cells[6]:
            ideas.append({"number": cells[0], "title": cells[1], "effort": cells[4], "wave": cells[6].split("·")[-1].strip()})

    decisions.sort(key=lambda d: (d["queue"], d["number"]))
    next_task = None
    for decision in decisions:
        if decision["queue"] < 0:
            continue
        pending = [t for t in decision["tasks"] if t["status"] in ("todo", "doing")]
        if pending:
            next_task = {"decision": decision["number"], "id": pending[0]["id"]}
            break

    brt = timezone(timedelta(hours=-3))
    return {"generated": datetime.now(brt).strftime("%d/%m/%Y %H:%M"), "queue": queue,
            "decisions": decisions, "ideas": ideas, "next": next_task}


def to_markdown(board: dict) -> str:
    tasks = [(d, t) for d in board["decisions"] for t in d["tasks"]]
    count = {s: sum(1 for _, t in tasks if t["status"] == s) for s in ("todo", "doing", "blocked", "cursor", "done")}
    nxt = board["next"]
    out = [
        "# Quadro de tarefas",
        "",
        f"Gerado em {board['generated']} (Brasília) a partir dos `03-tarefas.md` e das decisões. Não edite à mão: a rotina",
        "regenera a cada disparo com `python3 .claude/skills/linkcut-orquestrador/scripts/task_board.py`.",
        "",
        f"**A fazer {count['todo']} · em execução {count['doing']} · bloqueadas {count['blocked']} · com o Cursor {count['cursor']} · feitas {count['done']}**",
        f"Próxima: **{nxt['decision']} {nxt['id']}**" if nxt else "Próxima: nada executável na fila.",
        f"Fila da rotina: {' → '.join(board['queue'])}",
        "",
        "| Decisão | Status | Feitas | Tarefas (✅ feita · 🔄 em execução · ⛔ bloqueada · 🤖 com o Cursor · ⏳ a fazer) |",
        "|---|---|---|---|",
    ]
    mark = {"done": "✅", "doing": "🔄", "blocked": "⛔", "cursor": "🤖", "todo": "⏳"}
    for d in board["decisions"]:
        done = sum(1 for t in d["tasks"] if t["status"] == "done")
        items = " · ".join(f"{mark[t['status']]} {t['id']} {t['title']}" for t in d["tasks"])
        out.append(f"| {d['number']} {d['title']} | {d['status']} | {done}/{len(d['tasks'])} | {items} |")
    out += ["", "## Ainda sem spec (backlog do painel)", "", "| # | Módulo | Esforço | Onda |", "|---|---|---|---|"]
    out += [f"| {i['number']} | {i['title']} | {i['effort']} | {i['wave']} |" for i in board["ideas"]]
    return "\n".join(out) + "\n"


def main() -> None:
    board = load()
    (PLANS / "quadro.md").write_text(to_markdown(board), encoding="utf-8")
    data = json.dumps(board, ensure_ascii=False).replace("</", "<\\/")
    page = TEMPLATE.read_text(encoding="utf-8").replace("/*BOARD_DATA*/null", data)
    (PLANS / "quadro.html").write_text(page, encoding="utf-8")
    total = sum(len(d["tasks"]) for d in board["decisions"])
    print(f"board: {len(board['decisions'])} decisions, {total} tasks, next={board['next']}")


if __name__ == "__main__":
    main()
