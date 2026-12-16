"""Eksekusi Black Box Testing BB-01 s.d. BB-22 (Tabel 4.16 draf) terhadap SIKAP yang berjalan.

Pengujian dilakukan dari luar, lewat browser dan permintaan HTTP yang sama dengan yang dikirim browser.
Data acuan (rumus, daftar target yang sah) dihitung sendiri dari database demo dan aturan di BAB 3,
bukan diambil dari tampilan website.

    python docs/draf-skripsi/blackbox/run_blackbox.py --db <demo.sqlite> --base http://127.0.0.1:8765

Wajib memakai database demo ThesisDemoSeeder yang baru di-seed. Skrip ini menambah penilaian,
pegawai, instrumen, dan periode, serta menutup periode berjalan.
"""
import argparse
import csv as csvmod
import io
import datetime as dt
import json
import re
import sqlite3
import subprocess
import sys
import time
from decimal import ROUND_HALF_UP, Decimal
from pathlib import Path
from urllib.parse import urlencode

from playwright.sync_api import sync_playwright

PASSWORD = "password"
results = []


# ---------- utilitas ----------

def rnd(x, places=2):
    return float(Decimal(str(x)).quantize(Decimal(1).scaleb(-places), rounding=ROUND_HALF_UP))


def idn(x, places=2):
    return f"{rnd(x, places):.{places}f}".replace(".", ",")


def record(bb, uc, skenario, harapan, aktual, ok, bukti=""):
    status = "Berhasil" if ok else "Gagal"
    results.append({"id": bb, "uc": uc, "skenario": skenario, "harapan": harapan, "aktual": aktual, "status": status, "bukti": bukti})
    print(f"{bb}: {status} - {aktual}")


class Db:
    def __init__(self, path):
        self.c = sqlite3.connect(path)
        self.c.row_factory = sqlite3.Row

    def q(self, sql, *args):
        return [dict(r) for r in self.c.execute(sql, args)]

    def one(self, sql, *args):
        rows = self.q(sql, *args)
        return rows[0] if rows else None

    def users(self):
        return self.q("select u.id,u.name,u.email,u.department_id,u.is_active,r.code,r.level from users u left join roles r on r.id=u.role_id")

    def open_period(self):
        return self.one("select * from assessment_periods where status='open' order by id desc limit 1")

    def version(self, vid):
        v = self.one("select * from instrument_versions where id=?", vid)
        v["aspects"] = [a["id"] for a in self.q("select id from aspects where instrument_version_id=? order by position,id", vid)]
        return v

    def pending(self, period_id, evaluator_id):
        return self.q("""select t.evaluatee_id from assessment_tasks t where t.assessment_period_id=? and t.evaluator_id=?
            and not exists (select 1 from assessments a where a.assessment_period_id=t.assessment_period_id and a.evaluator_id=t.evaluator_id and a.evaluatee_id=t.evaluatee_id)""",
                      period_id, evaluator_id)

    def summary(self, period_id, evaluatee_id, version):
        """Rumus BAB 4: laporan valid = semua butir terisi dalam skala; rata-rata = total skor / (n x jumlah butir)."""
        ids, lo, hi = set(version["aspects"]), version["scale_min"], version["scale_max"]
        reports = self.q("select id,recommendation_status from assessments where assessment_period_id=? and evaluatee_id=?", period_id, evaluatee_id)
        valid, scores = [], []
        for r in reports:
            det = self.q("select aspect_id,score from assessment_details where assessment_id=?", r["id"])
            if {d["aspect_id"] for d in det} == ids and len(det) == len(ids) and all(lo <= d["score"] <= hi for d in det):
                valid.append(r)
                scores += [d["score"] for d in det]
        n = len(valid)
        avg = sum(scores) / (n * len(ids)) if n else None
        mult = version["conversion_multiplier"]
        return {"n": n, "excluded": len(reports) - n, "avg": avg, "final": avg * float(mult) if avg is not None and mult else None,
                "yes": sum(1 for r in valid if r["recommendation_status"]), "no": sum(1 for r in valid if not r["recommendation_status"])}


class Client:
    def __init__(self, browser, base, out):
        self.base, self.out = base, out
        self.ctx = browser.new_context(viewport={"width": 1440, "height": 900})
        self.page = self.ctx.new_page()

    def login(self, email, password=PASSWORD):
        # POST /login dibatasi 10 percobaan per menit per IP (throttle:10,1). Semua klien skrip
        # berbagi satu IP, jadi bila terkena HTTP 429 skrip menunggu jendela itu habis lalu mengulang.
        for _ in range(3):
            self.page.goto(f"{self.base}/login")
            self.page.fill("#email", email)
            self.page.fill("#password", password)
            with self.page.expect_response(lambda r: r.url.rstrip("/").endswith("/login") and r.request.method == "POST") as info:
                self.page.click("button[type=submit]")
            self.page.wait_for_load_state("networkidle")
            if info.value.status != 429:
                return self.page.url
            time.sleep(61)
        raise RuntimeError(f"Login {email} terus dibatasi (HTTP 429)")

    def get(self, path):
        resp = self.page.goto(f"{self.base}{path}")
        self.page.wait_for_load_state("networkidle")
        return resp.status, self.page.url, self.page.content()

    def token(self):
        return self.page.locator("input[name=_token]").first.get_attribute("value")

    def send(self, path, fields, method="POST", referer=None):
        """Kirim formulir seperti browser: GET halaman asal dulu (untuk token dan alamat kembali)."""
        if referer:
            self.page.goto(f"{self.base}{referer}")
        pairs = [("_token", self.token())] + ([("_method", method)] if method != "POST" else []) + list(fields)
        resp = self.ctx.request.post(f"{self.base}{path}", data=urlencode(pairs),
                                     headers={"Content-Type": "application/x-www-form-urlencoded", "Referer": f"{self.base}{referer or '/dashboard'}"})
        return resp.status, resp.url, resp.text()

    def raw(self, method, path):
        resp = self.ctx.request.fetch(f"{self.base}{path}", method=method, max_redirects=0)
        return resp.status

    def shot(self, name):
        # Jendela diperbesar setinggi halaman (bukan full_page) agar sidebar ikut memanjang.
        size = {"width": 1440, "height": 900}
        for wait in (400, 300):
            height = self.page.evaluate("document.documentElement.scrollHeight")
            self.page.set_viewport_size({"width": size["width"], "height": max(size["height"], height)})
            self.page.wait_for_timeout(wait)
        self.page.screenshot(path=str(self.out / f"{name}.png"))
        self.page.set_viewport_size(size)
        return f"{name}.png"

    def close(self):
        self.ctx.close()


def assessment_fields(period, version, scores, recommendation=None):
    fields = [("period_id", period["id"]), ("version_id", version["id"])]
    fields += [(f"aspects[{a}]", s) for a, s in scores.items()]
    if recommendation is not None:
        fields.append(("recommendation", recommendation))
    return fields


def text_of(html):
    return re.sub(r"\s+", " ", re.sub(r"<[^>]+>", " ", html))


# ---------- skenario ----------

def main():
    sys.stdout.reconfigure(encoding="utf-8")
    ap = argparse.ArgumentParser()
    ap.add_argument("--db", required=True)
    ap.add_argument("--base", default="http://127.0.0.1:8765")
    ap.add_argument("--out", default=str(Path(__file__).parent))
    args = ap.parse_args()
    out = Path(args.out)
    out.mkdir(parents=True, exist_ok=True)
    db = Db(args.db)
    base = args.base.rstrip("/")

    users = db.users()
    by_email = {u["email"]: u for u in users}
    admin, kadis = by_email["admin@sikap.test"], by_email["kadis@sikap.test"]
    period = db.open_period()
    version = db.version(period["instrument_version_id"])
    aspects = version["aspects"]
    lo, hi = version["scale_min"], version["scale_max"]
    unit_id = period["work_unit_id"]
    roles = {r["code"]: r["id"] for r in db.q("select id,code from roles")}

    staff = [u for u in users if u["code"] == "staff" and u["is_active"]]
    # Penilai utama S: staf dengan minimal tiga tugas tertunda.
    S = next(u for u in staff if len(db.pending(period["id"], u["id"])) >= 3)
    s_pending = [p["evaluatee_id"] for p in db.pending(period["id"], S["id"])]
    user = {u["id"]: u for u in users}

    with sync_playwright() as pw:
        browser = pw.chromium.launch()

        # BB-01 Login
        c = Client(browser, base, out)
        c.login("admin@sikap.test", "sandi-salah")
        wrong_ok = c.page.url.endswith("/login") and "Email atau Password salah" in c.page.content()
        c.shot("BB-01a")
        c.login("admin@sikap.test")
        admin_ok = c.page.url.endswith("/dashboard") and "Manajemen Pegawai" in c.page.content()
        c.close()
        c = Client(browser, base, out)
        c.login(S["email"])
        staff_ok = c.page.url.endswith("/dashboard") and "Manajemen Pegawai" not in c.page.content()
        c.close()
        record("BB-01", "UC-01", "Login dengan kredensial salah, lalu kredensial sah Admin dan Staf",
               "Masukan salah ditolak; akses sah sesuai peran",
               f"Sandi salah: tetap di /login dengan pesan \"Email atau Password salah.\" ({'ya' if wrong_ok else 'tidak'}). Admin masuk dashboard dengan menu pengelolaan ({'ya' if admin_ok else 'tidak'}). Staf masuk tanpa menu pengelolaan ({'ya' if staff_ok else 'tidak'}).",
               wrong_ok and admin_ok and staff_ok, "BB-01a.png")

        # BB-02 Logout
        c = Client(browser, base, out)
        c.login(S["email"])
        c.page.click("form[action$='/logout'] button")
        c.page.wait_for_load_state("networkidle")
        status, url, _ = c.get("/assessments")
        ok = url.endswith("/login")
        record("BB-02", "UC-12", "Logout lalu membuka halaman terlindungi (/assessments)", "Sesi berakhir dan diminta login kembali",
               f"Setelah logout, /assessments dialihkan ke {url.replace(base, '')}.", ok)
        c.close()

        # BB-03 Dashboard tiga peran
        found = {}
        for label, email, marker in [("Admin", "admin@sikap.test", "Monitoring Penilaian"), ("Pimpinan", "kadis@sikap.test", "Ringkasan Evaluasi"), ("Staf", S["email"], "Target Penilaian")]:
            c = Client(browser, base, out)
            c.login(email)
            html = c.page.content()
            leak = re.search(r"dinilai oleh|Penilai Anda|Rincian per penilai", html, re.I)
            found[label] = (marker in html, not leak, "Ringkasan Evaluasi" in html)
            c.shot(f"BB-03-{label.lower()}")
            c.close()
        record("BB-03", "UC-02", "Membuka dashboard sebagai Admin, Pimpinan, dan Staf", "Ringkasan mengikuti peran tanpa membuka penilai kepada target",
               "; ".join(f"{k}: penanda peran {'ada' if v[0] else 'tidak ada'}, tanpa identitas penilai {'ya' if v[1] else 'tidak'}" for k, v in found.items())
               + f"; Ringkasan Evaluasi hanya pada Pimpinan ({'ya' if found['Pimpinan'][2] and not found['Staf'][2] else 'tidak'}).",
               all(v[0] and v[1] for v in found.values()) and found["Pimpinan"][2] and not found["Staf"][2], "BB-03-admin.png, BB-03-pimpinan.png, BB-03-staf.png")

        A = Client(browser, base, out)
        A.login("admin@sikap.test")

        # BB-05 Data pegawai tidak lengkap
        before = db.one("select count(*) n from users")["n"]
        st, url, html = A.send("/admin/employees", [("name", ""), ("email", "bukan-email"), ("password", "rahasia123"), ("password_confirmation", "rahasia123"),
                                                   ("role_id", roles["kabid"]), ("work_unit_id", unit_id), ("department_id", ""), ("is_active", "1")], referer="/admin/employees/create")
        A.page.set_content(html)
        A.shot("BB-05")
        after = db.one("select count(*) n from users")["n"]
        invalid = len(re.findall(r"<li>", html.split('alert-danger', 1)[1].split("</div>", 1)[0])) if "alert-danger" in html else 0
        messages = re.findall(r"<li>([^<]+)</li>", html.split('alert-danger', 1)[1].split("</div>", 1)[0]) if "alert-danger" in html else []
        ok = after == before and invalid >= 2
        record("BB-05", "UC-03/04", "Menyimpan data pegawai tidak lengkap (nama kosong, email tidak valid)", "Data tidak valid ditolak dan tidak tersimpan",
               f"Formulir kembali dengan {invalid} pesan kesalahan ({'; '.join(messages)}); jumlah pengguna tetap {after}.", ok, "BB-05.png")

        # BB-06 Target sesuai jenjang
        def allowed(ev, tg):
            if ev["id"] == tg["id"] or not tg["is_active"] or tg["level"] not in (1, 2, 3) or abs(ev["level"] - tg["level"]) > 1:
                return False
            return ev["level"] == 1 or tg["level"] == 1 or (ev["department_id"] is not None and ev["department_id"] == tg["department_id"])
        participants = {r["user_id"] for r in db.q("select user_id from assessment_period_user where assessment_period_id=?", period["id"])}
        expected = sorted(u["name"] for u in users if u["id"] in participants and allowed(S, u))
        C = Client(browser, base, out)
        C.login(S["email"])
        C.get("/assessments")
        C.shot("BB-06")
        shown = sorted({n.strip() for n in C.page.locator(".card h5, .card .fw-bold, td .fw-semibold, h6").all_inner_texts() if n.strip() in {u['name'] for u in users}})
        other_dept = next(u for u in staff if u["department_id"] != S["department_id"])
        s_self, _, _ = C.get(f"/assessment/{S['id']}")
        s_other, _, _ = C.get(f"/assessment/{other_dept['id']}")
        s_kadis, _, _ = C.get(f"/assessment/{kadis['id']}")
        post = C.send(f"/assessment/{other_dept['id']}", assessment_fields(period, version, {a: 7 for a in aspects}, 1), referer="/assessments")[0]
        saved = db.one("select count(*) n from assessments where evaluator_id=? and evaluatee_id=?", S["id"], other_dept["id"])["n"]
        ok = shown == expected and s_self == 403 and s_other == 403 and s_kadis == 403 and post == 403 and saved == 0
        record("BB-06", "UC-05, UC-08", "Memeriksa daftar target Staf, lalu membuka/mengirim penilaian untuk diri sendiri, staf bidang lain, dan Kepala Dinas",
               "Target mengikuti jenjang dan bidang; diri sendiri dan target tidak sah ditolak",
               f"Daftar target ({len(shown)} orang) {'sama dengan' if shown == expected else 'BERBEDA dari'} daftar yang dihitung dari aturan jenjang ({len(expected)} orang). Diri sendiri: HTTP {s_self}; staf bidang lain: HTTP {s_other}; Kepala Dinas (selisih dua tingkat): HTTP {s_kadis}; kirim paksa ke staf bidang lain: HTTP {post}, tersimpan {saved} laporan.",
               ok, "BB-06.png")

        # BB-09 Validasi skor
        T = s_pending[0]
        fields_bad = assessment_fields(period, version, {**{a: 7 for a in aspects}, aspects[0]: hi + 1}, 1)
        st1, _, h1 = C.send(f"/assessment/{T}", fields_bad, referer=f"/assessment/{T}")
        missing = assessment_fields(period, version, {a: 7 for a in aspects[1:]}, 1)
        st2, _, h2 = C.send(f"/assessment/{T}", missing, referer=f"/assessment/{T}")
        no_rec = assessment_fields(period, version, {a: 7 for a in aspects})
        st3, _, h3 = C.send(f"/assessment/{T}", no_rec, referer=f"/assessment/{T}")
        none_saved = db.one("select count(*) n from assessments where evaluator_id=? and evaluatee_id=? and assessment_period_id=?", S["id"], T, period["id"])["n"] == 0
        boundary = {a: (lo if i % 2 == 0 else hi) for i, a in enumerate(aspects)}
        C.get(f"/assessment/{T}")
        for a, s in boundary.items():
            C.page.locator(f"input[name='aspects[{a}]'][value='{s}']").check(force=True)
        C.page.locator("#rekomendasi_ya").check(force=True)
        C.page.locator("form[action*='/assessment/'] button[type=submit]").click()
        C.page.wait_for_load_state("networkidle")
        C.shot("BB-09")
        row = db.one("select id from assessments where evaluator_id=? and evaluatee_id=? and assessment_period_id=?", S["id"], T, period["id"])
        stored = {d["aspect_id"]: d["score"] for d in db.q("select aspect_id,score from assessment_details where assessment_id=?", row["id"])} if row else {}
        ok = none_saved and row is not None and stored == boundary and "berhasil" in C.page.content().lower()
        record("BB-09", "UC-08", f"Mengisi skor di luar skala ({hi + 1}), butir tidak lengkap, tanpa rekomendasi; lalu skor batas {lo} dan {hi} lewat formulir",
               "Validasi mengikuti skala dan kelengkapan instrumen", f"Tiga kiriman tidak valid ditolak tanpa data tersimpan ({'ya' if none_saved else 'tidak'}). Kiriman dengan skor batas {lo}/{hi} tersimpan dengan nilai yang sama persis ({'ya' if stored == boundary else 'tidak'}) dan muncul pesan berhasil.",
               ok, "BB-09.png")

        # BB-10 Kiriman terkunci
        _, url10, html10 = C.get(f"/assessment/{T}")
        locked_msg = "sudah menilai" in html10
        put = C.raw("PUT", f"/assessment/{T}")
        record("BB-10", "UC-08", "Setelah mengirim, membuka kembali formulir target yang sama dan mencoba mengubah (PUT)", "Kiriman terkunci; perubahan ditolak",
               f"Formulir tidak dibuka, pengguna diarahkan ke {url10.replace(base, '')} dengan pesan \"Anda sudah menilai pegawai ini.\" ({'ya' if locked_msg else 'tidak'}); permintaan PUT dijawab HTTP {put}.",
               locked_msg and put in (405, 419), "")

        # BB-11 Kiriman ganda
        st, _, h = C.send(f"/assessment/{T}", assessment_fields(period, version, {a: 9 for a in aspects}, 0), referer="/assessments")
        count = db.one("select count(*) n from assessments where evaluator_id=? and evaluatee_id=? and assessment_period_id=?", S["id"], T, period["id"])["n"]
        stored2 = {d["aspect_id"]: d["score"] for d in db.q("select aspect_id,score from assessment_details where assessment_id=?", row["id"])}
        ok = count == 1 and stored2 == boundary and "sudah menilai" in h
        record("BB-11", "UC-08", "Mengirim ulang penilaian untuk pasangan dan periode yang sama dengan skor berbeda", "Duplikasi ditolak; data pertama tidak berubah",
               f"Ditolak dengan pesan \"Anda sudah menilai pegawai ini.\"; jumlah laporan pasangan ini tetap {count}; skor awal tidak berubah ({'ya' if stored2 == boundary else 'tidak'}).", ok)

        # BB-12 Riwayat
        _, _, hist = C.get("/assessments/history")
        C.shot("BB-12")
        rows = C.page.locator("[data-history-status]").count()
        tasks = db.one("select count(*) n from assessment_tasks where evaluator_id=?", S["id"])["n"] + db.one(
            "select count(*) n from assessments a where a.evaluator_id=? and not exists (select 1 from assessment_tasks t where t.assessment_period_id=a.assessment_period_id and t.evaluator_id=a.evaluator_id and t.evaluatee_id=a.evaluatee_id)", S["id"])["n"]
        other = next(u for u in staff if u["id"] != S["id"])
        _, _, hist_other = C.get(f"/assessments/history?evaluator={other['id']}&user={other['id']}")
        same = C.page.locator("[data-history-status]").count() == rows
        no_evaluators = not re.search(r"dinilai oleh|Penilai Anda", hist, re.I)
        record("BB-12", "UC-09", "Membuka riwayat sendiri, lalu mencoba membuka riwayat pegawai lain lewat parameter URL", "Hanya kiriman milik pengguna; tidak membuka penilai terhadap dirinya",
               f"Riwayat menampilkan {rows} baris = jumlah tugas/kiriman milik penilai ({tasks}) ({'ya' if rows == tasks else 'tidak'}). Parameter pegawai lain diabaikan, isi tetap sama ({'ya' if same else 'tidak'}). Tidak ada informasi siapa yang menilai pengguna ({'ya' if no_evaluators else 'tidak'}).",
               rows == tasks and same and no_evaluators, "BB-12.png")

        # BB-13 Hitung manual
        A.get("/admin/summary")
        A.shot("BB-13")
        targets = [u for u in users if u["level"] in (1, 2, 3)]
        checked, mismatches = 0, []
        for u in targets:
            ref = db.summary(period["id"], u["id"], version)
            if not ref["n"]:
                continue
            row_text = " ".join(A.page.locator(f"#employee-row-{u['id']}").inner_text().split())
            expect = [f"{ref['n']} valid", idn(ref["avg"]), idn(ref["final"]), f"Ya: {ref['yes']} / Tidak: {ref['no']}"]
            checked += 1
            if not all(e in row_text for e in expect):
                mismatches.append(f"{u['name']}: harap {expect}, tampil \"{row_text[:120]}\"")
        record("BB-13", "UC-10", "Membandingkan rekap setiap pegawai dengan hitungan manual dari data mentah (rata-rata = total skor / (laporan valid x butir), konversi x pengali, pembulatan 2 desimal di akhir)",
               "Nilai sesuai rumus dan pembulatan; rekomendasi sesuai kiriman",
               f"{checked} pegawai dicocokkan; {checked - len(mismatches)} sama persis (jumlah laporan valid, rata-rata, nilai konversi, Ya/Tidak)." + (" Selisih: " + "; ".join(mismatches[:3]) if mismatches else ""),
               checked > 0 and not mismatches, "BB-13.png")

        # BB-14 & BB-21 Ekspor
        def export(client, fmt):
            r = client.ctx.request.get(f"{base}/admin/summary/export?format={fmt}")
            return r.status, r.body()
        st_csv, csv_bytes = export(A, "csv")
        st_xlsx, xlsx_bytes = export(A, "xlsx")
        st_print, print_bytes = export(A, "print")
        xlsx_path = out / "_ekspor.xlsx"
        xlsx_path.write_bytes(xlsx_bytes)
        php = "require 'vendor/autoload.php'; $x=Shuchkin\\SimpleXLSX::parse($argv[1]); echo json_encode($x->rows());"
        xlsx_rows = json.loads(subprocess.run(["php", "-r", php, str(xlsx_path)], capture_output=True, text=True, check=True).stdout)
        xlsx_path.unlink()
        csv_rows = list(csvmod.reader(io.StringIO(csv_bytes.decode("utf-8-sig"))))
        header = csv_rows[0]
        names_csv = sorted(r[header.index("Pegawai")] for r in csv_rows[1:])
        names_xlsx = sorted(str(r[header.index("Pegawai")]) for r in xlsx_rows[1:])
        print_text = text_of(print_bytes.decode("utf-8"))
        avg_csv = {r[header.index("Pegawai")]: r[header.index("Rata-rata")] for r in csv_rows[1:]}
        avg_xlsx = {str(r[header.index("Pegawai")]): r[header.index("Rata-rata")] for r in xlsx_rows[1:]}
        same_values = all(abs(float(avg_csv[n] or 0) - float(avg_xlsx[n] or 0)) < 0.005 for n in avg_csv)
        in_print = all(n in print_text for n in names_csv)
        ok21 = st_csv == st_xlsx == st_print == 200 and names_csv == names_xlsx and same_values and in_print and header == [str(h) for h in xlsx_rows[0]]
        record("BB-21", "UC-10", "Mengekspor cakupan yang sama ke CSV, Excel, dan cetak, lalu membandingkan isinya", "Isi dan cakupan konsisten antarformat dan sesuai layar",
               f"CSV, XLSX, dan cetak berhasil (HTTP {st_csv}/{st_xlsx}/{st_print}). Header sama ({'ya' if header == [str(h) for h in xlsx_rows[0]] else 'tidak'}), {len(names_csv)} pegawai di CSV = {len(names_xlsx)} di XLSX ({'ya' if names_csv == names_xlsx else 'tidak'}), rata-rata per pegawai sama ({'ya' if same_values else 'tidak'}), semua nama ada di halaman cetak ({'ya' if in_print else 'tidak'}).",
               ok21)

        K = Client(browser, base, out)
        K.login("kadis@sikap.test")
        st_k, csv_k = export(K, "csv")
        _, _, k_summary = K.get("/admin/summary")
        K.page.locator("tbody button[aria-expanded], tbody [data-bs-toggle]").first.click()
        K.page.wait_for_timeout(300)
        K.shot("BB-14")
        hidden = "data-evaluator-identity-hidden" in K.page.content()
        st_staff_export = C.ctx.request.get(f"{base}/admin/summary/export?format=csv").status
        no_identity_col = not any(h.strip().lower() in ("penilai", "nama penilai", "evaluator") for h in header)
        ok14 = st_k == 200 and csv_k == csv_bytes and hidden and st_staff_export == 403 and no_identity_col
        record("BB-14", "UC-10", "Mengekspor sebagai Admin dan Pimpinan, membandingkan dengan laporan, lalu mencoba ekspor sebagai Staf", "Isi konsisten; identitas penilai tidak terbuka; di luar kewenangan ditolak",
               f"Ekspor Pimpinan identik dengan ekspor Admin ({'ya' if csv_k == csv_bytes else 'tidak'}) dan tidak memuat kolom identitas penilai ({'ya' if no_identity_col else 'tidak'}). Rincian per penilai disembunyikan bagi Pimpinan ({'ya' if hidden else 'tidak'}). Staf mengekspor: HTTP {st_staff_export}.",
               ok14, "BB-14.png")

        # BB-15 Log aktivitas
        _, _, logs = A.get("/admin/activity?q=pengingat")
        A.get("/admin/activity?category=assessment")
        A.shot("BB-15")
        log_text = text_of(A.page.content())
        target_name = user[T]["name"]
        no_content = target_name not in log_text and "Mengirim penilaian" in log_text
        attempts = {m: A.raw(m, "/admin/activity") for m in ("POST", "PUT", "DELETE")}
        st_kadis_log, _, _ = K.get("/admin/activity")
        st_staff_log, _, _ = C.get("/admin/activity")
        ok15 = no_content and all(v in (405, 419) for v in attempts.values()) and st_kadis_log == 403 and st_staff_log == 403
        record("BB-15", "UC-11", "Mencari kejadian dan memfilter kategori, mencoba mengubah/menghapus log, dan membuka log sebagai Pimpinan dan Staf", "Log hanya dapat dibaca sesuai akses; perubahan dan detail sensitif ditolak",
               f"Filter kategori Penilaian menampilkan kejadian \"Mengirim penilaian\" tanpa nama target atau skor ({'ya' if no_content else 'tidak'}). POST/PUT/DELETE ke log: HTTP {', '.join(str(v) for v in attempts.values())}. Pimpinan: HTTP {st_kadis_log}; Staf: HTTP {st_staff_log}.",
               ok15, "BB-15.png")

        # BB-16 Akses langsung di luar kewenangan
        g = Client(browser, base, out)
        _, guest_url, _ = g.get("/dashboard")
        g.close()
        checks = []
        for client, who, paths in [(C, "Staf", ["/admin/employees", "/admin/summary", "/admin/visualizations", "/admin/monitoring", f"/admin/employees/{other['id']}/edit"]),
                                   (K, "Pimpinan", ["/admin/employees", "/admin/monitoring", "/admin/periods", "/admin/instruments"])]:
            for p in paths:
                st, _, body = client.get(p)
                checks.append((who, p, st, other["email"] not in body))
        ok16 = guest_url.endswith("/login") and all(c_[2] == 403 and c_[3] for c_ in checks)
        C.shot("BB-16")
        record("BB-16", "Semua", "Mengakses halaman pengelolaan lewat URL langsung sebagai Tamu, Staf, dan Pimpinan", "Akses ditolak tanpa membocorkan data",
               f"Tamu ke /dashboard dialihkan ke login. {len(checks)} permintaan Staf/Pimpinan ke halaman Admin semuanya dijawab HTTP 403 ({'ya' if all(c_[2] == 403 for c_ in checks) else 'tidak'}) tanpa menampilkan data pegawai ({'ya' if all(c_[3] for c_ in checks) else 'tidak'}).",
               ok16, "BB-16.png")

        # BB-17 Kegagalan penyimpanan
        T2 = s_pending[1]
        logs_before = db.one("select count(*) n from activity_logs where action='submitted'")["n"]
        bad = assessment_fields(period, version, {**{a: 7 for a in aspects}, 999999: 7}, 1)
        st17, _, _ = C.send(f"/assessment/{T2}", bad, referer=f"/assessment/{T2}")
        none17 = db.one("select count(*) n from assessments where evaluator_id=? and evaluatee_id=? and assessment_period_id=?", S["id"], T2, period["id"])["n"] == 0
        logs_after = db.one("select count(*) n from activity_logs where action='submitted'")["n"]
        unit = subprocess.run(["php", "artisan", "test", "--filter=test_detail_failure_rolls_back_the_entire_assessment"], capture_output=True, text=True)
        unit_ok = unit.returncode == 0
        record("BB-17", "UC-08, UC-11", "Mengirim data butir yang tidak dikenal (gagal di tengah), dan mensimulasikan kegagalan penyimpanan detail di lingkungan uji", "Tidak terbentuk kiriman semu; log mengikuti hasil",
               f"Kiriman dengan butir tidak dikenal ditolak dan tidak ada laporan tersimpan ({'ya' if none17 else 'tidak'}); log \"Mengirim penilaian\" tidak bertambah ({logs_before} → {logs_after}). Simulasi gagal simpan di tengah transaksi (test otomatis test_detail_failure_rolls_back_the_entire_assessment): {'lulus, seluruh laporan dibatalkan' if unit_ok else 'GAGAL'}.",
               none17 and logs_before == logs_after and unit_ok)

        # BB-18 Visualisasi vs data acuan
        E = next(u for u in targets if db.summary(period["id"], u["id"], version)["n"] >= 3)
        ref = db.summary(period["id"], E["id"], version)
        A.get(f"/admin/visualizations?employee={E['id']}")
        A.shot("BB-18")
        metric = A.page.locator(".visualization-metric strong").first.inner_text().strip()
        A.get("/admin/visualizations")
        all_scores = []
        for u in targets:
            r = db.q("select id from assessments where assessment_period_id=? and evaluatee_id=?", period["id"], u["id"])
            for a_ in r:
                det = db.q("select aspect_id,score from assessment_details where assessment_id=?", a_["id"])
                if {d["aspect_id"] for d in det} == set(aspects) and all(lo <= d["score"] <= hi for d in det):
                    all_scores += det
        first = aspects[0]
        sc = [d["score"] for d in all_scores if d["aspect_id"] == first]
        low_pct = sum(1 for s in sc if s < float(version["low_boundary"])) / len(sc) * 100
        band = A.page.locator(f"[data-aspect-band='{first}'] .aspect-band-value").inner_text().strip()
        expect_band = f"{rnd(low_pct, 0):.0f}% rendah"
        ok18 = metric == idn(ref["avg"]) and band == expect_band
        record("BB-18", "UC-02, UC-10", "Membandingkan angka pada visualisasi dengan data acuan yang dihitung manual", "Nilai, label, dan cakupan sesuai acuan",
               f"Skor keseluruhan profil {E['name']}: tampil {metric}, acuan {idn(ref['avg'])}. Porsi jawaban rendah butir pertama (mode keseluruhan): tampil \"{band}\", acuan \"{expect_band}\".",
               ok18, "BB-18.png")

        # BB-22 Skor sama, opini berbeda
        pair = None
        for tgt in [u["id"] for u in targets]:
            evs = [r["evaluator_id"] for r in db.q("""select t.evaluator_id from assessment_tasks t where t.assessment_period_id=? and t.evaluatee_id=?
                    and not exists (select 1 from assessments a where a.assessment_period_id=t.assessment_period_id and a.evaluator_id=t.evaluator_id and a.evaluatee_id=t.evaluatee_id)""", period["id"], tgt)]
            evs = [e for e in evs if user[e]["code"] in ("staff", "kabid") and e != S["id"]]
            if len(evs) >= 2:
                pair = (tgt, evs[0], evs[1])
                break
        tgt, e1, e2 = pair
        ref_before = db.summary(period["id"], tgt, version)
        for ev, rec in [(e1, 1), (e2, 0)]:
            x = Client(browser, base, out)
            x.login(user[ev]["email"])
            x.send(f"/assessment/{tgt}", assessment_fields(period, version, {a: 7 for a in aspects}, rec), referer=f"/assessment/{tgt}")
            x.close()
        stored_rec = {r["evaluator_id"]: r["recommendation_status"] for r in db.q("select evaluator_id,recommendation_status from assessments where assessment_period_id=? and evaluatee_id=? and evaluator_id in (?,?)", period["id"], tgt, e1, e2)}
        ref_after = db.summary(period["id"], tgt, version)
        A.get("/admin/summary")
        row_text = " ".join(A.page.locator(f"#employee-row-{tgt}").inner_text().split())
        header_text = A.page.locator("thead").first.inner_text()
        ok22 = stored_rec == {e1: 1, e2: 0} and f"Ya: {ref_after['yes']} / Tidak: {ref_after['no']}" in row_text and ref_after["yes"] == ref_before["yes"] + 1 and ref_after["no"] == ref_before["no"] + 1 and "Pendapat penilai" in header_text and "Keputusan" not in header_text
        A.shot("BB-22")
        record("BB-22", "UC-08, UC-10", f"Dua penilai memberi skor identik (semua 7) kepada {user[tgt]['name']} dengan opini berbeda (Ya dan Tidak)", "Opini tersimpan sesuai masukan, tidak mengikuti skor; laporan tidak menyajikannya sebagai keputusan akhir",
               f"Opini tersimpan apa adanya (Ya dan Tidak) ({'ya' if stored_rec == {e1: 1, e2: 0} else 'tidak'}). Rekap: Ya {ref_before['yes']}→{ref_after['yes']}, Tidak {ref_before['no']}→{ref_after['no']}. Kolom berjudul \"Pendapat penilai\", bukan keputusan ({'ya' if 'Pendapat penilai' in header_text else 'tidak'}).",
               ok22, "BB-22.png")

        # BB-08 Instrumen
        A.get("/admin/instruments/create")
        st, _, h = A.send("/admin/instruments", [("code", "UJI-BB"), ("name", "Instrumen Uji Black Box"), ("work_unit_id", unit_id), ("scale_min", "1"), ("scale_max", "5")], referer="/admin/instruments/create")
        rejected_empty = db.one("select count(*) n from instruments where code='UJI-BB'")["n"] == 0
        st, _, h = A.send("/admin/instruments", [("code", "UJI-BB"), ("name", "Instrumen Uji Black Box"), ("work_unit_id", unit_id), ("scale_min", "1"), ("scale_max", "5"),
                                                ("questions[0][name]", "Butir uji"), ("questions[0][description]", "")], referer="/admin/instruments/create")
        draft = db.one("select v.id,v.status from instrument_versions v join instruments i on i.id=v.instrument_id where i.code='UJI-BB'")
        participants_ids = [u["id"] for u in users if u["department_id"] == S["department_id"] and u["is_active"]][:3]
        tomorrow = (dt.datetime.utcnow() + dt.timedelta(hours=7)).date() + dt.timedelta(days=1)
        A.send("/admin/periods", [("name", "Periode Draf Instrumen"), ("work_unit_id", unit_id), ("instrument_version_id", draft["id"]),
                                  ("starts_on", str(tomorrow)), ("ends_on", str(tomorrow + dt.timedelta(days=30)))] + [("participants[]", p) for p in participants_ids], referer="/admin/periods/create")
        draft_rejected = db.one("select count(*) n from assessment_periods where name='Periode Draf Instrumen'")["n"] == 0
        A.send(f"/admin/instruments/versions/{draft['id']}/publish", [], referer="/admin/instruments")
        published = db.one("select status from instrument_versions where id=?", draft["id"])["status"]
        edit_status, _, _ = A.get(f"/admin/instruments/versions/{draft['id']}/edit")
        A.get("/admin/instruments")
        A.shot("BB-08")
        old_kept = db.one("select status from instrument_versions where id=?", version["id"])["status"] == "published"
        ok8 = rejected_empty and draft and draft["status"] == "draft" and draft_rejected and published == "published" and edit_status == 403 and old_kept
        record("BB-08", "UC-07", "Menyimpan instrumen tanpa butir; menyimpan instrumen lengkap (draf); memakai draf untuk periode; menerbitkan; mencoba mengubah versi terbit",
               "Hanya instrumen yang memenuhi ketentuan dapat digunakan; versi lama tetap terlacak",
               f"Tanpa butir ditolak ({'ya' if rejected_empty else 'tidak'}). Instrumen lengkap tersimpan sebagai draf. Versi draf tidak dapat dipakai untuk periode ({'ya' if draft_rejected else 'tidak'}). Setelah diterbitkan berstatus {published}; halaman ubah versi terbit dijawab HTTP {edit_status}. Versi lama \"{version['title']}\" tetap terbit dan dipakai periode berjalan ({'ya' if old_kept else 'tidak'}).",
               ok8, "BB-08.png")

        # BB-04 Akun: tambah, ganda, ubah peran, nonaktifkan
        A.get("/admin/employees/create")
        base_fields = [("nip", ""), ("password", "rahasia123"), ("password_confirmation", "rahasia123"), ("work_unit_id", unit_id), ("is_active", "1")]
        A.send("/admin/employees", [("name", "Pegawai Uji BB"), ("email", "uji.bb@sikap.test"), ("role_id", roles["staff"]), ("department_id", S["department_id"])] + base_fields, referer="/admin/employees/create")
        new = db.one("select id,role_id from users where email='uji.bb@sikap.test'")
        st, _, dup_html = A.send("/admin/employees", [("name", "Pegawai Uji Ganda"), ("email", "uji.bb@sikap.test"), ("role_id", roles["staff"]), ("department_id", S["department_id"])] + base_fields, referer="/admin/employees/create")
        dup_rejected = db.one("select count(*) n from users where email='uji.bb@sikap.test'")["n"] == 1 and "alert-danger" in dup_html
        A.send(f"/admin/employees/{new['id']}", [("name", "Pegawai Uji BB"), ("email", "uji.bb@sikap.test"), ("nip", ""), ("role_id", roles["kabid"]), ("work_unit_id", unit_id), ("department_id", S["department_id"]), ("is_active", "1")], method="PUT", referer=f"/admin/employees/{new['id']}/edit")
        role_changed = db.one("select role_id from users where id=?", new["id"])["role_id"] == roles["kabid"]
        # Nonaktifkan pegawai yang punya riwayat, lalu pastikan riwayatnya tetap.
        H = next(u for u in staff if u["id"] not in (S["id"], e1, e2) and db.summary(period["id"], u["id"], version)["n"] >= 1)
        hist_before = db.summary(period["id"], H["id"], version)
        A.send(f"/admin/employees/{H['id']}", [("name", H["name"]), ("email", H["email"]), ("nip", db.one("select nip from users where id=?", H["id"])["nip"] or ""), ("role_id", roles["staff"]), ("work_unit_id", unit_id), ("department_id", H["department_id"]), ("is_active", "0")], method="PUT", referer=f"/admin/employees/{H['id']}/edit")
        inactive = db.one("select is_active from users where id=?", H["id"])["is_active"] == 0
        x = Client(browser, base, out)
        x.login(H["email"])
        login_blocked = x.page.url.endswith("/login")
        x.close()
        A.get("/admin/summary")
        kept = A.page.locator(f"#employee-row-{H['id']}").count() > 0 and db.summary(period["id"], H["id"], version) == hist_before
        A.get("/admin/employees")
        A.shot("BB-04")
        ok4 = new is not None and dup_rejected and role_changed and inactive and login_blocked and kept
        record("BB-04", "UC-03/04", "Menambah akun, menambah akun dengan email yang sama, mengubah peran, lalu menonaktifkan pegawai yang sudah punya laporan",
               "Akses mengikuti peran; email ganda ditolak; histori tetap tersimpan",
               f"Akun baru tersimpan ({'ya' if new else 'tidak'}); email ganda ditolak ({'ya' if dup_rejected else 'tidak'}); peran berubah Staf→Kabid ({'ya' if role_changed else 'tidak'}). {H['name']} dinonaktifkan: tidak dapat login ({'ya' if login_blocked else 'tidak'}) dan {hist_before['n']} laporan tentang dirinya tetap muncul di rekap ({'ya' if kept else 'tidak'}).",
               ok4, "BB-04.png")

        # BB-07 Sebelum/selama/sesudah periode (selama = BB-09)
        sesudah_target = s_pending[2]
        A.send(f"/admin/periods/{period['id']}/status", [("status", "closed")], method="PATCH", referer="/admin/periods")
        closed = db.one("select status from assessment_periods where id=?", period["id"])["status"] == "closed"
        st_after_get, _, _ = C.get(f"/assessment/{sesudah_target}")
        st_after_post = C.send(f"/assessment/{sesudah_target}", assessment_fields(period, version, {a: 7 for a in aspects}, 1), referer="/assessments")[0]
        after_none = db.one("select count(*) n from assessments where evaluator_id=? and evaluatee_id=? and assessment_period_id=?", S["id"], sesudah_target, period["id"])["n"] == 0
        new_participants = [u["id"] for u in db.users() if u["is_active"] and u["department_id"] == S["department_id"] and u["code"] in ("staff", "kabid") and u["id"] != new["id"]]
        A.send("/admin/periods", [("name", "Periode Uji Belum Dimulai"), ("work_unit_id", unit_id), ("instrument_version_id", version["id"]),
                                  ("starts_on", str(tomorrow)), ("ends_on", str(tomorrow + dt.timedelta(days=30)))] + [("participants[]", p) for p in new_participants], referer="/admin/periods/create")
        future = db.one("select id from assessment_periods where name='Periode Uji Belum Dimulai'")
        if future is None:
            raise RuntimeError("Periode uji tidak tersimpan: " + text_of(A.page.content())[:600])
        A.send(f"/admin/periods/{future['id']}/status", [("status", "open")], method="PATCH", referer="/admin/periods")
        future_open = db.one("select status from assessment_periods where id=?", future["id"])["status"] == "open"
        future_target = db.one("select evaluatee_id from assessment_tasks where assessment_period_id=? and evaluator_id=?", future["id"], S["id"])["evaluatee_id"]
        fver = db.version(version["id"])
        st_before = C.send(f"/assessment/{future_target}", assessment_fields(future, fver, {a: 7 for a in aspects}, 1), referer="/assessments")[0]
        before_none = db.one("select count(*) n from assessments where assessment_period_id=?", future["id"])["n"] == 0
        C.get("/dashboard")
        C.shot("BB-07")
        ok7 = row is not None and closed and st_after_get == 403 and st_after_post == 403 and after_none and future_open and st_before == 403 and before_none
        record("BB-07", "UC-06", "Mengirim penilaian selama periode (BB-09), sesudah periode ditutup, dan sebelum tanggal mulai periode baru", "Pengiriman mengikuti status dan tanggal periode",
               f"Selama periode: tersimpan (BB-09). Sesudah ditutup: formulir HTTP {st_after_get}, kirim HTTP {st_after_post}, tidak tersimpan ({'ya' if after_none else 'tidak'}). Periode baru dibuka dengan tanggal mulai {tomorrow}: kirim HTTP {st_before}, tidak tersimpan ({'ya' if before_none else 'tidak'}).",
               ok7, "BB-07.png")

        # BB-19 Dashboard dengan data dan kosong; BB-20 filter
        _, _, dash_empty = A.get("/dashboard")
        A.shot("BB-19")
        empty_text = text_of(dash_empty)
        no_fake = not re.search(r"\b0,00\b", empty_text)
        _, _, viz_empty = A.get(f"/admin/visualizations?period={future['id']}")
        empty_state = "Belum ada laporan valid" in viz_empty
        _, _, dash_full = A.get(f"/admin/visualizations?period={period['id']}")
        has_numbers = idn(db.summary(period["id"], E["id"], version)["avg"]) is not None and "Belum ada laporan valid" not in text_of(A.page.locator(".visualization-profile").inner_text())
        ok19 = no_fake and empty_state and has_numbers
        record("BB-19", "UC-02", "Membuka dashboard dan visualisasi pada periode yang berisi data dan periode tanpa laporan", "Ringkasan sesuai data; kondisi kosong tanpa nilai semu",
               f"Periode berisi data menampilkan ringkasan angka ({'ya' if has_numbers else 'tidak'}). Periode tanpa laporan menampilkan \"Belum ada laporan valid\" ({'ya' if empty_state else 'tidak'}) dan tidak menampilkan nilai 0,00 semu ({'ya' if no_fake else 'tidak'}).",
               ok19, "BB-19.png")

        _, _, with_data = A.get(f"/admin/summary?period={period['id']}&employee={E['id']}")
        shows_e = E["name"] in with_data
        no_data_emp = new_participants[0]
        _, _, without = A.get(f"/admin/visualizations?period={future['id']}&employee={no_data_emp}")
        A.shot("BB-20")
        empty_ok = "Belum ada laporan valid" in without
        st_out, _, _ = A.get(f"/admin/summary?period={period['id']}&employee={admin['id']}")
        st_out_k, _, _ = K.get(f"/admin/visualizations?period={period['id']}&employee=999999")
        record("BB-20", "UC-10", "Memilih filter pegawai yang memiliki data, pegawai tanpa laporan, dan ID di luar kewenangan", "Hasil sesuai pilihan; kondisi kosong jelas; di luar kewenangan ditolak",
               f"Pegawai dengan data ({E['name']}) ditampilkan ({'ya' if shows_e else 'tidak'}). Pegawai tanpa laporan menampilkan keadaan kosong yang jelas ({'ya' if empty_ok else 'tidak'}). ID akun Admin sebagai filter: HTTP {st_out}; ID yang tidak ada: HTTP {st_out_k}.",
               shows_e and empty_ok and st_out in (302, 403, 422) and st_out_k in (302, 403, 422), "BB-20.png")

        for cl in (A, C, K):
            cl.close()
        browser.close()

    results.sort(key=lambda r: int(r["id"].split("-")[1]))
    today = (dt.datetime.utcnow() + dt.timedelta(hours=7)).strftime("%Y-%m-%d %H:%M WIB")
    passed = sum(r["status"] == "Berhasil" for r in results)
    lines = [f"# Hasil Black Box Testing SIKAP\n",
             f"Dijalankan: {today}. Cara: otomatis lewat browser (Playwright/Chromium) dan permintaan HTTP yang sama dengan browser, terhadap database demo `ThesisDemoSeeder` yang baru di-seed. Data acuan dihitung terpisah dari database dan aturan BAB 3.\n",
             f"Ringkasan: **{passed} dari {len(results)} skenario berhasil**.\n",
             "| Uji | UC | Skenario dan masukan | Keluaran diharapkan | Hasil aktual | Status | Bukti |", "|---|---|---|---|---|---|---|"]
    for r in results:
        lines.append(f"| {r['id']} | {r['uc']} | {r['skenario']} | {r['harapan']} | {r['aktual']} | {r['status']} | {r['bukti']} |")
    (out / "HASIL.md").write_text("\n".join(lines) + "\n", encoding="utf-8")
    (out / "hasil.json").write_text(json.dumps(results, ensure_ascii=False, indent=2), encoding="utf-8")
    print(f"\n{passed}/{len(results)} berhasil. Hasil: {out / 'HASIL.md'}")


if __name__ == "__main__":
    main()
