import cv2
import os
import json
import sys

BASE_DIR = os.path.dirname(os.path.abspath(__file__))

model_path = os.path.join(BASE_DIR, "model", "face_model.yml")
labels_path = os.path.join(BASE_DIR, "model", "labels.json")
cascade_path = os.path.join(BASE_DIR, "haarcascade", "haarcascade_frontalface_default.xml")

recognizer = cv2.face.LBPHFaceRecognizer_create()
recognizer.read(model_path)

with open(labels_path, "r", encoding="utf-8") as f:
    labels = json.load(f)

face_cascade = cv2.CascadeClassifier(cascade_path)
cap = cv2.VideoCapture(0, cv2.CAP_DSHOW)

CONF_LIMIT = 70

while True:
    ret, frame = cap.read()
    if not ret:
        continue

    gray = cv2.cvtColor(frame, cv2.COLOR_BGR2GRAY)
    faces = face_cascade.detectMultiScale(gray, 1.3, 5)

    for (x,y,w,h) in faces:
        face = gray[y:y+h, x:x+w]
        face = cv2.resize(face, (200,200))

        label, confidence = recognizer.predict(face)
        user = labels.get(str(label))

        if user and confidence < CONF_LIMIT:
            print(user["id"])   # 🔑 RETORNA ID DO ALUNO
            cap.release()
            cv2.destroyAllWindows()
            sys.exit(0)

    cv2.imshow("Reconhecimento Facial", frame)

    if cv2.waitKey(30) & 0xFF == 27:
        break

cap.release()
cv2.destroyAllWindows()
