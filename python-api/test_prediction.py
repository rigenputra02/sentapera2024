import joblib
from pathlib import Path
from preprocessing import preprocess_text

BASE_DIR = Path(__file__).resolve().parent

models = {
    "CNB + IG": "cnb_ig_9-1.joblib",
    "CNB tanpa IG": "cnb_no_ig_9-1.joblib",
    "SVM + IG": "svm_ig_9-1.joblib",
    "SVM tanpa IG": "svm_no_ig_9-1.joblib",
}

text = "Saya tidak setuju dengan potongan gaji Tapera."

result = preprocess_text(text)
processed_text = result["processed_text"]

if not processed_text.strip():
    raise ValueError("Hasil preprocessing kosong.")

print("Teks asli :", text)
print("Hasil preprocessing :", processed_text)
print("\nHASIL PREDIKSI")
print("-" * 50)

for name, filename in models.items():

    model = joblib.load(BASE_DIR / "models" / filename)

    prediction = model.predict([processed_text])[0]

    print(f"{name:20} : {prediction}")
