import React from 'react';
import './ui.css';

/* ====== Label ====== */
export function Label({ children, ...props }) {
  // lógica (si hiciera falta) aquí
  return (
    <label className="ui-label" {...props}>
      {children}
    </label>
  );
}

/* ====== Input ====== */
export function Input(props) {
  // lógica (si hiciera falta) aquí
  return <input className="ui-input" {...props} />;
}

/* ====== Textarea ====== */
export function Textarea(props) {
  // lógica (si hiciera falta) aquí
  return <textarea className="ui-textarea" {...props} />;
}

/* ====== Row ====== */
export function Row({ children, ...props }) {
  // lógica (si hiciera falta) aquí
  return (
    <div className="ui-row" {...props}>
      {children}
    </div>
  );
}

/* ====== Actions ====== */
export function Actions({ children, ...props }) {
  // lógica (si hiciera falta) aquí
  return (
    <div className="ui-actions" {...props}>
      {children}
    </div>
  );
}

/* ====== Button ====== */
export function Button({ children, variant = 'primary', ...props }) {
  // lógica: resolver clase por variante (mismo comportamiento que antes)
  const variantClass =
    variant === 'primary' ? 'ui-btn--primary' : 'ui-btn--secondary';

  return (
    <button className={`ui-btn ${variantClass}`} {...props}>
      {children}
    </button>
  );
}

/* Export default al final, como pediste */
export default { Label, Input, Textarea, Row, Actions, Button };
