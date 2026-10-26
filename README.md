|#|link|
|---|---|
|prod deployment       |https://acadence.com|
|Figma mockup/prototype|https://figma.com|
|database schema       |https://dbdiagram.io/d/ai-powered-faculty-workload-and-scheduler-system-6ac46d940f25a52d019d1350|
|documentation         |https://drive.google.com/drive/folders/1oXvrXGpmA5MKSm6wFZXK-nCXVdBuatdc?usp=sharing|

# Quick start
- terminal 1 (Laravel API)
```bash
cd /backend && docker compose -f compose.dev.yaml up --build -d && echo http://localhost:90/api/v1/up
```
- terminal 2 (React)
```bash
cd /frontend && npm i && npm run dev 
```


