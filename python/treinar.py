import cv2
import os
import numpy as np
import json

BASE_DIR = os.path.dirname(os.path.abspath(__file__))
dataset_path = os.path.join(BASE_DIR, "dataset")
model_path = os.path.join(BASE_DIR, "model", "face_model.yml")
labels_path = os.path.join(BASE_DIR, "model", "labels.json")

faces = []
labels = []
label_map = {}
label_id = 0

for aluno_id in os.listdir(dataset_path):
    aluno_path = os.path.join(dataset_path, aluno_id)
    if not os.path.isdir(aluno_path):
        continue

    label_map[label_id] = {
        "id": int(aluno_id),
        "name": f"Aluno {aluno_id}"
    }

    for img_name in os.listdir(aluno_path):
        img = cv2.imread(os.path.join(aluno_path, img_name), cv2.IMREAD_GRAYSCALE)
        if img is None:
            continue

        img = cv2.resize(img, (200,200))
        faces.append(img)
        labels.append(label_id)

    label_id += 1

recognizer = cv2.face.LBPHFaceRecognizer_create(
    radius=1, neighbors=8, grid_x=8, grid_y=8
)

recognizer.train(faces, np.array(labels))
recognizer.save(model_path)

with open(labels_path, "w", encoding="utf-8") as f:
    json.dump(label_map, f, indent=2)

print("✅ Modelo treinado com sucesso")
