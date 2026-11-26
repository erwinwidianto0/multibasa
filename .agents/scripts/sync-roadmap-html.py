#!/usr/bin/env python3
"""
Generate a self-contained, Craftsman (Anti-AI-Slop) interactive HTML progress
dashboard (roadmap.html) directly from .agents/ROADMAP-A-TO-Z.md.

Single Source of Truth:
  - [ ] Pending task
  - [~] In-progress task
  - [x] Completed task
"""

from __future__ import annotations

import datetime
import html
import json
import os
import re
import sys
from pathlib import Path


def parse_roadmap(md_text: str) -> dict:
    manifest: list[dict[str, str]] = []
    groups: list[dict] = []
    current_group: dict | None = None
    current_phase: dict | None = None

    in_manifest = False
    in_code_block = False

    for raw_line in md_text.splitlines():
        line = raw_line.rstrip()

        if line.strip().startswith("```"):
            in_code_block = not in_code_block
            continue
        if in_code_block:
            continue

        # Manifest table parsing
        if line.startswith("## Manifest Identitas Proyek"):
            in_manifest = True
            continue
        if in_manifest:
            if line.startswith("---"):
                in_manifest = False
                continue
            if line.startswith("|") and not line.startswith("| Parameter") and not line.startswith("| :---"):
                cols = [c.strip() for c in line.strip("|").split("|")]
                if len(cols) >= 3:
                    param = re.sub(r"\*\*", "", cols[0])
                    val = re.sub(r"`", "", cols[1])
                    example = re.sub(r"`", "", cols[2])
                    manifest.append({"param": param, "value": val, "example": example})
            continue

        # Section group header: ## Bagian N — Title (Fase X–Y)
        m_group = re.match(r"^##\s+(Bagian\s+\d+)\s+—\s+(.+)$", line)
        if m_group:
            current_group = {
                "id": m_group.group(1).lower().replace(" ", "-"),
                "label": m_group.group(1),
                "title": m_group.group(2).strip(),
                "phases": [],
            }
            groups.append(current_group)
            current_phase = None
            continue

        # Phase header: ### Fase A — Title
        m_phase = re.match(r"^###\s+Fase\s+([A-Z])\s+—\s+(.+)$", line)
        if m_phase and current_group is not None:
            current_phase = {
                "letter": m_phase.group(1),
                "title": m_phase.group(2).strip(),
                "skill": "",
                "meta": "",
                "scope": "monorepo",
                "tasks": [],
                "gate": "",
            }
            current_group["phases"].append(current_phase)
            continue

        if current_phase is None:
            continue

        # Skill / Ref / Scope metadata line
        if line.startswith("* **Skill:**"):
            meta_clean = re.sub(r"^\*\s+", "", line)
            current_phase["meta"] = meta_clean
            m_skill = re.search(r"\*\*Skill:\*\*\s*([^|]+)", line)
            if m_skill:
                current_phase["skill"] = m_skill.group(1).replace("`", "").strip()
            lower_line = (line + " " + current_phase["title"]).lower()
            if "laravel" in lower_line or "license-server" in lower_line:
                if "wp-" in lower_line or "plugin" in lower_line:
                    current_phase["scope"] = "both"
                else:
                    current_phase["scope"] = "laravel"
            elif "dist" in lower_line or "export" in lower_line or "launch" in lower_line or "publikasi" in lower_line:
                current_phase["scope"] = "release"
            else:
                current_phase["scope"] = "wordpress"
            continue

        # Gate verification line
        if line.startswith("* **Gate Verifikasi:**"):
            current_phase["gate"] = re.sub(r"^\*\s+\*\*Gate Verifikasi:\*\*\s*", "", line).strip()
            continue

        # Task checkbox line: * [ ] / * [~] / * [x]
        m_task = re.match(r"^\*\s+\[([ xX~])\]\s+(.+)$", line)
        if m_task:
            mark = m_task.group(1).lower()
            state = "done" if mark == "x" else ("active" if mark == "~" else "todo")
            current_phase["tasks"].append({
                "state": state,
                "text": m_task.group(2).strip(),
                "subitems": [],
            })
            continue

        # Indented sub-item line under the previous task (e.g. "  1. ..." or "  * ...")
        if current_phase["tasks"]:
            m_sub = re.match(r"^\s{2,}(?:\d+\.|\*|-)\s+(?:\[([ xX~])\]\s+)?(.+)$", line)
            if m_sub:
                sub_mark = (m_sub.group(1) or "").lower()
                sub_state = "done" if sub_mark == "x" else ("active" if sub_mark == "~" else ("todo" if sub_mark == " " else current_phase["tasks"][-1]["state"]))
                current_phase["tasks"][-1]["subitems"].append({
                    "state": sub_state,
                    "text": m_sub.group(2).strip(),
                })

    # Compute phase & overall stats
    total_tasks = 0
    done_tasks = 0
    active_tasks = 0
    done_phases = 0
    active_phases = 0
    all_phases = []

    for g in groups:
        g_total = 0
        g_done = 0
        for p in g["phases"]:
            pt = len(p["tasks"])
            pd = sum(1 for t in p["tasks"] if t["state"] == "done")
            pa = sum(1 for t in p["tasks"] if t["state"] == "active")
            p["total"] = pt
            p["done"] = pd
            p["active"] = pa
            p["pct"] = round((pd / pt) * 100) if pt else 0
            if pt > 0 and pd == pt:
                p["status"] = "done"
                done_phases += 1
            elif pd > 0 or pa > 0:
                p["status"] = "active"
                active_phases += 1
            else:
                p["status"] = "todo"
            total_tasks += pt
            done_tasks += pd
            active_tasks += pa
            g_total += pt
            g_done += pd
            all_phases.append(p)
        g["total"] = g_total
        g["done"] = g_done
        g["pct"] = round((g_done / g_total) * 100) if g_total else 0

    current_focus = next((p for p in all_phases if p["status"] == "active"), None)
    if current_focus is None:
        current_focus = next((p for p in all_phases if p["status"] == "todo"), None)

    return {
        "manifest": manifest,
        "groups": groups,
        "all_phases": all_phases,
        "stats": {
            "total_phases": len(all_phases),
            "done_phases": done_phases,
            "active_phases": active_phases,
            "total_tasks": total_tasks,
            "done_tasks": done_tasks,
            "active_tasks": active_tasks,
            "pct": round((done_tasks / total_tasks) * 100) if total_tasks else 0,
            "current_letter": current_focus["letter"] if current_focus else "Z",
            "current_title": current_focus["title"] if current_focus else "Selesai Semua Fase (A–Z)",
            "synced_at": datetime.datetime.now().strftime("%Y-%m-%d %H:%M:%S"),
        },
    }


def inline_md(text: str) -> str:
    """Safely render minimal inline markdown (`code`, **bold**, *italic*) to escaped HTML."""
    escaped = html.escape(text, quote=True)
    # Remove markdown links [label](url) -> clean label
    escaped = re.sub(r"\[([^\]]+)\]\([^)]+\)", r"\1", escaped)
    escaped = re.sub(r"`([^`]+)`", r"<code>\1</code>", escaped)
    escaped = re.sub(r"\*\*([^*]+)\*\*", r"<strong>\1</strong>", escaped)
    escaped = re.sub(r"\*([^*]+)\*", r"<em>\1</em>", escaped)
    return escaped


def render_html(data: dict) -> str:
    stats = data["stats"]
    manifest = data["manifest"]
    groups = data["groups"]
    all_phases = data["all_phases"]

    scope_labels = {
        "wordpress": ("WordPress Plugin", "scope-wp"),
        "laravel": ("Laravel Server", "scope-laravel"),
        "both": ("WP + Laravel", "scope-both"),
        "release": ("Release & Ops", "scope-release"),
        "monorepo": ("Monorepo", "scope-both"),
    }

    # Build A-Z visual navigator pills
    az_pills_html = []
    for p in all_phases:
        st = p["status"]
        az_pills_html.append(
            f'<a href="#fase-{p["letter"]}" class="az-pill is-{st}" '
            f'data-letter="{p["letter"]}" title="Fase {p["letter"]}: {html.escape(p["title"], quote=True)} ({p["done"]}/{p["total"]})">'
            f'<span class="az-letter">{p["letter"]}</span>'
            f'<span class="az-dot"></span>'
            f"</a>"
        )

    # Build manifest pills
    manifest_rows = []
    for m in manifest:
        is_tbd = m["value"].startswith("TBD")
        val_cls = "manifest-val is-tbd" if is_tbd else "manifest-val"
        display_val = m["value"] if not is_tbd else f'Belum diisi (cth: {m["example"]})'
        manifest_rows.append(
            f'<div class="manifest-item">'
            f'<span class="manifest-key">{html.escape(m["param"])}</span>'
            f'<span class="{val_cls}">{html.escape(display_val)}</span>'
            f"</div>"
        )

    # Build sections and phase cards
    sections_html = []
    for g in groups:
        cards_html = []
        for p in g["phases"]:
            st = p["status"]
            st_label = "Selesai" if st == "done" else ("Dikerjakan" if st == "active" else "Menunggu")
            sc_label, sc_cls = scope_labels.get(p["scope"], ("Monorepo", "scope-both"))

            tasks_li = []
            for t in p["tasks"]:
                ts = t["state"]
                if ts == "done":
                    icon = '<svg class="chk-icon is-done" viewBox="0 0 16 16" fill="none" aria-hidden="true"><rect x="1" y="1" width="14" height="14" rx="4" fill="#0F766E"/><path d="M4.5 8.2L7 10.6L11.5 5.6" stroke="#FFFFFF" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>'
                elif ts == "active":
                    icon = '<svg class="chk-icon is-active" viewBox="0 0 16 16" fill="none" aria-hidden="true"><rect x="1.25" y="1.25" width="13.5" height="13.5" rx="3.75" fill="#F0FDFA" stroke="#0F766E" stroke-width="1.5"/><circle cx="8" cy="8" r="3" fill="#0F766E"/></svg>'
                else:
                    icon = '<svg class="chk-icon is-todo" viewBox="0 0 16 16" fill="none" aria-hidden="true"><rect x="1.25" y="1.25" width="13.5" height="13.5" rx="3.75" fill="#FFFFFF" stroke="#CBD5E1" stroke-width="1.5"/></svg>'

                sub_html = ""
                if t.get("subitems"):
                    sub_lis = "".join(
                        f'<li class="task-subitem is-{s["state"]}">{inline_md(s["text"])}</li>'
                        for s in t["subitems"]
                    )
                    sub_count = len(t["subitems"])
                    sub_html = (
                        f'<details class="task-subdetails">'
                        f'<summary>Lihat {sub_count} rincian</summary>'
                        f'<ul class="task-sublist">{sub_lis}</ul>'
                        f'</details>'
                    )

                tasks_li.append(
                    f'<li class="task-row is-{ts}">'
                    f"{icon}"
                    f'<div class="task-body"><span class="task-text">{inline_md(t["text"])}</span>{sub_html}</div>'
                    f"</li>"
                )

            search_blob = html.escape(
                f'fase {p["letter"]} {p["title"]} {p["skill"]} {p["gate"]} '
                + " ".join(
                    t["text"] + " " + " ".join(s["text"] for s in t.get("subitems", []))
                    for t in p["tasks"]
                ),
                quote=True,
            ).lower()

            gate_block = ""
            if p["gate"]:
                gate_block = (
                    f'<div class="phase-gate">'
                    f'<span class="gate-label">Gate Verifikasi</span>'
                    f'<span class="gate-text">{inline_md(p["gate"])}</span>'
                    f"</div>"
                )

            skill_badge = (
                f'<span class="badge badge-skill">{html.escape(p["skill"])}</span>'
                if p["skill"]
                else ""
            )

            cards_html.append(
                f'<article id="fase-{p["letter"]}" class="phase-card is-{st}" '
                f'data-status="{st}" data-scope="{p["scope"]}" data-search="{search_blob}">'
                f'  <div class="phase-head">'
                f'    <div class="phase-id-wrap">'
                f'      <span class="phase-letter">{p["letter"]}</span>'
                f'      <div>'
                f'        <h3 class="phase-title">{html.escape(p["title"])}</h3>'
                f'        <div class="phase-badges">'
                f'          <span class="badge {sc_cls}">{sc_label}</span>'
                f"          {skill_badge}"
                f"        </div>"
                f"      </div>"
                f"    </div>"
                f'    <div class="phase-right">'
                f'      <span class="status-pill is-{st}">{st_label}</span>'
                f'      <span class="phase-count">{p["done"]}/{p["total"]}</span>'
                f"    </div>"
                f"  </div>"
                f'  <div class="phase-bar"><div class="phase-bar-fill" style="width:{p["pct"]}%"></div></div>'
                f'  <ul class="task-list">{"".join(tasks_li)}</ul>'
                f"  {gate_block}"
                f"</article>"
            )

        sections_html.append(
            f'<section class="stage-group" data-group="{g["id"]}">'
            f'  <div class="stage-header">'
            f'    <div>'
            f'      <span class="stage-kicker">{html.escape(g["label"])}</span>'
            f'      <h2 class="stage-title">{html.escape(g["title"])}</h2>'
            f"    </div>"
            f'    <div class="stage-progress">'
            f'      <span class="stage-stat">{g["done"]}/{g["total"]} tugas ({g["pct"]}%)</span>'
            f'      <div class="stage-bar"><div class="stage-bar-fill" style="width:{g["pct"]}%"></div></div>'
            f"    </div>"
            f"  </div>"
            f'  <div class="phase-grid">{"".join(cards_html)}</div>'
            f"</section>"
        )

    return f"""<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Roadmap A–Z — WordPress AI Translator &amp; Laravel License Monorepo</title>
  <style>
    :root {{
      --bg-canvas: #f8fafc;
      --bg-surface: #ffffff;
      --bg-subtle: #f1f5f9;
      --border: #e2e8f0;
      --border-strong: #cbd5e1;
      --ink-primary: #0f172a;
      --ink-secondary: #475569;
      --ink-muted: #64748b;
      --accent: #0f766e;
      --accent-hover: #115e59;
      --accent-soft: #f0fdfa;
      --accent-border: #99f6e4;
      --success: #15803d;
      --success-bg: #f0fdf4;
      --warning: #b45309;
      --warning-bg: #fffbeb;
      --radius-sm: 6px;
      --radius-md: 10px;
      --radius-lg: 14px;
      --shadow-sm: 0 1px 2px rgba(15, 23, 42, 0.04);
      --font-sans: -apple-system, BlinkMacSystemFont, "Segoe UI", Inter, Roboto, sans-serif;
      --font-mono: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
    }}

    * {{ box-sizing: border-box; }}
    html {{ scroll-behavior: smooth; }}
    body {{
      margin: 0;
      font-family: var(--font-sans);
      background: var(--bg-canvas);
      color: var(--ink-primary);
      line-height: 1.55;
      -webkit-font-smoothing: antialiased;
    }}

    .container {{
      max-width: 1180px;
      margin: 0 auto;
      padding: 28px 20px 64px;
    }}

    /* Top Bar */
    .topbar {{
      display: flex;
      flex-wrap: wrap;
      align-items: flex-start;
      justify-content: space-between;
      gap: 16px;
      margin-bottom: 24px;
    }}
    .brand-eyebrow {{
      display: inline-flex;
      align-items: center;
      gap: 6px;
      font-size: 12px;
      font-weight: 600;
      letter-spacing: 0.04em;
      text-transform: uppercase;
      color: var(--accent);
      background: var(--accent-soft);
      border: 1px solid var(--accent-border);
      padding: 3px 10px;
      border-radius: 999px;
      margin-bottom: 8px;
    }}
    h1 {{
      margin: 0;
      font-size: 26px;
      font-weight: 700;
      letter-spacing: -0.025em;
      color: var(--ink-primary);
    }}
    .subtitle {{
      margin: 4px 0 0;
      font-size: 14px;
      color: var(--ink-secondary);
    }}
    .sync-box {{
      display: flex;
      align-items: center;
      gap: 10px;
      background: var(--bg-surface);
      border: 1px solid var(--border);
      border-radius: var(--radius-md);
      padding: 10px 14px;
      font-size: 12.5px;
      color: var(--ink-secondary);
      box-shadow: var(--shadow-sm);
    }}
    .sync-time {{
      font-family: var(--font-mono);
      font-size: 12px;
      color: var(--ink-primary);
      font-variant-numeric: tabular-nums;
    }}
    .btn-ghost {{
      appearance: none;
      border: 1px solid var(--border-strong);
      background: var(--bg-surface);
      color: var(--ink-primary);
      font-size: 12px;
      font-weight: 600;
      padding: 6px 10px;
      border-radius: var(--radius-sm);
      cursor: pointer;
      transition: border-color 140ms, background 140ms;
    }}
    .btn-ghost:hover {{
      border-color: var(--accent);
      background: var(--accent-soft);
      color: var(--accent);
    }}
    .btn-ghost.is-on {{
      border-color: var(--accent);
      background: var(--accent);
      color: #ffffff;
    }}

    /* KPI Row */
    .kpi-grid {{
      display: grid;
      grid-template-columns: repeat(4, minmax(0, 1fr));
      gap: 12px;
      margin-bottom: 20px;
    }}
    .kpi-card {{
      background: var(--bg-surface);
      border: 1px solid var(--border);
      border-radius: var(--radius-md);
      padding: 16px 18px;
      box-shadow: var(--shadow-sm);
    }}
    .kpi-label {{
      font-size: 12px;
      font-weight: 500;
      color: var(--ink-muted);
      margin-bottom: 6px;
    }}
    .kpi-value {{
      font-size: 26px;
      font-weight: 700;
      letter-spacing: -0.02em;
      font-variant-numeric: tabular-nums;
      color: var(--ink-primary);
      line-height: 1.2;
    }}
    .kpi-sub {{
      margin-top: 6px;
      font-size: 12px;
      color: var(--ink-secondary);
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
    }}
    .overall-bar {{
      height: 7px;
      background: var(--bg-subtle);
      border-radius: 999px;
      overflow: hidden;
      margin-top: 10px;
    }}
    .overall-bar-fill {{
      height: 100%;
      background: var(--accent);
      border-radius: 999px;
      transition: width 260ms ease;
    }}

    /* A-Z Map Panel */
    .panel {{
      background: var(--bg-surface);
      border: 1px solid var(--border);
      border-radius: var(--radius-lg);
      padding: 18px 20px;
      margin-bottom: 20px;
      box-shadow: var(--shadow-sm);
    }}
    .panel-head {{
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      justify-content: space-between;
      gap: 12px;
      margin-bottom: 14px;
    }}
    .panel-title {{
      margin: 0;
      font-size: 14px;
      font-weight: 600;
      color: var(--ink-primary);
    }}
    .legend {{
      display: flex;
      align-items: center;
      gap: 14px;
      font-size: 12px;
      color: var(--ink-secondary);
    }}
    .legend-item {{
      display: inline-flex;
      align-items: center;
      gap: 6px;
    }}
    .dot {{
      width: 9px;
      height: 9px;
      border-radius: 999px;
      display: inline-block;
    }}
    .dot-done {{ background: var(--accent); }}
    .dot-active {{ background: #d97706; }}
    .dot-todo {{ background: #cbd5e1; }}

    .az-strip {{
      display: grid;
      grid-template-columns: repeat(13, minmax(0, 1fr));
      gap: 6px;
    }}
    .az-pill {{
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      gap: 4px;
      padding: 8px 4px;
      border-radius: var(--radius-sm);
      border: 1px solid var(--border);
      background: var(--bg-canvas);
      text-decoration: none;
      color: var(--ink-secondary);
      font-weight: 600;
      font-size: 13px;
      font-variant-numeric: tabular-nums;
      transition: transform 120ms, border-color 120ms, background 120ms;
    }}
    .az-pill:hover {{
      transform: translateY(-1px);
      border-color: var(--accent);
      color: var(--accent);
    }}
    .az-dot {{
      width: 6px;
      height: 6px;
      border-radius: 999px;
      background: #cbd5e1;
    }}
    .az-pill.is-done {{
      background: var(--accent);
      border-color: var(--accent);
      color: #ffffff;
    }}
    .az-pill.is-done .az-dot {{ background: #99f6e4; }}
    .az-pill.is-active {{
      background: var(--warning-bg);
      border-color: #f59e0b;
      color: var(--warning);
    }}
    .az-pill.is-active .az-dot {{ background: #d97706; }}

    /* Manifest Accordion */
    details.manifest-panel {{
      background: var(--bg-surface);
      border: 1px solid var(--border);
      border-radius: var(--radius-md);
      margin-bottom: 20px;
      box-shadow: var(--shadow-sm);
    }}
    details.manifest-panel summary {{
      cursor: pointer;
      padding: 13px 18px;
      font-size: 13.5px;
      font-weight: 600;
      color: var(--ink-primary);
      list-style: none;
      display: flex;
      align-items: center;
      justify-content: space-between;
    }}
    details.manifest-panel summary::-webkit-details-marker {{ display: none; }}
    .manifest-grid {{
      display: grid;
      grid-template-columns: repeat(3, minmax(0, 1fr));
      gap: 10px;
      padding: 0 18px 16px;
      border-top: 1px solid var(--border);
      padding-top: 14px;
    }}
    .manifest-item {{
      background: var(--bg-canvas);
      border: 1px solid var(--border);
      border-radius: var(--radius-sm);
      padding: 8px 10px;
      display: flex;
      flex-direction: column;
      gap: 2px;
    }}
    .manifest-key {{
      font-size: 11px;
      font-weight: 600;
      color: var(--ink-muted);
      text-transform: uppercase;
      letter-spacing: 0.03em;
    }}
    .manifest-val {{
      font-family: var(--font-mono);
      font-size: 12.5px;
      color: var(--ink-primary);
      word-break: break-word;
    }}
    .manifest-val.is-tbd {{ color: var(--ink-muted); font-family: var(--font-sans); font-size: 12px; }}

    /* Filters */
    .toolbar {{
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      justify-content: space-between;
      gap: 10px;
      margin-bottom: 22px;
      position: sticky;
      top: 0;
      z-index: 20;
      background: rgba(248, 250, 252, 0.94);
      backdrop-filter: blur(6px);
      padding: 10px 0;
      border-bottom: 1px solid var(--border);
    }}
    .filter-group {{
      display: flex;
      flex-wrap: wrap;
      gap: 6px;
    }}
    .filter-btn {{
      appearance: none;
      border: 1px solid var(--border);
      background: var(--bg-surface);
      color: var(--ink-secondary);
      font-size: 12.5px;
      font-weight: 600;
      padding: 6px 12px;
      border-radius: var(--radius-sm);
      cursor: pointer;
    }}
    .filter-btn:hover {{
      border-color: var(--border-strong);
      color: var(--ink-primary);
    }}
    .filter-btn.is-active {{
      background: var(--ink-primary);
      border-color: var(--ink-primary);
      color: #ffffff;
    }}
    .search-input {{
      border: 1px solid var(--border-strong);
      background: var(--bg-surface);
      color: var(--ink-primary);
      font-size: 13px;
      padding: 7px 12px;
      border-radius: var(--radius-sm);
      min-width: 240px;
      outline: none;
    }}
    .search-input:focus {{
      border-color: var(--accent);
      box-shadow: 0 0 0 3px rgba(15, 118, 110, 0.12);
    }}

    /* Stage Groups & Phase Cards */
    .stage-group {{
      margin-bottom: 32px;
    }}
    .stage-group.is-hidden {{ display: none; }}
    .stage-header {{
      display: flex;
      flex-wrap: wrap;
      align-items: flex-end;
      justify-content: space-between;
      gap: 12px;
      margin-bottom: 14px;
    }}
    .stage-kicker {{
      font-size: 11.5px;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: 0.05em;
      color: var(--accent);
    }}
    .stage-title {{
      margin: 2px 0 0;
      font-size: 18px;
      font-weight: 700;
      letter-spacing: -0.02em;
      color: var(--ink-primary);
    }}
    .stage-progress {{
      display: flex;
      flex-direction: column;
      align-items: flex-end;
      gap: 5px;
      min-width: 170px;
    }}
    .stage-stat {{
      font-size: 12px;
      font-weight: 600;
      color: var(--ink-secondary);
      font-variant-numeric: tabular-nums;
    }}
    .stage-bar {{
      width: 170px;
      height: 6px;
      background: var(--border);
      border-radius: 999px;
      overflow: hidden;
    }}
    .stage-bar-fill {{
      height: 100%;
      background: var(--accent);
      border-radius: 999px;
    }}

    .phase-grid {{
      display: grid;
      grid-template-columns: repeat(2, minmax(0, 1fr));
      gap: 14px;
    }}
    .phase-card {{
      background: var(--bg-surface);
      border: 1px solid var(--border);
      border-radius: var(--radius-md);
      padding: 16px 18px;
      display: flex;
      flex-direction: column;
      box-shadow: var(--shadow-sm);
      scroll-margin-top: 76px;
    }}
    .phase-card.is-hidden {{ display: none; }}
    .phase-card.is-done {{ border-color: var(--accent-border); }}
    .phase-card.is-active {{ border-color: #f59e0b; box-shadow: 0 0 0 2px rgba(245, 158, 11, 0.10); }}

    .phase-head {{
      display: flex;
      align-items: flex-start;
      justify-content: space-between;
      gap: 12px;
    }}
    .phase-id-wrap {{
      display: flex;
      align-items: flex-start;
      gap: 12px;
    }}
    .phase-letter {{
      flex: 0 0 34px;
      height: 34px;
      border-radius: 8px;
      background: var(--bg-subtle);
      border: 1px solid var(--border);
      color: var(--ink-primary);
      font-weight: 700;
      font-size: 15px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
    }}
    .phase-card.is-done .phase-letter {{
      background: var(--accent);
      border-color: var(--accent);
      color: #ffffff;
    }}
    .phase-card.is-active .phase-letter {{
      background: var(--warning-bg);
      border-color: #f59e0b;
      color: var(--warning);
    }}
    .phase-title {{
      margin: 0;
      font-size: 14.5px;
      font-weight: 650;
      color: var(--ink-primary);
      line-height: 1.35;
    }}
    .phase-badges {{
      display: flex;
      flex-wrap: wrap;
      gap: 5px;
      margin-top: 6px;
    }}
    .badge {{
      font-size: 11px;
      font-weight: 600;
      padding: 2px 7px;
      border-radius: 4px;
      border: 1px solid var(--border);
      background: var(--bg-subtle);
      color: var(--ink-secondary);
    }}
    .scope-wp {{ background: #eff6ff; border-color: #bfdbfe; color: #1d4ed8; }}
    .scope-laravel {{ background: #fef2f2; border-color: #fecaca; color: #b91c1c; }}
    .scope-both {{ background: var(--accent-soft); border-color: var(--accent-border); color: var(--accent); }}
    .scope-release {{ background: #f8fafc; border-color: var(--border-strong); color: var(--ink-primary); }}
    .badge-skill {{ font-family: var(--font-mono); font-size: 10.5px; }}

    .phase-right {{
      display: flex;
      flex-direction: column;
      align-items: flex-end;
      gap: 4px;
      flex-shrink: 0;
    }}
    .status-pill {{
      font-size: 11px;
      font-weight: 600;
      padding: 2px 8px;
      border-radius: 999px;
      background: var(--bg-subtle);
      color: var(--ink-muted);
    }}
    .status-pill.is-done {{ background: var(--success-bg); color: var(--success); }}
    .status-pill.is-active {{ background: var(--warning-bg); color: var(--warning); }}
    .phase-count {{
      font-family: var(--font-mono);
      font-size: 11.5px;
      color: var(--ink-muted);
      font-variant-numeric: tabular-nums;
    }}

    .phase-bar {{
      height: 4px;
      background: var(--bg-subtle);
      border-radius: 999px;
      overflow: hidden;
      margin: 12px 0;
    }}
    .phase-bar-fill {{
      height: 100%;
      background: var(--accent);
      border-radius: 999px;
    }}

    .task-list {{
      list-style: none;
      margin: 0;
      padding: 0;
      display: flex;
      flex-direction: column;
      gap: 8px;
      flex: 1;
    }}
    .task-row {{
      display: flex;
      align-items: flex-start;
      gap: 9px;
      font-size: 13px;
      color: var(--ink-secondary);
      line-height: 1.48;
    }}
    .task-row.is-done .task-text {{
      color: var(--ink-muted);
      text-decoration: line-through;
      text-decoration-color: #cbd5e1;
    }}
    .task-row.is-active .task-text {{
      color: var(--ink-primary);
      font-weight: 500;
    }}
    .task-body {{
      flex: 1;
      min-width: 0;
    }}
    .task-subdetails {{
      margin-top: 5px;
    }}
    .task-subdetails summary {{
      cursor: pointer;
      font-size: 11.5px;
      font-weight: 600;
      color: var(--accent);
      user-select: none;
      list-style: none;
    }}
    .task-subdetails summary::-webkit-details-marker {{
      display: none;
    }}
    .task-subdetails summary::before {{
      content: "▸ ";
    }}
    .task-subdetails[open] summary::before {{
      content: "▾ ";
    }}
    .task-sublist {{
      margin: 6px 0 2px;
      padding-left: 16px;
      display: flex;
      flex-direction: column;
      gap: 4px;
      font-size: 12px;
      color: var(--ink-secondary);
      border-left: 2px solid var(--border);
    }}
    .task-subitem {{
      line-height: 1.45;
    }}
    .task-subitem.is-done {{
      color: var(--ink-muted);
    }}
    .chk-icon {{
      width: 16px;
      height: 16px;
      flex: 0 0 16px;
      margin-top: 2px;
    }}
    code {{
      font-family: var(--font-mono);
      font-size: 11.5px;
      background: var(--bg-subtle);
      border: 1px solid var(--border);
      padding: 1px 4px;
      border-radius: 4px;
      color: var(--ink-primary);
    }}

    .phase-gate {{
      margin-top: 14px;
      padding-top: 10px;
      border-top: 1px dashed var(--border);
      display: flex;
      flex-direction: column;
      gap: 2px;
    }}
    .gate-label {{
      font-size: 10.5px;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: 0.04em;
      color: var(--accent);
    }}
    .gate-text {{
      font-size: 12px;
      color: var(--ink-secondary);
    }}

    .empty-state {{
      display: none;
      text-align: center;
      padding: 40px 20px;
      background: var(--bg-surface);
      border: 1px solid var(--border);
      border-radius: var(--radius-md);
      color: var(--ink-secondary);
      font-size: 14px;
    }}
    .empty-state.is-visible {{ display: block; }}

    footer {{
      margin-top: 24px;
      padding-top: 16px;
      border-top: 1px solid var(--border);
      font-size: 12px;
      color: var(--ink-muted);
      display: flex;
      flex-wrap: wrap;
      justify-content: space-between;
      gap: 8px;
    }}

    @media (max-width: 960px) {{
      .kpi-grid {{ grid-template-columns: repeat(2, minmax(0, 1fr)); }}
      .phase-grid {{ grid-template-columns: 1fr; }}
      .manifest-grid {{ grid-template-columns: repeat(2, minmax(0, 1fr)); }}
      .az-strip {{ grid-template-columns: repeat(9, minmax(0, 1fr)); }}
    }}
    @media (max-width: 560px) {{
      .kpi-grid {{ grid-template-columns: 1fr; }}
      .manifest-grid {{ grid-template-columns: 1fr; }}
      .az-strip {{ grid-template-columns: repeat(7, minmax(0, 1fr)); }}
      .search-input {{ width: 100%; min-width: 0; }}
    }}
  </style>
</head>
<body>
  <div class="container">
    <header class="topbar">
      <div>
        <span class="brand-eyebrow">Live Monorepo Progress Tracker</span>
        <h1>Roadmap A–Z: WP AI Translator &amp; Laravel License Server</h1>
        <p class="subtitle">Sinkronisasi otomatis dari <code>.agents/ROADMAP-A-TO-Z.md</code> setiap kali ada progres coding.</p>
      </div>
      <div class="sync-box">
        <div>
          <div style="font-size:11px;color:var(--ink-muted);">Terakhir Diperbarui</div>
          <div class="sync-time">{stats["synced_at"]}</div>
        </div>
        <button id="autoRefreshBtn" class="btn-ghost" type="button" title="Muat ulang halaman otomatis tiap 10 detik saat coding berjalan">Auto-Refresh: OFF</button>
      </div>
    </header>

    <section class="kpi-grid" aria-label="Ringkasan Progres">
      <div class="kpi-card">
        <div class="kpi-label">Progres Keseluruhan</div>
        <div class="kpi-value">{stats["pct"]}%</div>
        <div class="overall-bar"><div class="overall-bar-fill" style="width:{stats["pct"]}%"></div></div>
      </div>
      <div class="kpi-card">
        <div class="kpi-label">Fase Selesai (A–Z)</div>
        <div class="kpi-value">{stats["done_phases"]} / {stats["total_phases"]}</div>
        <div class="kpi-sub">Sedang berjalan: {stats["active_phases"]} fase</div>
      </div>
      <div class="kpi-card">
        <div class="kpi-label">Checklist Tugas</div>
        <div class="kpi-value">{stats["done_tasks"]} / {stats["total_tasks"]}</div>
        <div class="kpi-sub">Dalam pengerjaan: {stats["active_tasks"]} tugas</div>
      </div>
      <div class="kpi-card">
        <div class="kpi-label">Fokus Fase Saat Ini</div>
        <div class="kpi-value">Fase {stats["current_letter"]}</div>
        <div class="kpi-sub" title="{html.escape(stats["current_title"], quote=True)}">{html.escape(stats["current_title"])}</div>
      </div>
    </section>

    <section class="panel" aria-label="Peta Navigasi Fase A sampai Z">
      <div class="panel-head">
        <h2 class="panel-title">Peta Progres Fase A–Z (Klik huruf untuk lompat ke detail)</h2>
        <div class="legend">
          <span class="legend-item"><span class="dot dot-done"></span>Selesai</span>
          <span class="legend-item"><span class="dot dot-active"></span>Dikerjakan</span>
          <span class="legend-item"><span class="dot dot-todo"></span>Menunggu</span>
        </div>
      </div>
      <nav class="az-strip">{"".join(az_pills_html)}</nav>
    </section>

    <details class="manifest-panel">
      <summary>
        <span>Manifest Identitas Proyek (Sumber Kebenaran Monorepo)</span>
        <span style="font-size:12px;color:var(--ink-muted);font-weight:500;">Klik untuk buka/tutup</span>
      </summary>
      <div class="manifest-grid">{"".join(manifest_rows)}</div>
    </details>

    <div class="toolbar">
      <div class="filter-group" role="tablist" aria-label="Filter Fase">
        <button class="filter-btn is-active" data-filter="all" type="button">Semua (26)</button>
        <button class="filter-btn" data-filter="active" type="button">Dikerjakan</button>
        <button class="filter-btn" data-filter="todo" type="button">Menunggu</button>
        <button class="filter-btn" data-filter="done" type="button">Selesai</button>
        <button class="filter-btn" data-filter="wordpress" type="button">WordPress Plugin</button>
        <button class="filter-btn" data-filter="laravel" type="button">Laravel Server</button>
      </div>
      <input id="searchInput" class="search-input" type="search" placeholder="Cari fase, fitur, atau skill..." aria-label="Cari fase atau fitur" />
    </div>

    <main id="roadmapMain">
      {"".join(sections_html)}
      <div id="emptyState" class="empty-state">Tidak ada fase yang cocok dengan filter atau kata kunci pencarian.</div>
    </main>

    <footer>
      <span>Source of Truth: <code>.agents/ROADMAP-A-TO-Z.md</code> &rarr; auto-generated oleh <code>.agents/scripts/sync-roadmap-html.py</code></span>
      <span>Buka lokal via XAMPP: <code>http://localhost/ide/roadmap.html</code></span>
    </footer>
  </div>

  <script>
    (function () {{
      const buttons = document.querySelectorAll('.filter-btn');
      const cards = document.querySelectorAll('.phase-card');
      const groups = document.querySelectorAll('.stage-group');
      const searchInput = document.getElementById('searchInput');
      const emptyState = document.getElementById('emptyState');
      let activeFilter = 'all';

      function applyFilters() {{
        const q = (searchInput.value || '').trim().toLowerCase();
        let visibleCount = 0;

        cards.forEach((card) => {{
          const st = card.dataset.status;
          const sc = card.dataset.scope;
          const hay = card.dataset.search || '';
          const matchFilter =
            activeFilter === 'all' ||
            activeFilter === st ||
            (activeFilter === 'wordpress' && (sc === 'wordpress' || sc === 'both')) ||
            (activeFilter === 'laravel' && (sc === 'laravel' || sc === 'both'));
          const matchQuery = !q || hay.includes(q);
          const show = matchFilter && matchQuery;
          card.classList.toggle('is-hidden', !show);
          if (show) visibleCount++;
        }});

        groups.forEach((group) => {{
          const hasVisible = group.querySelector('.phase-card:not(.is-hidden)') !== null;
          group.classList.toggle('is-hidden', !hasVisible);
        }});

        emptyState.classList.toggle('is-visible', visibleCount === 0);
      }}

      buttons.forEach((btn) => {{
        btn.addEventListener('click', () => {{
          buttons.forEach((b) => b.classList.remove('is-active'));
          btn.classList.add('is-active');
          activeFilter = btn.dataset.filter || 'all';
          applyFilters();
        }});
      }});

      searchInput.addEventListener('input', applyFilters);

      // Optional live auto-refresh persisted in sessionStorage
      const refreshBtn = document.getElementById('autoRefreshBtn');
      let timer = null;
      function setAutoRefresh(enabled) {{
        sessionStorage.setItem('roadmap_auto_refresh', enabled ? '1' : '0');
        refreshBtn.classList.toggle('is-on', enabled);
        refreshBtn.textContent = enabled ? 'Auto-Refresh: ON (10s)' : 'Auto-Refresh: OFF';
        if (timer) clearInterval(timer);
        if (enabled) {{
          timer = setInterval(() => window.location.reload(), 10000);
        }}
      }}
      refreshBtn.addEventListener('click', () => {{
        const isOn = sessionStorage.getItem('roadmap_auto_refresh') === '1';
        setAutoRefresh(!isOn);
      }});
      if (sessionStorage.getItem('roadmap_auto_refresh') === '1') {{
        setAutoRefresh(true);
      }}
    }})();
  </script>
</body>
</html>
"""


def main() -> int:
    script_dir = Path(__file__).resolve().parent
    workspace_root = script_dir.parent.parent
    md_path = Path(sys.argv[1]) if len(sys.argv) > 1 else workspace_root / ".agents" / "ROADMAP-A-TO-Z.md"
    out_path = Path(sys.argv[2]) if len(sys.argv) > 2 else workspace_root / "roadmap.html"

    if not md_path.exists():
        print(f"ERROR: Roadmap markdown not found: {md_path}", file=sys.stderr)
        return 1

    data = parse_roadmap(md_path.read_text(encoding="utf-8"))
    html_out = render_html(data)
    out_path.write_text(html_out, encoding="utf-8")
    s = data["stats"]
    print(
        f"Synced {out_path} | Phases: {s['done_phases']}/{s['total_phases']} | "
        f"Tasks: {s['done_tasks']}/{s['total_tasks']} ({s['pct']}%) | Focus: Fase {s['current_letter']}"
    )
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
