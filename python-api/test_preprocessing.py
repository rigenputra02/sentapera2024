import json
from preprocessing import preprocess_text

samples = [
    "Menurut saya TAPERA gk adil!",
    "Tapera sangat membantu masyarakat memiliki rumah.",
    "Gaji udah kecil malah dipotong buat tapera.",
    "Saya tidak setuju dengan kebijakan pemerintah.",
]

for text in samples:

    result = preprocess_text(text)

    print(json.dumps(result, indent=4, ensure_ascii=False))

    print("=" * 60)
