"""On-site SEO audit: crawls every public page and fails on anything Google would flag.
Usage: python3 seo_audit.py [base_url]   (exit code 1 if any check fails)"""
import re, sys, json, html, urllib.request, urllib.error, urllib.parse, io

B = (sys.argv[1] if len(sys.argv) > 1 else "http://127.0.0.1:8123").rstrip("/")
fails, passes = [], 0

def check(cond, msg):
    global passes
    if cond: passes += 1
    else: fails.append(msg); print("FAIL", msg)

def get(path):
    url = path if path.startswith("http") else B + path
    try:
        r = urllib.request.urlopen(urllib.request.Request(url, headers={"User-Agent": "seo-audit"}))
        return r.status, r.read().decode("utf-8", "replace"), dict(r.headers)
    except urllib.error.HTTPError as e:
        return e.code, e.read().decode("utf-8", "replace"), dict(e.headers)

def meta(h, attr, name):
    m = re.search(r'<meta %s="%s" content="([^"]*)"' % (attr, re.escape(name)), h)
    return html.unescape(m.group(1)) if m else None

# Pages from the sitemap
c, sm, hd = get("/sitemap.xml")
check(c == 200 and "<urlset" in sm, "sitemap.xml loads")
urls = [html.unescape(u) for u in re.findall(r"<loc>([^<]+)</loc>", sm)]
check(len(urls) >= 13, f"sitemap lists all public pages ({len(urls)})")
c, rb, _ = get("/robots.txt")
check(c == 200 and "Sitemap: " in rb and "Disallow: /admin" in rb and not re.search(r"^Disallow: /\s*$", rb, re.M), "robots.txt allows the site, blocks private areas, names the sitemap")

titles, descs, internal = {}, {}, set()
for u in urls:
    path = urllib.parse.urlparse(u)
    p = path.path + (("?" + path.query) if path.query else "")
    c, h, hd = get(p)
    check(c == 200, f"{p}: loads (200)")
    if c != 200: continue
    t = re.findall(r"<title>(.*?)</title>", h, re.S)
    check(len(t) == 1, f"{p}: exactly one <title>")
    t = html.unescape(t[0]).strip() if t else ""
    check(25 <= len(t) <= 65, f"{p}: title length {len(t)} (25-65): {t}")
    titles.setdefault(t, []).append(p)
    d = meta(h, "name", "description") or ""
    check(70 <= len(d) <= 165, f"{p}: description length {len(d)} (70-165)")
    descs.setdefault(d, []).append(p)
    rob = meta(h, "name", "robots") or ""
    check(rob.startswith("index") and "noindex" not in (hd.get("X-Robots-Tag") or ""), f"{p}: indexable")
    can = re.search(r'<link rel="canonical" href="([^"]+)"', h)
    check(can is not None and html.unescape(can.group(1)) == u, f"{p}: canonical points to itself")
    check('<html lang="en-US">' in h, f"{p}: language en-US")
    h1 = re.findall(r"<h1[^>]*>(.*?)</h1>", h, re.S)
    check(len(h1) == 1 and re.sub(r"<[^>]+>", "", h1[0]).strip() != "", f"{p}: exactly one non-empty <h1> (found {len(h1)})")
    for k in ["og:title", "og:description", "og:image", "og:url", "og:type", "og:site_name"]:
        check(bool(meta(h, "property", k)), f"{p}: has {k}")
    check(meta(h, "name", "twitter:card") == "summary_large_image", f"{p}: twitter card")
    imgs = re.findall(r"<img\b[^>]*>", h)
    check(all(" alt=" in i for i in imgs), f"{p}: every image has alt text")
    lds = re.findall(r'<script type="application/ld\+json">(.*?)</script>', h, re.S)
    try:
        data = [json.loads(x) for x in lds]; ok = True
    except Exception:
        data, ok = [], False
    types = [n.get("@type") for d0 in data for n in d0.get("@graph", [d0])]
    check(ok and "Organization" in types and "WebSite" in types, f"{p}: valid structured data (Organization, WebSite)")
    if path.path not in ("", "/"):
        check("BreadcrumbList" in types, f"{p}: breadcrumbs in structured data")
    if "<details class=\"faq\">" in h:
        check("FAQPage" in types, f"{p}: FAQ structured data")
    if path.path.startswith("/blog/"):
        check("BlogPosting" in types, f"{p}: article structured data")
    for a in re.findall(r'<a\b[^>]*href="([^"#]+)"', h):
        a = html.unescape(a)
        if a.startswith("/") and not a.startswith("//"): internal.add(a)
        elif a.startswith(B): internal.add(a[len(B):] or "/")

for t, ps in titles.items(): check(len(ps) == 1, f"duplicate title on {ps}")
for d, ps in descs.items(): check(len(ps) == 1, f"duplicate description on {ps}")

# No broken internal links
for a in sorted(internal):
    if a.startswith("/logout"): continue
    c, _, _ = get(a)
    check(c < 400, f"internal link works: {a} ({c})")

# Private and thin pages stay out of Google
for p in ["/login", "/forgot-password", "/products?q=wallet", "/landed-cost-calculator?utm_source=x"]:
    c, h, hd = get(p)
    check("noindex" in (meta(h, "name", "robots") or "") and "noindex" in (hd.get("X-Robots-Tag") or ""), f"{p}: kept out of Google (noindex)")
c, h, hd = get("/products?category=leather-bags&utm=x")
can = re.search(r'<link rel="canonical" href="([^"]+)"', h)
check(can is None or "utm" not in can.group(1), "tracking parameters never in canonical")
c, h, hd = get("/this-page-does-not-exist")
check(c == 404 and "noindex" in (meta(h, "name", "robots") or ""), "missing page returns a real 404 (noindex)")

# Addresses never show .php or .html
for p, want in [("/how-it-works.html", "/how-it-works"), ("/how-it-works.php", "/how-it-works"), ("/index.php/blog", "/blog"), ("/index.php", "/"), ("/contact/", "/contact")]:
    r = urllib.request.Request(B + p, headers={"User-Agent": "seo-audit"})
    class NoRedirect(urllib.request.HTTPRedirectHandler):
        def redirect_request(self, *a, **k): return None
    try:
        urllib.request.build_opener(NoRedirect).open(r); code, loc = 200, ""
    except urllib.error.HTTPError as e:
        code, loc = e.code, e.headers.get("Location", "")
    check(code == 301 and urllib.parse.urlparse(loc).path == want, f"{p} moves to {want} (301)")
for u in urls:
    check(not re.search(r"\.(php|html?)(\?|$)", urllib.parse.urlparse(u).path), f"no file ending in sitemap address {u}")

# Share picture and icons
og = meta(get("/")[1], "property", "og:image")
try:
    from PIL import Image
    im = Image.open(io.BytesIO(urllib.request.urlopen(og).read()))
    check(im.size == (1200, 630), f"share picture is 1200x630 ({im.size})")
except Exception as e:
    check(False, f"share picture loads ({e})")
for p in ["/favicon.ico", "/images/icon.svg", "/images/apple-touch-icon.png", "/blog/feed.xml"]:
    check(get(p)[0] == 200, f"{p} loads")

print(f"\nSEO PASSED: {passes}  FAILED: {len(fails)}")
sys.exit(1 if fails else 0)
