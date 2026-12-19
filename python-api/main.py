import json
from feature_service import analyze_features
from schemas import FeatureAnalysisRequest
from pathlib import Path
from fastapi import FastAPI, HTTPException
from preprocessing import preprocess_text
from model_service import MODEL_TYPES, get_available_models, predict_sentiment
from schemas import (
    PreprocessRequest,
    PredictionRequest,
    CompareRequest,
    BatchPredictionRequest,
)

BASE_DIR = Path(__file__).resolve().parent
app = FastAPI(
    title="Sentapera API",
    description=(
        "API Analisis Sentimen Kebijakan TAPERA "
        "menggunakan Complement Naive Bayes dan SVM"
    ),
    version="1.0.0",
)


# ROOT
@app.get("/")
def root():
    return {
        "application": "Sentapera API",
        "version": "1.0.0",
        "documentation": "/docs",
    }


# HEALTH CHECK
@app.get("/health")
def health():
    models = get_available_models()
    available = sum(model["available"] for model in models)
    return {
        "status": ("healthy" if available == 16 else "degraded"),
        "available_models": available,
        "expected_models": 16,
    }


# GET ALL MODELS
@app.get("/models")
def models():
    return {"total": len(get_available_models()), "models": get_available_models()}


# PREPROCESSING
@app.post("/preprocess")
def preprocessing(request: PreprocessRequest):
    try:
        result = preprocess_text(request.text)
        return {"success": True, "data": result}
    except ValueError as error:
        raise HTTPException(status_code=422, detail=str(error))


# SINGLE PREDICTION
@app.post("/predict")
def predict(request: PredictionRequest):
    try:
        processed = preprocess_text(request.text)
        result = predict_sentiment(
            processed["processed_text"], request.model_type, request.ratio
        )
        return {"success": True, "preprocessing": processed, "result": result}
    except ValueError as error:
        raise HTTPException(status_code=422, detail=str(error))
    except FileNotFoundError as error:
        raise HTTPException(status_code=404, detail=str(error))


# COMPARE MODELS
@app.post("/compare")
def compare(request: CompareRequest):
    try:
        processed = preprocess_text(request.text)
        results = []
        for model_type in MODEL_TYPES:
            prediction = predict_sentiment(
                processed["processed_text"], model_type, request.ratio
            )
            results.append(prediction)
        return {"success": True, "preprocessing": processed, "results": results}
    except ValueError as error:
        raise HTTPException(status_code=422, detail=str(error))
    except FileNotFoundError as error:
        raise HTTPException(status_code=404, detail=str(error))


# BATCH PREDICTION
@app.post("/predict/batch")
def batch_predict(request: BatchPredictionRequest):
    results = []
    for index, text in enumerate(request.texts):
        try:
            if len(text) > 10000:
                raise ValueError("Teks terlalu panjang.")
            processed = preprocess_text(text)
            prediction = predict_sentiment(
                processed["processed_text"], request.model_type, request.ratio
            )
            results.append(
                {
                    "index": index,
                    "success": True,
                    "text": text,
                    "processed_text": processed["processed_text"],
                    "result": prediction,
                }
            )
        except (ValueError, FileNotFoundError) as error:
            results.append(
                {"index": index, "success": False, "text": text, "error": str(error)}
            )
    return {
        "total": len(results),
        "successful": sum(item["success"] for item in results),
        "results": results,
    }


# MODEL EVALUATION
@app.get("/evaluation")
def evaluation():
    filepath = BASE_DIR / "evaluation" / "metrics.json"
    if not filepath.exists():
        raise HTTPException(status_code=404, detail="File evaluasi tidak ditemukan.")
    with filepath.open(encoding="utf-8") as file:
        data = json.load(file)
    return {"success": True, "total": len(data), "data": data}


# FEATURE ANALYSIS
@app.post("/features/analyze", tags=["Feature Analysis"])
def feature_analysis(request: FeatureAnalysisRequest):
    try:
        # Text preprocessing
        preprocessing_result = preprocess_text(request.text)
        processed_text = preprocessing_result["processed_text"]
        if not processed_text.strip():
            raise ValueError("No valid terms remain after preprocessing.")
        # TF-IDF and Information Gain
        result = analyze_features(
            processed_text=processed_text,
            model_type=request.model_type,
            ratio=request.ratio,
            top_k=request.top_k,
        )
        return {"success": True, "preprocessing": preprocessing_result, "data": result}
    except ValueError as error:
        raise HTTPException(status_code=422, detail=str(error))
    except FileNotFoundError as error:
        raise HTTPException(status_code=404, detail=str(error))
