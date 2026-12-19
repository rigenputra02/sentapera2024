from pathlib import Path
DICT_DIR = Path(__file__).resolve().parents[1] / "dictionaries"

"""
Normalisasi kata nonbaku / slang / alay bahasa Indonesia.

Urutan proses tiap token:
  1. Token dilindungi (nama, istilah domain)  -> dibiarkan
  1b. Awalan di/ke/dari + kata tempat        -> dipisah ("dirumah" -> "di rumah")
  2. Reduplikasi angka 2 ("org2")             -> "orang orang"
  3. Ada di kamus slang                       -> diganti bentuk formal
  4. Sudah baku (KBBI / kata dasar via stem)  -> dibiarkan
  5. Huruf berulang ("bangeeet")              -> dipadatkan lalu dicek lagi
  6. Aturan afiks slang (-in -> -kan/-i)      -> dicek ke KBBI
  8. Typo (fuzzy match ke KBBI, opsional)     -> diganti kata terdekat
  9. Tidak terselesaikan                      -> dicatat sebagai OOV untuk ditinjau
"""
import re
from collections import Counter, deque
from difflib import get_close_matches
from functools import lru_cache

import pandas as pd
from Sastrawi.Stemmer.StemmerFactory import StemmerFactory

# Konfigurasi normalisasi.
FILE_DATA = "hasil cleansing.csv"
KOLOM_TEKS = "text"

# File kamus slang.
FILE_KAMUS_SLANG = [str(DICT_DIR / "kamusalay.csv"), str(DICT_DIR / "slang.csv")]

# Kamus KBBI opsional.
FILE_KBBI = str(DICT_DIR / "kbbi_v6.1.0_full.csv") # Contoh: kbbi.txt

# Kata yang dipertahankan tanpa perubahan.
DILINDUNGI = {
    "tapera", "bp", "jokowi", "prabowo", "kaesang", "dpr", "pns", "asn", "ikn",
    "uu", "pp", "bpjs", "apindo", "risma", "bapertarum", "bapetarum", "perpres",
}

# Pengecualian khusus korpus.
KAMUS_TAMBAHAN = {
    "gk": "tidak", "ga": "tidak", "gak": "tidak", "nggak": "tidak",
    "yg": "yang", "dgn": "dengan", "utk": "untuk", "krn": "karena",
    "klo": "kalau", "kalo": "kalau", "udah": "sudah", "udh": "sudah",
    "org": "orang", "bgt": "banget", "emg": "memang", "jgn": "jangan", "tdk": "tidak",
}

# Pisahkan preposisi tanpa memecah kata dasar.

KATA_TEMPAT = {
    "rumah", "sini", "sana", "situ", "kantor", "sekolah", "kota", "desa", "jalan",
    "pasar", "indonesia", "jakarta", "kampus", "bank", "mana", "luar", "dalam",
    "atas", "bawah", "depan", "belakang", "tempat", "negara", "daerah", "kos",
}

AKTIFKAN_FUZZY = True # Koreksi typo dicatat di log.
FUZZY_CUTOFF = 0.88 # Ambang tinggi mengurangi koreksi agresif.
FUZZY_MIN_PANJANG = 5 # Hindari koreksi kata pendek.

# Muat data dan kamus.
_factory = StemmerFactory()
_stemmer = _factory.create_stemmer()


def muat_kbbi(path=None):
    kata = set(_factory.get_words())
    if path:
        if path.endswith(".csv"):
            kata |= set(pd.read_csv(path)["kata"].dropna().astype(str))
        else:
            with open(path, encoding="utf-8") as f:
                kata |= {baris for baris in f}

    kata = {str(k).strip().lower() for k in kata}
    kata.discard("")
    kata.discard("nan")
    return kata


def muat_kamus_slang(daftar_file):
    pasangan = {}
    for path in daftar_file:
        try:
            k = pd.read_csv(path)
        except UnicodeDecodeError:
            k = pd.read_csv(path, encoding="latin-1")
        k = k.dropna(subset=["slang", "formal"])
        for s, f in zip(k["slang"].astype(str).str.lower().str.strip(),
                        k["formal"].astype(str).str.lower().str.strip()):
            if s and s != f:
                pasangan.setdefault(s, f) # Prioritaskan entri pertama.
    pasangan.update(KAMUS_TAMBAHAN)
    return pasangan


KBBI = muat_kbbi(FILE_KBBI)
KAMUS = muat_kamus_slang(FILE_KAMUS_SLANG)

# Indeks KBBI untuk pencarian fuzzy.
_BUCKET = {}
for _k in KBBI:
    if not _k:
        continue
    _BUCKET.setdefault((_k[0], len(_k)), []).append(_k)

# Fungsi pendukung normalisasi.
@lru_cache(maxsize=None)
def baku(kata):
    """True jika kata ada di KBBI atau akar katanya ada di KBBI."""
    return kata in KBBI or _stemmer.stem(kata) in KBBI


def kandidat_huruf_berulang(kata):
    """'bangeeeet' -> ['bangeet', 'banget']"""
    dua = re.sub(r"(.)\1{2,}", r"\1\1", kata)
    satu = re.sub(r"(.)\1+", r"\1", kata)
    return [x for x in dict.fromkeys([dua, satu]) if x != kata]


def kandidat_afiks_slang(kata):
    """Aturan imbuhan nonbaku yang umum."""
    hasil = []
    if kata.endswith("in") and len(kata) > 4:
        hasil += [kata[:-2] + "kan", kata[:-2] + "i"]
    return hasil


def pisah_di_ke_dari(kata):
    """'dirumah' -> 'di rumah' (hanya untuk kata tempat di KATA_TEMPAT)."""
    for awalan in ("dari", "di", "ke"):
        if kata.startswith(awalan):
            sisa = kata[len(awalan):]
            if sisa in KATA_TEMPAT:
                return f"{awalan} {sisa}"
    return None


def koreksi_typo(kata):
    if not AKTIFKAN_FUZZY or len(kata) < FUZZY_MIN_PANJANG:
        return None
    calon = []
    for panjang in (len(kata) - 1, len(kata), len(kata) + 1):
        calon += _BUCKET.get((kata[0], panjang), [])
    cocok = get_close_matches(kata, calon, n=1, cutoff=FUZZY_CUTOFF)
    return cocok[0] if cocok else None


LOG = [] # Jejak perubahan.
OOV = Counter() # Kata yang belum terselesaikan.
TAHAP = Counter() # Jumlah token yang diproses per tahap.
TERBARU = deque(maxlen=10) # Perubahan terbaru untuk tampilan langsung.

URUTAN_TAHAP = [
    "dilindungi", "reduplikasi", "kamus", "pisah di/ke/dari", "baku",
    "huruf berulang", "afiks slang", "typo (fuzzy)", "oov",
]


@lru_cache(maxsize=None)
def normalisasi_token(token):
    t = token.lower()

    if t in DILINDUNGI:
        return t, "dilindungi"

    # Ekspansi pola reduplikasi.
    m = re.fullmatch(r"([a-z]{2,})2", t)
    if m:
        dasar, _ = normalisasi_token(m.group(1))
        return f"{dasar} {dasar}", "reduplikasi"

    if t in KAMUS:
        return KAMUS[t], "kamus"

    pisah = pisah_di_ke_dari(t)
    if pisah:
        return pisah, "pisah di/ke/dari"

    if t.isdigit() or baku(t):
        return t, "baku"

    for c in kandidat_huruf_berulang(t):
        if c in KAMUS:
            return KAMUS[c], "huruf berulang + kamus"
        if baku(c):
            return c, "huruf berulang"

    for c in kandidat_afiks_slang(t):
        if baku(c):
            return c, "afiks slang"

    typo = koreksi_typo(t)
    if typo:
        return typo, "typo (fuzzy)"

    return t, "oov"


def translasi(teks):
    if pd.isna(teks):
        return teks
    hasil = []
    for token in str(teks).split():
        baru, alasan = normalisasi_token(token)
        TAHAP[alasan.replace(" + kamus", "")] += 1
        if alasan == "oov":
            OOV[token.lower()] += 1
            TERBARU.append((token, token, "oov"))
        elif baru != token:
            LOG.append((token, baru, alasan))
            TERBARU.append((token, baru, alasan))
        hasil.append(baru)
    return re.sub(r"\s+", " ", " ".join(hasil)).strip()


