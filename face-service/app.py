"""
Face Service (Flask) - Bantaran Kost.
Endpoint:
  GET  /health
  POST /api/face/register
  POST /api/face/verify-checkin
  POST /api/face/verify-door
Citra diterima sebagai multipart file 'image' ATAU field 'image_base64'.
"""
import logging

from flask import Flask, jsonify, request

import config
from door import open_door
from recognition import (
    FaceEncoder,
    FaceError,
    euclidean_distance,
    load_image_from_base64,
    load_image_from_bytes,
)
from recognition.matcher import min_distance
from recognition.repository import Repository

logging.basicConfig(level=logging.INFO, format="%(asctime)s %(levelname)s %(name)s: %(message)s")
log = logging.getLogger("face-service")

app = Flask(__name__)

# Muat model Dlib sekali saat start (mahal bila diulang)
encoder = FaceEncoder(config.SHAPE_PREDICTOR_PATH, config.FACE_RECOGNITION_MODEL_PATH)
repo = Repository(config.DB_CONFIG)


# ----------------------------------------------------------------------
# Helper
# ----------------------------------------------------------------------
def _field(name, default=None):
    """Ambil field dari JSON body atau form."""
    if request.is_json:
        data = request.get_json(silent=True) or {}
        if name in data:
            return data[name]
    return request.form.get(name, default)


def _probe_image():
    """Ambil citra dari multipart 'image' atau base64 'image_base64'. -> RGB array."""
    if "image" in request.files:
        return load_image_from_bytes(request.files["image"].read())
    b64 = _field("image_base64")
    if b64:
        return load_image_from_base64(b64)
    raise FaceError("tidak ada gambar (kirim file 'image' atau 'image_base64')")


# ----------------------------------------------------------------------
# Routes
# ----------------------------------------------------------------------
@app.get("/health")
def health():
    return jsonify(status="ok", threshold=config.FACE_THRESHOLD, mock_door=config.MOCK_DOOR)


@app.post("/api/face/register")
def register():
    """Simpan embedding referensi_online untuk sebuah pose."""
    try:
        user_id = _field("user_id")
        booking_id = _field("booking_id")
        pose = _field("pose")
        if not user_id:
            return jsonify(success=False, message="user_id wajib"), 400

        image = _probe_image()
        embedding = encoder.embedding_list(image)
        repo.save_embedding(user_id, booking_id, embedding, "referensi_online", pose)
        return jsonify(success=True, message="Embedding referensi tersimpan")
    except FaceError as exc:
        return jsonify(success=False, message=str(exc)), 422
    except Exception as exc:  # noqa: BLE001
        log.exception("register gagal")
        return jsonify(success=False, message=f"kesalahan server: {exc}"), 500


@app.post("/api/face/verify-checkin")
def verify_checkin():
    """
    Cocokkan wajah live dengan referensi_online kandidat booking
    (menunggu_checkin, tanggal_masuk = hari ini). Jika min <= threshold,
    aktifkan booking & simpan final_verified.
    """
    try:
        device_id = _field("device_id")
        image = _probe_image()
        probe = encoder.embedding(image)

        candidates = repo.checkin_candidates()
        if not candidates:
            return jsonify(matched=False, message="tidak ada kandidat check-in hari ini"), 200

        best = {"distance": float("inf"), "candidate": None}
        for cand in candidates:
            refs = repo.references_for_user(cand["user_id"], "referensi_online")
            d = min_distance(probe, refs)
            if d < best["distance"]:
                best = {"distance": d, "candidate": cand}

        distance = best["distance"]
        cand = best["candidate"]
        matched = cand is not None and distance <= config.FACE_THRESHOLD

        if matched:
            repo.activate_booking(cand["booking_id"])
            repo.save_embedding(
                cand["user_id"], cand["booking_id"], probe.tolist(), "final_verified", None
            )
            repo.log_access(
                cand["user_id"], cand["kamar_id"], "resepsionis", "granted",
                round(distance, 6), f"check-in via {device_id or 'unknown'}",
            )
            return jsonify(matched=True, user_id=cand["user_id"], distance=round(distance, 6))

        uid = cand["user_id"] if cand else None
        kid = cand["kamar_id"] if cand else None
        repo.log_access(uid, kid, "resepsionis", "denied", round(distance, 6), "jarak > threshold")
        return jsonify(matched=False, distance=round(distance, 6))
    except FaceError as exc:
        return jsonify(matched=False, message=str(exc)), 422
    except Exception as exc:  # noqa: BLE001
        log.exception("verify-checkin gagal")
        return jsonify(matched=False, message=f"kesalahan server: {exc}"), 500


@app.post("/api/face/verify-door")
def verify_door():
    """
    Verifikasi di pintu kamar: bandingkan wajah dengan final_verified penghuni
    aktif kamar tsb. Jika cocok & sewa aktif -> buka pintu, log granted.
    """
    try:
        kamar_id = _field("kamar_id")
        if not kamar_id:
            return jsonify(access="denied", reason="kamar_id wajib"), 400

        image = _probe_image()
        probe = encoder.embedding(image)

        booking = repo.active_booking_for_kamar(kamar_id)
        if not booking:
            repo.log_access(None, kamar_id, "pintu", "denied", None, "tidak ada penyewa aktif")
            return jsonify(access="denied", reason="tidak ada penyewa aktif di kamar ini")

        refs = repo.references_for_user(booking["user_id"], "final_verified")
        if not refs:
            repo.log_access(booking["user_id"], kamar_id, "pintu", "denied", None,
                            "tidak ada referensi final")
            return jsonify(access="denied", reason="referensi wajah belum ada")

        distance = min_distance(probe, refs)
        if distance <= config.FACE_THRESHOLD:
            opened = open_door(kamar_id)
            reason = "ok" if opened else "gagal menghubungi NodeMCU"
            repo.log_access(booking["user_id"], kamar_id, "pintu",
                            "granted" if opened else "denied", round(distance, 6), reason)
            return jsonify(
                access="granted" if opened else "denied",
                distance=round(distance, 6),
                reason=reason,
            )

        repo.log_access(booking["user_id"], kamar_id, "pintu", "denied",
                        round(distance, 6), "jarak > threshold")
        return jsonify(access="denied", distance=round(distance, 6), reason="wajah tidak cocok")
    except FaceError as exc:
        return jsonify(access="denied", reason=str(exc)), 422
    except Exception as exc:  # noqa: BLE001
        log.exception("verify-door gagal")
        return jsonify(access="denied", reason=f"kesalahan server: {exc}"), 500


if __name__ == "__main__":
    log.info("Face Service start di %s:%s (threshold=%s, mock_door=%s)",
             config.FLASK_HOST, config.FLASK_PORT, config.FACE_THRESHOLD, config.MOCK_DOOR)
    app.run(host=config.FLASK_HOST, port=config.FLASK_PORT, debug=config.FLASK_DEBUG)
