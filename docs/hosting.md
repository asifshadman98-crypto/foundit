# FoundIt — Beginner Step-by-Step Guide for InfinityFree

This guide walks you through hosting **FoundIt** on **InfinityFree** from scratch — no coding or terminal experience required.

**Good news:** Because FoundIt now uses **SQLite** with automatic setup, you **do NOT** need to create a MySQL database, use phpMyAdmin, or edit any database password files. Just upload the files and open your website!

> ⏱ **Time needed:** ~10–15 minutes  
> 💰 **Cost:** Free (no credit card needed, stays online for 30+ days)

---

## Step 1 — Create Your Free InfinityFree Account

1. Go to <https://app.infinityfree.com> in your browser and click **Sign Up**.
2. Enter your email and password, then open your email inbox and click the **verification link** they send you.
3. Once logged in to the InfinityFree dashboard, click **Create Account** (green/blue button).
4. Choose a **Subdomain**:
   - Type a short name you like (for example: `foundit-campus`).
   - Pick any free domain ending (for example: `.infinityfreeapp.com` or `.rf.gd`).
   - Click **Check Availability**.
5. On the next screen, leave **Account Label** as is (or type `FoundIt`), leave **Account Password** auto-generated, and click **Create Account**.
6. Wait 1–2 minutes until your account status changes from *Creating* to **Active**, then click **Open Control Panel** (or **Manage** → **Control Panel**).
   - If it shows an "Important Notice" popup asking to approve emails, click **I Approve**.

---

## Step 2 — Switch PHP to Version 8.2 or Higher (Very Important!)

FoundIt requires **PHP 8.1 or newer**. If the server is on PHP 7.x, the website will show an error.

1. In your InfinityFree **Control Panel** (or Client Area → **Manage**), look for **Software** → **Select PHP Version** (or **PHP Settings**).
2. Change the PHP version dropdown to **8.2**, **8.3**, or **8.4**.
3. Click **Save** / **Apply**.

---

## Step 3 — Prepare a `.zip` File on Your Computer

Because the project is only ~1.5 MB total, you can upload everything in one `.zip` file!

> ⚠️ **Important beginner tip:** Do **NOT** right-click and zip the outer `web_final_project_asif` folder from the outside. Open the folder **first** and zip what is *inside* it — otherwise InfinityFree puts everything into a subfolder instead of the main website URL.

1. Open your project folder (`web_final_project_asif`) in Windows File Explorer so you can see `index.php`, `app`, `uploads`, etc.
2. Press **`Ctrl + A`** to select everything inside.
   - If you see a hidden `.git` folder, hold `Ctrl` and click `.git` once to unselect it (optional, saves upload time).
3. Right-click on any selected file → **Compress to… → ZIP file** (on Windows 10: **Send to → Compressed (zipped) folder**).
4. Name the zip file `foundit.zip`.
   - *(Note: if `storage/foundit.sqlite` exists on your PC from local testing, delete that `.sqlite` file before zipping so the live website creates a fresh database.)*

---

## Step 4 — Upload and Extract into `htdocs`

1. Go back to your InfinityFree **Client Area** (<https://app.infinityfree.com>) → click your account → click **File Manager** (opens in a new tab).
2. Double-click the **`htdocs`** folder to open it.
   - All your website files must live inside `htdocs`.
3. Look inside `htdocs`: if you see a default file named **`index2.html`** (or `Coming Soon`), right-click it → **Delete** (otherwise InfinityFree will show that page instead of FoundIt).
4. At the bottom-left (or top toolbar) of File Manager, click the **Upload** icon → **Upload File** → choose your `foundit.zip`.
5. Wait a few seconds for `foundit.zip` to finish uploading.
6. Click/select `foundit.zip` inside `htdocs` → click **Extract** (or right-click → **Extract**).
7. Once extracted, delete `foundit.zip` from `htdocs` to keep things clean.
8. **Double-check:** Inside `htdocs`, you should immediately see `index.php`, `login.php`, `.htaccess`, `app/`, `storage/`, `uploads/`, etc. (If you accidentally see a subfolder inside `htdocs`, move everything out into `htdocs` directly.)

---

## Step 5 — Make Sure `storage` and `uploads` Can Save Data

FoundIt needs permission to create `storage/foundit.sqlite` and save uploaded photos inside `uploads/items/`.

1. In File Manager inside `htdocs`, right-click the **`storage`** folder → **CHMOD** (or **Permissions**).
2. Make sure the number is **`755`** (Owner: Read/Write/Execute checked) → click **Save**.
3. Do the same check for **`uploads`** and open `uploads/` to check **`uploads/items`** (`755`).

---

## Step 6 — Open Your Website and Test Everything!

1. Open your browser and visit your InfinityFree link (for example `https://foundit-campus.infinityfreeapp.com`).
2. **Wait 1–2 seconds on the first load:** FoundIt automatically creates `storage/foundit.sqlite`, builds all 5 tables, and inserts the 13 demo items!
3. Check these 4 things to be 100% sure everything works:
   - **Home page:** You see the 13 seeded lost & found items and images.
   - **Signup & Photo Upload:** Click **Sign up**, create a test student account, and click **Post item** to post a **Found** item with a small photo (proves the database and photo uploads work!).
   - **Admin Dashboard:** Log out, then log in as the demo admin:
     - **Email:** `admin@campus.edu`
     - **Password:** `Admin@123`
     - Open **Admin** in the top menu → confirm the charts appear and **Export CSV** downloads a file.
   - **404 Page:** Visit `https://your-site.infinityfreeapp.com/random-wrong-page` → you should see FoundIt's custom 404 page.

> 🔒 **Important Security Step:** Before sharing your link publicly, go to **Profile → Change password** while logged in as `admin@campus.edu` and change `Admin@123` to your own secret password!

---

## Keeping Your Site Running Smoothly for 30+ Days

- Your database (`storage/foundit.sqlite`) and uploaded photos stay saved permanently on InfinityFree's disk.
- Free InfinityFree accounts can be suspended if they sit completely unused for a long time (months). Simply open your website or InfinityFree panel once every couple of weeks to keep it active.
- **Want free HTTPS (padlock icon)?** In the InfinityFree Client Area, click **Free SSL Certificates** → add your subdomain → follow the 2-click automatic CNAME setup (takes ~15 minutes to issue).

---

## Optional: Auto-Upload Future Changes from GitHub

InfinityFree does **not** connect directly to GitHub like Vercel. If you later edit your code on GitHub and don't want to re-upload `.zip` files manually:

1. In InfinityFree Client Area → **FTP Details**, copy your **FTP Hostname** (`ftpupload.net`), **FTP Username**, and **FTP Password**.
2. In your GitHub repo → **Settings → Secrets and variables → Actions**, save `FTP_SERVER`, `FTP_USERNAME`, and `FTP_PASSWORD`.
3. Add a `.github/workflows/deploy.yml` using `SamKirkland/FTP-Deploy-Action` pointing to `server-dir: /htdocs/` (and excluding `storage/*.sqlite*` and `uploads/items/*` so live data is never overwritten).

---

## Troubleshooting

| Problem | How to fix it |
|---|---|
| Blank page or syntax error mentioning `never` | PHP version is still on 7.x. Go back to **Step 2** and select PHP **8.2 / 8.3 / 8.4**. |
| `"Could not connect to the database."` | Right-click `storage` in File Manager → **CHMOD** → set to `755` (or `775`). Also verify PHP ≥ 8.2 is active. |
| Default "Coming Soon" page appears | You left `index2.html` inside `htdocs`, or put files in a subfolder. Delete `index2.html` and make sure `index.php` is directly inside `htdocs`. |
| Images show broken icons (404) | Check that the `uploads/` folder (with `uploads/items/` inside it) was uploaded into `htdocs` with `755` permissions. |
| Photos fail to upload | Ensure `uploads/items/` is `755` and the photo is JPG, PNG, or WebP under **3 MB**. |
| Clicking a non-existent page shows InfinityFree's 404 | Make sure `.htaccess` (starts with a dot!) was uploaded directly inside `htdocs`. |
