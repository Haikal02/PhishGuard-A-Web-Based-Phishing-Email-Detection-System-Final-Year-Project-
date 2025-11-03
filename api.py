from flask import Flask, request, jsonify
import joblib

app = Flask(__name__)
model = joblib.load("phishing_model.joblib")

@app.route("/predict", methods=["POST"])
def predict():
    content = request.json.get("email")
    if not content:
        return jsonify({"error": "No email content"}), 400

    prediction = model.predict([content])[0]
    probability = model.predict_proba([content])[0][1]

    return jsonify({
        "is_phishing": bool(prediction),
        "score": float(probability)
    })

if __name__ == "__main__":
    app.run(port=5000, debug=True)
