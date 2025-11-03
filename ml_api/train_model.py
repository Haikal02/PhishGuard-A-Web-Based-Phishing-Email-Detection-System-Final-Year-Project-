# train_model.py

import pandas as pd
from sklearn.model_selection import train_test_split
from sklearn.feature_extraction.text import TfidfVectorizer
from sklearn.naive_bayes import MultinomialNB
from sklearn.pipeline import Pipeline
import joblib

# Sample dataset (or load your CSV here)
data = pd.DataFrame({
    'text': [
        "Urgent: reset your password",
        "Click here to win a prize",
        "Your account has been locked",
        "Let's meet for lunch tomorrow",
        "Team meeting rescheduled",
        "Reminder: project deadline"
    ],
    'label': [1, 1, 1, 0, 0, 0]  # 1 = phishing, 0 = safe
})

X = data['text']
y = data['label']

# Create model pipeline
model = Pipeline([
    ('vectorizer', TfidfVectorizer()),
    ('classifier', MultinomialNB())
])

# Train and save
model.fit(X, y)
joblib.dump(model, 'phishing_model.pkl')
print("✅ Model saved successfully as phishing_model.pkl")
