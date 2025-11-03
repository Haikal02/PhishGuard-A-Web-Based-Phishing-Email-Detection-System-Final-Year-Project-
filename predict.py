import sys
import joblib
import numpy as np
import json
import re
import warnings
import os

warnings.filterwarnings('ignore')

DEBUG = True

# Phishing keywords for extra explanation
phishing_keywords = [
    'verify', 'login', 'suspend', 'account', 'password', 'confirm', 'secure',
    'urgent', 'alert', 'unauthorized', 'reset', 'click', 'bank', 'update',
    'blocked', 'locked', 'invoice', 'payment', 'win', 'paypal', 'refund',
    'security', 'identity', 'link', 'apple', 'prize'
]

def has_suspicious_link(text):
    patterns = [
        r'https?://(\d{1,3}\.){3}\d{1,3}',  # IP URLs
        r'https?://(bit\.ly|tinyurl\.com|rb\.gy|t\.co|ow\.ly)',  # Shorteners
        r'https?://[\w.-]*(login|secure|verify)\.'  # Suspicious subdomains
    ]
    for p in patterns:
        if re.search(p, text, re.IGNORECASE):
            return True
    return False

def predict_email(email_content):
    reasons = []

    if not os.path.exists('phish_pipeline.pkl'):
        reasons.append("Model file 'phish_pipeline.pkl' not found")
        return {"prediction": 0, "score": 0.0, "reasons": reasons}

    # Load pipeline
    pipeline = joblib.load('phish_pipeline.pkl')

    # Check for keywords
    found_keywords = [kw for kw in phishing_keywords if kw in email_content.lower()]
    if found_keywords:
        reasons.append(f"Phishing keywords detected: {', '.join(found_keywords)}")

    # Check for suspicious links
    if has_suspicious_link(email_content):
        reasons.append("Contains suspicious or misleading link")

    # Predict
    try:
        score = pipeline.predict_proba([email_content])[0][1]  # Phishing probability
        prediction = int(pipeline.predict([email_content])[0])
    except Exception as e:
        reasons.append(f"Error analyzing email: {str(e)}")
        score = 0.0
        prediction = 0

    return {"prediction": prediction, "score": float(score), "reasons": reasons}

if __name__ == "__main__":
    email_content = sys.argv[1] if len(sys.argv) > 1 else ""
    result = predict_email(email_content)
    print(json.dumps(result, ensure_ascii=False))
