import json
import os
import pickle
import sys
import numpy as np
import pandas as pd
from sklearn.ensemble import RandomForestClassifier
from sklearn.model_selection import cross_val_score

if hasattr(sys.stdout, "reconfigure"):
    sys.stdout.reconfigure(encoding="utf-8")

FEATURE_COLUMNS = [
    "acc_swara",
    "acc_ngalagena",
    "acc_rarangken",
    "avg_duration_per_q",
    "error_rate",
    "total_sessions",
]

FEATURE_LABELS = {
    "acc_swara": "Akurasi Aksara Swara",
    "acc_ngalagena": "Akurasi Aksara Ngalagena",
    "acc_rarangken": "Akurasi Rarangkén",
    "avg_duration_per_q": "Kecepatan Susun Kartu (dtk/soal)",
    "error_rate": "Rasio Kesalahan Tap (%)",
    "total_sessions": "Frekuensi Sesi Latihan/Ujian",
}

CLASS_LABELS = {
    0: "belum",
    1: "cukup",
    2: "menguasai",
}


def build_curriculum_baseline_df() -> pd.DataFrame:
    rng = np.random.default_rng(42)
    rows = []

    for _ in range(40):
        rows.append([
            rng.uniform(80, 100),
            rng.uniform(80, 100),
            rng.uniform(75, 100),
            rng.uniform(8, 28),
            rng.uniform(0, 18),
            rng.integers(2, 10),
            2,
        ])

    for _ in range(40):
        rows.append([
            rng.uniform(60, 88),
            rng.uniform(55, 85),
            rng.uniform(45, 76),
            rng.uniform(20, 55),
            rng.uniform(18, 45),
            rng.integers(1, 7),
            1,
        ])

    for _ in range(40):
        rows.append([
            rng.uniform(15, 62),
            rng.uniform(15, 60),
            rng.uniform(10, 52),
            rng.uniform(35, 110),
            rng.uniform(45, 90),
            rng.integers(1, 5),
            0,
        ])

    return pd.DataFrame(rows, columns=FEATURE_COLUMNS + ["target"])


def train_and_evaluate(students_records: list, model_path: str):
    baseline_df = build_curriculum_baseline_df()

    real_rows = []
    for st in students_records:
        if st.get("has_history"):
            overall = float(st.get("overall_accuracy", 0))
            if overall >= 80 and float(st.get("acc_rarangken", 0)) >= 70:
                target = 2
            elif overall >= 50:
                target = 1
            else:
                target = 0

            for _ in range(3):
                real_rows.append([
                    float(st.get("acc_swara", 0)),
                    float(st.get("acc_ngalagena", 0)),
                    float(st.get("acc_rarangken", 0)),
                    float(st.get("avg_duration_per_q", 30)),
                    float(st.get("error_rate", 50)),
                    int(st.get("total_sessions", 1)),
                    target,
                ])

    if real_rows:
        real_df = pd.DataFrame(real_rows, columns=FEATURE_COLUMNS + ["target"])
        train_df = pd.concat([baseline_df, real_df], ignore_index=True)
    else:
        train_df = baseline_df

    X = train_df[FEATURE_COLUMNS]
    y = train_df["target"]

    clf = RandomForestClassifier(
        n_estimators=60,
        max_depth=8,
        min_samples_split=3,
        random_state=42,
    )
    clf.fit(X, y)

    cv_scores = cross_val_score(clf, X, y, cv=3)
    cv_accuracy = round(float(np.mean(cv_scores)) * 100, 1)

    os.makedirs(os.path.dirname(model_path), exist_ok=True)
    with open(model_path, "wb") as f:
        pickle.dump({
            "model": clf,
            "cv_accuracy": cv_accuracy,
            "real_samples": len(real_rows) // 3,
            "total_samples": len(train_df),
        }, f)

    return clf, cv_accuracy, len(real_rows) // 3, len(train_df)


def main():
    if len(sys.argv) < 2:
        print(json.dumps({"status": "error", "message": "Payload file path required"}))
        sys.exit(1)

    payload_path = sys.argv[1]
    with open(payload_path, "r", encoding="utf-8") as f:
        payload = json.load(f)

    action = payload.get("action", "predict_all")
    model_path = payload.get("model_path", "storage/app/ai/rf_knowledge_tracing.pkl")
    students = payload.get("students", [])

    if action == "retrain" or not os.path.exists(model_path):
        clf, cv_accuracy, real_samples, total_samples = train_and_evaluate(students, model_path)
    else:
        with open(model_path, "rb") as f:
            bundle = pickle.load(f)
        clf = bundle["model"]
        cv_accuracy = bundle.get("cv_accuracy", 92.5)
        real_samples = bundle.get("real_samples", 0)
        total_samples = bundle.get("total_samples", 120)

    importances = clf.feature_importances_
    feature_importance_list = sorted(
        [
            {
                "feature": col,
                "label": FEATURE_LABELS.get(col, col),
                "importance_pct": round(float(imp) * 100, 1),
            }
            for col, imp in zip(FEATURE_COLUMNS, importances)
        ],
        key=lambda x: x["importance_pct"],
        reverse=True,
    )

    predictions = []
    for st in students:
        has_history = bool(st.get("has_history", False))
        if not has_history:
            predictions.append({
                "student_id": st["student_id"],
                "has_history": False,
                "predicted_status": "belum",
                "confidence_pct": 0,
                "probabilities": {"belum": 100.0, "cukup": 0.0, "menguasai": 0.0},
                "recommended_level": "Pengenalan",
                "weakness_focus": "Belum Ada Sesi Evaluasi",
                "recommendation_note": "Jadwalkan sesi Pengenalan awal pada Smart Board untuk memulai pelacakan pengetahuan.",
            })
            continue

        row_df = pd.DataFrame([[
            float(st.get("acc_swara", 0)),
            float(st.get("acc_ngalagena", 0)),
            float(st.get("acc_rarangken", 0)),
            float(st.get("avg_duration_per_q", 30)),
            float(st.get("error_rate", 50)),
            int(st.get("total_sessions", 1)),
        ]], columns=FEATURE_COLUMNS)

        pred_class = int(clf.predict(row_df)[0])
        proba = clf.predict_proba(row_df)[0]
        class_map = {int(c): float(p) for c, p in zip(clf.classes_, proba)}

        p_belum = round(class_map.get(0, 0.0) * 100, 1)
        p_cukup = round(class_map.get(1, 0.0) * 100, 1)
        p_menguasai = round(class_map.get(2, 0.0) * 100, 1)
        confidence = round(max(p_belum, p_cukup, p_menguasai), 1)
        pred_label = CLASS_LABELS.get(pred_class, "belum")

        scores_by_unit = {
            "Aksara Swara": float(st.get("acc_swara", 0)),
            "Aksara Ngalagena": float(st.get("acc_ngalagena", 0)),
            "Rarangkén": float(st.get("acc_rarangken", 0)),
        }
        weakest_unit = min(scores_by_unit, key=scores_by_unit.get)
        weakest_score = scores_by_unit[weakest_unit]

        if pred_label == "menguasai":
            rec_level = "Campur"
            weakness_focus = None
            rec_note = "Siap mengikuti asesmen tingkat Campur (Ngalagena + Rarangkén kompleks)."
        elif pred_label == "cukup":
            rec_level = "Campur" if weakest_unit == "Rarangkén" else ("Swara" if weakest_unit == "Aksara Swara" else "Ngalagena")
            weakness_focus = f"{weakest_unit} ({round(weakest_score)}%)"
            rec_note = f"Perkuat latihan pada unit {weakest_unit} sebelum evaluasi akhir."
        else:
            rec_level = "Pengenalan" if weakest_score < 40 else ("Swara" if weakest_unit == "Aksara Swara" else "Ngalagena")
            weakness_focus = f"{weakest_unit} ({round(weakest_score)}%)"
            rec_note = f"Direkomendasikan remedial terbimbing pada {weakest_unit} dengan kartu RFID dasar."

        predictions.append({
            "student_id": st["student_id"],
            "has_history": True,
            "predicted_status": pred_label,
            "confidence_pct": confidence,
            "probabilities": {
                "belum": p_belum,
                "cukup": p_cukup,
                "menguasai": p_menguasai,
            },
            "recommended_level": rec_level,
            "weakness_focus": weakness_focus,
            "recommendation_note": rec_note,
        })

    output = {
        "status": "success",
        "algorithm": "Random Forest Classifier (Adaptive Knowledge Tracing)",
        "model_metrics": {
            "n_estimators": 60,
            "cv_accuracy": cv_accuracy,
            "real_students_trained": real_samples,
            "total_training_samples": total_samples,
        },
        "feature_importances": feature_importance_list,
        "predictions": predictions,
    }

    print(json.dumps(output, ensure_ascii=True))


if __name__ == "__main__":
    main()