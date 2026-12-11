#!/usr/bin/env python3
"""Open every back-office page in a real browser and record what breaks.

Signs in as an administrator, visits each GET page without route parameters
(taken from the route snapshot, data endpoints and downloads excluded), and
records per page: HTTP status, JavaScript console errors, uncaught page errors
and same-origin requests that failed (missing scripts, styles, images).
Run it before and after a change and compare the two JSON files.

Usage:
  python3 tools/upgrade/crawl.py http://127.0.0.1:8085 admin 12345678 out.json [--rtl] [--dark]
  python3 tools/upgrade/crawl.py --compare before.json after.json
"""
import json
import pathlib
import re
import sys

ROUTES = pathlib.Path(__file__).resolve().parents[2] / "tests/Arzware/golden/routes.json"
SKIP = re.compile(r"(datatable|ajax|get-list|select2|records|/pdf|/print|delete|re-open|^install|^update|^migrate|"
                  r"switch|logout|clear_cache|^_debugbar|^_ignition|^telescope|^sanctum|^api/|getimage|noimage|^fevicon|^tenancy|"
                  r"verify-email|confirm-password|reset-password|forgot-password|^register$|^login$|"
                  r"cash-in-hand|generate/barcode|get_service)")


def pages():
    for r in json.loads(ROUTES.read_text()):
        uri = r["uri"]
        if "GET" in r["method"] and "{" not in uri and not SKIP.search(uri) and uri != "/":
            yield "/" + uri


def crawl(base, user, password, out, rtl=False, dark=False):
    from playwright.sync_api import sync_playwright
    report = {}
    with sync_playwright() as p:
        browser = p.chromium.launch()
        ctx = browser.new_context(viewport={"width": 1440, "height": 900})
        page = ctx.new_page()
        page.goto(f"{base}/login")
        page.fill("#username", user)
        page.fill("#password", password)
        page.click("#loginForm button[type=submit]")
        page.wait_for_url(re.compile(r".*/dashboard.*"), timeout=20000)
        if rtl:
            page.goto(f"{base}/language/switch/3")
        if dark:
            page.goto(f"{base}/theme/switch/dark-theme")
        for path in pages():
            errors, failed = [], []
            page.on("console", h1 := (lambda m: errors.append(m.text[:200]) if m.type == "error" else None))
            page.on("pageerror", h2 := (lambda e: errors.append("pageerror: " + str(e)[:200])))
            page.on("requestfailed", h3 := (lambda r: failed.append(r.url) if r.url.startswith(base) else None))
            page.on("response", h4 := (lambda r: failed.append(f"{r.status} {r.url}") if r.url.startswith(base) and r.status >= 400 and r.request.resource_type in ("script", "stylesheet", "image", "font") else None))
            try:
                resp = page.goto(base + path, wait_until="networkidle", timeout=30000)
                status = resp.status if resp else None
            except Exception as e:  # noqa: BLE001
                status, errors = None, errors + ["navigation: " + str(e)[:200]]
            for ev, h in (("console", h1), ("pageerror", h2), ("requestfailed", h3), ("response", h4)):
                page.remove_listener(ev, h)
            report[path] = {"status": status, "console_errors": sorted(set(errors)), "failed_requests": sorted(set(failed))}
        browser.close()
    pathlib.Path(out).write_text(json.dumps(report, indent=1, ensure_ascii=False))
    bad = {k: v for k, v in report.items() if v["console_errors"] or v["failed_requests"] or v["status"] != 200}
    print(f"{len(report)} pages, {len(bad)} with errors, missing files or a non-200 status -> {out}")


def compare(before, after):
    b, a = json.loads(pathlib.Path(before).read_text()), json.loads(pathlib.Path(after).read_text())
    regressions = []
    for path in sorted(set(b) | set(a)):
        x, y = b.get(path, {}), a.get(path, {})
        if x.get("status") != y.get("status"):
            regressions.append(f"{path}: status {x.get('status')} -> {y.get('status')}")
        for key in ("console_errors", "failed_requests"):
            new = set(y.get(key, [])) - set(x.get(key, []))
            if new:
                regressions.append(f"{path}: new {key}: {sorted(new)}")
    print("\n".join(regressions) if regressions else f"No regressions across {len(a)} pages.")
    return 1 if regressions else 0


if __name__ == "__main__":
    if len(sys.argv) == 4 and sys.argv[1] == "--compare":
        sys.exit(compare(sys.argv[2], sys.argv[3]))
    if len(sys.argv) < 5:
        sys.exit(__doc__)
    crawl(*sys.argv[1:5], rtl="--rtl" in sys.argv, dark="--dark" in sys.argv)
