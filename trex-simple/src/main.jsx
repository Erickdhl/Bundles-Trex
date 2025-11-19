import React from 'react';
import { createRoot } from 'react-dom/client';
import App from './App.jsx';

function readConfig() {
  const el = document.getElementById('config');
  if (!el) return {};
  try { return JSON.parse(el.textContent || '{}'); } catch { return {}; }
}

const mountEl = document.getElementById('react-root') || document.body;
const config = readConfig();
const root = createRoot(mountEl);
root.render(<App config={config} root={root} />);


// import React from 'react'
// import { createRoot } from 'react-dom/client'
// import App from './App.jsx'

// function readConfig() {
//   const el = document.getElementById('config');
//   if (!el) return {};
//   try { return JSON.parse(el.textContent || '{}'); } catch { return {}; }
// }

// const mountEl = document.getElementById('react-root') || document.body;
// const config = readConfig();
// createRoot(mountEl).render(<App config={config} />);
