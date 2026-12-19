"""
Stemming kontekstual untuk analisis sentimen bahasa Indonesia (Sastrawi).

Masalah pada stemming biasa (stemmer.stem(w) per kata):
  - "tidak_adil"   -> "tidak adil"    (token negasi dari tahap stopword dipecah lagi)
  - "pemerintah"   -> "perintah"      (makna berubah)
  - "setuju"       -> "tuju"          (kata sentimen penting rusak)
  - "pengangguran" -> "anggur"
  - "ketidakadilan"-> "ketidakadilan" / jika diperkecil menjadi "adil" polaritas terbalik

Yang dilakukan skrip ini:
  1. Kamus kata dasar Sastrawi diperluas (KATA_DASAR_TAMBAHAN), sehingga kata
     seperti setuju/pemerintah/kebijakan tidak dipotong.
  2. Token berunderscore (negasi terikat) distem per bagian, underscore dipertahankan.
  3. Kata struktur kalimat (negasi, intensifier, kontras, pembanding, modal) dan
     nama/istilah domain tidak distem.
  4. "ketidak-" dikonversi ke negasi: ketidakadilan -> tidak_adil (bukan "adil").
  5. Pengecualian manual untuk bentuk turunan yang salah distem (menyetujui -> setuju).
  6. Akhiran slang "-in" (bikinin -> bikin) hanya diterima jika akarnya ada di kamus.
  7. Audit: daftar perubahan terbanyak dan stem yang menyatukan banyak kata berbeda,
     untuk menemukan over-stemming baru.
"""
import re
import time
from collections import Counter, deque
from functools import lru_cache

import pandas as pd
from Sastrawi.Dictionary.ArrayDictionary import ArrayDictionary
from Sastrawi.Stemmer.Stemmer import Stemmer
from Sastrawi.Stemmer.StemmerFactory import StemmerFactory

# Konfigurasi stemming.
FILE_DATA = "hasil_stopword.csv" # Hasil stopword removal.
KOLOM_TEKS = "text"
FILE_KATA_DASAR_TAMBAHAN = None # File kata dasar tambahan (opsional).

# Kata yang dipertahankan sebagai bentuk dasar.
KATA_DASAR_TAMBAHAN = {
    "setuju", "pemerintah", "kebijakan", "iuran", "pengangguran", "pekerja",
    "tapera", "karyawan", "pegawai", "koruptor", "korupsi", "buzzer",
    # Hindari perubahan stem yang mengubah makna.
    "peserta", "pekerjaan", "pengusaha", "perusahaan", "pejabat", "pendapatan",
    "anggaran", "kepentingan", "kalangan", "lapangan", "menengah", "terkait",
    "meninggal", "alasan", "gini", "begini", "gitu", "begitu", "bali", "rampas",
}

# Pemetaan stem yang keliru.
PENGECUALIAN = {
    "menyetujui": "setuju", "disetujui": "setuju", "menyetujuinya": "setuju",
    "pengesahan": "sah", "mengesahkan": "sah", "perampasan": "rampas", "merampas": "rampas",
    # Normalisasi slang yang salah distem.
    "belom": "belum", "pengen": "ingin", "kasian": "kasihan", "mentri": "menteri",
    "kayanya": "kayak", "kebeli": "beli",
}

# Kata yang tidak di-stem.
DILINDUNGI = {
    "tapera", "bp", "jokowi", "prabowo", "kaesang", "dpr", "pns", "asn", "ikn",
    "uu", "ruu", "pp", "bpjs", "apindo", "risma", "bapertarum", "bapetarum",
}

# Kata struktur kalimat yang dipertahankan.
STRUKTUR = {
    "tidak", "tak", "gak", "ga", "gk", "nggak", "ngga", "enggak", "engga", "ndak",
    "tdk", "bukan", "bkn", "belum", "blm", "jangan", "jgn", "tanpa", "kurang",
    "sangat", "sekali", "banget", "bgt", "terlalu", "amat", "paling", "sungguh",
    "agak", "cukup", "lumayan", "semakin", "makin", "lebih",
    "tetapi", "tapi", "namun", "melainkan", "sedangkan", "padahal",
    "walaupun", "meskipun", "meski", "walau", "sebaliknya",
    "mending", "daripada", "ketimbang", "malah", "justru", "bahkan",
    "harus", "boleh", "bisa", "mungkin", "semoga", "mohon", "tolong",
    "seharusnya", "sebaiknya",
    "apakah", "mengapa", "kenapa", "kok", "bagaimana", "masa", "masak",
    # Pertahankan penanda wacana untuk menghindari sinyal keliru.
    "sebenarnya", "akhirnya", "ternyata", "katanya", "memang", "sebetulnya",
}

# Muat kamus dan inisialisasi stemmer.
_factory = StemmerFactory()
KATA_DASAR = set(_factory.get_words()) | KATA_DASAR_TAMBAHAN
if FILE_KATA_DASAR_TAMBAHAN:
    with open(FILE_KATA_DASAR_TAMBAHAN, encoding="utf-8") as _f:
        KATA_DASAR |= {b.strip().lower() for b in _f if b.strip()}
KATA_DASAR.discard("")

# Kamus khusus dimuat langsung; cache dikelola terpisah.

stemmer = Stemmer(ArrayDictionary(sorted(KATA_DASAR)))

URUTAN_ALASAN = ["tetap", "distem", "negasi terikat", "ketidak-", "pengecualian",
                 "slang -in", "dilindungi", "dilewati"]
WARNA = {"tetap": "#B4B2A9", "distem": "#378ADD", "negasi terikat": "#7F77DD",
         "ketidak-": "#D85A30", "pengecualian": "#BA7517", "slang -in": "#1D9E75",
         "dilindungi": "#888780", "dilewati": "#D3D1C7"}

STAT = Counter()
PERUBAHAN = Counter() # Jumlah perubahan untuk audit.


def reset_statistik():
    STAT.clear()
    PERUBAHAN.clear()


# Fungsi stemming kontekstual.
def tokenisasi(teks):
    """Terima string ATAU list token. (Kode lama memproses per huruf jika input string.)"""
    if isinstance(teks, (list, tuple)):
        return [str(t).lower() for t in teks]
    return re.findall(r"[a-z0-9]+(?:[-_][a-z0-9]+)*", str(teks).lower())


@lru_cache(maxsize=None)
def stem_token(t):
    """Return (hasil, alasan)."""
    if "_" in t: # Stem tiap bagian negasi terikat.
        bagian = [stem_token(b)[0] if b else b for b in t.split("_")]
        return "_".join(bagian), "negasi terikat"

    if len(t) <= 2 or any(c.isdigit() for c in t):
        return t, "dilewati"
    if t in STRUKTUR or t in DILINDUNGI:
        return t, "dilindungi"
    if t in PENGECUALIAN:
        return PENGECUALIAN[t], "pengecualian"

    if t.startswith("ketidak") and len(t) > 9: # Tangani awalan ketidak secara khusus.
        sisa = stemmer.stem(t[len("ketidak"):])
        if len(sisa) >= 3:
            return f"tidak_{sisa}", "ketidak-"

    hasil = stemmer.stem(t)
    if hasil != t:
        return hasil, "distem"
    if t.endswith("in") and len(t) > 5 and t[:-2] in KATA_DASAR: # Tangani slang berakhiran -in.
        return t[:-2], "slang -in"
    return t, "tetap"


def _catat(jejak, jenis, isi):
    if jejak is not None:
        jejak.append((jenis, isi))


def stemming(komentar, keluaran="str", jejak=None):
    """keluaran: 'str' (seperti kode lama, siap TF-IDF) atau 'list'.
    jejak: list kosong opsional yang diisi (jenis, isi) tiap token yang berubah."""
    kosong = "" if keluaran == "str" else []
    if komentar is None or (not isinstance(komentar, (list, tuple)) and pd.isna(komentar)):
        return kosong

    hasil = []
    for t in tokenisasi(komentar):
        baru, alasan = stem_token(t)
        STAT[alasan] += 1
        STAT["total token"] += 1
        if baru != t:
            STAT["token berubah"] += 1
            PERUBAHAN[(t, baru)] += 1
            if alasan == "negasi terikat":
                _catat(jejak, "negasi", f"{t} -> {baru}")
            else:
                _catat(jejak, "ubah", f"{t} -> {baru}   [{alasan}]")
        elif alasan == "negasi terikat":
            _catat(jejak, "negasi", f"{t} (tetap)")
        hasil.append(baru)
    return " ".join(hasil) if keluaran == "str" else hasil


def stemming_naif(komentar):
    """Perilaku kode lama (token per token tanpa perlindungan), untuk pembanding."""
    return " ".join(stemmer_bawaan.stem(t) for t in tokenisasi(komentar))


stemmer_bawaan = _factory.create_stemmer()


