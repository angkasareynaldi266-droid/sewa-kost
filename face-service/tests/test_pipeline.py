"""
Unit test pipeline pengenalan wajah (Dlib).
Membaca gambar sampel dari folder fixtures dan memverifikasi:
  - embedding berdimensi 128
  - jarak wajah-sama < threshold
  - jarak wajah-beda > threshold

Jalankan dari folder face-service/:
    python -m pytest tests/ -v
    (atau)  python tests/test_pipeline.py
Lewati otomatis bila gambar sampel belum tersedia.
"""
import os
import sys

import numpy as np

sys.path.insert(0, os.path.dirname(os.path.dirname(os.path.abspath(__file__))))

import config  # noqa: E402
from recognition import FaceEncoder, euclidean_distance  # noqa: E402
from recognition.encoder import load_image_from_bytes  # noqa: E402

FIXTURES = os.path.join(os.path.dirname(__file__), "fixtures")
THRESHOLD = config.FACE_THRESHOLD

_encoder = None


def _enc():
    global _encoder
    if _encoder is None:
        _encoder = FaceEncoder(config.SHAPE_PREDICTOR_PATH, config.FACE_RECOGNITION_MODEL_PATH)
    return _encoder


def _load(name):
    path = os.path.join(FIXTURES, name)
    if not os.path.isfile(path):
        return None
    with open(path, "rb") as f:
        return load_image_from_bytes(f.read())


def test_embedding_dimension():
    img = _load("person_a_1.jpg")
    if img is None:
        print("SKIP test_embedding_dimension: fixtures belum ada")
        return
    emb = _enc().embedding(img)
    assert emb.shape == (128,), f"dimensi salah: {emb.shape}"
    print("OK embedding 128-dim")


def test_same_person_below_threshold():
    a1 = _load("person_a_1.jpg")
    a2 = _load("person_a_2.jpg")
    if a1 is None or a2 is None:
        print("SKIP test_same_person: fixtures belum ada")
        return
    d = euclidean_distance(_enc().embedding(a1), _enc().embedding(a2))
    print(f"jarak wajah-sama = {d:.4f} (threshold {THRESHOLD})")
    assert d < THRESHOLD, f"wajah sama seharusnya < {THRESHOLD}, dapat {d:.4f}"


def test_different_person_above_threshold():
    a = _load("person_a_1.jpg")
    b = _load("person_b_1.jpg")
    if a is None or b is None:
        print("SKIP test_different_person: fixtures belum ada")
        return
    d = euclidean_distance(_enc().embedding(a), _enc().embedding(b))
    print(f"jarak wajah-beda = {d:.4f} (threshold {THRESHOLD})")
    assert d > THRESHOLD, f"wajah beda seharusnya > {THRESHOLD}, dapat {d:.4f}"


if __name__ == "__main__":
    test_embedding_dimension()
    test_same_person_below_threshold()
    test_different_person_above_threshold()
    print("Selesai.")
