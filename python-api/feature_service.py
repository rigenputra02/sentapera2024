from collections import Counter
import numpy as np
from model_service import load_model
def safe_float(value):
    """Convert numeric values into JSON-compatible floats."""
    if value is None:
        return None
    value = float(value)
    return value if np.isfinite(value) else None
def analyze_features(processed_text: str, model_type: str, ratio: str, top_k: int = 30):
    """
    Analyze TF-IDF and Information Gain using
    an existing pretrained pipeline.
    No fitting or retraining is performed.
    """
    if not processed_text.strip():
        raise ValueError("Processed text cannot be empty.")
    # =====================================
    # 1. Load pretrained pipeline
    # =====================================
    pipeline = load_model(model_type, ratio)
    vectorizer = pipeline.named_steps.get("tfidf")
    if vectorizer is None:
        raise ValueError("TF-IDF vectorizer not found in pipeline.")
    selector = pipeline.named_steps.get("ig")
    has_ig = (
        selector is not None
        and hasattr(selector, "get_support")
        and hasattr(selector, "scores_")
    )
    if model_type.endswith("_ig") and not model_type.endswith("_no_ig"):
        if not has_ig:
            raise ValueError("Information Gain selector not found.")
    # =====================================
    # 2. Vocabulary and parameters
    # =====================================
    feature_names = vectorizer.get_feature_names_out()
    vocabulary = vectorizer.vocabulary_
    total_features = len(feature_names)
    params = vectorizer.get_params()
    use_idf = params.get("use_idf", True)
    if use_idf:
        idf_values = vectorizer.idf_
    else:
        idf_values = np.ones(total_features)
    # =====================================
    # 3. Analyze terms and frequencies
    # =====================================
    analyzer = vectorizer.build_analyzer()
    analyzed_terms = analyzer(processed_text)
    term_counts = Counter(analyzed_terms)
    unknown_terms = [
        {"term": term, "frequency": int(count)}
        for term, count in term_counts.items()
        if term not in vocabulary
    ]
    # =====================================
    # 4. TF-IDF transformation
    # =====================================
    tfidf_matrix = vectorizer.transform([processed_text]).tocsr()
    tfidf_matrix.eliminate_zeros()
    # =====================================
    # 5. Information Gain
    # =====================================
    if has_ig:
        ig_scores = np.asarray(selector.scores_)
        selected_mask = np.asarray(selector.get_support(), dtype=bool)
        selected_matrix = selector.transform(tfidf_matrix).tocsr()
        selected_matrix.eliminate_zeros()
        selector_k = selector.get_params().get("k")
        if isinstance(selector_k, np.integer):
            selector_k = int(selector_k)
    else:
        ig_scores = None
        selected_mask = np.ones(total_features, dtype=bool)
        selected_matrix = tfidf_matrix.copy()
        selector_k = None
    selected_features = int(selected_mask.sum())
    removed_features = total_features - selected_features
    reduction_percentage = (
        removed_features / total_features * 100 if total_features > 0 else 0
    )
    # =====================================
    # 6. Global IG ranking
    # =====================================
    ranking = {}
    global_ig_rows = []
    if has_ig:
        sortable_scores = np.nan_to_num(ig_scores, nan=-np.inf)
        sorted_indices = np.argsort(-sortable_scores, kind="stable")
        ranking = {
            int(index): rank for rank, index in enumerate(sorted_indices, start=1)
        }
        for index in sorted_indices[:top_k]:
            global_ig_rows.append(
                {
                    "rank": ranking[int(index)],
                    "feature_index": int(index),
                    "term": str(feature_names[index]),
                    "ig_score": safe_float(ig_scores[index]),
                    "selected": bool(selected_mask[index]),
                }
            )
    # =====================================
    # 7. Active document features
    # =====================================
    active_rows = []
    for index, weight in zip(tfidf_matrix.indices, tfidf_matrix.data):
        index = int(index)
        term = str(feature_names[index])
        frequency = int(term_counts.get(term, 0))
        # Binary count transformation
        tf = 1.0 if params.get("binary", False) else float(frequency)
        # Sublinear term frequency
        if params.get("sublinear_tf", False):
            if tf > 0:
                tf = 1 + np.log(tf)
        idf = float(idf_values[index])
        raw_weight = tf * idf
        is_selected = bool(selected_mask[index])
        active_rows.append(
            {
                "feature_index": index,
                "term": term,
                "frequency": frequency,
                "tf": safe_float(tf),
                "idf": safe_float(idf),
                "raw_tfidf": safe_float(raw_weight),
                "tfidf": safe_float(weight),
                "ig_score": (safe_float(ig_scores[index]) if has_ig else None),
                "ig_rank": (ranking.get(index) if has_ig else None),
                "selected": is_selected,
                "tfidf_after_selection": (safe_float(weight) if is_selected else None),
            }
        )
    active_rows.sort(key=lambda row: row["tfidf"], reverse=True)
    # =====================================
    # 8. Document feature statistics
    # =====================================
    active_before = int(tfidf_matrix.nnz)
    active_after = int(selected_matrix.nnz)
    active_removed = active_before - active_after
    # =====================================
    # 9. Normalization denominator
    # =====================================
    raw_weights = np.array([row["raw_tfidf"] for row in active_rows])
    norm_type = params.get("norm")
    if norm_type == "l2":
        normalization_factor = float(np.linalg.norm(raw_weights, ord=2))
    elif norm_type == "l1":
        normalization_factor = float(np.linalg.norm(raw_weights, ord=1))
    else:
        normalization_factor = None
    # =====================================
    # 10. Sparse vector representation
    # =====================================
    final_feature_names = feature_names[selected_mask]
    vector_before = [
        {
            "index": int(index),
            "term": str(feature_names[index]),
            "weight": safe_float(weight),
        }
        for index, weight in zip(tfidf_matrix.indices, tfidf_matrix.data)
    ]
    vector_after = [
        {
            "index": int(index),
            "term": str(final_feature_names[index]),
            "weight": safe_float(weight),
        }
        for index, weight in zip(selected_matrix.indices, selected_matrix.data)
    ]
    vector_before.sort(key=lambda row: row["index"])
    vector_after.sort(key=lambda row: row["index"])
    # =====================================
    # 11. Final response
    # =====================================
    return {
        "model_type": model_type,
        "ratio": ratio.replace("-", ":"),
        "model_file": (f"{model_type}_{ratio}.joblib"),
        "processed_text": processed_text,
        "tfidf": {
            "parameters": {
                "max_features": params.get("max_features"),
                "min_df": params.get("min_df"),
                "max_df": params.get("max_df"),
                "ngram_range": list(params.get("ngram_range", (1, 1))),
                "sublinear_tf": params.get("sublinear_tf"),
                "smooth_idf": params.get("smooth_idf"),
                "use_idf": use_idf,
                "binary": params.get("binary"),
                "norm": norm_type,
            },
            "statistics": {
                "vocabulary_size": total_features,
                "analyzed_term_count": len(analyzed_terms),
                "unique_term_count": len(term_counts),
                "active_features": active_before,
                "zero_features": (total_features - active_before),
                "unknown_term_count": len(unknown_terms),
                "normalization_factor": (normalization_factor),
            },
            "features": active_rows,
            "unknown_terms": unknown_terms,
        },
        "information_gain": {
            "enabled": has_ig,
            "score_unit": ("nats" if has_ig else None),
            "k": selector_k,
            "statistics": {
                "total_features": total_features,
                "selected_features": selected_features,
                "removed_features": removed_features,
                "reduction_percentage": (reduction_percentage),
                "active_before": active_before,
                "active_after": active_after,
                "active_removed": active_removed,
            },
            "top_features": global_ig_rows,
        },
        "vectors": {
            "before_shape": list(tfidf_matrix.shape),
            "after_shape": list(selected_matrix.shape),
            "before": vector_before,
            "after": vector_after,
        },
        "warnings": {
            "empty_vector": active_before == 0,
            "empty_selected_vector": (active_after == 0),
        },
    }
