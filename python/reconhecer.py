import cv2

recognizer = cv2.face.LBPHFaceRecognizer_create()
recognizer.read("model/face_model.yml")

face_cascade = cv2.CascadeClassifier("haarcascade/haarcascade_frontalface_default.xml")

img = cv2.imread("temp/foto.jpg")
gray = cv2.cvtColor(img, cv2.COLOR_BGR2GRAY)

faces = face_cascade.detectMultiScale(gray, 1.3, 5)

for (x,y,w,h) in faces:
    face = gray[y:y+h, x:x+w]
    label, confidence = recognizer.predict(face)

    if confidence < 80:
        print("RECONHECIDO")
    else:
        print("NAO_RECONHECIDO")
