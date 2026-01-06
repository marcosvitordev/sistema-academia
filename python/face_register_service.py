import cv2
import os
import time

BASE_DIR = os.path.dirname(os.path.abspath(__file__))
request_file = os.path.join(BASE_DIR, "register_request.txt")
cascade_path = os.path.join(BASE_DIR, "haarcascade", "haarcascade_frontalface_default.xml")
dataset_path = os.path.join(BASE_DIR, "dataset")

face_cascade = cv2.CascadeClassifier(cascade_path)
cap = cv2.VideoCapture(0)

TOTAL = 30

print("📷 Serviço de REGISTRO FACIAL ativo")

while True:
    # espera pedido do PHP
    if not os.path.exists(request_file):
        time.sleep(1)
        continue

    with open(request_file, "r") as f:
        aluno_id = f.read().strip()

    if not aluno_id:
        time.sleep(1)
        continue

    user_path = os.path.join(dataset_path, aluno_id)
    os.makedirs(user_path, exist_ok=True)

    print(f"📸 Capturando rosto do aluno {aluno_id}")

    count = 0
    while count < TOTAL:
        ret, frame = cap.read()
        if not ret:
            continue

        gray = cv2.cvtColor(frame, cv2.COLOR_BGR2GRAY)
        faces = face_cascade.detectMultiScale(gray, 1.3, 5)

        for (x,y,w,h) in faces:
            face = gray[y:y+h, x:x+w]
            face = cv2.resize(face, (200,200))

            count += 1
            cv2.imwrite(os.path.join(user_path, f"{count}.jpg"), face)

            cv2.rectangle(frame, (x,y), (x+w,y+h), (0,255,0), 2)
            cv2.putText(frame, f"{count}/{TOTAL}", (10,30),
                        cv2.FONT_HERSHEY_SIMPLEX, 0.8, (0,255,0), 2)

        cv2.imshow("Registro Facial - Academia", frame)

        if cv2.waitKey(30) & 0xFF == 27:
            break

    # limpa pedido
    open(request_file, "w").close()
    print("✅ Registro facial concluído")

cap.release()
cv2.destroyAllWindows()
