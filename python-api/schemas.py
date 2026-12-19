from pydantic import BaseModel, Field
from typing import Literal
ModelType = Literal["cnb_ig", "cnb_no_ig", "svm_ig", "svm_no_ig"]
RatioType = Literal["6-4", "7-3", "8-2", "9-1"]
class PreprocessRequest(BaseModel):
    text: str = Field(min_length=1, max_length=10000)
class PredictionRequest(PreprocessRequest):
    model_type: ModelType = "cnb_ig"
    ratio: RatioType = "9-1"
class CompareRequest(PreprocessRequest):
    ratio: RatioType = "9-1"
class BatchPredictionRequest(BaseModel):
    texts: list[str] = Field(min_length=1, max_length=100)
    model_type: ModelType = "cnb_ig"
    ratio: RatioType = "9-1"
class FeatureAnalysisRequest(PredictionRequest):
    top_k: int = Field(default=30, ge=1, le=200)
