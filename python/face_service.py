import cv2
import os
import json
import time

BASE_DIR = os.path.dirname(os.path.abspath(__file__))
result_file = os.path.join(BASE_DIR, "result.txt")

# limpa resultado antigo
open(result_file, "w").close()

model_path = os.path.join(BASE_DIR, "model", "face_model.yml")
labels_path = os.path.join(BASE_DIR, "model", "labels.json")
cascade_path = os.path.join(BASE_DIR, "haarcascade", "haarcascade_frontalface_default.xml")

recognizer = cv2.face.LBPHFaceRecognizer_create()
recognizer.read(model_path)

with open(labels_path, "r", encoding="utf-8") as f:
    labels = json.load(f)

face_cascade = cv2.CascadeClassifier(cascade_path)
cap = cv2.VideoCapture(0)

CONF_LIMIT = 70

print("📷 Serviço facial ativo")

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
            with open(result_file, "w") as f:
                f.write(str(user["id"]))
            print("✔ Reconhecido:", user["id"])
            time.sleep(2)

    cv2.imshow("Reconhecimento Facial - Academia", frame)
    if cv2.waitKey(30) & 0xFF == 27:
        break

cap.release()
cv2.destroyAllWindows()
