"""Pencocokan embedding via Euclidean Distance (default Dlib)."""
import numpy as np


def euclidean_distance(a, b) -> float:
    """Jarak Euclidean antara dua embedding 128-dim."""
    a = np.asarray(a, dtype=np.float64)
    b = np.asarray(b, dtype=np.float64)
    return float(np.linalg.norm(a - b))


def min_distance(probe, references) -> float:
    """
    Jarak minimum antara satu probe embedding dan beberapa referensi.
    Kembalikan inf bila daftar referensi kosong.
    """
    best = float("inf")
    for ref in references:
        d = euclidean_distance(probe, ref)
        if d < best:
            best = d
    return best
