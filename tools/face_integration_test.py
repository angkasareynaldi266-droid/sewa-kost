"""
Uji integrasi Face Service end-to-end (register -> verify-checkin -> verify-door).
Membutuhkan: Face Service berjalan, dan sebuah booking 'menunggu_checkin'
dengan tanggal_masuk = hari ini.

Contoh:
    python tools/face_integration_test.py --user 6 --booking 3 --kamar 1
"""
import argparse
import base64
import os
import sys

import requests

FIX = os.path.join(os.path.dirname(__file__), "..", "face-service", "tests", "fixtures")


def b64(name):
    with open(os.path.join(FIX, name), "rb") as f:
        return base64.b64encode(f.read()).decode()


def main():
    p = argparse.ArgumentParser()
    p.add_argument("--base", default="http://127.0.0.1:5000")
    p.add_argument("--user", type=int, required=True)
    p.add_argument("--booking", type=int, required=True)
    p.add_argument("--kamar", type=int, required=True)
    args = p.parse_args()
    base = args.base

    r = requests.post(f"{base}/api/face/register", json={
        "user_id": args.user, "booking_id": args.booking,
        "pose": "depan", "image_base64": b64("person_a_1.jpg")})
    print("1. register       :", r.status_code, r.json())

    r = requests.post(f"{base}/api/face/verify-checkin", json={
        "device_id": "resepsionis-01", "image_base64": b64("person_a_2.jpg")})
    print("2. verify-checkin :", r.status_code, r.json())

    r = requests.post(f"{base}/api/face/verify-door", json={
        "kamar_id": args.kamar, "image_base64": b64("person_a_1.jpg")})
    print("3. verify-door A  :", r.status_code, r.json())

    r = requests.post(f"{base}/api/face/verify-door", json={
        "kamar_id": args.kamar, "image_base64": b64("person_b_1.jpg")})
    print("4. verify-door B  :", r.status_code, r.json())

    # gambar tanpa wajah -> 422
    import cv2
    import numpy as np
    noise = (np.random.rand(120, 120, 3) * 255).astype("uint8")
    _, buf = cv2.imencode(".jpg", noise)
    r = requests.post(f"{base}/api/face/register", json={
        "user_id": args.user, "image_base64": base64.b64encode(buf).decode()})
    print("5. register noise :", r.status_code, r.json())


if __name__ == "__main__":
    sys.exit(main())
