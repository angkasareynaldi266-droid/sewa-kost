"""Akses database untuk Face Service (tabel wajah, booking, akses_log)."""
import json

import mysql.connector
import numpy as np


def _parse_embedding(raw) -> np.ndarray:
    """Kolom JSON bisa dikembalikan sebagai str/bytes/list; normalkan ke array."""
    if isinstance(raw, (bytes, bytearray)):
        raw = raw.decode("utf-8")
    if isinstance(raw, str):
        raw = json.loads(raw)
    return np.asarray(raw, dtype=np.float64)


class Repository:
    def __init__(self, db_config: dict):
        self._cfg = db_config

    def _conn(self):
        return mysql.connector.connect(**self._cfg)

    # ------------------------------------------------------------------
    # Embedding (tabel wajah)
    # ------------------------------------------------------------------
    def save_embedding(self, user_id, booking_id, embedding, tipe, pose=None):
        conn = self._conn()
        try:
            cur = conn.cursor()
            cur.execute(
                """INSERT INTO wajah (user_id, booking_id, embedding, tipe, pose)
                   VALUES (%s, %s, %s, %s, %s)""",
                (user_id, booking_id, json.dumps(list(embedding)), tipe, pose),
            )
            conn.commit()
            return cur.lastrowid
        finally:
            conn.close()

    def references_for_user(self, user_id, tipe):
        """Daftar embedding (np.ndarray) milik user untuk tipe tertentu."""
        conn = self._conn()
        try:
            cur = conn.cursor()
            cur.execute(
                "SELECT embedding FROM wajah WHERE user_id = %s AND tipe = %s",
                (user_id, tipe),
            )
            return [_parse_embedding(row[0]) for row in cur.fetchall()]
        finally:
            conn.close()

    # ------------------------------------------------------------------
    # Booking
    # ------------------------------------------------------------------
    def checkin_candidates(self):
        """Booking menunggu check-in dengan tanggal_masuk = hari ini."""
        conn = self._conn()
        try:
            cur = conn.cursor(dictionary=True)
            cur.execute(
                """SELECT b.id AS booking_id, b.user_id, u.nama, b.kamar_id
                   FROM booking b JOIN users u ON u.id = b.user_id
                   WHERE b.status = 'menunggu_checkin'
                     AND b.tanggal_masuk = CURDATE()"""
            )
            return cur.fetchall()
        finally:
            conn.close()

    def activate_booking(self, booking_id):
        conn = self._conn()
        try:
            cur = conn.cursor()
            cur.execute(
                "UPDATE booking SET status = 'aktif' WHERE id = %s",
                (booking_id,),
            )
            conn.commit()
        finally:
            conn.close()

    def active_booking_for_kamar(self, kamar_id):
        """Booking berstatus aktif pada sebuah kamar (penghuni saat ini)."""
        conn = self._conn()
        try:
            cur = conn.cursor(dictionary=True)
            cur.execute(
                """SELECT b.id AS booking_id, b.user_id, u.nama
                   FROM booking b JOIN users u ON u.id = b.user_id
                   WHERE b.kamar_id = %s AND b.status = 'aktif'
                   ORDER BY b.id DESC LIMIT 1""",
                (kamar_id,),
            )
            return cur.fetchone()
        finally:
            conn.close()

    # ------------------------------------------------------------------
    # Audit akses
    # ------------------------------------------------------------------
    def log_access(self, user_id, kamar_id, lokasi, hasil, jarak, alasan):
        conn = self._conn()
        try:
            cur = conn.cursor()
            cur.execute(
                """INSERT INTO akses_log
                       (user_id, kamar_id, lokasi, hasil, jarak_euclidean, alasan)
                   VALUES (%s, %s, %s, %s, %s, %s)""",
                (user_id, kamar_id, lokasi, hasil, jarak, alasan),
            )
            conn.commit()
        finally:
            conn.close()
