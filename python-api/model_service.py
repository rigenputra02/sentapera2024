import joblib
import numpy as np

from pathlib import Path
from functools import lru_cache

BASE_DIR = Path(__file__).resolve().parent
MODEL_DIR = BASE_DIR / "models"

MODEL_TYPES = {
    "cnb_ig": "Complement Naive Bayes + IG",
    "cnb_no_ig": "Complement Naive Bayes tanpa IG",
    "svm_ig": "Support Vector Machine + IG",
    "svm_no_ig": "Support Vector Machine tanpa IG",
}

RATIOS = ["6-4", "7-3", "8-2", "9-1"]


def get_available_models():
    models = []

    for model_type, model_name in MODEL_TYPES.items():
        for ratio in RATIOS:

            filename = f"{model_type}_{ratio}.joblib"
            filepath = MODEL_DIR / filename

            models.append(
                {
                    "id": f"{model_type}_{ratio}",
                    "model_type": model_type,
                    "model_name": model_name,
                    "ratio": ratio.replace("-", ":"),
                    "filename": filename,
                    "available": filepath.exists(),
                }
            )

    return models


@lru_cache(maxsize=16)
def load_model(model_type: str, ratio: str):

    if model_type not in MODEL_TYPES:
        raise ValueError("Jenis model tidak valid.")

    if ratio not in RATIOS:
        raise ValueError("Rasio tidak valid.")

    filename = f"{model_type}_{ratio}.joblib"
    filepath = MODEL_DIR / filename

    if not filepath.exists():
        raise FileNotFoundError(f"Model tidak ditemukan: {filename}")

    return joblib.load(filepath)


def predict_sentiment(processed_text: str, model_type: str, ratio: str):

    if not processed_text.strip():
        raise ValueError("Hasil preprocessing kosong.")

    model = load_model(model_type, ratio)

    prediction = model.predict([processed_text])[0]

    result = {
        "model_type": model_type,
        "model_name": MODEL_TYPES[model_type],
        "ratio": ratio.replace("-", ":"),
        "prediction": str(prediction),
        "probabilities": None,
        "decision_score": None,
    }

    # Probabilitas untuk Complement Naive Bayes
    if hasattr(model, "predict_proba"):

        probabilities = model.predict_proba([processed_text])[0]

        result["probabilities"] = {
            str(label): float(probability)
            for label, probability in zip(model.classes_, probabilities)
        }

    # Decision score untuk LinearSVC
    elif hasattr(model, "decision_function"):

        score = model.decision_function([processed_text])

        result["decision_score"] = np.asarray(score).tolist()

        result["classes"] = model.classes_.tolist()

    return result
