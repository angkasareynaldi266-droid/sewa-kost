# Model Dlib (pretrained)

Folder ini menyimpan **2 file model Dlib** yang dipakai Face Service.
File model **TIDAK** di-commit ke git (lihat `.gitignore`) karena ukurannya besar.
Unduh manual lalu letakkan di folder ini.

## File yang dibutuhkan

| File | Fungsi | Ukuran |
|------|--------|--------|
| `shape_predictor_68_face_landmarks.dat` | 68 facial landmark + alignment | ~99 MB |
| `dlib_face_recognition_resnet_model_v1.dat` | ResNet-34 → embedding 128-dim | ~22 MB |

## Cara mendapatkan

Sumber resmi dlib (file `.bz2`, perlu diekstrak):

- http://dlib.net/files/shape_predictor_68_face_landmarks.dat.bz2
- http://dlib.net/files/dlib_face_recognition_resnet_model_v1.dat.bz2

Setelah diunduh, ekstrak `.bz2` sehingga menghasilkan file `.dat` di folder ini.

> Catatan: model **pretrained, tidak dilatih ulang**. Threshold Euclidean
> default Dlib = **0.6** (sesuai brief proyek).

Struktur akhir yang benar:

```
face-service/models/
├── shape_predictor_68_face_landmarks.dat
└── dlib_face_recognition_resnet_model_v1.dat
```
