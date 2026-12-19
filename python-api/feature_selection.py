from sklearn.feature_selection import mutual_info_classif


def information_gain_binary(X, y):
    """Rank terms by mutual information using binary term presence."""
    return mutual_info_classif(
        X.astype(bool), y, discrete_features=True, random_state=42
    )
