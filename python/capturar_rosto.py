import cv2
import os

aluno_id = input("Digite o ID do aluno: ").strip()
aluno_nome = input("Digite o nome do aluno: ").strip()

BASE_DIR = os.path.dirname(os.path.abspath(__file__))
cascade_path = os.path.join(BASE_DIR, "haarcascade", "haarcascade_frontalface_default.xml")
user_path = os.path.join(BASE_DIR, "dataset", aluno_id)

os.makedirs(user_path, exist_ok=True)

face_cascade = cv2.CascadeClassifier(cascade_path)
cap = cv2.VideoCapture(0, cv2.CAP_DSHOW)

TOTAL = 30
count = 0

print(f"📷 Capturando rosto de {aluno_nome}")

while True:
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
        cv2.putText(frame, f"{aluno_nome} {count}/{TOTAL}", (10,30),
                    cv2.FONT_HERSHEY_SIMPLEX, 0.8, (0,255,0), 2)

    cv2.imshow("Cadastro Facial", frame)

    if count >= TOTAL or cv2.waitKey(30) & 0xFF == 27:
        break

cap.release()
cv2.destroyAllWindows()
print("✅ Cadastro facial finalizado")
