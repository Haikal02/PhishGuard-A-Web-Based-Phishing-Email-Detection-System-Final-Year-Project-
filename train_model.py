import pandas as pd
import joblib
from sklearn.feature_extraction.text import TfidfVectorizer
from sklearn.linear_model import LogisticRegression
from sklearn.model_selection import train_test_split
from sklearn.pipeline import Pipeline
from sklearn.metrics import classification_report
import os
import logging
import re

# Logging
logging.basicConfig(filename='train.log', level=logging.DEBUG,
                    format='%(asctime)s - %(levelname)s - %(message)s')

# Sample phishing keywords (optional for extra weight)
phishing_keywords = [
    'verify', 'login', 'suspend', 'account', 'password', 'confirm', 'secure',
    'urgent', 'alert', 'unauthorized', 'reset', 'click', 'bank', 'update',
    'blocked', 'locked', 'invoice', 'payment', 'win', 'paypal', 'refund',
    'security', 'identity', 'link', 'apple', 'prize'
]

# Function to create synthetic dataset
def create_synthetic_dataset():
    emails = [
        ("Urgent: Verify your account immediately to avoid suspension. Click here: http://secure-login.xyz/verify", 1),
        ("Alert! Unauthorized access detected. Reset password now: https://bit.ly/reset-bank", 1),
        ("Your PayPal account is locked. Update security: http://192.168.1.1/paypal-update", 1),
        ("Invoice payment due. Click to pay: https://secure-bank.com/invoice?click=here", 1),
        ("Win a prize! Confirm identity: http://apple-prize.tk/verify", 1),
        ("Meeting tomorrow at 10 AM. See you there.", 0),
        ("Thanks for your email. Best regards.", 0),
        ("Here's the report you requested.", 0),
        ("Lunch plans this week?", 0),
        ("Weather is nice today.", 0),
    ] * 100  # ~1000 examples
    df = pd.DataFrame(emails, columns=['text', 'label'])
    df.to_csv('emails_expanded.csv', index=False)
    logging.debug("Created synthetic dataset: emails_expanded.csv")
    return df

# Training function
def train_model():
    logging.debug("Starting model training...")

    # Load dataset or create synthetic one
    if not os.path.exists('emails_expanded.csv'):
        df = create_synthetic_dataset()
    else:
        df = pd.read_csv('emails_expanded.csv')

    df = df.dropna(subset=['text', 'label'])
    df['text'] = df['text'].astype(str)
    df['label'] = df['label'].astype(int)

    X = df['text']
    y = df['label']

    # Split
    X_train, X_test, y_train, y_test = train_test_split(
        X, y, test_size=0.2, random_state=42, stratify=y
    )

    # Pipeline with TF-IDF + LogisticRegression
    pipeline = Pipeline([
        ('tfidf', TfidfVectorizer(stop_words='english', ngram_range=(1,2), max_features=5000)),
        ('clf', LogisticRegression(max_iter=1000, class_weight='balanced', random_state=42))
    ])

    # Train
    pipeline.fit(X_train, y_train)
    logging.debug("Model trained successfully")

    # Evaluate
    y_pred = pipeline.predict(X_test)
    report = classification_report(y_test, y_pred, target_names=['Safe', 'Phishing'])
    logging.info(f"Classification report:\n{report}")
    print(report)

    # Save pipeline
    joblib.dump(pipeline, 'phish_pipeline.pkl')
    logging.debug("Pipeline saved as phish_pipeline.pkl")
    print("Model training completed and saved successfully.")

if __name__ == "__main__":
    train_model()
