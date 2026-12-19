import pandas as pd

# Tokenisasi teks.
def token(komentar):
    if pd.isna(komentar):
        return []
    return str(komentar).split()
