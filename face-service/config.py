"""Konfigurasi Face Service: load .env dan sediakan nilai terpusat."""
import os
from dotenv import load_dotenv

BASE_DIR = os.path.dirname(os.path.abspath(__file__))
load_dotenv(os.path.join(BASE_DIR, ".env"))


def _env(key, default=None):
    return os.getenv(key, default)


def _abspath(path):
    """Path model bisa relatif terhadap folder face-service/."""
    return path if os.path.isabs(path) else os.path.join(BASE_DIR, path)


# --- Flask ---
FLASK_HOST = _env("FLASK_HOST", "0.0.0.0")
FLASK_PORT = int(_env("FLASK_PORT", "5000"))
FLASK_DEBUG = _env("FLASK_DEBUG", "true").lower() == "true"

# --- Database ---
DB_CONFIG = {
    "host": _env("DB_HOST", "127.0.0.1"),
    "port": int(_env("DB_PORT", "3306")),
    "user": _env("DB_USER", "root"),
    "password": _env("DB_PASS", ""),
    "database": _env("DB_NAME", "bantaran_kost"),
}

# --- Face recognition ---
FACE_THRESHOLD = float(_env("FACE_THRESHOLD", "0.6"))
SHAPE_PREDICTOR_PATH = _abspath(
    _env("SHAPE_PREDICTOR_PATH", "models/shape_predictor_68_face_landmarks.dat")
)
FACE_RECOGNITION_MODEL_PATH = _abspath(
    _env("FACE_RECOGNITION_MODEL_PATH", "models/dlib_face_recognition_resnet_model_v1.dat")
)

# --- Kontrol pintu (NodeMCU) ---
NODEMCU_IP = _env("NODEMCU_IP", "192.168.1.50")
NODEMCU_OPEN_PATH = _env("NODEMCU_OPEN_PATH", "/open")
# Token harus SAMA dengan OPEN_TOKEN di firmware NodeMCU (config.h).
OPEN_TOKEN = _env("OPEN_TOKEN", _env("NODEMCU_TOKEN", ""))
DOOR_OPEN_SECONDS = int(_env("DOOR_OPEN_SECONDS", "5"))
MOCK_DOOR = _env("MOCK_DOOR", "true").lower() == "true"
