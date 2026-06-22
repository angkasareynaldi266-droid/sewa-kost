"""
Uji alur Fase 6 end-to-end (web + Face Service):
  penyewa: register -> booking -> bayar -> registrasi wajah
  resepsionis: login -> dashboard -> verifikasi check-in (upload foto)

Prasyarat: PHP server (web) & Face Service berjalan.
Contoh:
    python tools/checkin_flow_test.py --web http://127.0.0.1:8099
"""
import argparse
import datetime
import os
import re
import sys

import requests

FIX = os.path.join(os.path.dirname(__file__), "..", "face-service", "tests", "fixtures")
CSRF_RE = re.compile(r'name="_csrf"\s+value="([^"]+)"')
DATACSRF_RE = re.compile(r'data-csrf="([^"]+)"')


def csrf(html, data=False):
    m = (DATACSRF_RE if data else CSRF_RE).search(html)
    return m.group(1) if m else None


def main():
    p = argparse.ArgumentParser()
    p.add_argument("--web", default="http://127.0.0.1:8099")
    args = p.parse_args()
    base = args.web + "/index.php"
    today = datetime.date.today().isoformat()
    ok = True

    # ---------------- PENYEWA ----------------
    s = requests.Session()
    email = f"checkin_{os.getpid()}@mail.test"
    r = s.get(base, params={"r": "register"})
    s.post(base, params={"r": "register"}, data={
        "_csrf": csrf(r.text), "nama": "Checkin Tester", "email": email,
        "password": "rahasia123", "password_confirm": "rahasia123"}, allow_redirects=False)

    r = s.get(base, params={"r": "booking", "kamar_id": 1})
    r = s.post(base, params={"r": "booking", "kamar_id": 1}, data={
        "_csrf": csrf(r.text), "nama": "Checkin Tester KTP", "nik": "3100110022003344",
        "tanggal_lahir": "1998-08-08", "asal": "Surabaya", "status": "pekerja",
        "tanggal_masuk": today}, allow_redirects=False)
    bid = re.search(r"id=(\d+)", r.headers.get("Location", "")).group(1)
    print(f"penyewa: booking id={bid}, tanggal_masuk={today}")

    # bayar (qris)
    r = s.get(base, params={"r": "pembayaran", "booking_id": bid})
    pay = s.post(base, params={"r": "pembayaran", "booking_id": bid},
                 data={"_csrf": csrf(r.text), "metode": "qris"}, allow_redirects=False)
    print(f"  pay -> {pay.status_code} Location={pay.headers.get('Location')}")

    # registrasi wajah (person A pose depan)
    r = s.get(base, params={"r": "registrasi_wajah", "booking_id": bid})
    token = csrf(r.text, data=True)
    print(f"  registrasi GET -> {r.status_code}, data-csrf found={token is not None}")
    import base64
    with open(os.path.join(FIX, "person_a_1.jpg"), "rb") as f:
        durl = "data:image/jpeg;base64," + base64.b64encode(f.read()).decode()
    rr = s.post(base, params={"r": "face_register"}, data={
        "_csrf": token, "booking_id": bid, "pose": "depan", "image_base64": durl})
    print("penyewa: registrasi wajah ->", rr.json())

    # ---------------- RESEPSIONIS ----------------
    rs = requests.Session()
    r = rs.get(base, params={"r": "login"})
    rs.post(base, params={"r": "login"}, data={
        "_csrf": csrf(r.text), "email": "resepsionis@bantarankost.test",
        "password": "resepsionis123"}, allow_redirects=False)

    dash = rs.get(base, params={"r": "dashboard"}).text
    has_occupant = "Checkin Tester KTP" in dash and "Menunggu Check-in" in dash
    print("dashboard menampilkan penghuni + 'Menunggu Check-in':", has_occupant)
    ok &= has_occupant

    chk = rs.get(base, params={"r": "checkin"})
    cand_ok = "Checkin Tester KTP" in chk.text and "1 terdaftar" in chk.text
    print("checkin: kandidat + '1 terdaftar':", cand_ok)
    ok &= cand_ok
    token = csrf(chk.text)

    # 1) upload wajah BEDA (person B) -> tidak cocok
    with open(os.path.join(FIX, "person_b_1.jpg"), "rb") as f:
        r = rs.post(base, params={"r": "checkin"}, data={"_csrf": token},
                    files={"foto": ("b.jpg", f, "image/jpeg")})
    miss = "Tidak cocok" in r.text or "tidak dikenali" in r.text.lower()
    print("checkin wajah-beda -> tidak cocok:", miss)
    ok &= miss

    # 2) upload wajah SAMA (person A pose 2) -> cocok, sewa aktif
    chk = rs.get(base, params={"r": "checkin"})
    token = csrf(chk.text)
    with open(os.path.join(FIX, "person_a_2.jpg"), "rb") as f:
        r = rs.post(base, params={"r": "checkin"}, data={"_csrf": token},
                    files={"foto": ("a.jpg", f, "image/jpeg")})
    match = "Cocok!" in r.text
    print("checkin wajah-sama -> cocok & sewa aktif:", match)
    ok &= match

    # dashboard kini harus 'Aktif'
    dash = rs.get(base, params={"r": "dashboard"}).text
    aktif = "Checkin Tester KTP" in dash and "Aktif" in dash
    print("dashboard kini 'Aktif':", aktif)
    ok &= aktif

    print("\nHASIL:", "SEMUA OK" if ok else "ADA YANG GAGAL")
    return 0 if ok else 1


if __name__ == "__main__":
    sys.exit(main())
