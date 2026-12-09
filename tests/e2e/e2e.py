import sys, re, urllib.request, urllib.parse, urllib.error, http.cookiejar, json, hmac, hashlib, struct, time, base64, os, html as htmlmod

APP = os.environ.get("APP_DIR", os.path.abspath(os.path.join(os.path.dirname(os.path.abspath(__file__)), "..", "..")))
B = "http://127.0.0.1:8123"
LOG = APP + "/storage/logs/laravel.log"
fails, passes = [], 0
def exif_jpeg():
    from PIL import Image
    import io
    im = Image.new("RGB", (40, 30), (200, 120, 60))
    ex = Image.Exif()
    ex[0x010F] = "SecretCam"            # Make
    ex[0x8825] = {2: (28.0, 36.0, 0.0)}  # GPS info
    b = io.BytesIO(); im.save(b, "JPEG", exif=ex.tobytes()); return b.getvalue()

def make_png():
    from PIL import Image
    import io
    b = io.BytesIO(); Image.new("RGB", (60, 40), (90, 140, 200)).save(b, "PNG"); return b.getvalue()

PNG = make_png()
BAD = b"\x89PNG\r\n\x1a\nthis is not really an image <?php echo 1; ?>"


def client():
    return urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))


def req(op, method, path, data=None, files=None, accept="text/html"):
    body, headers = None, {"Accept": accept}
    if files:
        bd = "----hfs123"
        parts = [f'--{bd}\r\nContent-Disposition: form-data; name="{k}"\r\n\r\n{v}\r\n'.encode() for k, v in (data or {}).items()]
        for k, (fn, content, ct) in files.items():
            parts.append(f'--{bd}\r\nContent-Disposition: form-data; name="{k}"; filename="{fn}"\r\nContent-Type: {ct}\r\n\r\n'.encode() + content + b"\r\n")
        parts.append(f"--{bd}--\r\n".encode())
        body = b"".join(parts)
        headers["Content-Type"] = f"multipart/form-data; boundary={bd}"
    elif data is not None:
        body = urllib.parse.urlencode(data).encode()
        headers["Content-Type"] = "application/x-www-form-urlencoded"
    r = urllib.request.Request(B + path, data=body, method=method, headers=headers)
    try:
        resp = op.open(r)
        return resp.status, resp.read().decode("utf-8", "replace"), resp.geturl()
    except urllib.error.HTTPError as e:
        return e.code, e.read().decode("utf-8", "replace"), B + path


def tok(h):
    m = re.search(r'name="_token" value="([^"]+)"', h) or re.search(r'name="csrf-token" content="([^"]+)"', h)
    return m.group(1)


def check(cond, msg):
    global passes
    if cond:
        passes += 1
        print("ok  ", msg)
    else:
        fails.append(msg)
        print("FAIL", msg)


def totp(secret, t=None):
    s = secret.replace(" ", "").upper()
    key = base64.b32decode(s + "=" * (-len(s) % 8))
    hm = hmac.new(key, struct.pack(">Q", int((t or time.time()) // 30)), hashlib.sha1).digest()
    o = hm[19] & 15
    return "%06d" % ((struct.unpack(">I", hm[o:o + 4])[0] & 0x7fffffff) % 1000000)


def mail_link(kind):
    txt = open(LOG, "rb").read().decode("utf-8", "replace")
    links = [htmlmod.unescape(l) for l in re.findall(r'http://127\.0\.0\.1:8123/' + kind + r'[^\s"<>\]]+', txt)]
    return links[-1] if links else None


def follow(op, link):
    u = urllib.parse.urlparse(link)
    return req(op, "GET", u.path + "?" + u.query)


def login(op, email, pw):
    c, h, _ = req(op, "GET", "/login")
    return req(op, "POST", "/login", {"_token": tok(h), "email": email, "password": pw})


# ---------------- Public site ----------------
g = client()
for p in ["/", "/how-it-works", "/landed-cost-calculator", "/products", "/products?category=leather-bags&q=tote", "/factories", "/factories?category=leather-bags",
          "/us-import-rules", "/contact", "/legal/terms", "/legal/supplier-terms", "/legal/privacy", "/login", "/register", "/supplier/register", "/forgot-password", "/up"]:
    c, h, _ = req(g, "GET", p)
    check(c == 200, f"GET {p} -> 200")
c, h, _ = req(g, "GET", "/legal/secret")
check(c == 404, "unknown legal page -> 404")
c, h, _ = req(g, "GET", "/")
check("Make your products in India" in h and "Landed per unit" in h, "home hero + India vs China card")
c, h, _ = req(g, "GET", "/factories")
check("Leather goods factory, Agra" in h and "Demo Leather Works" not in h and "09AAAAA0000A1Z5" not in h, "factory directory hides real names and GSTIN")
c, h, _ = req(g, "GET", "/products")
check("Full-grain leather tote bag" in h and "Demo Leather Works" not in h and "Demo Block Print House" not in h, "catalog shows products without factory names")
check("Exotic leather" not in req(g, "GET", "/")[1], "restricted category not offered on home")
c, h, _ = req(g, "GET", "/dashboard")
check("/login" in _, "guest sent to login from buyer dashboard")
c, h, _ = req(g, "GET", "/admin")
check("/login" in _, "guest sent to login from admin")

# calculator JSON (India 10% base + 10% extra; China 10% + 12.5% + 7.5%)
c, h, _ = req(g, "GET", "/landed-cost-calculator")
t = tok(h)
r = urllib.request.Request(B + "/landed-cost-calculator", data=urllib.parse.urlencode({"_token": t, "origin": "india", "unit_price_usd": "10", "quantity": "1000", "mode": "sea", "mfn_rate": "10", "include_fee": "1"}).encode(), method="POST", headers={"Accept": "application/json", "Content-Type": "application/x-www-form-urlencoded"})
ri = json.loads(g.open(r).read())
exp = 10000 + 1200 + 50 + 2000 + 34.64 + 12.5 + 175 + 800
check(abs(ri["total"] - exp) < 0.02 and ri["duty_rate"] == 20, f"calculator India total {ri['total']} == {exp}")
r = urllib.request.Request(B + "/landed-cost-calculator", data=urllib.parse.urlencode({"_token": t, "origin": "china", "unit_price_usd": "10", "quantity": "1000", "mode": "air", "mfn_rate": "10", "china_list_rate": "7.5"}).encode(), method="POST", headers={"Accept": "application/json", "Content-Type": "application/x-www-form-urlencoded"})
rc = json.loads(g.open(r).read())
check(rc["duty_rate"] == 30 and rc["hmf"] == 0 and rc["service_fee"] == 0, "calculator China: 30% duty, no HMF by air, no fee")

# contact + honeypot
c, h, _ = req(g, "GET", "/contact"); t = tok(h)
c, h, _ = req(g, "POST", "/contact", {"_token": t, "name": "Amy", "company": "Amy Bags", "email": "amy@example.com", "message": "Leather totes, 500 pcs"})
check("Thanks!" in h, "contact enquiry saved")
c, h, _ = req(g, "POST", "/contact", {"_token": t, "name": "Bot", "email": "bot@example.com", "message": "spam", "company_url": "http://x"})
check("Thanks!" not in h, "honeypot blocks bot enquiry")

# ---------------- Buyer registration ----------------
buyer = client()
c, h, _ = req(buyer, "GET", "/register"); t = tok(h)
base = {"_token": t, "name": "Jane Doe", "company": "Jane Goods LLC", "website": "https://janegoods.example", "email": "jane@example.com", "country": "United States", "state": "Texas", "password": "Secret1234", "password_confirmation": "Secret1234"}
c, h, final = req(buyer, "POST", "/register", base)
check("Please fix" in h and "/register" in final, "buyer must accept terms")
c, h, final = req(buyer, "POST", "/register", dict(base, terms="1", password="aaaaaaaa", password_confirmation="aaaaaaaa"))
check("Please fix" in h, "weak buyer password rejected")
c, h, final = req(buyer, "POST", "/register", dict(base, terms="1"))
check("/verify-email" in final, "buyer registered -> confirm email")
c, h, final = req(buyer, "GET", "/dashboard")
check("/verify-email" in final, "unconfirmed buyer blocked from dashboard")
c, h, final = follow(buyer, mail_link("verify-email/"))
check("/dashboard" in final and "Email confirmed" in h, "buyer confirmed email")

# sourcing request with contact details in the spec + photo
c, h, _ = req(buyer, "GET", "/requests/new"); t = tok(h)
cats = dict((n.strip(), i) for i, n in re.findall(r'<option value="(\d+)"[^>]*>([^<]+)</option>', h))
bag = cats["Leather bags"]
c, h, final = req(buyer, "POST", "/requests", {"_token": t, "category_id": bag, "product_name": "Leather tote 14 in", "description": "Full grain, brass hardware. Call me at +1 512 555 0199 or jane@janegoods.example", "quantity": "1000", "unit": "pcs", "target_price_usd": "24", "ship_to_state": "Texas"}, files={"image": ("t.jpg", exif_jpeg(), "image/jpeg")})
check("received" in h and "RFQ-" in h, "buyer sourcing request created")
h_created = h
img = re.search(r'/uploads/(rfqs/[A-Za-z0-9]+\.jpg)', h)
raw = open(APP + "/public/uploads/" + img.group(1), "rb").read() if img else b"Exif"
check(img and b"Exif" not in raw and b"SecretCam" not in raw, "uploaded photo re-saved without EXIF/GPS data")
c, h, _ = req(buyer, "GET", "/requests/new")
c, h, _ = req(buyer, "POST", "/requests", {"_token": tok(h), "category_id": bag, "product_name": "Fake image test", "description": "x", "quantity": "500", "unit": "pcs"}, files={"image": ("evil.png", BAD, "image/png")})
check("could not be read" in h or "must be an image" in h, "fake image file (with hidden code) rejected")
rfq_path = urllib.parse.urlparse(final).path
rid = rfq_path.rsplit("/", 1)[1]
check("/uploads/rfqs/" in h_created, "request photo uploaded")
c, h, _ = req(buyer, "GET", "/requests/new"); t = tok(h)
c, h, final = req(buyer, "POST", "/requests", {"_token": t, "category_id": "7", "product_name": "Croc wallet", "description": "x", "quantity": "10", "unit": "pcs"})
check("do not source" in h, "restricted category (exotic leather) refused")

# ---------------- Admin first login ----------------
adm = client()
c, h, final = login(adm, "admin@headfordsourcing.local", "wrong")
check("incorrect" in h, "wrong admin password rejected")
c, h, final = login(adm, "admin@headfordsourcing.local", "ChangeMe@123")
check("/admin/account" in final and "Step 1 of 2" in h, "admin forced to change default password")
t = tok(h)
c, h, final = req(adm, "POST", "/admin/account", {"_token": t, "name": "Jiten", "email": "admin@headfordsourcing.local", "current_password": "ChangeMe@123", "password": "NewStrongPass1", "password_confirmation": "NewStrongPass1"})
check("/admin/two-factor" in final, "admin then forced to set up 2-step login")
secret = re.search(r'class="secret">([^<]+)<', h).group(1).replace(" ", "")
c, h, final = req(adm, "POST", "/admin/two-factor", {"_token": tok(h), "code": totp(secret)})
recovery = re.findall(r'<span>([A-Z0-9]{5}-[A-Z0-9]{5})</span>', h)
check("2-step login is on" in h and len(recovery) == 8, "2-step login on with 8 backup codes")
c, h, _ = req(adm, "GET", "/admin")
check("Factory quotes to review" in h and "Weekly updates overdue" in h, "admin overview shows business counters")
for p in ["/admin/requests", "/admin/orders", "/admin/orders?overdue=1", "/admin/factories", "/admin/factories/new", "/admin/products", "/admin/products?flagged=0", "/admin/categories", "/admin/settings", "/admin/people", "/admin/enquiries", "/admin/activity", "/admin/account"]:
    c, h, _ = req(adm, "GET", p)
    check(c == 200, f"admin GET {p}")
c, h, _ = req(adm, "GET", f"/admin/requests/{rid}")
check("jane@example.com" in h and "Jane Goods LLC" in h and "hidden from factories" in h, "admin sees buyer details and contact-detail warning")

# ---------------- Demo factory quotes ----------------
ven = client()
c, h, final = login(ven, "vendor@headfordsourcing.local", "ChangeMe@123")
check("/supplier" in final and "Supplier panel" in h, "factory lands on supplier panel")
for p in ["/supplier/buyer-requests", "/supplier/my-quotes", "/supplier/products", "/supplier/products/new", "/supplier/profile"]:
    c, h, _ = req(ven, "GET", p)
    check(c == 200, f"factory GET {p}")
c, h, _ = req(ven, "GET", f"/supplier/buyer-requests/{rid}")
check(c == 404, "factory cannot see a request before admin sends it out")
c, h, _ = req(adm, "GET", f"/admin/requests/{rid}")
check("Send to factories" in h, "admin sees Send to factories button")
c, h, _ = req(adm, "POST", f"/admin/requests/{rid}", {"_token": tok(h), "status": "sourcing", "admin_note": ""})
check("Request updated" in h, "admin sent request to factories")
c, h, _ = req(ven, "GET", f"/supplier/buyer-requests/{rid}")
check("Leather tote 14 in" in h and "jane@" not in h and "512 555" not in h and "Jane Goods" not in h and "janegoods" not in h, "factory sees request without buyer identity or contacts")
check("$24" not in h and "24.00" not in h, "factory cannot see buyer's target price")
t = tok(h)
c, h, final = req(ven, "POST", f"/supplier/buyer-requests/{rid}/quote", {"_token": t, "price_currency": "INR", "price_original": "1760", "moq": "300", "lead_time_days": "35", "notes": "Own tannery. WhatsApp +91 98765 43210 for photos"})
check("removed phone/email" in h and "Under review" in h, "factory quote in INR saved; contact details stripped")
c, h, _ = req(buyer, "GET", rfq_path)
check("Own tannery" not in h, "buyer does not see unreviewed factory quote")
c, h, _ = req(adm, "GET", f"/admin/requests/{rid}")
check("Contact details removed from notes" in h and "98765" not in h and "₹1,760.00 = $20.0000" in h, "admin sees INR converted, contacts masked")
vq = re.findall(r'/admin/quotes/(\d+)/approve', h)[0]
c, h, _ = req(adm, "POST", f"/admin/quotes/{vq}/approve", {"_token": tok(h)})
check("approved and sent" in h, "admin approved factory quote")
c, h, _ = req(buyer, "GET", rfq_path)
check("Option A" in h and "Own tannery" in h and "Landed in US" in h and "Demo Leather Works" not in h and "Leather goods factory, Agra" in h, "buyer sees approved quote with landed cost, factory alias only")

# admin adds a second quote: profit rule (min order) then success
c, h, _ = req(adm, "GET", f"/admin/requests/{rid}"); t = tok(h)
sup_id = re.search(r'<option value="(\d+)"[^>]*>Demo Leather Works', h).group(1)
c, h, _ = req(adm, "POST", f"/admin/requests/{rid}/quotes", {"_token": t, "supplier_id": sup_id, "option_label": "Option B", "price_currency": "USD", "price_original": "1.50", "mode": "sea", "travel_usd": "0"})
check("Profit rules not met" in h, "quote below minimum order value blocked")
c, h, _ = req(adm, "POST", f"/admin/requests/{rid}/quotes", {"_token": t, "supplier_id": sup_id, "option_label": "Option B", "price_currency": "USD", "price_original": "18", "moq": "300", "lead_time_days": "30", "mode": "sea", "freight_usd": "1800", "notes": "Premium leather"})
check("Quote sent" in h, "admin quote sent")

# ---------------- Products and contact guard ----------------
c, h, _ = req(ven, "GET", "/supplier/products/new"); t = tok(h)
c, h, _ = req(ven, "POST", "/supplier/products", {"_token": t, "name": "Leather card holder", "category_id": cats["Leather wallets and small goods"], "description": "Slim. Visit www.agraleather.in", "price_usd_min": "1.8", "price_usd_max": "2.4", "moq": "500", "unit": "pcs", "is_active": "1"}, files={"image": ("c.png", PNG, "image/png")})
check("hidden" in h and "contact details" in h, "product with website saved but hidden")
c, h, _ = req(g, "GET", "/products?q=card+holder")
check("Leather card holder" not in h, "hidden product not in public catalog")
c, h, _ = req(adm, "GET", "/admin/products")
check("Leather card holder" in h, "flagged product in admin review")
pid = re.findall(r'/admin/products/(\d+)/moderate', h)[0]
c, h, _ = req(adm, "POST", f"/admin/products/{pid}/moderate", {"_token": tok(h), "action": "clear"})
check("Product updated." in h, "admin can clear a flagged product (its stored text was already masked)")
c, h, _ = req(g, "GET", "/products?q=card+holder")
check("Leather card holder" in h and "agraleather" not in h, "public catalog never shows the website")
c, h, _ = req(ven, "GET", f"/supplier/products/{pid}/edit"); t = tok(h)
c, h, _ = req(ven, "POST", f"/supplier/products/{pid}", {"_token": t, "name": "Leather card holder", "category_id": cats["Leather wallets and small goods"], "description": "Slim, 4 slots, vegetable-tanned.", "price_usd_min": "1.8", "price_usd_max": "2.4", "moq": "500", "unit": "pcs", "is_active": "1"})
check("Product saved." in h, "factory removed contacts; product saved")
c, h, _ = req(g, "GET", "/products?q=card+holder")
check("Leather card holder" in h and "$1.80 - $2.40" in h and "/uploads/products/" in h, "clean product live with price and photo")

# ---------------- New factory registration ----------------
nf = client()
c, h, _ = req(nf, "GET", "/supplier/register"); t = tok(h)
fbase = {"_token": t, "company": "Jaipur Prints Pvt Ltd", "category_id": cats["Cushion covers and throws"], "gstin": "BADGSTIN", "state": "Rajasthan", "city": "Jaipur", "products": "Cushion covers", "name": "Ravi", "phone": "+91 90000 11111", "email": "ravi@jaipurprints.example", "password": "Secret1234", "password_confirmation": "Secret1234", "terms": "1"}
c, h, _ = req(nf, "POST", "/supplier/register", fbase)
check("valid 15-character GSTIN" in h, "invalid GSTIN rejected")
c, h, _ = req(nf, "POST", "/supplier/register", dict(fbase, gstin="09AAAAA0000A1Z5"))
check("already registered" in h, "duplicate GSTIN rejected")
c, h, final = req(nf, "POST", "/supplier/register", dict(fbase, gstin="08CCCCC2222C1Z5"))
check("/verify-email" in final, "new factory registered -> confirm email")
c, h, final = follow(nf, mail_link("verify-email/"))
check("/supplier" in final and "waiting for approval" in h, "new factory pending approval")
c, h, _ = req(nf, "GET", "/supplier/buyer-requests")
check("Available after approval" in h, "pending factory cannot see buyer requests")
c, h, _ = req(g, "GET", "/factories")
check("Jaipur Prints" not in h, "pending factory not public")
c, h, _ = req(adm, "GET", "/admin/factories?approval=pending")
nsid = re.findall(r'/admin/factories/(\d+)/approval', h)[0]
c, h, _ = req(adm, "POST", f"/admin/factories/{nsid}/approval", {"_token": tok(h), "approval": "approved"})
check("before approving" in h, "cannot approve factory before documents verified")
c, h, _ = req(adm, "GET", f"/admin/factories/{nsid}/edit"); t = tok(h)
fform = {"_token": t, "name": "Jaipur Prints Pvt Ltd", "public_alias": "Block-print workshop, Jaipur", "category_id": cats["Cushion covers and throws"], "state": "Rajasthan", "city": "Jaipur", "gstin": "08CCCCC2222C1Z5", "docs_status": "verified", "visited_on": time.strftime("%Y-%m-%d"), "field_score": "5", "is_verified": "1"}
c, h, _ = req(adm, "POST", f"/admin/factories/{nsid}", fform)
check("field score of 7" in h, "Verified badge needs field score 7+")
c, h, _ = req(adm, "POST", f"/admin/factories/{nsid}", dict(fform, field_score="8"))
check("Factory saved" in h, "factory documents verified, score 8")
c, h, _ = req(adm, "GET", "/admin/factories")
c, h, _ = req(adm, "POST", f"/admin/factories/{nsid}/approval", {"_token": tok(h), "approval": "approved"})
check("Factory approved" in h, "factory approved after verification")
c, h, _ = req(g, "GET", "/factories")
check("Block-print workshop, Jaipur" in h and "Jaipur Prints Pvt Ltd" not in h, "approved factory public under alias")
c, h, _ = req(nf, "GET", "/supplier/profile"); t = tok(h)
c, h, _ = req(nf, "POST", "/supplier/profile", {"_token": t, "company": "Jaipur Prints NEW Ltd", "category_id": cats["Cushion covers and throws"], "gstin": "08CCCCC2222C1Z5", "state": "Rajasthan", "city": "Jaipur", "name": "Ravi", "phone": "+91 90000 11111"})
check("verify the documents again" in h, "company name change after verification -> re-verification")
c, h, _ = req(g, "GET", "/factories")
check("Verified 8/10" not in h or "Block-print workshop, Jaipur" not in h.split("Verified 8/10")[0][-400:], "re-verification removes Verified badge")

# ---------------- Accept quote, order rules ----------------
c, h, _ = req(buyer, "GET", rfq_path)
qids = re.findall(r'/quotes/(\d+)/accept', h)
t = tok(h)
c, h, _ = req(buyer, "POST", f"/quotes/{qids[0]}/accept", {"_token": t})
check("Tick the box" in h, "accepting a quote needs the terms checkbox (server check)")
c, h, final = req(buyer, "POST", f"/quotes/{qids[0]}/accept", {"_token": t, "confirm": "1"})
check("/orders/" in final and "Order HFS-" in h, "quote accepted -> order created")
order_path = urllib.parse.urlparse(final).path
oid = order_path.rsplit("/", 1)[1]
c, h, _ = req(buyer, "POST", f"/quotes/{qids[1]}/accept", {"_token": t, "confirm": "1"})
check("can no longer be accepted" in h, "second order on same request blocked")
c, h, _ = req(ven, "GET", "/supplier/my-quotes")
check("Order won" in h, "factory sees order won")
c, h, _ = req(adm, "GET", f"/admin/orders/{oid}"); t = tok(h)
c, h, _ = req(adm, "POST", f"/admin/orders/{oid}", {"_token": t, "status": "shipped", "fee_status": "paid", "note": "Shipped"})
check("inspection has not passed" in h, "cannot ship before inspection passes")
c, h, _ = req(adm, "POST", f"/admin/orders/{oid}", {"_token": t, "status": "shipped", "fee_status": "half", "inspection_result": "pass", "note": "Shipped"})
check("fee is not fully paid" in h, "cannot ship before fee fully paid")
c, h, _ = req(adm, "POST", f"/admin/orders/{oid}", {"_token": t, "status": "inspection", "fee_status": "half", "inspection_result": "pass", "note": "Inspection passed: 80 pcs checked, 0 critical, 1 minor. Call 98765 43210", "eta": "2027-02-20"})
check("Order updated" in h, "inspection stage saved")
c, h, _ = req(adm, "POST", f"/admin/orders/{oid}", {"_token": t, "status": "shipped", "fee_status": "paid", "inspection_result": "pass", "shipping_mode": "sea", "tracking_ref": "MAEU123", "note": "Sailed from Mundra.", "eta": "2027-02-20"})
check("Order updated" in h, "shipped after pass + paid fee")
c, h, _ = req(buyer, "GET", order_path)
check("Sailed from Mundra." in h and "Feb 20, 2027" in h and "98765" not in h and "PASS" in h, "buyer sees updates (contacts masked), ETA, inspection")

# ---------------- Other ownership and role checks ----------------
other = client()
c, h, _ = req(other, "GET", "/register"); t = tok(h)
req(other, "POST", "/register", {"_token": t, "name": "Bob", "company": "Bob Co", "email": "bob@example.com", "country": "United States", "password": "Secret1234", "password_confirmation": "Secret1234", "terms": "1"})
follow(other, mail_link("verify-email/"))
c, h, _ = req(other, "GET", rfq_path)
check(c == 404, "other buyer cannot open someone's request")
c, h, _ = req(other, "GET", order_path)
check(c == 404, "other buyer cannot open someone's order")
c, h, _ = req(buyer, "GET", "/admin")
check(c == 403, "buyer blocked from admin")
c, h, _ = req(ven, "GET", "/admin")
check(c == 403, "factory blocked from admin")
c, h, final = req(ven, "GET", "/dashboard")
check("/supplier" in final, "factory sent to own panel from buyer area")
c, h, final = req(buyer, "GET", "/supplier")
check("/dashboard" in final, "buyer sent to own dashboard from factory area")
c, h, _ = req(ven, "GET", f"/supplier/products/{pid}/edit")
c2, h2, _ = req(nf, "GET", f"/supplier/products/{pid}/edit")
check(c == 200 and c2 == 404, "factory cannot edit another factory's product")
c, h, _ = req(other, "GET", "/requests/new"); t = tok(h)
c, h, final = req(other, "POST", "/requests", {"_token": t, "category_id": bag, "product_name": "Weekender bag", "description": "Leather weekender", "quantity": "400", "unit": "pcs"})
orid = urllib.parse.urlparse(final).path.rsplit("/", 1)[1]
c, h, _ = req(other, "POST", f"/requests/{orid}/cancel", {"_token": t})
check("Tick the box" in h, "cancel needs confirmation (server check)")
c, h, _ = req(other, "POST", f"/requests/{orid}/cancel", {"_token": t, "sure": "1"})
check("Request cancelled" in h, "buyer cancelled request")
c, h, _ = req(ven, "GET", f"/supplier/buyer-requests/{orid}")
check(c == 404, "factory cannot open a cancelled request")

# ---------------- Settings change flows into calculator ----------------
c, h, _ = req(adm, "GET", "/admin/settings"); t = tok(h)
vals = dict(re.findall(r'name="([a-z_]+)" type="(?:number|text|email)"[^>]*value="([^"]*)"', h))
vals.update({"_token": t, "india_extra_tariff": "17", "tariff_note": re.search(r'name="tariff_note"[^>]*>([^<]*)<', h).group(1)})
c, h, _ = req(adm, "POST", "/admin/settings", vals)
check("Settings saved" in h, "tariff setting changed to 17%")
r = urllib.request.Request(B + "/landed-cost-calculator", data=urllib.parse.urlencode({"_token": tok(req(g, "GET", "/landed-cost-calculator")[1]), "origin": "india", "unit_price_usd": "10", "quantity": "1000", "mode": "sea", "mfn_rate": "10"}).encode(), method="POST", headers={"Accept": "application/json", "Content-Type": "application/x-www-form-urlencoded"})
check(json.loads(g.open(r).read())["duty_rate"] == 27, "calculator uses new India tariff (10 + 17)")

exec(open(os.path.join(os.path.dirname(os.path.abspath(__file__)), "cms_tests.py")).read())

# ---------------- Admin login with 2-step, backup code, headers, log, installer ----------------
f2 = client()
c, h, final = login(f2, "admin@headfordsourcing.local", "NewStrongPass1")
check("/two-factor" in final, "admin password alone is not enough")
c, h, final = req(f2, "POST", "/two-factor", {"_token": tok(h), "code": totp(secret)})
check(final.endswith("/admin"), "admin in with password + phone code")
f3 = client()
c, h, final = login(f3, "admin@headfordsourcing.local", "NewStrongPass1")
c, h, final = req(f3, "POST", "/two-factor", {"_token": tok(h), "code": recovery[0]})
check(final.endswith("/admin"), "backup code works")
f4 = client()
c, h, final = login(f4, "admin@headfordsourcing.local", "NewStrongPass1")
c, h, final = req(f4, "POST", "/two-factor", {"_token": tok(h), "code": recovery[0]})
check("not correct" in h, "backup code works only once")
hd = urllib.request.urlopen(B + "/").headers
check("frame-ancestors 'none'" in (hd.get("Content-Security-Policy") or "") and hd.get("X-Frame-Options") == "DENY", "security headers present")
c, h, _ = req(adm, "GET", "/admin/activity")
check(all(x in h for x in ["login failed", "vendor quote approved", "order updated", "supplier identity changed", "rfq created"]), "activity log records key events")
c, h, _ = req(g, "GET", "/install?key=wrong")
check(c == 404, "installer refuses wrong key")
c, h, _ = req(g, "GET", "/install?key=test-key-123")
c2, h2, _ = req(g, "GET", "/install?key=test-key-123")
check(c == 200 and c2 == 404, "installer runs once then locks itself")
try:
    os.remove(APP + "/storage/app/installed.lock")
except FileNotFoundError:
    pass

print(f"\nPASSED: {passes}  FAILED: {len(fails)}")
for f in fails:
    print(" -", f)
sys.exit(1 if fails else 0)
