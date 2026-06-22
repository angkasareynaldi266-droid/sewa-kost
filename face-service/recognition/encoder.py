"""
Pipeline embedding wajah berbasis Dlib:
  deteksi HOG -> 68 landmark -> alignment -> ResNet-34 -> embedding 128-dim.
"""
import base64

import cv2
import dlib
import numpy as np


class FaceError(Exception):
    """Kesalahan terkait gambar/wajah (mis. wajah tidak terdeteksi)."""


def load_image_from_bytes(data: bytes) -> np.ndarray:
    """Decode bytes gambar menjadi array RGB (uint8)."""
    arr = np.frombuffer(data, np.uint8)
    bgr = cv2.imdecode(arr, cv2.IMREAD_COLOR)
    if bgr is None:
        raise FaceError("gambar tidak valid atau format tidak didukung")
    return cv2.cvtColor(bgr, cv2.COLOR_BGR2RGB)


def load_image_from_base64(b64: str) -> np.ndarray:
    """Decode string base64 (boleh dengan prefix data URL) menjadi array RGB."""
    if not b64:
        raise FaceError("image_base64 kosong")
    if "," in b64:  # buang prefix "data:image/...;base64,"
        b64 = b64.split(",", 1)[1]
    try:
        data = base64.b64decode(b64, validate=False)
    except Exception as exc:  # noqa: BLE001
        raise FaceError("base64 tidak valid") from exc
    return load_image_from_bytes(data)


class FaceEncoder:
    """Memuat model Dlib sekali, lalu menghasilkan embedding 128-dim."""

    def __init__(self, shape_predictor_path: str, face_rec_model_path: str):
        # HOG frontal face detector (tanpa file model eksternal)
        self._detector = dlib.get_frontal_face_detector()
        # 68 facial landmark + dipakai untuk alignment
        self._shape_predictor = dlib.shape_predictor(shape_predictor_path)
        # ResNet-34 -> embedding 128-dim
        self._face_rec = dlib.face_recognition_model_v1(face_rec_model_path)

    def detect_faces(self, rgb_image: np.ndarray):
        """Kembalikan daftar rectangle wajah (HOG, upsample 1x)."""
        return self._detector(rgb_image, 1)

    def embedding(self, rgb_image: np.ndarray, num_jitters: int = 1) -> np.ndarray:
        """
        Hitung embedding 128-dim untuk wajah terbesar pada gambar.
        Raise FaceError bila tidak ada wajah terdeteksi.
        """
        faces = self.detect_faces(rgb_image)
        if len(faces) == 0:
            raise FaceError("wajah tidak terdeteksi")

        # Ambil wajah dengan area terbesar (paling dekat/utama)
        face = max(faces, key=lambda r: r.width() * r.height())

        # 68 landmark untuk wajah tsb (dipakai compute_face_descriptor untuk align)
        shape = self._shape_predictor(rgb_image, face)
        descriptor = self._face_rec.compute_face_descriptor(rgb_image, shape, num_jitters)
        return np.array(descriptor, dtype=np.float64)

    def embedding_list(self, rgb_image: np.ndarray) -> list:
        """Embedding sebagai list 128 float (siap disimpan JSON)."""
        return self.embedding(rgb_image).tolist()
