# ---------------- Website content (CMS) ----------------
def adm_form(path, data, files=None):
    c, h, _ = req(adm, "GET", path)
    d = {"_token": tok(h)}; d.update(data)
    return req(adm, "POST", path if not data.get("__action") else data.pop("__action"), d, files=files)

def post_to(op, page, action, data, files=None):
    c, h, _ = req(op, "GET", page)
    d = {"_token": tok(h)}; d.update(data)
    return req(op, "POST", action, d, files=files)

for p in ["/admin/content", "/admin/content/site", "/admin/content/home", "/admin/content/how", "/admin/content/catalog", "/admin/content/rules", "/admin/content/contact",
          "/admin/content/legal", "/admin/content/emails", "/admin/content/blog", "/admin/faqs", "/admin/posts", "/admin/posts?type=page", "/admin/posts/new",
          "/admin/media", "/admin/menus", "/admin/appearance", "/admin/content/history/home.hero_title"]:
    c, h, _ = req(adm, "GET", p)
    check(c == 200, f"admin GET {p}")
c, h, _ = req(adm, "GET", "/admin/content/nothing"); check(c == 404, "unknown content page -> 404")
c, h, _ = req(adm, "GET", "/admin/content/history/not.a.key"); check(c == 404, "unknown content key -> 404")
c, h, final = req(buyer, "GET", "/admin/content"); check(c in (403, 404) or "/admin" not in urllib.parse.urlparse(final).path, "buyer cannot open the website editor")
c, h, final = req(g, "GET", "/admin/content"); check("/login" in final, "guest sent to login from website editor")

# Edit a text, with hacking code inside it
evil = '<script>alert(1)</script>Made in India & shipped "fast"'
c, h, _ = post_to(adm, "/admin/content/home", "/admin/content/home", {"home__hero_title": evil})
check("1 text(s) updated" in h, "home headline saved from admin")
c, h, _ = req(g, "GET", "/")
check("&lt;script&gt;alert(1)&lt;/script&gt;Made in India &amp; shipped" in h and "<script>alert(1)" not in h, "edited headline shows on site, hacking code shown as plain text")
c, h, _ = req(adm, "GET", "/admin/content/history/home.hero_title")
check("Make your products in India, with someone you can call." in h, "old headline kept in history")
rev = re.search(r'/admin/content/restore/(\d+)', h).group(1)
c, h, _ = post_to(adm, "/admin/content/history/home.hero_title", f"/admin/content/restore/{rev}", {})
c, h, _ = req(g, "GET", "/")
check("Make your products in India, with someone you can call." in h and "alert(1)" not in h, "old version restored in one click")
c, h, _ = req(adm, "GET", "/admin/content/history/home.hero_title")
check("&lt;script&gt;alert(1)" in h, "replaced text also kept in history after restore")

# Placeholders and limits
c, h, _ = post_to(adm, "/admin/content/home", "/admin/content/home", {"home__hero_text": "Orders from ${min_order}. Fee {fee_rate}%. Visited factories: {factory_count}."})
c, h, _ = req(g, "GET", "/")
check("Orders from $2,000. Fee 8%." in h and "{min_order}" not in h, "placeholders fill in from Rates & settings")
c, h, _ = post_to(adm, "/admin/content/home", "/admin/content/home", {"seo__home__title": "x" * 71})
check("70" in h and "error-text" in h, "search title over 70 characters refused")
c, h, _ = post_to(adm, "/admin/content/home", "/admin/content/home", {"home__hero_eyebrow": "y" * 301})
check("error-text" in h, "over-long text refused")
c, h, _ = post_to(adm, "/admin/content/home", "/admin/content/home", {"home__hero_image": "../../.env"})
check("Pick an image from the Media library" in h, "image field cannot point at a server file")
c, h, _ = post_to(adm, "/admin/content/home", "/admin/content/reset/home.hero_text", {})
c, h, _ = req(g, "GET", "/")
check("HeadFord Sourcing finds verified Indian factories" in h, "back-to-original works")
c, h, _ = post_to(adm, "/admin/content/site", "/admin/content/site", {"site__announcement": "Holiday hours: Dec 24-26"})
c, h, _ = req(g, "GET", "/contact")
check('class="announce">Holiday hours: Dec 24-26' in h, "announcement bar shows on every page")

# Legal text (formatted) and terms version
c, h, _ = req(adm, "GET", "/admin/content/legal")
terms = htmlmod.unescape(re.search(r'name="legal__terms"[^>]*>(.*?)</textarea>', h, re.S).group(1))
c, h, _ = post_to(adm, "/admin/content/legal", "/admin/content/legal", {"legal__terms": terms + "\n\n## 99. Test clause\n\n<script>alert(2)</script> <img src=x onerror=alert(3)> [click](javascript:alert(4)) [ok](/contact)"})
c, h, _ = req(g, "GET", "/legal/terms")
check("99. Test clause" in h and "<script>alert(2)" not in h and "<img src=x" not in h and 'href="javascript' not in h and 'href="/contact"' in h, "legal markdown: new clause shows, scripts and javascript: links blocked")
check(re.search(r"Version 20\d\d-\d\d-\d\d \d\d:\d\d", h) is not None, "editing terms updates the terms version")
c, h, _ = req(adm, "GET", "/admin/activity")
check("terms changed" in h or "terms_changed" in h, "terms change written to activity log")

# Preview endpoint
r = urllib.request.Request(B + "/admin/content/preview", data=json.dumps({"text": "**hi** <script>x</script>"}).encode(), method="POST",
                           headers={"Content-Type": "application/json", "Accept": "application/json", "X-CSRF-TOKEN": tok(req(adm, "GET", "/admin/content/legal")[1])})
d = json.loads(adm.open(r).read())
check("<strong>hi</strong>" in d["html"] and "<script>" not in d["html"], "markdown preview works and stays safe")
c, h, _ = req(g, "POST", "/admin/content/preview", {"text": "x"}, accept="application/json")
check(c in (401, 419), "guest cannot use preview")

# Images (media library)
from PIL import Image
import io
bb = io.BytesIO(); Image.new("RGBA", (80, 30), (255, 0, 0, 0)).save(bb, "PNG"); LOGO = bb.getvalue()
c, h, _ = post_to(adm, "/admin/media", "/admin/media", {"alt": "Our logo"}, files={"files[]": ("logo.png", LOGO, "image/png")})
check("1 image(s) uploaded" in h, "logo uploaded to Images")
logo_path = re.search(r'/uploads/(media/[A-Za-z0-9]+\.png)', h)
check(logo_path is not None, "see-through PNG kept as PNG")
logo_path = logo_path.group(1)
c, h, _ = post_to(adm, "/admin/media", "/admin/media", {}, files={"files[]": ("cam.jpg", exif_jpeg(), "image/jpeg")})
jp = re.findall(r'/uploads/(media/[A-Za-z0-9]+\.jpg)', h)
raw = open(APP + "/public/uploads/" + jp[0], "rb").read() if jp else b"Exif"
check(b"Exif" not in raw and b"SecretCam" not in raw, "uploaded image cleaned of camera/GPS data")
c, h, _ = post_to(adm, "/admin/media", "/admin/media", {}, files={"files[]": ("evil.png", BAD, "image/png")})
check("0 image(s)" in h or "must be an image" in h or "Could not read" in h, "fake image with hidden code refused")
c, h, _ = post_to(adm, "/admin/media", "/admin/media", {}, files={"files[]": ("shell.php", b"<?php system('id'); ?>", "image/png")})
check("must be" in h and not any(f.endswith(".php") for f in os.listdir(APP + "/public/uploads/media")), "PHP file cannot be uploaded as an image")

c, h, _ = req(adm, "GET", "/admin/appearance")
c, h, _ = post_to(adm, "/admin/appearance", "/admin/appearance", {"logo": logo_path, "color_accent": "#ffc59e", "color_soft": "#bcd6ec", "color_dark": "#3b3e48", "color_page": "#fbfaf7"})
c, h, _ = req(g, "GET", "/")
check(f'class="brand-logo" src="http://127.0.0.1:8123/uploads/{logo_path}"' in h, "logo shows in the header")
mid = re.search(r'/admin/media/(\d+)"[^>]*>\s*@?', req(adm, "GET", "/admin/media")[1])
mids = re.findall(r'action="http://127\.0\.0\.1:8123/admin/media/(\d+)" data-confirm', req(adm, "GET", "/admin/media")[1])
logo_id = None
hm = req(adm, "GET", "/admin/media")[1]
for m in re.finditer(r'<div class="card media-item">(.*?)</div>\s*(?=<div class="card media-item">|</div>)', hm, re.S):
    if logo_path in m.group(1):
        logo_id = re.search(r'/admin/media/(\d+)" data-confirm', m.group(1)).group(1)
c, h, _ = post_to(adm, "/admin/media", f"/admin/media/{logo_id}", {"_method": "DELETE"})
check("used on the website" in h and os.path.exists(APP + "/public/uploads/" + logo_path), "image in use cannot be deleted")

bb = io.BytesIO(); Image.new("1", (9500, 9500), 0).save(bb, "PNG", optimize=True); BOMB = bb.getvalue()
c, h, _ = post_to(adm, "/admin/media", "/admin/media", {}, files={"files[]": ("bomb.png", BOMB, "image/png")})
check(len(BOMB) < 8_000_000 and ("Could not read" in h or "0 image(s)" in h), "image bomb (tiny file, giant picture) refused")

# Colors cannot inject code
c, h, _ = post_to(adm, "/admin/appearance", "/admin/appearance", {"logo": logo_path, "color_accent": "red;}</style><script>alert(5)</script>", "color_soft": "#bcd6ec", "color_dark": "#3b3e48", "color_page": "#fbfaf7"})
check("Colors must look like" in h, "bad color value refused")
c, h, _ = post_to(adm, "/admin/appearance", "/admin/appearance", {"logo": logo_path, "color_accent": "#AABBCC", "color_soft": "#bcd6ec", "color_dark": "#3b3e48", "color_page": "#fbfaf7"})
c, h, _ = req(g, "GET", "/")
check("--orange:#aabbcc" in h and "alert(5)" not in h, "new button color applied")
c, h, _ = post_to(adm, "/admin/appearance", "/admin/appearance", {"logo": "", "color_accent": "#000000", "color_soft": "#000000", "color_dark": "#000000", "color_page": "#000000", "reset": "1"})
c, h, _ = req(g, "GET", "/")
check("--orange:" not in h and "brand-logo" not in h, "colors and logo back to original")
c, h, _ = post_to(adm, "/admin/media", f"/admin/media/{logo_id}", {"_method": "DELETE"})
check("Image deleted" in h and not os.path.exists(APP + "/public/uploads/" + logo_path), "unused image deletes with its file")

# Menus
for bad in ["/\\evil.example", "javascript:alert(1)", "JaVaScRiPt:alert(1)", "//evil.example", "data:text/html,hi", " https://ok.com evil"]:
    c, h, _ = post_to(adm, "/admin/menus", "/admin/menus", {"location": "header", "label": "Bad", "url": bad, "sort_order": "5"})
    check("Use a site path" in h, f"menu link refused: {bad.strip()[:20]}")
c, h, _ = post_to(adm, "/admin/menus", "/admin/menus", {"location": "header", "label": "About us", "url": "/pages/about-us", "sort_order": "65"})
check("Menu saved" in h, "menu link added")
c, h, _ = req(g, "GET", "/")
check('href="/pages/about-us"' in h and ">About us<" in h, "new menu link shows in the header")
c, h, _ = post_to(adm, "/admin/menus", "/admin/menus", {"location": "sidebar", "label": "x", "url": "/x"})
check("error" in h.lower() and "selected location is invalid" in h.lower() or "invalid" in h.lower(), "unknown menu place refused")

# Blog posts and pages
c, h, final = post_to(adm, "/admin/posts/new", "/admin/posts", {"type": "post", "title": "Duty <b>guide</b>", "slug": "", "body": "Hello <script>alert(6)</script>\n\n**Bold** and [calc](/landed-cost-calculator)", "status": "draft"})
check("Saved as draft" in h, "draft post saved")
c, h, _ = req(g, "GET", "/blog/duty-guide"); check(c == 404, "draft hidden from the public")
c, h, _ = req(adm, "GET", "/blog/duty-guide"); check(c == 200 and "Preview, only you can see this" in h and 'name="robots" content="noindex' in h, "admin can preview the draft (not indexed)")
pid = re.search(r'/admin/posts/(\d+)', final).group(1)
c, h, _ = post_to(adm, f"/admin/posts/{pid}/edit", f"/admin/posts/{pid}", {"type": "post", "title": "Duty <b>guide</b>", "slug": "duty-guide", "body": "Hello <script>alert(6)</script>\n\n**Bold** and [calc](/landed-cost-calculator)", "status": "published", "excerpt": "Short"})
check("Saved and live" in h, "post published")
c, h, _ = req(g, "GET", "/blog/duty-guide")
check(c == 200 and "Duty &lt;b&gt;guide&lt;/b&gt;" in h and "<script>alert(6)" not in h and "<strong>Bold</strong>" in h, "published post shows, code in title/body made harmless")
c, h, _ = req(g, "GET", "/blog"); check("/blog/duty-guide" in h, "post listed on /blog")
c, h, _ = req(g, "GET", "/sitemap.xml"); check("/blog/duty-guide" in h and "about-us" not in h, "sitemap has live posts only")
c, h, _ = post_to(adm, "/admin/posts/new", "/admin/posts", {"type": "post", "title": "Copy", "slug": "duty-guide", "body": "x", "status": "draft"})
check("already been taken" in h, "duplicate web address refused")
c, h, _ = post_to(adm, "/admin/posts/new", "/admin/posts", {"type": "page", "title": "Admin", "slug": "admin", "body": "x", "status": "draft"})
check("error-text" in h, "reserved web address refused")
c, h, _ = post_to(adm, "/admin/posts/new", "/admin/posts", {"type": "page", "title": "Bad", "slug": "../../etc", "body": "x", "status": "draft"})
check("Use small letters" in h, "web address with slashes refused")
c, h, final = post_to(adm, "/admin/posts/new", "/admin/posts", {"type": "post", "title": "Future post", "body": "x", "status": "published", "published_at": "2099-01-01T10:00"})
check("goes live on" in h, "scheduled post saved")
c, h, _ = req(g, "GET", "/blog/future-post"); check(c == 404, "scheduled post hidden until its time")
c, h, _ = req(adm, "GET", "/admin/posts?type=page")
c, h, _ = req(g, "GET", "/pages/about-us"); check(c == 404, "draft page hidden")

# FAQs
c, h, _ = post_to(adm, "/admin/faqs", "/admin/faqs", {"page": "home", "question": "Is it <b>safe</b>?", "answer": "Yes. Fee is {fee_rate}%. <script>alert(7)</script>", "sort_order": "1"})
check("FAQ saved" in h, "FAQ added")
c, h, _ = req(g, "GET", "/")
check("Is it &lt;b&gt;safe&lt;/b&gt;?" in h and "Fee is 8%." in h and "<script>alert(7)" not in h, "new FAQ shows at once, code made harmless")
c, h, _ = post_to(adm, "/admin/faqs", "/admin/faqs", {"page": "secret", "question": "x", "answer": "y"})
check("invalid" in h.lower(), "FAQ for unknown page refused")

# Emails use the edited wording
c, h, _ = post_to(adm, "/admin/content/emails", "/admin/content/emails", {"email__reset_subject": "Reset it now for {site_name}"})
c, h, _ = req(g, "GET", "/forgot-password")
req(g, "POST", "/forgot-password", {"_token": tok(h), "email": "buyer@headfordsourcing.local"})
check("Subject: Reset it now for HeadFord Sourcing" in open(LOG, encoding="utf-8", errors="replace").read(), "password email uses the edited subject")

# Activity
c, h, _ = req(adm, "GET", "/admin/activity")
check(all(x in h for x in ["content saved", "media uploaded", "post saved", "menu saved", "faq saved"]), "website edits recorded in activity log")

# Google & sharing settings cannot inject code into the page head
c, h, _ = post_to(adm, "/admin/content/seo", "/admin/content/seo", {"seo__google_verification": '"><script>alert(8)</script>'})
check("not allowed" in h, "bad Google verification code refused")
c, h, _ = post_to(adm, "/admin/content/seo", "/admin/content/seo", {"seo__org_same_as": "javascript:alert(9)"})
check("not allowed" in h, "social profile must be an https:// link")
c, h, _ = post_to(adm, "/admin/content/seo", "/admin/content/seo", {"seo__google_verification": "abcDEF123_-xyz", "seo__org_same_as": "https://www.linkedin.com/company/headford\nhttps://www.youtube.com/@headford"})
c, h, _ = req(g, "GET", "/")
check('<meta name="google-site-verification" content="abcDEF123_-xyz">' in h and '"sameAs":["https://www.linkedin.com/company/headford","https://www.youtube.com/@headford"]' in h, "Search Console code and social profiles added to the site")

# Daily report for the AI teams
TT = "test-team-token-0123456789abcdef0123456789"
c, h, _ = req(g, "GET", "/team-report", accept="application/json"); check(c == 404, "team report hidden without the secret")
r = urllib.request.Request(B + "/team-report", headers={"Authorization": "Bearer wrong-token", "Accept": "application/json"})
try: code = g.open(r).status
except urllib.error.HTTPError as e: code = e.code
check(code == 404, "team report refuses a wrong secret")
r = urllib.request.Request(B + "/team-report", headers={"Authorization": "Bearer " + TT, "Accept": "application/json"})
rep = json.loads(g.open(r).read())
check(all(k in rep for k in ["sales", "operations", "finance", "field", "support", "marketing", "tech"]) and rep["operations"]["new_orders"] >= 1, "team report gives daily numbers for every team")
raw_rep = json.dumps(rep)
check("@" not in raw_rep and "jane" not in raw_rep.lower() and "GST" not in raw_rep, "team report has no emails, names or tax numbers")

# One-click updates after a new version arrives
c, h, _ = req(adm, "GET", "/admin/updates"); check(c == 200 and "Database is up to date" in h, "updates page shows the database is current")
c, h, _ = post_to(adm, "/admin/updates", "/admin/updates", {}); check("already up to date" in h, "apply-updates button works")
c, h, final = req(buyer, "GET", "/admin/updates"); check("/admin/updates" not in final or c in (403, 404), "only admin can apply updates")

# Deploy finishing step is locked
c, h, _ = req(g, "POST", "/deploy/finish", {"version": "x"}, accept="application/json"); check(c == 404, "deploy finish refuses calls without the secret")
r = urllib.request.Request(B + "/deploy/finish", data=b"version=x", method="POST", headers={"X-Deploy-Token": "nope", "Accept": "application/json"})
try: code = g.open(r).status
except urllib.error.HTTPError as e: code = e.code
check(code == 404, "deploy finish refuses a wrong secret")
key = [l.split("=", 1)[1].strip().strip('"') for l in open(APP + "/.env") if l.startswith("APP_KEY=")][0]
kb = base64.b64decode(key[7:]) if key.startswith("base64:") else key.encode()
r = urllib.request.Request(B + "/deploy/finish", data=b"version=abc123", method="POST", headers={"X-Deploy-Token": hmac.new(kb, b"headford-deploy-finish", hashlib.sha256).hexdigest(), "Accept": "application/json"})
d = json.loads(g.open(r).read()); check(d.get("ok") is True, "deploy finish works with the right secret")

# Factory sign-up is visible in the header on every page
c, h, _ = req(g, "GET", "/how-it-works")
check('class="btn btn-blue btn-sm nav-factory' in h and "/supplier/register" in h and 'class="factory-strip"' in h, "factory join button and phone bar in the header")

# Factory invite links remember where a factory came from
sc = client()
c, h, _ = req(sc, "GET", "/supplier/register?src=scout-agra-wa")
c, h, final = req(sc, "POST", "/supplier/register", {"_token": tok(h), "name": "Scout Test", "company": "Scout Leather Co", "email": "scout.factory@headfordsourcing.local",
    "phone": "+91 9000000002", "state": "Uttar Pradesh", "city": "Agra", "category_id": "1", "products": "Leather bags", "gstin": "09AACCS1234K1Z5", "iec": "AACCS1234K",
    "password": "ScoutTest2026", "password_confirmation": "ScoutTest2026", "terms": "1", "company_url": ""})
c, h, _ = req(adm, "GET", "/admin/factories")
check("came from: scout-agra-wa" in h, "admin sees which invite link brought a factory")
c, h, _ = req(sc, "GET", "/supplier/register?src=<script>")
check(c == 200, "bad invite code ignored safely")

# Autopilot: teams' fixed work done by the site itself
import sqlite3
c, h, _ = req(adm, "GET", "/admin/autopilot"); check(c == 200 and "Autopilot" in h, "autopilot page opens")
c, h, _ = post_to(adm, "/admin/autopilot", "/admin/autopilot", {"ops_report_email": "not-an-email"}); check("valid email" in h, "bad report email refused")
c, h, _ = post_to(adm, "/admin/autopilot", "/admin/autopilot", {"ops_report_email": "ceo-report@headfordsourcing.local", "autopilot_enabled": "1", "enquiry_autoreply": "1",
    "job_health": "1", "job_factory_nudges": "1", "job_ceo_report": "1", "job_cleanup": "1"}); check("Autopilot settings saved" in h, "autopilot settings saved")
c, h, _ = req(g, "POST", "/autopilot/tick", {}, accept="application/json"); check(c == 404, "autopilot tick refuses calls without the secret")
r = urllib.request.Request(B + "/autopilot/tick", data=b"", method="POST", headers={"X-Autopilot-Token": hmac.new(kb, b"headford-autopilot-tick", hashlib.sha256).hexdigest(), "Accept": "application/json"})
d = json.loads(g.open(r).read()); check(d.get("ok") and "health" in d["ran"], "tick runs the jobs that are due (health)")
d = json.loads(g.open(r).read()); check("health" not in d["ran"], "a job does not run twice in the same hour")
c, h, _ = post_to(adm, "/admin/autopilot", "/admin/autopilot/run/ceo_report", {})
check("Result:" in h, "daily report runs from the admin")
logtxt = open(LOG, encoding="utf-8", errors="replace").read()
check("daily report" in logtxt and "ceo-report@headfordsourcing.local" in logtxt and "Waiting for you" in logtxt, "daily report emailed to the chosen address")
db = sqlite3.connect(APP + "/database/database.sqlite")
db.execute("update suppliers set created_at = datetime('now','-4 days') where signup_source = 'scout-agra-wa'"); db.commit(); db.close()
c, h, _ = post_to(adm, "/admin/autopilot", "/admin/autopilot/run/factory_nudges", {})
check("1 reminder(s) sent" in h and "Add your products to get US buyer requests" in open(LOG, encoding="utf-8", errors="replace").read(), "new factory without products gets the day-3 reminder")
c, h, _ = post_to(adm, "/admin/autopilot", "/admin/autopilot/run/factory_nudges", {})
check("0 reminder(s) sent" in h, "the same reminder is never sent twice")
c, h, _ = req(g, "GET", "/contact")
req(g, "POST", "/contact", {"_token": tok(h), "name": "Amy", "email": "amy@brand.example", "message": "We sell leather bags, need a factory.", "company_url": ""})
check("We got your message" in open(LOG, encoding="utf-8", errors="replace").read(), "contact form sends an instant auto-reply")
c, h, _ = req(adm, "GET", "/admin/autopilot"); check("Ceo Report" in h and "Factory Nudges" in h, "autopilot history shows the runs")

# HeadFord Ops link: Ops (separate app) can only hand over a blog draft
def api(method, path, body=None, token=TT):
    r = urllib.request.Request(B + path, data=(json.dumps(body).encode() if body is not None else None), method=method,
                               headers={"Authorization": "Bearer " + token, "Accept": "application/json", "Content-Type": "application/json"})
    try:
        resp = g.open(r); return resp.status, json.loads(resp.read())
    except urllib.error.HTTPError as e:
        return e.code, {}
c, d = api("POST", "/api/ops/blog-draft", {"title": "x", "body": "y"}, token="wrong-token"); check(c == 404, "ops link refuses a wrong secret")
c, d = api("POST", "/api/ops/blog-draft", {"title": "Leather wallet <b>guide</b>", "slug": "leather-wallet-guide", "meta_description": "How US brands check wallet makers.", "body": "## Why\n\nText <script>x</script>"})
check(c == 201 and "/admin/posts/" in d.get("edit_url", ""), "ops hands over a guide as a blog draft")
c, h, _ = req(g, "GET", "/blog/leather-wallet-guide"); check(c == 404, "handed-over guide stays a draft until Jiten publishes")
c, h, _ = req(adm, "GET", "/admin/posts"); check("Leather wallet guide" in h or "Leather wallet &lt;b&gt;" in h or "Leather wallet guide" in h.replace("&lt;b&gt;", "").replace("&lt;/b&gt;", ""), "draft visible in website admin")
c, h, _ = req(g, "GET", "/admin/teams"); check(c == 404 or "/login" in _, "no teams module inside the website")
# Factory Scout: Ops hands over a found factory as a hidden, pending listing
fd = {"name": "Scout Test Leathers", "city": "Kanpur", "state": "Uttar Pradesh", "category": "leather belts", "products": "leather belts, wallets",
      "gstin": "09AABPU3355R1ZX", "public_email": "info@example.com", "source_url": "https://example.com/list", "notes": "From a test", "score": 8, "ops_ref": 7}
c, d = api("POST", "/api/ops/factory-draft", fd, token="wrong-token"); check(c == 404, "factory door refuses a wrong secret")
c, d = api("POST", "/api/ops/factory-draft", fd); check(c == 201 and "/admin/factories/" in d.get("edit_url", ""), "ops hands over a scouted factory as a pending listing")
c2, d2 = api("POST", "/api/ops/factory-draft", fd); check(c2 == 200 and d2.get("existing") and d2.get("id") == d.get("id"), "same factory is never listed twice")
c, h, _ = req(adm, "GET", "/admin/factories?approval=pending"); check("Scout Test Leathers" in h and "factory-scout" in h, "scouted factory waits in Admin > Factories")
c, h, _ = req(g, "GET", "/factories"); check("Scout Test Leathers" not in h, "scouted factory is hidden until approved")
c, d = api("POST", "/api/ops/factory-draft", {"name": ""}); check(c == 422, "factory door rejects an empty name")
c, d = api("POST", "/api/ops/factory-draft", dict(fd, decision="live")); check(d.get("existing") and d.get("state") == "approved", "scouted factory that meets HFS criteria goes live")
c, h, _ = req(g, "GET", "/factories"); check("factory, Kanpur" in h and "Scout Test Leathers" not in h, "live scouted factory shows under its public alias, real name hidden")
c, d = api("POST", "/api/ops/factory-draft", dict(fd, decision="reject")); check(d.get("state") == "approved", "Ops can never undo a factory that is already decided")
c, d = api("POST", "/api/ops/factory-draft", {"name": "Brand New Live Mills", "city": "Jaipur", "category": "cushion covers", "decision": "live"}); check(c == 201 and d.get("state") == "approved", "a new find that meets the criteria is listed live at once")
c, d = api("POST", "/api/ops/factory-draft", {"name": "Not For Us Traders", "city": "Agra", "decision": "reject"}); check(d.get("skipped"), "a find that does not fit HFS is never listed")
c, d = api("POST", "/api/ops/factory-draft", {"name": "Wait Mills", "city": "Jaipur", "decision": "pending"}); c, d = api("POST", "/api/ops/factory-draft", {"name": "Wait Mills", "city": "Jaipur", "decision": "reject"}); check(d.get("state") == "rejected", "a pending find that stops fitting is rejected")
# SEO team: may change search titles/descriptions only, with length rules and a stale-value guard
c, d = api("GET", "/api/ops/seo-fields"); check(c == 200 and "seo.home.title" in d.get("fields", {}) and "category.leather-bags.description" in d["fields"] and "home.hero_title" not in d["fields"], "SEO team sees only search fields")
old = d["fields"]["seo.products.description"]["value"]
new_desc = "Leather bags, wallets, belts and block-print home textiles from Indian factories. See FOB prices in USD, MOQs and full US landed cost."
c, d = api("POST", "/api/ops/seo-fields", {"key": "seo.products.description", "value": new_desc, "old_value": old, "reason": "test"}); check(c == 200 and d.get("changed"), "SEO team updates a search description")
c, h, _ = req(g, "GET", "/products"); check(new_desc[:60] in h, "new description is live on the page")
c, d = api("POST", "/api/ops/seo-fields", {"key": "seo.products.description", "value": new_desc + " x", "old_value": old}); check(c == 409, "stale old value is refused (never overwrites Jiten's edit)")
c, d = api("POST", "/api/ops/seo-fields", {"key": "seo.home.title", "value": "Short", "old_value": ""}); check(c == 422, "too-short title refused")
c, d = api("POST", "/api/ops/seo-fields", {"key": "home.hero_title", "value": "Hacked headline here", "old_value": ""}); check(c == 422, "non-SEO field refused")
c, d = api("POST", "/api/ops/seo-fields", {"key": "category.leather-bags.title", "value": "Leather bag manufacturers in India", "old_value": ""}); check(c == 200 and d.get("changed"), "SEO team sets a category search title")
c, d = api("POST", "/api/ops/seo-fields", {"key": "seo.products.description", "value": old, "old_value": new_desc}); check(c == 200, "a change can be undone")
