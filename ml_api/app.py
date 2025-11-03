from flask import Flask, request, jsonify
import joblib

app = Flask(__name__)
model = joblib.load('phishing_model.pkl')

@app.route('/predict', methods=['POST'])
def predict():
    data = request.get_json()
    email_text = data.get('text', '')
    prediction = model.predict([email_text])[0]
    label = 'Phishing' if prediction == 1 else 'Safe'
    return jsonify({'result': label})

if __name__ == '__main__':
    app.run(port=5000)
