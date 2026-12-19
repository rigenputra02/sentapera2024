"""
Stopword removal yang sadar konteks untuk analisis sentimen bahasa Indonesia.

Masalah pada stopword removal biasa:
  - "tapera tidak adil"  ->  "tapera adil"   (polaritas terbalik, 'tidak' ikut terhapus)
  - "sangat mahal"       ->  "mahal"         (kekuatan sentimen hilang)
  - "bagus tapi mahal"   ->  "bagus mahal"   (penanda kontras hilang)

Yang dilakukan skrip ini:
  1. Gabungkan stopword Indonesia + Inggris (benar-benar keduanya).
  2. Kata pembawa konteks TIDAK dihapus: negasi, intensifier, kontras,
     pembanding, modal, kata tanya retoris, dan "baik"/"benar".
  3. Ikat negasi dengan kata isi berikutnya:  "tidak adil" -> "tidak_adil".
     Bentuk slang (gak, ga, nggak, tdk) disatukan menjadi "tidak".
  4. Idiom "tidak hanya/bukan cuma ..." tidak dibalik polaritasnya.
  5. Jika seluruh kalimat berisi stopword, kalimat dipertahankan (tidak jadi kosong).
"""
import re
from collections import Counter

import nltk
import pandas as pd
from nltk.corpus import stopwords

try:
    stopwords.words("indonesian")
except LookupError:
    nltk.download("stopwords", quiet=True)

# Konfigurasi stopword.
FILE_DATA = "hasil_normalisasi.csv" # Hasil normalisasi slang.
KOLOM_TEKS = "text"
JENDELA_NEGASI = 3 # Cakupan negasi dalam token.

# Stopword informal tambahan.
STOPWORD_TAMBAHAN = {"sih", "dong", "deh", "tuh", "nih", "loh", "lho", "yah", "nah"}

# Kata yang dipertahankan.
DILINDUNGI = set()

# Normalisasi bentuk negasi.
NEGASI = {
    "tidak": "tidak", "tak": "tidak", "gak": "tidak", "ga": "tidak", "gk": "tidak",
    "nggak": "tidak", "ngga": "tidak", "enggak": "tidak", "engga": "tidak",
    "ndak": "tidak", "tdk": "tidak", "not": "tidak", "never": "tidak",
    "bukan": "bukan", "bkn": "bukan",
    "belum": "belum", "blm": "belum",
    "jangan": "jangan", "jgn": "jangan",
    "tanpa": "tanpa", "kurang": "kurang",
}
INTENSIFIER = {
    "sangat", "sekali", "banget", "bgt", "terlalu", "amat", "paling", "sungguh",
    "agak", "cukup", "lumayan", "semakin", "makin", "lebih",
}
KONTRAS = {
    "tetapi", "tapi", "namun", "melainkan", "sedangkan", "padahal",
    "walaupun", "meskipun", "meski", "walau", "sebaliknya",
}
PEMBANDING = {"mending", "daripada", "ketimbang", "malah", "justru", "bahkan"}
MODAL_HARAPAN = {
    "harus", "boleh", "bisa", "mungkin", "semoga", "mohon", "tolong",
    "seharusnya", "sebaiknya",
}
TANYA_RETORIS = {"apakah", "mengapa", "kenapa", "kok", "bagaimana", "masa", "masak"}
PENILAI = {"baik", "benar", "salah"}

# Kata evaluatif yang dipertahankan.

EVALUATIF = {
    "naik", "besar", "kecil", "tinggi", "masalah", "kasus", "penting", "perlu",
    "jelas", "pasti", "yakin", "betul", "mau", "ingin", "memang", "ternyata",
    "katanya", "sebenarnya", "akhirnya", "usah", "tambah", "minta", "sendiri", "dapat",
}

# Kata topik tidak diikat negasi.
KATA_TOPIK = {"tapera"}

# Pengecualian idiom negasi.
IDIOM_NEGASI = {"hanya", "cuma", "cuman", "saja", "sekadar", "sekedar"}

# Susun daftar kata aktif.
KEEP = (set(NEGASI) | INTENSIFIER | KONTRAS | PEMBANDING | MODAL_HARAPAN
        | TANYA_RETORIS | PENILAI | EVALUATIF | DILINDUNGI)

# Batas konteks negasi.
# Negasi tetap dapat mengikat kata modal dan evaluatif.
BERHENTI = set(NEGASI) | KONTRAS | PEMBANDING | TANYA_RETORIS

# Muat stopword Indonesia dan Inggris secara terpisah.

STOPWORD = set(stopwords.words("indonesian")) | set(stopwords.words("english"))
STOP_AKTIF = (STOPWORD | STOPWORD_TAMBAHAN) - KEEP

# Statistik preprocessing.
STAT = Counter()
TERHAPUS = Counter()
DIPERTAHANKAN = Counter()
POLA_NEGASI = Counter()


def reset_statistik():
    for c in (STAT, TERHAPUS, DIPERTAHANKAN, POLA_NEGASI):
        c.clear()


# Fungsi stopword kontekstual.
def tokenisasi(teks):
    """Terima string ATAU list token. (Kode lama memproses per huruf jika input string.)"""
    if isinstance(teks, (list, tuple)):
        return [str(t).lower() for t in teks]
    return re.findall(r"[a-z0-9]+(?:[-_][a-z0-9]+)*", str(teks).lower())


def cari_target_negasi(tok, i):
    """Cari kata isi yang dinegasikan oleh tok[i]. Return (indeks, intensifier_dilewati, idiom)."""
    dilewati = []
    for j in range(i + 1, min(len(tok), i + 1 + JENDELA_NEGASI)):
        w = tok[j]
        if w in IDIOM_NEGASI:
            return j, dilewati, True
        if w in INTENSIFIER:
            dilewati.append(w)
            continue
        if w in STOP_AKTIF or len(w) <= 2:
            continue
        if w in BERHENTI or w in KATA_TOPIK:
            break
        return j, dilewati, False
    return None, dilewati, False


def _catat(jejak, jenis, isi):
    if jejak is not None:
        jejak.append((jenis, isi))


def stopword_kontekstual(teks, keluaran="list", ikat_negasi=True, jejak=None):
    """keluaran: 'list' (seperti kode lama) atau 'str' (siap untuk TF-IDF).
    jejak: list kosong opsional; diisi (jenis, isi) tiap keputusan yang diambil."""
    kosong = [] if keluaran == "list" else ""
    if teks is None or (not isinstance(teks, (list, tuple)) and pd.isna(teks)):
        return kosong

    tok = tokenisasi(teks)
    hasil, i = [], 0
    while i < len(tok):
        t = tok[i]

        if ikat_negasi and t in NEGASI:
            neg = NEGASI[t]
            j, intens, idiom = cari_target_negasi(tok, i)
            if idiom: # Abaikan negasi pada idiom pengecualian.
                STAT["idiom negasi dibuang"] += 1
                _catat(jejak, "idiom", f"{t} {tok[j]}")
                i = j + 1
                continue
            if j is not None:
                hasil.append(f"{neg}_{tok[j]}")
                hasil.extend(intens)
                POLA_NEGASI[f"{neg}_{tok[j]}"] += 1
                STAT["negasi terikat"] += 1
                _catat(jejak, "ikat", f"{t} {tok[j]} -> {neg}_{tok[j]}")
                i = j + 1
                continue
            hasil.append(neg) # Pertahankan negasi tanpa target.
            STAT["negasi tanpa target"] += 1
            _catat(jejak, "negasi", neg)
            i += 1
            continue

        if t in STOP_AKTIF:
            TERHAPUS[t] += 1
            _catat(jejak, "hapus", t)
        else:
            if t in STOPWORD and t in KEEP:
                DIPERTAHANKAN[t] += 1 # Pertahankan stopword bermuatan konteks.
                _catat(jejak, "jaga", t)
            hasil.append(t)
        i += 1

    if not hasil and tok: # Pulihkan token jika hasil kosong.
        STAT["kalimat kosong dipulihkan"] += 1
        _catat(jejak, "pulih", "semua kata stopword, kalimat dipertahankan")
        hasil = tok

    return hasil if keluaran == "list" else " ".join(hasil)


def stopword_naif(teks):
    """Perilaku kode lama (versi benar): hapus semua stopword Indonesia + Inggris."""
    return [t for t in tokenisasi(teks) if t not in STOPWORD]


# Ringkasan hasil preprocessing.
def ringkasan(top=10):
    print("Statistik konteks")
    for k, v in STAT.items():
        print(f"  {k:<30}{v:>8,}")
    print(f"\nStopword dipertahankan karena konteks (top {top}):")
    print("  " + ", ".join(f"{k}:{v}" for k, v in DIPERTAHANKAN.most_common(top)))
    print(f"Pola negasi terikat paling sering (top {top}):")
    print("  " + ", ".join(f"{k}:{v}" for k, v in POLA_NEGASI.most_common(top)))


def bandingkan(df, kolom, n=8):
    """Tampilkan kalimat yang polaritasnya akan rusak oleh stopword removal biasa."""
    punya_negasi = df[kolom].apply(lambda t: any(w in NEGASI for w in tokenisasi(t)))
    contoh = df[punya_negasi].head(n)
    for t in contoh[kolom]:
        print("asli       :", " ".join(tokenisasi(t))[:110])
        print("biasa      :", " ".join(stopword_naif(t))[:110])
        print("kontekstual:", stopword_kontekstual(t, "str")[:110], "\n")
    print(f"{punya_negasi.mean():.1%} kalimat mengandung negasi "
          f"({punya_negasi.sum():,} dari {len(df):,})")


