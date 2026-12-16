"""Ambil tangkapan layar SIKAP untuk BAB 4 skripsi (D6).

Prasyarat: aplikasi berjalan dengan database demo ThesisDemoSeeder yang masih segar
(lihat README.md di folder ini), dan aset sudah di-build (`npx vite build`).

    python docs/draf-skripsi/screenshots/capture.py --base http://127.0.0.1:8765 --out docs/draf-skripsi/screenshots

Skrip ini mengubah data demo (mengirim pengingat dan mencoba impor), jadi jalankan
hanya pada database demo, jangan pada database kerja.
"""
import argparse
import re
import sys
import tempfile
from pathlib import Path

from playwright.sync_api import sync_playwright

PASSWORD = "password"
DESKTOP = {"width": 1440, "height": 900}
MOBILE = {"width": 390, "height": 844}

shots = []  # (berkas, keterangan) untuk daftar di README


def snap(page, out, name, caption, full=True):
    page.wait_for_load_state("networkidle")
    page.wait_for_timeout(400)  # beri waktu Chart.js selesai menggambar
    size = page.viewport_size
    if full:
        # Jendela diperbesar setinggi halaman (bukan full_page) agar sidebar setinggi layar ikut memanjang.
        height = page.evaluate("document.documentElement.scrollHeight")
        page.set_viewport_size({"width": size["width"], "height": max(size["height"], height)})
        page.wait_for_timeout(400)
        height = page.evaluate("document.documentElement.scrollHeight")
        page.set_viewport_size({"width": size["width"], "height": max(size["height"], height)})
        page.wait_for_timeout(300)
    page.screenshot(path=str(out / f"{name}.png"))
    page.set_viewport_size(size)
    shots.append((f"{name}.png", caption))
    print(f"  {name}.png")


def login(browser, base, email, viewport=DESKTOP):
    page = browser.new_page(viewport=viewport)
    page.goto(f"{base}/login")
    page.fill("#email", email)
    page.fill("#password", PASSWORD)
    page.click("button[type=submit]")
    page.wait_for_url(re.compile(r"/dashboard"))
    return page


def import_file(path):
    """Buat .xlsx berisi baris valid dan tidak valid untuk memperlihatkan pratinjau impor."""
    import subprocess

    php = (
        "require 'vendor/autoload.php';"
        "$rows=[['nama','nip','email','kode_opd','kode_subunit','level_dinas','status_akun'],"
        "['Pegawai Contoh Valid','','pegawai.baru@sikap.test','DISKOMINFOSTANDI','','kadis','nonaktif'],"
        "['Pegawai Level Salah','','pegawai.salah@sikap.test','DISKOMINFOSTANDI','','direktur','aktif'],"
        "['Pegawai Email Ganda','','pegawai.baru@sikap.test','DISKOMINFOSTANDI','','kadis','nonaktif']];"
        "Shuchkin\\SimpleXLSXGen::fromArray($rows)->saveAs($argv[1]);"
    )
    subprocess.run(["php", "-r", php, str(path)], check=True)


def main():
    parser = argparse.ArgumentParser()
    parser.add_argument("--base", default="http://127.0.0.1:8765")
    parser.add_argument("--out", default=str(Path(__file__).parent))
    args = parser.parse_args()
    base, out = args.base.rstrip("/"), Path(args.out)
    out.mkdir(parents=True, exist_ok=True)

    with sync_playwright() as p:
        browser = p.chromium.launch()

        print("Tamu")
        page = browser.new_page(viewport=DESKTOP)
        page.goto(f"{base}/login")
        snap(page, out, "01-login", "Halaman login (UC-01)", full=False)
        page.fill("#email", "admin@sikap.test")
        page.fill("#password", "salah-sandi")
        page.click("button[type=submit]")
        snap(page, out, "02-login-gagal", "Login gagal: pesan kesalahan tanpa menyebut bagian yang salah (UC-01)", full=False)
        page.close()

        print("Admin")
        page = login(browser, base, "admin@sikap.test")
        snap(page, out, "10-admin-dashboard", "Dashboard Admin (UC-02)")
        page.goto(f"{base}/admin/employees")
        snap(page, out, "11-admin-pegawai", "Daftar pegawai dan akun (UC-03/04)")
        page.goto(f"{base}/admin/employees/create")
        snap(page, out, "12-admin-pegawai-tambah", "Formulir tambah pegawai dan akun (UC-03/04)")
        page.goto(f"{base}/admin/employees/import")
        snap(page, out, "13-admin-impor", "Halaman impor pegawai dari Excel (D3)")
        with tempfile.TemporaryDirectory() as tmp:
            xlsx = Path(tmp) / "impor-contoh.xlsx"
            import_file(xlsx)
            page.set_input_files("#file", str(xlsx))
            page.click("form[action$='/import/preview'] button")
            snap(page, out, "14-admin-impor-pratinjau", "Pratinjau impor dengan kesalahan per baris (D3)")
        page.goto(f"{base}/admin/units")
        snap(page, out, "15-admin-bidang", "Pengelolaan bidang/subunit (UC-05, D1)")
        page.goto(f"{base}/admin/instruments")
        snap(page, out, "16-admin-instrumen", "Daftar instrumen dan versinya (UC-07)")
        page.goto(f"{base}/admin/instruments/create")
        snap(page, out, "17-admin-instrumen-tambah", "Formulir instrumen: skala, batas kategori, dan butir (UC-07)")
        page.goto(f"{base}/admin/periods")
        snap(page, out, "18-admin-periode", "Daftar periode penilaian (UC-06)")
        page.goto(f"{base}/admin/periods/create")
        snap(page, out, "19-admin-periode-tambah", "Formulir periode penilaian (UC-06)")
        page.goto(f"{base}/admin/monitoring")
        remind = page.locator("form[action*='/remind'] button")
        if remind.count() and remind.is_enabled():
            remind.click()
        snap(page, out, "20-admin-monitoring", "Monitoring progres setelah pengingat dikirim (D3)")
        page.goto(f"{base}/admin/visualizations")
        snap(page, out, "21-admin-visualisasi", "Visualisasi seluruh pegawai: sebaran jawaban dan peringkat (UC-10)")
        employee = page.eval_on_selector_all("select[name=employee] option", "els => els.map(e => e.value).filter(Boolean)")[0]
        page.goto(f"{base}/admin/visualizations?employee={employee}")
        snap(page, out, "22-admin-visualisasi-pegawai", "Profil satu pegawai: radar dan selisih terhadap periode (UC-10)")
        page.goto(f"{base}/admin/summary")
        snap(page, out, "23-admin-rekap", "Rekap & laporan dengan pilihan ekspor (UC-10)")
        page.goto(f"{base}/admin/activity")
        snap(page, out, "24-admin-log", "Log aktivitas (UC-11)")
        page.close()

        print("Pimpinan")
        page = login(browser, base, "kadis@sikap.test")
        snap(page, out, "30-kadis-dashboard", "Dashboard Pimpinan dengan Ringkasan Evaluasi (UC-02)")
        page.goto(f"{base}/admin/summary")
        snap(page, out, "31-kadis-rekap", "Rekap untuk Pimpinan tanpa identitas penilai (UC-10)")
        page.close()

        print("Pegawai")
        # Cari staf yang masih punya tugas, agar formulir penilaian dan pengingat terlihat.
        for i in range(1, 5):
            for j in range(1, 6):
                page = login(browser, base, f"staff{i}.{j}@sikap.test")
                page.goto(f"{base}/assessments")
                link = page.locator("a[href*='/assessment/']")
                if link.count():
                    break
                page.close()
            else:
                continue
            break
        else:
            sys.exit("Tidak ada staf dengan tugas tertunda. Gunakan database demo yang masih segar.")
        page.goto(f"{base}/dashboard")
        snap(page, out, "40-pegawai-dashboard", "Dashboard Pegawai dengan notifikasi pengingat (UC-02)")
        page.goto(f"{base}/assessments")
        snap(page, out, "41-pegawai-daftar-target", "Daftar target penilaian sesuai jenjang (UC-08)")
        page.locator("a[href*='/assessment/']").first.click()
        snap(page, out, "42-pegawai-formulir", "Formulir penilaian perilaku (UC-08)")
        page.goto(f"{base}/assessments/history")
        snap(page, out, "43-pegawai-riwayat", "Riwayat penilaian milik penilai (UC-09)")
        page.goto(f"{base}/profile")
        snap(page, out, "44-pegawai-profil", "Profil dan pengaturan akun")
        page.close()

        print("Ponsel")
        page = login(browser, base, "admin@sikap.test", MOBILE)
        page.goto(f"{base}/admin/visualizations?employee={employee}")
        snap(page, out, "50-ponsel-visualisasi-pegawai", "Tampilan ponsel: radar diganti batang horizontal")
        page.close()

        browser.close()

    lines = ["| Berkas | Keterangan |", "|---|---|"] + [f"| `{f}` | {c} |" for f, c in shots]
    (out / "DAFTAR.md").write_text("# Daftar tangkapan layar\n\nDibuat oleh `capture.py`. Data demo sintetis (ThesisDemoSeeder).\n\n" + "\n".join(lines) + "\n", encoding="utf-8")
    print(f"{len(shots)} tangkapan layar disimpan di {out}")


if __name__ == "__main__":
    main()
