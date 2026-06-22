"""
Kirim perintah buka pintu ke NodeMCU.
Saat MOCK_DOOR=true (uji tanpa hardware), hanya mencatat log dan return True.
"""
import logging

import requests

import config

log = logging.getLogger("door")


def open_door(kamar_id=None) -> bool:
    """
    Buka pintu via NodeMCU. Return True bila perintah terkirim/sukses.
    Mock mode: tidak ada HTTP, selalu return True.
    """
    if config.MOCK_DOOR:
        log.info("[MOCK] buka pintu kamar=%s selama %ss", kamar_id, config.DOOR_OPEN_SECONDS)
        return True

    url = f"http://{config.NODEMCU_IP}{config.NODEMCU_OPEN_PATH}"
    params = {}
    if config.OPEN_TOKEN:
        params["token"] = config.OPEN_TOKEN
    try:
        resp = requests.get(url, params=params, timeout=5)
        resp.raise_for_status()
        log.info("Perintah buka pintu terkirim ke %s (kamar=%s) -> %s",
                 url, kamar_id, resp.text.strip())
        return True
    except requests.RequestException as exc:
        # Jangan crash: catat error, kembalikan False agar API membalas dgn jelas.
        log.error("Gagal menghubungi NodeMCU di %s: %s", url, exc)
        return False
