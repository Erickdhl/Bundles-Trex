0. Crear una carpeta dentro de la mimsma ejecutar
1. npm init -y 
2. pm i react react-dom 
3. npm i -D vite @vitejs/plugin-react

si salta error en el tercer paso usar: npm i -D patch-package 
y volver al paso 3 

4. npm run dev -- --host 127.0.0.1 --port 5174
si falla modicar:
package.json

cambiar esto:
"scripts": {
    "test": "echo \"Error: no test specified\" && exit 1"
  },

por esto:
"scripts": {
    "dev": "vite",
    "build": "vite build",
    "preview": "vite preview"
  },

volver al paso 4

5. npm run build 