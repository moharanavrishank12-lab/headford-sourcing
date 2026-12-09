# Cloud plan: GitHub se Cloudways, aur AI teams cloud par

## 1. Rule
Website sirf GitHub se live jaati hai, aur sirf tab jab GitHub par **Website checks** green ho
(repo > Actions tab). Laal (fail) ho toh live nahi karna.

## 1a. Seedha GitHub se server (auto deploy)
`.github/workflows/deploy.yml`: checks green hote hi naya version **test** app par khud chala jaata hai.
**Live** par sirf tab jab Jiten GitHub > Actions > Deploy > Run workflow > `live` chune
(aur us version ke checks green hon). Server details GitHub > Settings > Environments (`test`, `live`)
mein secrets: `SSH_HOST`, `SSH_USER`, `SSH_PASSWORD`, `ENV_FILE`. Claude Cloudways ko kabhi nahi kholta.

## 1b. Test copy (staging) pehle
Cloudways par ek alag app, uske apne `*.cloudwaysapps.com` address par. Same GitHub repo, same steps
(neeche section 2), bas `.env` mein:
`APP_URL=https://<test-app-address>` aur `STAGING_PASSWORD=<koi lamba password>`.
Har page user `headford` + woh password maangta hai, aur Google ko kuch index nahi karne diya jaata.
Sab check karne ke baad live app banta hai (STAGING_PASSWORD khaali).

## 2. Pehli baar live (Jiten ke "haan" ke baad)
1. Cloudways > Application > **Application Settings**: webroot `public_html/public`.
2. Cloudways > Application > **Deployment via Git** > *Generate SSH keys* > key copy karo.
3. GitHub > headford-sourcing > Settings > **Deploy keys** > Add key > paste > (Allow write access OFF) > Add.
4. Cloudways Deployment via Git: address `git@github.com:moharanavrishank12-lab/headford-sourcing.git`,
   branch `main`, path `public_html` > **Start deployment**.
5. Cloudways File Manager / SFTP se `public_html/.env` banao (private file, git mein nahi). Usmein
   database details, mail app password, `INSTALL_KEY` (koi bhi lamba random) aur `TEAM_REPORT_TOKEN` daalo.
6. Browser: `https://headfordsourcing.com/install?key=<INSTALL_KEY>` ek baar. Phir `.env` se INSTALL_KEY khaali.
7. Cloudways > SSL: Let's Encrypt + **Enforce HTTPS** on. Domain mein `www` bhi jodo (site khud non-www par bhejti hai).
8. Admin login > naya password > 2-step login > Page texts / Google & sharing bharo.
9. Google Search Console: property `https://headfordsourcing.com` > HTML tag code > Admin > Page texts >
   Google & sharing mein daalo > Verify > Sitemaps mein `sitemap.xml` submit.

## 3. Har update
1. Code GitHub `main` par aata hai > Actions green.
2. Cloudways > Deployment via Git > **Pull**.
3. Admin > **Updates** > *Apply updates* (database changes + cache clear). Bas.
Kuch galat ho: Cloudways Deployment via Git mein pichla commit chuno ya GitHub par revert karo, phir Pull.

## 3b. Autopilot (bina AI ke chalne wala kaam)
Website khud har 15 minute check karti hai (GitHub ka "Autopilot" schedule) aur jo kaam due hai woh karti hai:
health check + alert (har ghante), naye factories ko day 3/7 reminder (11:00 IST), CEO daily report email (21:00 IST),
safai (03:30 IST), contact form ka turant auto-reply. Admin > Autopilot: on/off, report kis email par jaye, Run now, history.
Claude subscription na ho tab bhi yeh chalta rahega. Claude roz in rules aur templates ko sudharta hai (naya version GitHub se aata hai).
GitHub ka schedule 60 din bina kisi push ke band ho jaata hai; tab Actions > Autopilot > Enable workflow dabana, ya Cloudways Cron mein
`php artisan autopilot:tick` har 15 minute.

## 4. AI teams cloud par
Har team ek Claude skill hai (`headford-sourcing-tech/finance/marketing/sales/support/field`).
Cloud par woh scheduled tasks ki tarah chalenge (Jiten ka laptop band ho tab bhi).
Sab ka common data source:

`GET https://headfordsourcing.com/team-report?date=YYYY-MM-DD` header `Authorization: Bearer <TEAM_REPORT_TOKEN>`

Sirf ginti aur order numbers deta hai: koi email, naam, phone, GST ya bank detail nahi.
Token galat/khaali = 404. Token sirf scheduled task ke andar rakho, kahin share mat karo.

| Team | Kab (IST) | Kya karegi |
|---|---|---|
| Tech | roz 08:10 | site up, /up, SSL, sitemap, errors_logged_today; GitHub Actions status; issue ho toh Jiten ko alert |
| Support | roz 09:10 | overdue weekly updates, inspection pending orders, hidden products; buyer update drafts |
| Sales | Mon-Fri 18:40 (US subah) | naye enquiries/requests, follow-up drafts (Jiten approve kare tab bhejna) |
| Finance | roz 21:10 | unpaid/half fees, naye orders ki FOB value, margin check; month end P&L draft |
| Field | roz 08:40 | factories waiting docs/visit, inspections due; Agra/Jaipur team ke liye checklist |
| Marketing | Tue/Fri 11:10 | guides live/drafts, naya guide draft (CMS mein Draft, Jiten Publish kare) |
| CEO summary | roz 21:40 | sab teams ki ek page report Jiten ko |

Rules jo har task mein likhe honge:
- Koi email/message bina Jiten ki approval ke nahi jayega. jiten.azureinc@gmail.com se kabhi kuch nahi bhejna.
- Website par kuch publish/delete nahi; sirf Draft.
- Mark ID (mark@headfordtechnology.biz) sirf sales emails ke liye.

## 5. Live jaane se pehle ki checklist
- [ ] GitHub Actions green
- [ ] Legal pages lawyer se checked (Admin > Page texts > Legal)
- [ ] Duty rates customs broker se confirm (Admin > Categories)
- [ ] Demo factories/products/accounts hataye ya band kiye
- [ ] Cloudways daily backup on
- [ ] Search Console verified, sitemap submitted
- [ ] Ek poora test order (buyer > request > quote > accept > order updates)
