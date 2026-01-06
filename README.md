# 🏋️ Sistema de Academia

Sistema de gerenciamento de academia desenvolvido em **PHP puro** com **MySQL (PDO)**, focado em organização, controle financeiro e presença de alunos.

O sistema conta com:

- CRUD completo (alunos, planos, pagamentos)
- Painel administrativo
- Relatórios financeiros
- Integração com reconhecimento facial para controle de presença
- Arquitetura organizada (front-end separado do back-end)

---

## 🧩 Tecnologias Utilizadas

- PHP 8+
- MySQL
- PDO
- HTML5
- Tailwind CSS
- JavaScript
- Python (Reconhecimento Facial)
- OpenCV (serviço Python)

---

## 🚀 Como Rodar o Sistema PHP

### 1️⃣ Iniciar o servidor PHP embutido

```bash
php -S localhost:8000
```

Acesse no navegador:

```
http://localhost:8000
```

---

## 👁️ Reconhecimento Facial — Presença

O sistema utiliza um **serviço Python separado** para realizar o reconhecimento facial dos alunos.

### ▶️ Marcar presença por reconhecimento facial

1️⃣ Inicie o serviço de reconhecimento facial:

```bash
python face_service.py
```

2️⃣ Acesse no navegador:

```
http://localhost:8000/attendance.php
```

3️⃣ Olhe para a câmera para validar a presença

---

## 🧑‍🎓 Registro Facial de Alunos

### ✅ COMO REGISTRAR UM ROSTO (PASSO A PASSO)

1️⃣ Inicie o serviço de registro facial:

```bash
python face_register_service.py
```

2️⃣ Abra no navegador:

```
register_face.php
```

3️⃣ Digite o **ID do aluno**

4️⃣ Clique em **INICIAR REGISTRO FACIAL**

5️⃣ Olhe para a câmera até o processo finalizar

6️⃣ Após concluir, execute o treinamento do modelo:

```bash
python treinar.py
```

---

## 📌 Observações Importantes

- O Python deve estar instalado e configurado no sistema
- A webcam precisa estar funcionando corretamente
- Execute o treinamento (`treinar.py`) **sempre que registrar novos alunos**
- O serviço Python deve estar rodando antes de usar reconhecimento facial

---

## 📈 Funcionalidades do Sistema

- Cadastro de alunos
- Cadastro de planos
- Controle de pagamentos
- Relatórios financeiros
- Dashboard administrativo
- Presença por reconhecimento facial
- Interface moderna com Tailwind CSS

---

## 👨‍💻 Autor

**Marcos Vitor**  
Analista de Sistemas • Técnico em Informática  
Apaixonado por tecnologia e desenvolvimento de sistemas 🚀
