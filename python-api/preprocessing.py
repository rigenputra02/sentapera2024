from text_processing.cleansing import casefolding
from text_processing.normalization import translasi
from text_processing.tokenization import token
from text_processing.stopword import stopword_kontekstual
from text_processing.stemming import stemming


def preprocess_text(text: str) -> dict:

    # 1. Validasi input
    if not isinstance(text, str):
        raise ValueError("Input harus berupa teks.")

    if not text.strip():
        raise ValueError("Teks tidak boleh kosong.")

    # 2. Cleansing dan case folding
    cleaned_text = casefolding(text)

    # 3. Normalisasi
    normalized_text = translasi(cleaned_text)

    # 4. Tokenisasi
    tokens = token(normalized_text)

    # 5. Stopword removal kontekstual
    stopword_result = stopword_kontekstual(tokens, keluaran="list", ikat_negasi=True)

    # 6. Stemming kontekstual
    stemmed_text = stemming(stopword_result, keluaran="str")

    # 7. Return seluruh tahapan
    return {
        "original_text": text,
        "cleansing": cleaned_text,
        "normalization": normalized_text,
        "tokenization": tokens,
        "stopword_removal": stopword_result,
        "stemming": stemmed_text,
        "processed_text": stemmed_text,
    }
